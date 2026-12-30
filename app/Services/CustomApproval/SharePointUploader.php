<?php

namespace App\Services\CustomApproval;

use App\Models\Office365;
use App\Services\Office365TokenService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Upload file ke SharePoint.
 *
 * Mode 'graph' memakai Microsoft Graph API langsung (tidak lewat Power Automate).
 * Mode 'relay' memakai endpoint power_automate_upload_file_sharepoint yang
 * sudah ada (endpoint itu hanya relay file, bukan flow approval).
 */
class SharePointUploader
{
    public function __construct(private ?Office365TokenService $tokenService = null) {}

    /**
     * @return array{ok: bool, message: string|null, size_kb: float|null, url: string|null}
     */
    public function upload(string $absolutePath, string $filename, string $folderPath): array
    {
        if (! is_readable($absolutePath)) {
            throw new RuntimeException("File tidak bisa dibaca: {$absolutePath}");
        }

        $mode = config('custom_approval.sharepoint_mode', 'graph');

        return $mode === 'relay'
            ? $this->uploadViaRelay($absolutePath, $filename, $folderPath)
            : $this->uploadViaGraph($absolutePath, $filename, $folderPath);
    }

    /**
     * Relay Power Automate (fallback, hanya upload file).
     */
    private function uploadViaRelay(string $absolutePath, string $filename, string $folderPath): array
    {
        $url = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        if (empty($url)) {
            return ['ok' => false, 'message' => 'power_automate_upload_file_sharepoint belum diset.',
                'size_kb' => null, 'url' => null];
        }

        try {
            $response = Http::timeout(120)
                ->attach('fileContent', file_get_contents($absolutePath), $filename)
                ->post($url, [
                    'apiKey' => $apiKey,
                    'fileName' => $filename,
                    'folderPath' => $folderPath,
                ]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Koneksi ke relay gagal: '.$e->getMessage(),
                'size_kb' => null, 'url' => null];
        }

        if (! $response->successful()) {
            return ['ok' => false, 'message' => 'Relay menolak (HTTP '.$response->status().')',
                'size_kb' => null, 'url' => null];
        }

        $url = $response->json('SpUrl') ?: $this->fallbackUrl($folderPath, $filename);

        return [
            'ok' => true,
            'message' => null,
            'size_kb' => $response->json('FileSize') ?? round(filesize($absolutePath) / 1024, 2),
            'url' => $url,
        ];
    }

    /**
     * Microsoft Graph API langsung.
     */
    private function uploadViaGraph(string $absolutePath, string $filename, string $folderPath): array
    {
        $siteId = $this->lookup('Sharepoint', 'Value', 62);
        $listId = $this->lookup('Sharepoint', 'Value', 63);

        if (! $siteId) {
            Log::warning('CustomApproval: SharePoint siteId tidak ditemukan di master_lookup_values (Group=Sharepoint, id=62)');
        }

        $accessToken = $this->accessToken();

        if (! $accessToken) {
            // Tanpa token, jatuh ke relay bila tersedia.
            Log::warning('CustomApproval: token Graph tidak tersedia, fallback ke relay');

            return $this->fallbackToRelay($absolutePath, $filename, $folderPath, 'token Graph tidak tersedia');
        }

        $path = trim($folderPath.'/'.$filename, '/');
        $body = file_get_contents($absolutePath);

        $lastError = null;

        foreach ($this->graphCandidateUrls($siteId, $listId, $path) as $url) {
            try {
                $response = Http::timeout(180)
                    ->withToken($accessToken)
                    ->withBody($body, 'application/pdf')
                    ->put($url);
            } catch (ConnectionException $e) {
                return $this->fallbackToRelay($absolutePath, $filename, $folderPath, 'Koneksi Graph gagal: '.$e->getMessage());
            }

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => null,
                    'size_kb' => $response->json('size') ?? round(filesize($absolutePath) / 1024, 2),
                    'url' => $response->json('webUrl') ?: $this->fallbackUrl($folderPath, $filename),
                ];
            }

            $lastError = 'Graph menolak (HTTP '.$response->status().'): '.$response->body();
        }

        return $this->fallbackToRelay($absolutePath, $filename, $folderPath, (string) $lastError);
    }

    /**
     * Kalau Graph gagal (mis. app hanya punya hak baca / relay lebih terpercaya),
     * coba endpoint power_automate_upload_file_sharepoint.
     */
    private function fallbackToRelay(string $absolutePath, string $filename, string $folderPath, string $graphError): array
    {
        if (! setting('power_automate_upload_file_sharepoint')) {
            return ['ok' => false, 'message' => $graphError, 'size_kb' => null, 'url' => null];
        }

        Log::warning('CustomApproval: upload Graph gagal, fallback ke relay', ['error' => $graphError]);

        $relay = $this->uploadViaRelay($absolutePath, $filename, $folderPath);

        if ($relay['ok']) {
            return $relay;
        }

        return ['ok' => false,
            'message' => $graphError.' | relay: '.($relay['message'] ?? '-'),
            'size_kb' => null, 'url' => null];
    }

    /**
     * Kandidat URL upload, urutan sama dengan SharepointController (legacy):
     *   /sites/{siteId}/lists/{listId}/drive/root:/{path}:/content
     *   /sites/{siteId}/drive/root:/AppDigDat/{path}:/content
     *   /sites/{siteId}/drive/root:/{path}:/content
     *
     * @return array<int, string>
     */
    private function graphCandidateUrls(?string $siteId, ?string $listId, string $path): array
    {
        if (! $siteId) {
            return [];
        }

        $urls = [];

        if ($listId) {
            $urls[] = 'https://graph.microsoft.com/v1.0/sites/'.$siteId.'/lists/'.$listId.'/drive/root:/'.$path.':/content';
        }

        $urls[] = 'https://graph.microsoft.com/v1.0/sites/'.$siteId.'/drive/root:/AppDigDat/'.$path.':/content';
        $urls[] = 'https://graph.microsoft.com/v1.0/sites/'.$siteId.'/drive/root:/'.$path.':/content';

        return $urls;
    }

    private function accessToken(): ?string
    {
        try {
            $office365 = Office365::query()->orderByDesc('id')->first();

            if (! $office365) {
                return null;
            }

            return $this->tokenService?->getToken(Office365::PURPOSE_GRAPH);
        } catch (\Throwable $e) {
            Log::warning('CustomApproval: gagal ambil token Graph', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * master_lookup_values: Group=Sharepoint, id=62 -> siteId, id=63 -> root folder.
     */
    private function lookup(string $group, string $column, int $id): ?string
    {
        $row = DB::table('master_lookup_values')
            ->where('Group', $group)
            ->where('id', $id)
            ->first();

        if (! $row) {
            return null;
        }

        return (string) ($row->{$column} ?: $row->Value ?? '');
    }

    private function fallbackUrl(string $folderPath, string $filename): string
    {
        return 'https://demo.sharepoint.com/sites/DemoITApp/AppDigDat/'
            .$folderPath.'/'.rawurlencode($filename);
    }
}
