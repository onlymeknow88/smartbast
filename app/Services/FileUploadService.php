<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\BeritaAcara;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Service untuk handle file upload ke SharePoint atau storage lain
 */
class FileUploadService
{
    /**
     * Upload file Berita Acara
     */
    public function uploadBeritaAcaraFile(
        BeritaAcara $beritaAcara,
        string $localPath
    ): array {
        try {
            // Upload ke SharePoint
            $sharepointResult = $this->uploadToSharePoint($localPath, $beritaAcara);

            // Save attachment record
            $this->saveAttachmentRecord($beritaAcara, $sharepointResult);

            return [
                'success' => true,
                'path' => $sharepointResult['SpUrl'] ?? null,
                'folderPath' => $sharepointResult['folderPath'] ?? null,
                'message' => 'File uploaded successfully'
            ];

        } catch (\Exception $e) {
            Log::error('File upload failed: ' . $e->getMessage(), [
                'berita_acara_id' => $beritaAcara->id,
                'path' => $localPath
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Upload file ke SharePoint
     */
    private function uploadToSharePoint(string $localPath, BeritaAcara $beritaAcara): array
    {
        // Get file content
        $fileName = basename($localPath);

        // Prepare SharePoint folder path
        $folderPath = $this->buildSharePointFolderPath($beritaAcara);

        $url = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        // Upload request
        if (app()->environment('local')) {
            Log::info('Local Environment: Mocking success response for SharePoint file upload via Power Automate (Service)', [
                'url' => $url,
                'fileName' => $fileName,
                'folderPath' => $folderPath,
            ]);
            $response = new \Illuminate\Http\Client\Response(
                new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                    'FileSize' => round(@filesize($localPath) / 1024, 2),
                    'SpUrl' => 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/' . $folderPath . '/' . rawurlencode($fileName)
                ]))
            );
        } else {
            $response = Http::attach(
                'fileContent',
                file_get_contents($localPath),
                $fileName
            )->post($url, [
                'apiKey' => $apiKey,
                'fileName' => $fileName,
                'folderPath' => $folderPath,
            ]);
        }

        if ($response->failed()) {
            throw new \Exception('SharePoint upload failed: ' . $response->body());
        }

        return array_merge($response->json(), ['folderPath' => $folderPath]);
    }

    /**
     * Build SharePoint folder path
     */
    private function buildSharePointFolderPath(BeritaAcara $beritaAcara): string
    {
        $year = date('y');
        $project = $beritaAcara->project;
        $vendorId = $project->VendorId ?? 'UnknownVendor';
        $abbreviation = $project->Abbreviation ?? '';
        $docNum = str_replace('/', '', $beritaAcara->DocNum ?? 'UnknownDocNum');

        return "ApprovalDoc/BAPPBAST/{$year}/{$vendorId}{$abbreviation}/{$docNum}";
    }

    /**
     * Save attachment record ke database
     */
    private function saveAttachmentRecord(BeritaAcara $beritaAcara, array $uploadResult): void
    {
        Attachment::updateOrCreate(
            [
                'berita_acara_id' => $beritaAcara->id,
                'NameType' => 'FullApprove',
            ],
            [
                'SizeKB' => $uploadResult['FileSize'] ?? null,
                'AttchName' => $uploadResult['fileName'] ?? null,
                'UrlPath' => $uploadResult['SpUrl'] ?? '',
                'CreatedBy' => 'SYS',
            ]
        );
    }

    /**
     * Delete file dari SharePoint
     */
    public function deleteFromSharePoint(string $filePath): bool
    {
        try {
            // Implement jika ada endpoint delete di SharePoint
            Storage::disk('public')->delete($filePath);
            return true;

        } catch (\Exception $e) {
            Log::error('File delete failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Clean up local storage after successful upload
     */
    public function cleanupLocalFile(string $filePath): void
    {
        if (app()->environment('local')) {
            Log::info('Local Environment: Bypassing local file cleanup to keep PDF for testing', ['path' => $filePath]);
            return;
        }

        try {
            // Delete directory dari public storage
            $relativePath = str_replace(storage_path('app/public/'), '', dirname($filePath));
            Storage::disk('public')->deleteDirectory($relativePath);
        } catch (\Exception $e) {
            Log::error('Cleanup failed: ' . $e->getMessage());
        }
    }
}
