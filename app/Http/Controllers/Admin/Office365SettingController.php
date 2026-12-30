<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Office365;
use App\Services\Office365TokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Office365SettingController extends Controller
{
    /**
     * Tampilkan halaman pengaturan & integrasi Office 365
     */
    public function index()
    {
        $tokens = Office365::orderBy('id', 'asc')->get()->map(function ($item) {
            $expiresAt = $item->expires_at ? Carbon::parse($item->expires_at) : null;
            $isExpired = $expiresAt ? now()->gte($expiresAt) : true;

            return [
                'id'                => $item->id,
                'purpose'           => $item->purpose,
                'client_id'         => $item->client_id,
                'redirect_uri'      => $item->redirect_uri,
                'scope'             => $item->scope,
                'expires_at'        => $expiresAt ? $expiresAt->toDateTimeString() : null,
                'is_expired'        => $isExpired,
                'time_remaining'    => $expiresAt ? ($isExpired ? 'Sudah kedaluwarsa' : $expiresAt->diffForHumans()) : 'Belum pernah login',
                'has_access_token'  => ! empty($item->access_token),
                'has_refresh_token' => ! empty($item->refresh_token),
                'updated_at'        => $item->updated_at ? $item->updated_at->diffForHumans() : '-',
            ];
        });

        return Inertia::render('Admin/Office365/Index', [
            'page_settings' => [
                'title'    => 'Pengaturan Integrasi Office 365',
                'subtitle' => 'Kelola kredensial token Microsoft Azure untuk amc.apps (SharePoint & Email notifikasi) serta Login SSO internal',
            ],
            'tokens'   => $tokens,
            'loginUrl' => url('/getcode'),
        ]);
    }

    /**
     * Endpoint API untuk memicu refresh token manual secara on-demand
     */
    public function refreshToken(Request $request, Office365TokenService $tokenService)
    {
        $id = $request->input('id');
        $office = $id ? Office365::find($id) : Office365::for(Office365::PURPOSE_GRAPH);

        if (! $office) {
            return ResponseFormatter::error(null, 'Record konfigurasi Office 365 tidak ditemukan.', 404);
        }

        if (empty($office->refresh_token)) {
            return ResponseFormatter::error(null, 'Refresh token belum ada di database. Silakan klik tombol Login/Connect terlebih dahulu.', 422);
        }

        $success = $tokenService->refresh($office);

        if ($success) {
            $fresh = $office->fresh();
            $expiresAt = $fresh->expires_at ? Carbon::parse($fresh->expires_at) : null;

            return ResponseFormatter::success([
                'id'             => $fresh->id,
                'purpose'        => $fresh->purpose,
                'expires_at'     => $expiresAt ? $expiresAt->toDateTimeString() : null,
                'time_remaining' => $expiresAt ? $expiresAt->diffForHumans() : null,
            ], 'Token Office 365 berhasil diperbarui.');
        }

        return ResponseFormatter::error(null, 'Gagal me-refresh token. Silakan periksa log aplikasi atau lakukan login ulang via tombol Connect.', 500);
    }
}
