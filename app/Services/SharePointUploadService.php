<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\MasterLookupValue;
use App\Models\BeritaAcara;
use App\Models\Attachment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SharePointUploadService
{
    /**
     * Upload file ke SharePoint menggunakan Graph API atau Power Automate
     * Konfigurasi diambil dari app_settings dan master_lookup_values (ID 62, 63)
     * 
     * @param string $fileContent Content file yang akan diupload
     * @param string $filename Nama file
     * @param string|null $folderPath Custom folder path, jika null akan ambil dari master_lookup ID 63
     * @param int|null $beritaAcaraId ID berita acara untuk save attachment
     * @param string $nameType Tipe attachment (default: 'FullApprove')
     * @return array ['success' => bool, 'url' => string, 'size' => float, 'message' => string]
     */
    public function uploadToSharePoint(
        string $fileContent,
        string $filename,
        ?string $folderPath = null,
        ?int $beritaAcaraId = null,
        string $nameType = 'FullApprove'
    ): array {
        try {
            // 1. Ambil konfigurasi dari app_settings
            $config = $this->getSharePointConfig();
            
            if (!$config['success']) {
                return $config;
            }

            // 2. Ambil folder path dari master_lookup_values jika tidak disediakan
            if (empty($folderPath)) {
                $folderPath = $this->getSharePointFolderFromLookup();
            }

            // 3. Upload menggunakan Power Automate (sesuai kode existing)
            $result = $this->uploadViaPowerAutomate($fileContent, $filename, $folderPath, $config);

            // 4. Simpan ke database jika berita_acara_id disediakan
            if ($result['success'] && $beritaAcaraId) {
                $this->saveAttachment($beritaAcaraId, $filename, $result['url'], $result['size'], $nameType);
            }

            return $result;

        } catch (Exception $e) {
            Log::error('SharePoint upload error', [
                'error' => $e->getMessage(),
                'filename' => $filename,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage(),
                'url' => null,
                'size' => 0
            ];
        }
    }

    /**
     * Ambil konfigurasi SharePoint dari app_settings
     * Key yang dicari: power_automate_upload_file_sharepoint, api_key_upload_file_sharepoint
     */
    private function getSharePointConfig(): array
    {
        $url = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        if (empty($url) || empty($apiKey)) {
            return [
                'success' => false,
                'message' => 'SharePoint configuration incomplete. Please check app_settings table for keys: power_automate_upload_file_sharepoint, api_key_upload_file_sharepoint',
                'url' => null,
                'size' => 0
            ];
        }

        return [
            'success' => true,
            'url' => $url,
            'api_key' => $apiKey
        ];
    }

    /**
     * Ambil folder path dari master_lookup_values
     * ID 62 = site_id (optional)
     * ID 63 = folder_path
     */
    private function getSharePointFolderFromLookup(): string
    {
        $folderLookup = MasterLookupValue::find(63);
        $folder = $folderLookup && $folderLookup->value 
            ? $folderLookup->value 
            : 'ApprovalDoc/BAPPBAST';
        
        Log::info('SharePoint folder from master_lookup_values', [
            'lookup_id' => 63,
            'folder' => $folder
        ]);

        return $folder;
    }

    /**
     * Upload via Power Automate (sesuai dengan kode existing)
     */
    private function uploadViaPowerAutomate(
        string $fileContent,
        string $filename,
        string $folderPath,
        array $config
    ): array {
        // Mock response untuk environment local
        if (app()->environment('local')) {
            Log::info('Local Environment: Mocking SharePoint upload via Power Automate', [
                'url' => $config['url'],
                'filename' => $filename,
                'folderPath' => $folderPath,
            ]);

            return [
                'success' => true,
                'url' => 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/' . $folderPath . '/' . rawurlencode($filename),
                'size' => round(strlen($fileContent) / 1024, 2),
                'message' => 'File uploaded successfully (mocked for local environment)'
            ];
        }

        // Upload via Power Automate
        $response = Http::attach('fileContent', $fileContent, $filename)
            ->post($config['url'], [
                'apiKey' => $config['api_key'],
                'fileName' => $filename,
                'folderPath' => $folderPath,
            ]);

        if (!$response->successful()) {
            throw new Exception('Power Automate upload failed: ' . $response->body());
        }

        $responseData = $response->json();

        Log::info('SharePoint upload successful via Power Automate', [
            'filename' => $filename,
            'folder' => $folderPath,
            'response' => $responseData
        ]);

        return [
            'success' => true,
            'url' => $responseData['SpUrl'] ?? $responseData['spUrl'] ?? '',
            'size' => $responseData['FileSize'] ?? round(strlen($fileContent) / 1024, 2),
            'message' => 'File uploaded successfully via Power Automate'
        ];
    }

    /**
     * Simpan record attachment ke database
     */
    private function saveAttachment(
        int $beritaAcaraId,
        string $filename,
        string $url,
        float $size,
        string $nameType
    ): void {
        Attachment::updateOrCreate(
            [
                'berita_acara_id' => $beritaAcaraId,
                'NameType' => $nameType,
            ],
            [
                'SizeKB' => $size,
                'AttchName' => $filename,
                'UrlPath' => $url,
                'CreatedBy' => 'SYS',
            ]
        );

        Log::info('Attachment saved to database', [
            'berita_acara_id' => $beritaAcaraId,
            'filename' => $filename,
            'name_type' => $nameType,
            'url' => $url
        ]);
    }
}
