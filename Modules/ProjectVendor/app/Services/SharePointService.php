<?php

namespace Modules\ProjectVendor\Services;

use App\Models\Attachment;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\Currency;
use App\Models\MasterMatrixApproval;
use App\Models\Project;
use App\Traits\ModelLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LynX39\LaraPdfMerger\Facades\PdfMerger;

class SharePointService
{
    use ModelLog;

    /**
     * Bangun folder path SharePoint standar untuk BeritaAcara.
     */
    public function buildFolderPath(Project $project, BeritaAcara $beritaAcara): string
    {
        return 'ApprovalDoc/BAPPBAST/'
            . date('y') . '/'
            . $project->VendorId
            . $project->Abbreviation . '/'
            . str_replace('/', '', $beritaAcara->DocNum);
    }

    /**
     * Upload satu file ke SharePoint via Power Automate.
     * Mengembalikan response dari HTTP call.
     */
    public function uploadFile(string $fileContent, string $filename, string $folderPath): \Illuminate\Http\Client\Response
    {
        $url    = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        if (app()->environment('local')) {
            Log::info('Local Environment: Mocking success response for SharePoint file upload via Power Automate (Module)', [
                'url' => $url,
                'filename' => $filename,
                'folderPath' => $folderPath,
            ]);
            return new \Illuminate\Http\Client\Response(
                new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                    'FileSize' => round(strlen($fileContent) / 1024, 2),
                    'SpUrl' => 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/' . $folderPath . '/' . rawurlencode($filename)
                ]))
            );
        }

        return Http::attach('fileContent', $fileContent, $filename)
            ->post($url, [
                'apiKey'     => $apiKey,
                'fileName'   => $filename,
                'folderPath' => $folderPath,
            ]);
    }

    /**
     * Merge semua PDF lampiran BeritaAcara menjadi satu file AllAttachment.pdf.
     * Mengembalikan path file hasil merge atau null jika gagal.
     */
    public function mergePDFs(BeritaAcara $beritaAcara, string $folderTemp): ?string
    {
        $attachments = Attachment::where('berita_acara_id', $beritaAcara->id)->get();

        if ($attachments->isEmpty()) {
            return null;
        }

        $pdfMerger    = PdfMerger::init();
        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $mergedFilePath = storage_path('app/public/uploads/mergePDF/' . $modifiedString . '_AllAttachment.pdf');

        // Pastikan direktori ada
        $mergeDir = storage_path('app/public/uploads/mergePDF');
        if (! is_dir($mergeDir)) {
            mkdir($mergeDir, 0755, true);
        }

        foreach ($attachments as $index => $attachment) {
            $tempFileName = 'temp_' . $index . '.pdf';
            $tempFilePath = storage_path('app/public/' . $folderTemp . $tempFileName);

            if (file_exists($tempFilePath)) {
                $pdfMerger->addPDF($tempFilePath, 'all');
            }
        }

        $pdfMerger->merge();
        $pdfMerger->save($mergedFilePath);

        return $mergedFilePath;
    }

    /**
     * Sanitasi/override UrlPath agar selalu mengarah ke URL resmi SharePoint dan tidak pernah mengarah ke TimeSheet atau domain mock.
     */
    public function sanitizeUrlPath(?string $spUrl, string $folderPath, string $filename): string
    {
        $officialBase = 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/';
        $fallbackUrl  = $officialBase . $folderPath . '/' . rawurlencode($filename);

        if (empty($spUrl) || str_contains($spUrl, 'TimeSheet') || str_contains($spUrl, 'mock-sharepoint')) {
            return $fallbackUrl;
        }

        return $spUrl;
    }

    /**
     * Upload merged AllAttachment.pdf ke SharePoint dan simpan ke DB.
     * Juga proses approval workflow (BaApp + BaAppWf).
     *
     * @param  int    $beritaAcaraId
     * @param  string $type           'Draft' atau 'Submit'
     * @param  string $createdBy
     */
    public function uploadMergedAndProcessApproval(int $beritaAcaraId, string $type, string $createdBy): void
    {
        $beritaAcara = BeritaAcara::find($beritaAcaraId);
        if (! $beritaAcara) {
            Log::error('SharePointService: BeritaAcara not found', ['id' => $beritaAcaraId]);
            return;
        }

        $project = Project::with('projectPos')->find($beritaAcara->project_id);
        if (! $project) {
            Log::error('SharePointService: Project not found', ['project_id' => $beritaAcara->project_id]);
            return;
        }

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $mergedFilePath = storage_path('app/public/uploads/mergePDF/' . $modifiedString . '_AllAttachment.pdf');

        if (! file_exists($mergedFilePath)) {
            Log::error('SharePointService: Merged PDF not found', ['path' => $mergedFilePath]);
            return;
        }

        $folderPath = $this->buildFolderPath($project, $beritaAcara);
        $fileName   = $modifiedString . '_AllAttachment.pdf';

        $response = $this->uploadFile(file_get_contents($mergedFilePath), $fileName, $folderPath);

        if (! $response->successful()) {
            Log::error('SharePointService: HTTP upload failed', ['status' => $response->status()]);
            return;
        }

        $validUrl = $this->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $fileName);

        // Simpan attachment ke DB
        $attachment = Attachment::create([
            'NameType'       => 'AllAttachment',
            'berita_acara_id' => $beritaAcaraId,
            'SizeKB'         => $response->json('FileSize'),
            'AttchName'      => $fileName,
            'UrlPath'        => $validUrl,
            'CreatedBy'      => $createdBy,
        ]);

        if (! $attachment) {
            Log::error('SharePointService: Attachment creation failed', ['berita_acara_id' => $beritaAcaraId]);
            return;
        }

        // Hapus file temp setelah Submit (kecuali di local untuk keperluan testing)
        if ($type === 'Submit' && file_exists($mergedFilePath) && !app()->environment('local')) {
            unlink($mergedFilePath);
        }

        // Proses approval workflow
        $this->processApprovalWorkflow($project, $beritaAcara, $attachment, $folderPath, $modifiedString, $createdBy);
    }

    /**
     * Proses BaApp + BaAppWf setelah file berhasil diupload.
     */
    protected function processApprovalWorkflow(
        Project $project,
        BeritaAcara $beritaAcara,
        Attachment $attachment,
        string $folderPath,
        string $modifiedString,
        string $createdBy
    ): void {
        // Hitung progress value dalam USD
        $currency = Currency::where('CursExchange', $project->Currency)->first();
        if (! $currency) {
            Log::error('SharePointService: Currency not found', ['currency' => $project->Currency]);
            return;
        }

        $progressValue = $beritaAcara->ProgressValue / $currency->Value;
        $checkApproval = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first();

        if (! $checkApproval) {
            Log::error('SharePointService: Approval matrix not found', ['progressValue' => $progressValue]);
            return;
        }

        // Panggil stored procedure untuk mendapatkan approver list
        $dbName  = config('database.connections.mysql.database') ?: env('DB_DATABASE') ?: 'db_docapp';
        $approval = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApproval->Approval,
        ]);

        // Build approvers string menggunakan collect() — tidak lagi hardcoded 0-6
        $approvers = collect($approval)
            ->pluck('EmailApproval')
            ->filter()
            ->map(fn ($email) => trim($email))
            ->implode('; ');

        // Hapus BaAppWf lama jika status OnProgress
        $baAppOnProgress = BaApp::where('berita_acara_id', $beritaAcara->id)
            ->where('ApprovalStatus', 'OnProgress')
            ->first();

        if ($baAppOnProgress) {
            BaAppWf::where('ba_app_id', $baAppOnProgress->id)->delete();
        }

        // Buat atau update BaApp
        $baApp = BaApp::updateOrCreate(
            ['berita_acara_id' => $beritaAcara->id],
            [
                'project_id'     => $project->id,
                'AttachmentPath' => $folderPath,
                'AttachmentName' => $modifiedString . '_AllAttachment.pdf',
                'ApprovalStatus' => 'Waiting',
                'ApprovalName'   => 'BAST',
                'CreatedBy'      => $createdBy,
                'DocNum'         => $beritaAcara->DocNum,
                'Approvers'      => $approvers,
                'UrlCallBack'    => config('projectvendor.callback_url', env('APP_URL') . '/api/updateWf'),
            ]
        );

        // Buat BaAppWf untuk setiap approver
        foreach ($approval as $item) {
            try {
                BaAppWf::updateOrCreate(
                    [
                        'ba_app_id'     => $baApp->id,
                        'Approver'      => $item->EmailApproval,
                        'ApprovalLevel' => $item->AppLevel,
                    ],
                    [
                        'ApprovalType' => $item->AppLevel === 'Checker' ? 'CHECK' : 'FIRST RESPONSE',
                        'CreatedBy'    => $createdBy,
                    ]
                );
            } catch (\Exception $e) {
                Log::error('SharePointService: Error processing BaAppWf', [
                    'error'      => $e->getMessage(),
                    'ba_app_id'  => $baApp->id,
                    'approver'   => $item->EmailApproval ?? null,
                    'project_id' => $project->id,
                    'doc_num'    => $beritaAcara->DocNum,
                ]);
            }
        }
    }

    /**
     * Clean up temporary PDF files setelah merge.
     */
    public function cleanupTempFiles(string $folderTemp, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $tempFilePath = storage_path('app/public/' . $folderTemp . 'temp_' . $i . '.pdf');
            if (file_exists($tempFilePath)) {
                unlink($tempFilePath);
            }
        }

        // Hapus direktori temp jika kosong
        $tempDir = storage_path('app/public/' . $folderTemp);
        if (is_dir($tempDir) && count(scandir($tempDir)) === 2) {
            rmdir($tempDir);
        }
    }
}
