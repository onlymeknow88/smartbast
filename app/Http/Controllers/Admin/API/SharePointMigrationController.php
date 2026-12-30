<?php

namespace App\Http\Controllers\Admin\API;

use Exception;

use GuzzleHttp\Client;
use App\Models\Office365;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Response;
use App\Models\MasterLookupValue;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Exception\RequestException;

class SharePointMigrationController extends Controller
{
    private $sourceAccessToken;
    private $destAccessToken;
    private $client;
    private $mimeTypes;

    // Source SharePoint Configuration
    private $sourceSiteId;
    private $sourceFolderName; // ApprovalDoc

    // Destination SharePoint Configuration
    private $destSiteId;
    private $destFolderName;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 300]); // 5 minutes timeout

        $this->sourceSiteId = MasterLookupValue::find(31)->Value;
        $this->sourceFolderName = MasterLookupValue::find(32)->Value;

        $this->destSiteId = MasterLookupValue::find(61)->Value;
        $this->destFolderName = MasterLookupValue::find(62)->Value;

        // Initialize access tokens
        $this->sourceAccessToken = $this->getSourceAccessToken();
        $this->destAccessToken = $this->getDestinationAccessToken();

        // Initialize supported MIME types
        $this->mimeTypes = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt' => 'text/plain',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed'
        ];
    }

    /**
     * Migrate all attachments from source to destination SharePoint
     * Route: GET/POST /api/migrate-all-attachments
     */
    public function migrateAllAttachments(Request $request)
    {
        try {
            set_time_limit(0); // Remove time limit for large operations

            $startTime = microtime(true);

            // Get all attachments with pagination to handle large datasets
            $perPage = $request->get('per_page', 10);
            $page = $request->get('page', 1);

            if ($request->has('all') && $request->get('all') == true) {
                // Get all attachments at once (use with caution)
                // Skip files that already have amt.sharepoint.com in UrlPath
                $attachments = Attachment::where('UrlPath', 'NOT LIKE', '%demo.sharepoint.com%')
                                        ->orWhereNull('UrlPath')
                                        ->get();
                $totalCount = $attachments->count();
            } else {
                // Paginated approach (recommended)
                // Skip files that already have amt.sharepoint.com in UrlPath
                $attachmentsPaginated = Attachment::where('UrlPath', 'NOT LIKE', '%demo.sharepoint.com%')
                                                 ->orWhereNull('UrlPath')
                                                 ->paginate($perPage, ['*'], 'page', $page);
                $attachments = $attachmentsPaginated->items();
                $totalCount = $attachmentsPaginated->total();
            }

            $results = [];
            $successCount = 0;
            $failedCount = 0;

            Log::info("Starting migration process", [
                'total_attachments' => count($attachments),
                'page' => $page,
                'per_page' => $perPage
            ]);

            foreach ($attachments as $index => $attachment) {
                Log::info("Processing attachment {$index}: {$attachment->AttchName}");

                $result = $this->processAttachment($attachment);
                $results[] = $result;

                if ($result['status'] === 'success') {
                    $successCount++;
                } else {
                    $failedCount++;
                }

                // Progress update every 10 files
                if (($index + 1) % 10 === 0) {
                    Log::info("Progress: " . ($index + 1) . " of " . count($attachments) . " processed");
                }
            }

            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            $response = [
                'message' => 'Migration process completed',
                'total_in_page' => count($attachments),
                'total_in_database' => $totalCount ?? count($attachments),
                'success' => $successCount,
                'failed' => $failedCount,
                'execution_time_seconds' => $executionTime,
                'page' => $page,
                'per_page' => $perPage,
                'results' => $results
            ];

            Log::info("Migration completed", $response);

            return response()->json($response);

        } catch (Exception $e) {
            Log::error('Bulk migration error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Migration failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Migrate attachments in batches with queue support
     * Route: POST /api/migrate-batch-attachments
     */
    public function migrateBatchAttachments(Request $request)
    {
        try {
            $batchSize = $request->get('batch_size', 50);
            $startId = $request->get('start_id', 1);
            $endId = $request->get('end_id', null);

            $query = Attachment::where('id', '>=', $startId);
            if ($endId) {
                $query->where('id', '<=', $endId);
            }

            $totalCount = $query->count();
            $processedCount = 0;
            $results = [];

            Log::info("Starting batch migration", [
                'batch_size' => $batchSize,
                'start_id' => $startId,
                'end_id' => $endId,
                'total_count' => $totalCount
            ]);

            $query->chunk($batchSize, function ($attachments) use (&$processedCount, &$results, $totalCount) {
                foreach ($attachments as $attachment) {
                    $result = $this->processAttachment($attachment);
                    $results[] = $result;
                    $processedCount++;

                    // Cache progress for monitoring
                    Cache::put('migration_progress', [
                        'processed' => $processedCount,
                        'total' => $totalCount,
                        'percentage' => round(($processedCount / $totalCount) * 100, 2),
                        'last_processed' => $attachment->AttchName
                    ], 3600); // Cache for 1 hour

                    Log::info("Batch progress: {$processedCount}/{$totalCount} - {$attachment->AttchName}");
                }
            });

            return response()->json([
                'message' => 'Batch migration completed',
                'total' => $totalCount,
                'processed' => $processedCount,
                'batch_size' => $batchSize,
                'results' => $results
            ]);

        } catch (Exception $e) {
            Log::error('Batch migration error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Batch migration failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get migration progress
     * Route: GET /api/migration-progress
     */
    public function getMigrationProgress()
    {
        $progress = Cache::get('migration_progress', [
            'processed' => 0,
            'total' => 0,
            'percentage' => 0,
            'last_processed' => 'N/A'
        ]);

        return response()->json($progress);
    }

    /**
     * Process individual attachment
     */
   private function processAttachment(Attachment $attachment)
{
    try {
        Log::info("Processing attachment: {$attachment->id} - {$attachment->AttchName}");

        // Step 1: Download file from source SharePoint
        $fileContent = $this->downloadFromSourceSharePoint($attachment);

        if (!$fileContent) {
            return [
                'id' => $attachment->id,
                'filename' => $attachment->AttchName,
                'status' => 'failed',
                'error' => 'Failed to download from source SharePoint',
                'original_url' => $attachment->UrlPath
            ];
        }

        Log::info("Downloaded file: {$attachment->AttchName}, Size: " . strlen($fileContent) . " bytes");

        // Step 2: Extract folder path from UrlPath
        $folderPath = $this->extractFolderPathFromUrl($attachment->UrlPath);

        if (!$folderPath) {
            return [
                'id' => $attachment->id,
                'filename' => $attachment->AttchName,
                'status' => 'failed',
                'error' => 'Failed to extract folder path from URL',
                'original_url' => $attachment->UrlPath
            ];
        }

        Log::info("Extracted folder path: {$folderPath}");

        // Step 3: Upload to destination SharePoint using Power Automate
        $uploadResult = $this->uploadToDestinationSharePointViaPowerAutomate($attachment, $fileContent, $folderPath);

        if ($uploadResult) {
            Log::info("Successfully uploaded: {$attachment->AttchName} to folder: {$folderPath}");

            return [
                'id' => $attachment->id,
                'filename' => $attachment->AttchName,
                'status' => 'success',
                'original_url' => $attachment->UrlPath,
                'new_url' => $uploadResult,
                'folder_path' => $folderPath,
                'file_size' => strlen($fileContent)
            ];
        } else {
            return [
                'id' => $attachment->id,
                'filename' => $attachment->AttchName,
                'status' => 'failed',
                'error' => 'Failed to upload to destination SharePoint via Power Automate',
                'original_url' => $attachment->UrlPath,
                'folder_path' => $folderPath
            ];
        }

    } catch (Exception $e) {
        Log::error("Error processing attachment {$attachment->id}: " . $e->getMessage(), [
            'attachment_id' => $attachment->id,
            'filename' => $attachment->AttchName,
            'trace' => $e->getTraceAsString()
        ]);

        return [
            'id' => $attachment->id,
            'filename' => $attachment->AttchName,
            'status' => 'failed',
            'error' => $e->getMessage(),
            'original_url' => $attachment->UrlPath
        ];
    }
}

private function uploadToDestinationSharePointViaPowerAutomate(Attachment $attachment, $fileContent, $folderPath)
{
    try {
          $url = setting('power_automate_upload_file_sharepoint');
    //     $url = setting('power_automate_upload_file_sharepoint');

        $apiKey = setting('api_key_upload_file_sharepoint');

        $response = Http::attach(
            'fileContent',
            $fileContent,
            $attachment->AttchName
        )->post(
            $url,
            [
                'apiKey' => $apiKey,
                'fileName' => $attachment->AttchName,
                'folderPath' => $folderPath
            ]
        );

        if ($response->successful()) {
            $responseData = $response->json();

            // Get the new URL and file size from Power Automate response
            $newUrl = $responseData['SpUrl'] ?? null;
            $fileSize = $responseData['FileSize'] ?? null;

            if ($newUrl) {
                // Prepare update data
                $updateData = [
                    'UrlPath' => $newUrl
                ];

                // Add file size if available
                if ($fileSize) {
                    $updateData['SizeKB'] = $fileSize;
                }

                // Update the attachment's UrlPath and SizeKB with the new values
                $attachment->update($updateData);

                Log::info("Updated attachment data", [
                    'attachment_id' => $attachment->id,
                    'old_url' => $attachment->getOriginal('UrlPath'),
                    'new_url' => $newUrl,
                    'file_size' => $fileSize
                ]);

                return $newUrl;
            } else {
                Log::warning("No SpUrl returned from Power Automate", [
                    'response' => $responseData,
                    'attachment_id' => $attachment->id
                ]);

                return null;
            }
        } else {
            Log::error("Power Automate upload failed", [
                'status' => $response->status(),
                'response' => $response->body(),
                'attachment_id' => $attachment->id
            ]);
            return null;
        }

    } catch (Exception $e) {
        Log::error("Error uploading to Power Automate: " . $e->getMessage(), [
            'attachment_id' => $attachment->id,
            'folder_path' => $folderPath
        ]);
        return null;
    }
}


private function extractFolderPathFromUrl($urlPath)
{
    try {
        // Parse the URL
        $parsedUrl = parse_url($urlPath);

        if (!isset($parsedUrl['path'])) {
            return null;
        }

        $path = $parsedUrl['path'];

        // Find the position after "AppDigDat/"
        $appDigDatPosition = strpos($path, 'AppDigDat/');

        if ($appDigDatPosition === false) {
            Log::warning("Could not find AppDigDat in path: {$path}");
            return null;
        }
        $startPosition = $appDigDatPosition + strlen('AppDigDat/');

        // Extract everything after AppDigDat/
        $remainingPath = substr($path, $startPosition);

        // Remove the filename (everything after the last '/')
        $lastSlashPosition = strrpos($remainingPath, '/');

        if ($lastSlashPosition === false) {
            // No slash found, this might be just a filename
            return null;
        }

        $folderPath = substr($remainingPath, 0, $lastSlashPosition);

        // URL decode the folder path
        $folderPath = urldecode($folderPath);

        return $folderPath;

    } catch (Exception $e) {
        Log::error("Error extracting folder path from URL: " . $e->getMessage(), [
            'url' => $urlPath
        ]);
        return null;
    }
}
    /**
     * Download file from source SharePoint
     */
    private function downloadFromSourceSharePoint(Attachment $attachment)
    {
        try {
            // Validate file extension
            $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));

            if (!array_key_exists($fileExtension, $this->mimeTypes)) {
                throw new Exception('Unsupported file type: ' . $fileExtension);
            }

            // Extract folder path from UrlPath
            // Example: https://xxxx.sharepoint.com/sites/ABCITApp/AppDigDat/ApprovalDoc/BAPPBAST/25/3200000000CMI/MCBAPP-1CMIPTL0525/Document_BAPP_10000222%20(1).pdf
            $pattern = '~/AppDigDat/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $folderPath = $matches[1] ?? null;

            if (!$folderPath) {
                throw new Exception('Could not extract folder path from UrlPath: ' . $attachment->UrlPath);
            }

            $filePath = $folderPath . '/' . $attachment->AttchName;
            Log::info("Attempting to download file from path: {$filePath}");

            // Get file metadata to get download URL
            $graphUrl = "https://graph.microsoft.com/v1.0/sites/{$this->sourceSiteId}/lists/{$this->sourceFolderName}/drive/root:/{$filePath}";

            $response = $this->client->get($graphUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->sourceAccessToken,
                    'Accept' => 'application/json'
                ]
            ]);

            if ($response->getStatusCode() !== 200) {
                throw new Exception('Failed to get file metadata from source SharePoint');
            }

            $data = json_decode($response->getBody(), true);

            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                throw new Exception('Download URL not found in response');
            }

            $downloadUrl = $data['@microsoft.graph.downloadUrl'];
            $fileSize = $data['size'] ?? 0;

            Log::info("File metadata retrieved", [
                'filename' => $attachment->AttchName,
                'size' => $fileSize,
                'download_url_available' => !empty($downloadUrl)
            ]);

            // Download the actual file content
            $fileResponse = $this->client->get($downloadUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->sourceAccessToken,
                ],
                'stream' => true
            ]);

            if ($fileResponse->getStatusCode() !== 200) {
                throw new Exception('Failed to download file content from SharePoint');
            }

            $fileContent = $fileResponse->getBody()->getContents();

            if (empty($fileContent)) {
                throw new Exception('Downloaded file is empty');
            }

            return $fileContent;

        } catch (RequestException $e) {
            $errorMessage = 'HTTP Error: ' . $e->getMessage();
            if ($e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                $errorMessage .= ' Response: ' . $errorBody;
            }

            Log::error("Download error for attachment {$attachment->id}: {$errorMessage}");
            throw new Exception($errorMessage);

        } catch (Exception $e) {
            Log::error("Download error for attachment {$attachment->id}: " . $e->getMessage());
            throw $e;
        }
    }



    /**
     * Update attachment URLs in database after successful migration
     * Route: POST /api/update-attachment-urls
     */
    public function updateAttachmentUrls(Request $request)
    {
        try {
            $migrationResults = $request->input('results', []);
            $updatedCount = 0;

            foreach ($migrationResults as $result) {
                if (isset($result['status']) && $result['status'] === 'success' &&
                    isset($result['id']) && isset($result['new_url'])) {

                    $updated = Attachment::where('id', $result['id'])
                        ->update([
                            'UrlPath' => $result['new_url'],
                            'updated_at' => now()
                        ]);

                    if ($updated) {
                        $updatedCount++;
                        Log::info("Updated attachment URL", [
                            'id' => $result['id'],
                            'old_url' => $result['original_url'] ?? 'N/A',
                            'new_url' => $result['new_url']
                        ]);
                    }
                }
            }

            return response()->json([
                'message' => 'URLs updated successfully',
                'updated_count' => $updatedCount,
                'total_results' => count($migrationResults)
            ]);

        } catch (Exception $e) {
            Log::error('URL update error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to update URLs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify migration success by checking files in destination
     * Route: GET /api/verify-migration
     */
    public function verifyMigration(Request $request)
    {
        try {
            $limit = $request->get('limit', 100);
            $attachments = Attachment::limit($limit)->get();
            $verificationResults = [];
            $successCount = 0;
            $failedCount = 0;

            foreach ($attachments as $attachment) {
                $exists = $this->checkFileExistsInDestination($attachment);
                $result = [
                    'id' => $attachment->id,
                    'filename' => $attachment->AttchName,
                    'original_url' => $attachment->UrlPath,
                    'exists_in_destination' => $exists
                ];

                $verificationResults[] = $result;

                if ($exists) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
            }

            return response()->json([
                'message' => 'Verification completed',
                'total_checked' => count($verificationResults),
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'results' => $verificationResults
            ]);

        } catch (Exception $e) {
            Log::error('Verification error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Verification failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if file exists in destination SharePoint
     */
    private function checkFileExistsInDestination(Attachment $attachment)
    {
        try {
            $pattern = '~/AppDigDat/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $folderPath = $matches[1] ?? 'migrated-files';

            $filePath = $folderPath . '/' . $attachment->AttchName;

            $checkUrl = "https://graph.microsoft.com/v1.0/sites/{$this->destSiteId}/lists/{$this->destFolderName}/drive/root:/{$filePath}";

            $response = $this->client->get($checkUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->destAccessToken
                ]
            ]);

            return $response->getStatusCode() === 200;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get source SharePoint access token
     */
    private function getSourceAccessToken()
    {
        // App graph sudah tidak dipakai lagi — kembalikan null agar caller
        // menangani kegagalan auth dengan baik.
        return Office365::for(Office365::PURPOSE_GRAPH)?->access_token;
    }

    /**
     * Get destination SharePoint access token
     */
    private function getDestinationAccessToken()
    {
         return Office365::for(Office365::PURPOSE_LOGIN)?->access_token;
    }

    /**
     * Request access token from Azure AD
     */
    private function requestAccessToken($type = 'source')
    {
        try {
            $configKey = $type === 'source' ? 'SOURCE' : 'DEST';

            $tenantId = env($configKey . '_TENANT_ID');
            $clientId = env($configKey . '_CLIENT_ID');
            $clientSecret = env($configKey . '_CLIENT_SECRET');

            if (!$tenantId || !$clientId || !$clientSecret) {
                throw new Exception("Missing {$type} SharePoint configuration");
            }

            $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";

            $response = $this->client->post($tokenUrl, [
                'form_params' => [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials'
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            if (!isset($data['access_token'])) {
                throw new Exception("Failed to get {$type} access token");
            }

            // Cache token for reuse
            $expiresIn = $data['expires_in'] ?? 3600;
            Cache::put($type . '_sharepoint_token', $data['access_token'], $expiresIn - 300); // Cache 5 minutes before expiry

            return $data['access_token'];

        } catch (Exception $e) {
            Log::error("Error getting {$type} access token: " . $e->getMessage());
            throw new Exception("Failed to authenticate with {$type} SharePoint");
        }
    }

    /**
     * Download specific file (original method from your code)
     * Route: GET /api/download-file/{id}
     */
    public function downloadFile($id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));

            if (!array_key_exists($fileExtension, $this->mimeTypes)) {
                return response()->json(['error' => 'Unsupported file type'], 400);
            }

            $pattern = '~/AppDigDat/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $desiredPath = $matches[1] ?? null;
            $folderPath = $desiredPath;

            $filePath = $folderPath . '/' . $attachment->AttchName;

            // Get file metadata first
            $graphUrl = "https://graph.microsoft.com/v1.0/sites/{$this->sourceSiteId}/lists/{$this->sourceFolderName}/drive/root:/{$filePath}";

            $response = $this->client->get($graphUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->sourceAccessToken,
                    'Accept' => 'application/json'
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                return response()->json(['error' => 'Failed to generate file URL'], 500);
            }

            $downloadUrl = $data['@microsoft.graph.downloadUrl'];

            // Download the actual file content
            $fileResponse = $this->client->get($downloadUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->sourceAccessToken,
                ],
                'stream' => true
            ]);

            if ($fileResponse->getStatusCode() !== 200) {
                return response()->json(['error' => 'Failed to download file from SharePoint'], 500);
            }

            // Get file content
            $fileContent = $fileResponse->getBody()->getContents();
            $fileName = $attachment->AttchName;
            $contentType = $this->mimeTypes[$fileExtension];

            // Return file as download response
            return response($fileContent)
                ->header('Content-Type', $contentType)
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->header('Content-Length', strlen($fileContent))
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0')
                ->header('X-Content-Type-Options', 'nosniff');

        } catch (Exception $e) {
            Log::error('SharePoint download error: ' . $e->getMessage(), [
                'attachment_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Download failed: ' . $e->getMessage()], 500);
        }
    }
}

