<?php

namespace App\Http\Controllers\Admin;

use Exception;
use GuzzleHttp\Client;
use App\Models\Office365;
use App\Models\Attachment;
use App\Models\BeritaAcara;
use Illuminate\Http\Request;
use App\Models\MasterLookupValue;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class SharepointController extends Controller
{
    /**
     * Otorisasi akses file attachment:
     * - lolos jika request membawa JWT valid (staff/vendor yang login), ATAU
     * - lolos jika query param ?key= cocok dengan key_protect project
     *   (mekanisme link bertanda tangan untuk reviewer eksternal).
     */
    private function authorizeAttachmentAccess(Request $request, int $attachmentId): void
    {
        // 1) JWT via Authorization header (api guard) - handle both Tymon and sanctum
        try {
            if (\Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate()) {
                return;
            }
        } catch (\Exception $e) {
            // no valid JWT in header, continue
        }
        if (auth('api')->user() || auth('vendor')->user() || auth()->user()) {
            return;
        }

        // 2) Fallback to signed link key (for checker via email link)
        $attachment = Attachment::with('beritaAcara.project')->find($attachmentId);
        // If attachment not found, let findOrFail in caller handle 404 - don't block here
        if (!$attachment) {
            return;
        }
        $expectedKey = $attachment?->beritaAcara?->project?->key_protect;
        $givenKey = (string) ($request->query('key') ?? $request->input('key') ?? '');

        // Allow if key matches (hash_equals for timing safety)
        if ($expectedKey !== null && $givenKey !== '' && hash_equals((string) $expectedKey, $givenKey)) {
            return;
        }

        abort(403, 'Unauthorized access to this document.');
    }

    protected $accessToken;

    private $mimeTypes = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf'  => 'application/pdf',
    ];

    public function __construct()
    {
        // Token GRAPH punya scope Sites.Read.All/Files.Read untuk SharePoint.
        // Token LOGIN minimal (User.Read) pasti 403 — hanya dipakai fallback.
        // Retrieve the access token from the database (auto-refresh if expired)
        $office365 = Office365::for(Office365::PURPOSE_GRAPH)
            ?? Office365::for(Office365::PURPOSE_LOGIN);

        if ($office365 && !empty($office365->refresh_token)) {
            $expiresAt = $office365->expires_at ? \Carbon\Carbon::parse($office365->expires_at) : null;
            if ($expiresAt && \Carbon\Carbon::now()->greaterThanOrEqualTo($expiresAt->subMinutes(5))) {
                try {
                    $provider = new \League\OAuth2\Client\Provider\GenericProvider([
                        'clientId'                => $office365->client_id,
                        'clientSecret'            => $office365->client_secret,
                        'redirectUri'             => $office365->redirect_uri,
                        'urlAuthorize'            => 'https://login.microsoftonline.com/' . $office365->tenant_id . '/oauth2/v2.0/authorize',
                        'urlAccessToken'          => 'https://login.microsoftonline.com/' . $office365->tenant_id . '/oauth2/v2.0/token',
                        'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me',
                        'scopes'                  => $office365->scope . ' offline_access',
                    ]);
                    $newToken = $provider->getAccessToken('refresh_token', ['refresh_token' => $office365->refresh_token]);
                    $newExpires = \Carbon\Carbon::createFromTimestamp($newToken->getExpires())->toDateTimeString();
                    $office365->update([
                        'access_token'  => $newToken->getToken(),
                        'refresh_token' => $newToken->getRefreshToken() ?: $office365->refresh_token,
                        'expires_at'    => $newExpires,
                    ]);
                    // Re-read the updated token from the model after update()
                    $office365->refresh();
                } catch (\Exception $e) {
                    Log::error('SharepointController constructor: Auto refresh token error - ' . $e->getMessage());
                    // Mark token as invalid so methods can detect it
                    $office365 = null;
                }
            }
        }

        $this->accessToken = $office365 ? $office365->access_token : '';
    }

    // public function viewFile(Request $request, $id)
    // {
    //     // Retrieve the attachment from the database
    //     $attachment = Attachment::find($id);

    //     // Validate file extension
    //     $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));
    //     if (!array_key_exists($fileExtension, $this->mimeTypes)) {
    //         return response()->json([
    //             'error' => 'Unsupported file type'
    //         ], 400);
    //     }

    //     //retrieve the berita acara
    //     $beritaAcara = BeritaAcara::find($attachment->berita_acara_id);

    //     $pattern = '~/AppDigDat/(.*?)/[^/]+$~';

    //     // Match the pattern
    //     preg_match($pattern, $attachment->UrlPath, $matches);

    //     // Extract the desired path
    //     $desiredPath = $matches[1] ?? null;

    //     // dd($desiredPath);

    //     $folderPath = $desiredPath;


    //     if (!$attachment) {
    //         return response()->json(['error' => 'Attachment not found'], 404);
    //     }

    //     $siteId = 'demo.sharepoint.com,50ecc7c2-c9c4-4c14-8a30-4f3885d4688a,e7137055-7679-43ea-8860-fb482e03df16';
    //     $folderName = 'a9d2101f-9e2c-4aa8-8405-3c5d53091b4c'; //ApprovalDoc
    //     // Construct the SharePoint file URL
    //     $filePath = $folderPath . '/' . $attachment->AttchName;
    //     // dd($filePath);
    //     $url = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$filePath}:/content";
    //     // Fetch the file content using the access token
    //     $client = new Client();
    //     try {
    //         $response = $client->get($url, [
    //             'headers' => [
    //                 'Authorization' => 'Bearer ' . $this->accessToken,
    //             ],
    //             'stream' => true, // Stream the response
    //         ]);

    //         // Get the file content and headers
    //         // $content = $response->getBody();
    //         // $contentType = $response->getHeaderLine('Content-Type');

    //         $contentType = $this->mimeTypes[$fileExtension];
    //         $content = $response->getBody();

    //         $headers = [
    //             'Content-Type' => $contentType,
    //             'Content-Disposition' => 'inline; filename="' . $attachment->AttchName . '"',
    //             'Cache-Control' => 'no-cache, no-store, must-revalidate',
    //             'Pragma' => 'no-cache',
    //             'Expires' => '0'
    //         ];
    //         return response($content, 200)->withHeaders($headers);
    //         // Return the file as a response
    //         // return response($content, 200)
    //         //     ->header('Content-Type', $contentType)
    //         //     ->header('Content-Disposition', 'inline; filename="' . $attachment->AttchName . '"');
    //     } catch (\Exception $e) {
    //         \Log::error('Error fetching SharePoint file: ' . $e->getMessage());
    //         return response()->json(['error' => 'Failed to fetch file'], 500);
    //     }
    // }

    public function viewFile(Request $request, $id)
    {
        $this->authorizeAttachmentAccess($request, $id);

        try {
            // Retrieve the attachment from the database
            $attachment = Attachment::findOrFail($id);
            $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));


            if (!array_key_exists($fileExtension, $this->mimeTypes)) {
                return response()->json(['error' => 'Unsupported file type'], 400);
            }

             $pattern = '~/AppDigDat[A-Za-z]*/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $desiredPath = $matches[1] ?? null;
            $folderPath = $desiredPath;

            // Keep original parsed path for fallback
            $originalFolderPath = $folderPath;
            $originalUrlPath = $attachment->UrlPath;

            // Fix corrupted URLs (TimeSheet / mock) - rebuild folderPath from DB if needed
            $rebuiltFolderPath = null;
            if (empty($folderPath) || str_contains($attachment->UrlPath, 'TimeSheet') || str_contains($folderPath ?? '', 'TimeSheet') || str_contains($attachment->UrlPath, 'mock-sharepoint')) {
                $beritaTmp = $attachment->beritaAcara()->with('project')->first();
                if ($beritaTmp && $beritaTmp->project && $beritaTmp->DocNum) {
                    $year = $attachment->created_at ? date('y', strtotime($attachment->created_at)) : date('y');
                    $rebuiltFolderPath = 'ApprovalDoc/BAPPBAST/' . $year . '/' . $beritaTmp->project->VendorId . $beritaTmp->project->Abbreviation . '/' . str_replace('/', '', $beritaTmp->DocNum);
                    // Also try previous year (some files uploaded year mismatch)
                    $prevYear = str_pad(((int)$year - 1) % 100, 2, '0', STR_PAD_LEFT);
                    $rebuiltFolderPathPrevYear = 'ApprovalDoc/BAPPBAST/' . $prevYear . '/' . $beritaTmp->project->VendorId . $beritaTmp->project->Abbreviation . '/' . str_replace('/', '', $beritaTmp->DocNum);
                    $folderPath = $rebuiltFolderPath; // primary
                }
            }

            if (!$attachment) {
                return response()->json(['error' => 'Attachment not found'], 404);
            }

            //retrieve data from master lookup values
            $siteId = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 62)->first()->Value;

            //site ID demo.sharepoint.com,c04aff1c-5c6c-4ea1-8d4f-00e9dd4d551d,1ad22111-bee7-4719-bfbd-48f872b6e933

            // folder id 0aa52a90-cda5-4600-ae3e-8202d02a60e7

            $folderName = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 63)->first()->Value; //ApprovalDoc

            if (empty($this->accessToken)) {
                return response()->json(['error' => 'SharePoint access token is unavailable. Please re-authenticate.'], 503);
            }

            // Build candidate folderPaths to try (rebuilt + original + prev year)
            $candidateFolders = array_filter(array_unique([
                $folderPath,
                $rebuiltFolderPath ?? null,
                $rebuiltFolderPathPrevYear ?? null,
                $originalFolderPath,
            ]));
            // Also add AppDigDat prefix variants for original TimeSheet path
            $candidateFilePaths = [];
            foreach ($candidateFolders as $cf) {
                if (!$cf) continue;
                $candidateFilePaths[] = $cf . '/' . $attachment->AttchName;
            }
            // If original URL was TimeSheet, also try direct AppDigDat/TimeSheet path extraction
            if (str_contains($originalUrlPath, 'TimeSheet') && $originalFolderPath) {
                $candidateFilePaths[] = $originalFolderPath . '/' . $attachment->AttchName;
            }

            $urlsToTry = [];
            foreach ($candidateFilePaths as $filePath) {
                $relativePath = str_starts_with($filePath, 'ApprovalDoc/') ? substr($filePath, strlen('ApprovalDoc/')) : $filePath;
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$relativePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$filePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root:/AppDigDat/{$filePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root:/{$filePath}";
            }
            $urlsToTry = array_values(array_unique($urlsToTry));
            // For logging, keep filePath as first candidate
            $filePath = $candidateFilePaths[0] ?? ($folderPath ? ($folderPath . '/' . $attachment->AttchName) : $attachment->AttchName);

            $client = new Client();
            $data = null;
            $lastException = null;

            foreach ($urlsToTry as $url) {
                try {
                    $response = $client->get($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $this->accessToken,
                            'Accept' => 'application/json'
                        ]
                    ]);

                    if ($response->getStatusCode() === 200) {
                        $data = json_decode($response->getBody(), true);
                        if (isset($data['@microsoft.graph.downloadUrl'])) {
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    $lastException = $e;
                    \Log::warning('SharePoint view try failed', ['url' => $url, 'error' => $e->getMessage(), 'attachment_id' => $id]);
                    continue;
                }
            }

            // Fallback: search by filename in ApprovalDoc library and site drive (handles truncated UrlPath like "TimeSheet/2025")
            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                $searchQueries = [
                    "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root/search(q='" . rawurlencode($attachment->AttchName) . "')",
                    "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root/search(q='" . rawurlencode($attachment->AttchName) . "')",
                ];
                foreach ($searchQueries as $searchUrl) {
                    try {
                        $searchResp = $client->get($searchUrl, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $this->accessToken,
                                'Accept' => 'application/json'
                            ]
                        ]);
                        if ($searchResp->getStatusCode() === 200) {
                            $searchData = json_decode($searchResp->getBody(), true);
                            if (!empty($searchData['value'])) {
                                foreach ($searchData['value'] as $item) {
                                    if (($item['name'] ?? '') === $attachment->AttchName && isset($item['@microsoft.graph.downloadUrl'])) {
                                        $data = ['@microsoft.graph.downloadUrl' => $item['@microsoft.graph.downloadUrl'], 'size' => $item['size'] ?? 0];
                                        \Log::info('SharePoint view found via search', ['attachment_id' => $id, 'searchUrl' => $searchUrl, 'found' => $item['name']]);
                                        break 2;
                                    }
                                }
                                // Fallback: take first result if exact name not matched but contains
                                $first = $searchData['value'][0] ?? null;
                                if ($first && isset($first['@microsoft.graph.downloadUrl'])) {
                                    $data = ['@microsoft.graph.downloadUrl' => $first['@microsoft.graph.downloadUrl'], 'size' => $first['size'] ?? 0];
                                    \Log::info('SharePoint view found via search (first)', ['attachment_id' => $id, 'searchUrl' => $searchUrl, 'found' => $first['name'] ?? 'unknown']);
                                    break;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('SharePoint search failed', ['url' => $searchUrl, 'error' => $e->getMessage()]);
                        continue;
                    }
                }
            }

            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                \Log::error('SharePoint view all candidates failed', [
                    'attachment_id' => $id,
                    'attchName' => $attachment->AttchName,
                    'urlPath' => $attachment->UrlPath,
                    'candidateFilePaths' => $candidateFilePaths ?? [],
                    'triedUrls' => $urlsToTry,
                    'lastError' => $lastException ? $lastException->getMessage() : null,
                ]);
                // Keep original UrlPath truncated case visible
                $hint = str_contains($originalUrlPath ?? '', 'TimeSheet') && strlen($originalUrlPath ?? '') < 100
                    ? ' UrlPath di DB terpotong ("' . $originalUrlPath . '"), kemungkinan upload gagal. Coba re-upload file atau jalankan php artisan sharepoint:fix-urls.'
                    : '';
                $err = ($lastException ? $lastException->getMessage() : 'Failed to generate file URL') . $hint;
                return response()->json(['error' => $err, 'debug' => ['tried' => $urlsToTry, 'originalUrlPath' => $originalUrlPath ?? $attachment->UrlPath]], 500);
            }

            $downloadUrl = $data['@microsoft.graph.downloadUrl'];

            return response()->json([
                'file_url' => $downloadUrl,
                'file_type' => $fileExtension
            ]);
        } catch (\Exception $e) {
            \Log::error('SharePoint file error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch file'], 500);
        }
    }

    public function viewFileParaf(Request $request, $id)
    {
        $this->authorizeAttachmentAccess($request, $id);
        try {
            // Retrieve the attachment from the database
            $attachment = Attachment::findOrFail($id);
            $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));


            if (!array_key_exists($fileExtension, $this->mimeTypes)) {
                return response()->json(['error' => 'Unsupported file type'], 400);
            }

             $pattern = '~/AppDigDat[A-Za-z]*/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $desiredPath = $matches[1] ?? null;
            $folderPath = $desiredPath;

            if (!$attachment) {
                return response()->json(['error' => 'Attachment not found'], 404);
            }

            //retrieve data from master lookup values
            $siteId = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 62)->first()->Value;

            //site ID demo.sharepoint.com,c04aff1c-5c6c-4ea1-8d4f-00e9dd4d551d,1ad22111-bee7-4719-bfbd-48f872b6e933

            // folder id 0aa52a90-cda5-4600-ae3e-8202d02a60e7

            $folderName = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 63)->first()->Value; //ApprovalDoc

            // Construct the SharePoint file URL
            $filePath = $folderPath . '/' . $attachment->AttchName;
            // dd($filePath);
            $url = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$filePath}";

            // dd($url);
            // Fetch the file content using the access token
            $client = new Client();
            $response = $client->get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Accept' => 'application/json'
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                return response()->json(['error' => 'Failed to generate file URL'], 500);
            }

            $downloadUrl = $data['@microsoft.graph.downloadUrl'];

            return response()->json([
                'file_url' => $downloadUrl,
                'file_type' => $fileExtension
            ]);
        } catch (\Exception $e) {
            \Log::error('SharePoint file error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch file'], 500);
        }
    }

     /**
     * Download file from SharePoint
     */
    public function downloadFile(Request $request, $id)
    {
        $this->authorizeAttachmentAccess($request, $id);
        try {
            $attachment = Attachment::findOrFail($id);
            $fileExtension = strtolower(pathinfo($attachment->AttchName, PATHINFO_EXTENSION));

            if (!array_key_exists($fileExtension, $this->mimeTypes)) {
                return response()->json(['error' => 'Unsupported file type'], 400);
            }

            $pattern = '~/AppDigDat[A-Za-z]*/(.*?)/[^/]+$~';
            preg_match($pattern, $attachment->UrlPath, $matches);
            $desiredPath = $matches[1] ?? null;
            $folderPath = $desiredPath;

            // Keep original parsed path for fallback
            $originalFolderPath = $folderPath;
            $originalUrlPath = $attachment->UrlPath;

            // Fix corrupted URLs (TimeSheet / mock) - rebuild folderPath from DB if needed
            $rebuiltFolderPath = null;
            $rebuiltFolderPathPrevYear = null;
            if (empty($folderPath) || str_contains($attachment->UrlPath, 'TimeSheet') || str_contains($folderPath ?? '', 'TimeSheet') || str_contains($attachment->UrlPath, 'mock-sharepoint')) {
                $beritaTmp = $attachment->beritaAcara()->with('project')->first();
                if ($beritaTmp && $beritaTmp->project && $beritaTmp->DocNum) {
                    $year = $attachment->created_at ? date('y', strtotime($attachment->created_at)) : date('y');
                    $rebuiltFolderPath = 'ApprovalDoc/BAPPBAST/' . $year . '/' . $beritaTmp->project->VendorId . $beritaTmp->project->Abbreviation . '/' . str_replace('/', '', $beritaTmp->DocNum);
                    $prevYear = str_pad(((int)$year - 1) % 100, 2, '0', STR_PAD_LEFT);
                    $rebuiltFolderPathPrevYear = 'ApprovalDoc/BAPPBAST/' . $prevYear . '/' . $beritaTmp->project->VendorId . $beritaTmp->project->Abbreviation . '/' . str_replace('/', '', $beritaTmp->DocNum);
                    $folderPath = $rebuiltFolderPath;
                }
            }

            // SharePoint API details (dynamically resolved)
            $siteId = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 62)->first()->Value;
            $folderName = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 63)->first()->Value; //ApprovalDoc

            // Build candidate folderPaths to try (rebuilt + original + prev year)
            $candidateFolders = array_filter(array_unique([
                $folderPath,
                $rebuiltFolderPath ?? null,
                $rebuiltFolderPathPrevYear ?? null,
                $originalFolderPath,
            ]));
            $candidateFilePaths = [];
            foreach ($candidateFolders as $cf) {
                if (!$cf) continue;
                $candidateFilePaths[] = $cf . '/' . $attachment->AttchName;
            }
            if (str_contains($originalUrlPath, 'TimeSheet') && $originalFolderPath) {
                $candidateFilePaths[] = $originalFolderPath . '/' . $attachment->AttchName;
            }

            $urlsToTry = [];
            foreach ($candidateFilePaths as $filePath) {
                $relativePath = str_starts_with($filePath, 'ApprovalDoc/') ? substr($filePath, strlen('ApprovalDoc/')) : $filePath;
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$relativePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$filePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root:/AppDigDat/{$filePath}";
                $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root:/{$filePath}";
            }
            $urlsToTry = array_values(array_unique($urlsToTry));

            $client = new Client();
            $data = null;
            $lastException = null;
            $graphUrl = null;
            foreach ($urlsToTry as $url) {
                try {
                    $tmpResp = $client->get($url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $this->accessToken,
                            'Accept' => 'application/json'
                        ]
                    ]);
                    if ($tmpResp->getStatusCode() === 200) {
                        $data = json_decode($tmpResp->getBody(), true);
                        if (isset($data['@microsoft.graph.downloadUrl'])) {
                            $graphUrl = $url;
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    $lastException = $e;
                    \Log::warning('SharePoint download try failed', ['url' => $url, 'error' => $e->getMessage(), 'attachment_id' => $id]);
                    continue;
                }
            }
            // Fallback: search by filename in ApprovalDoc library and site drive (handles truncated UrlPath like "TimeSheet/2025")
            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                $searchQueries = [
                    "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root/search(q='" . rawurlencode($attachment->AttchName) . "')",
                    "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root/search(q='" . rawurlencode($attachment->AttchName) . "')",
                ];
                foreach ($searchQueries as $searchUrl) {
                    try {
                        $searchResp = $client->get($searchUrl, [
                            'headers' => [
                                'Authorization' => 'Bearer ' . $this->accessToken,
                                'Accept' => 'application/json'
                            ]
                        ]);
                        if ($searchResp->getStatusCode() === 200) {
                            $searchData = json_decode($searchResp->getBody(), true);
                            if (!empty($searchData['value'])) {
                                foreach ($searchData['value'] as $item) {
                                    if (($item['name'] ?? '') === $attachment->AttchName && isset($item['@microsoft.graph.downloadUrl'])) {
                                        $data = ['@microsoft.graph.downloadUrl' => $item['@microsoft.graph.downloadUrl'], 'size' => $item['size'] ?? 0];
                                        \Log::info('SharePoint download found via search', ['attachment_id' => $id, 'searchUrl' => $searchUrl, 'found' => $item['name']]);
                                        break 2;
                                    }
                                }
                                $first = $searchData['value'][0] ?? null;
                                if ($first && isset($first['@microsoft.graph.downloadUrl'])) {
                                    $data = ['@microsoft.graph.downloadUrl' => $first['@microsoft.graph.downloadUrl'], 'size' => $first['size'] ?? 0];
                                    \Log::info('SharePoint download found via search (first)', ['attachment_id' => $id, 'searchUrl' => $searchUrl, 'found' => $first['name'] ?? 'unknown']);
                                    break;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('SharePoint download search failed', ['url' => $searchUrl, 'error' => $e->getMessage()]);
                        continue;
                    }
                }
            }

            if (!isset($data['@microsoft.graph.downloadUrl'])) {
                \Log::error('SharePoint download all candidates failed', [
                    'attachment_id' => $id,
                    'attchName' => $attachment->AttchName,
                    'urlPath' => $attachment->UrlPath,
                    'candidateFilePaths' => $candidateFilePaths,
                    'triedUrls' => $urlsToTry,
                    'lastError' => $lastException ? $lastException->getMessage() : null,
                ]);
                $err = $lastException ? $lastException->getMessage() : 'Failed to generate file URL';
                // Hint for truncated UrlPath
                if (str_contains($originalUrlPath ?? '', 'TimeSheet') && strlen($originalUrlPath ?? '') < 100) {
                    $err .= ' UrlPath di DB terpotong ("' . $originalUrlPath . '"), kemungkinan upload gagal. Coba re-upload file atau jalankan php artisan sharepoint:fix-urls.';
                }
                return response()->json(['error' => $err, 'debug' => ['tried' => $urlsToTry, 'originalUrlPath' => $originalUrlPath]], 500);
            }

            $downloadUrl = $data['@microsoft.graph.downloadUrl'];
            $fileSize = $data['size'] ?? 0;

            // Download the actual file content
            $fileResponse = $client->get($downloadUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                ],
                'stream' => true // For large files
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
