<?php

namespace App\Services\CustomApproval;

use App\Models\Attachment;
use App\Models\BaAppCustomFlow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Finalisasi approval terakhir alur kustom:
 *   generate PDF -> upload SharePoint -> simpan Attachment(FullApprove).
 *
 * PDF memakai template existing (pdf.withcontract.* / pdf.withoutcontract.*)
 * supaya tampilan sama dengan alur lama.
 *
 * Upload SharePoint punya 2 mode (config custom_approval.sharepoint_mode):
 *   graph : Microsoft Graph API langsung (tanpa Power Automate)
 *   relay : endpoint power_automate_upload_file_sharepoint (upload file saja)
 */
class CustomApprovalFinalizer
{
    public function __construct(
        private PdfDataBuilder $pdfData,
        private SharePointUploader $sharePoint,
    ) {}

    /**
     * @return array{ok: bool, message: string|null, attachment_name: string|null, attachment_path: string|null, sp_url: string|null}
     */
    public function finalize(BaAppCustomFlow $flow): array
    {
        $flow->loadMissing('beritaAcara', 'project', 'baApp');

        try {
            $data = $this->pdfData->build($flow);
        } catch (Throwable $e) {
            Log::error('CustomApproval: gagal menyiapkan data PDF', [
                'flow_id' => $flow->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Gagal menyiapkan data PDF: '.$e->getMessage(),
                'attachment_name' => null, 'attachment_path' => null, 'sp_url' => null];
        }

        $beritaAcara = $data['beritaAcara'];
        $project = $data['project'];

        $view = $this->resolveView($project, $beritaAcara->BAType);

        $docNumNoSlash = str_replace('/', '', (string) $beritaAcara->DocNum);
        $filename = 'BAPPBAST - '.strtoupper($docNumNoSlash).'_FullApprove.pdf';
        $folderPath = 'ApprovalDoc/BAPPBAST/'.date('y').'/'.$project->VendorId.$project->Abbreviation.'/'.$docNumNoSlash;

        $relativePath = 'pdf/'.$beritaAcara->id.'/'.$filename;

        try {
            $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');
            $content = $pdf->output();

            Storage::disk('public')->put($relativePath, $content);
        } catch (Throwable $e) {
            Log::error('CustomApproval: gagal render PDF', [
                'flow_id' => $flow->id,
                'view' => $view,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Gagal membuat PDF: '.$e->getMessage(),
                'attachment_name' => null, 'attachment_path' => null, 'sp_url' => null];
        }

        $absPath = Storage::disk('public')->path($relativePath);

        try {
            $upload = $this->sharePoint->upload($absPath, $filename, $folderPath);
        } catch (Throwable $e) {
            Log::error('CustomApproval: gagal upload SharePoint', [
                'flow_id' => $flow->id,
                'error' => $e->getMessage(),
            ]);
            $upload = ['ok' => false, 'message' => $e->getMessage(), 'size_kb' => null, 'url' => null];
        }

        if (! $upload['ok']) {
            Storage::disk('public')->deleteDirectory('pdf/'.$beritaAcara->id);

            return ['ok' => false, 'message' => 'Upload SharePoint gagal: '.($upload['message'] ?? 'tidak diketahui'),
                'attachment_name' => null, 'attachment_path' => $folderPath, 'sp_url' => null];
        }

        Attachment::updateOrCreate(
            ['berita_acara_id' => $beritaAcara->id, 'NameType' => 'FullApprove'],
            [
                'SizeKB' => $upload['size_kb'] ?? round(filesize($absPath) / 1024, 2),
                'AttchName' => $filename,
                'UrlPath' => $upload['url'],
                'CreatedBy' => 'SYS',
            ]
        );

        Storage::disk('public')->deleteDirectory('pdf/'.$beritaAcara->id);

        Log::info('CustomApproval: PDF final dibuat & terupload', [
            'flow_id' => $flow->id,
            'file' => $filename,
        ]);

        return [
            'ok' => true,
            'message' => null,
            'attachment_name' => $filename,
            'attachment_path' => $folderPath,
            'sp_url' => $upload['url'],
        ];
    }

    /**
     * Sama seperti DocumentDraftService::resolveViewPath.
     */
    private function resolveView($project, string $baType): string
    {
        $documentType = strtoupper($baType) === 'BAST' ? 'bast' : 'bapp';
        $isEnglish = isEnglishProject($project);
        $suffix = $isEnglish ? "{$documentType}_en" : $documentType;

        $preferred = ($project->ContractSign == 1)
            ? "pdf.withcontract.{$suffix}"
            : "pdf.withoutcontract.{$suffix}";

        return view()->exists($preferred) ? $preferred : "pdf.withoutcontract.{$documentType}";
    }
}
