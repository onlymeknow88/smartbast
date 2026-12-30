<?php

namespace App\Http\Controllers\Admin\API;

use App\Models\LoginLog;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Response;

class LoginLogController extends Controller
{
    /**
     * Get login logs list. Restrict access to admin role.
     */
    public function index(Request $request)
    {
        // Double check admin role authorization (can also be handled by middleware)
        if ($request->user() && !$request->user()->hasRole('system-admin')) {
            return ResponseFormatter::error('Unauthorized. Only administrator can access login logs.', 403);
        }

        try {
            $query = LoginLog::query()->with('user');

            if ($request->search) {
                $query->where('username', 'like', '%' . $request->search . '%')
                      ->orWhereHas('user', function ($q) use ($request) {
                          $q->where('name', 'like', '%' . $request->search . '%');
                      });
            }

            if ($request->user_type) {
                $query->where('user_type', $request->user_type);
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }

            if ($request->date_start) {
                $query->whereDate('created_at', '>=', $request->date_start);
            }

            if ($request->date_end) {
                $query->whereDate('created_at', '<=', $request->date_end);
            }

            $query->orderBy('created_at', 'desc');

            $data = $query->paginate($request->load ?? 15);

            return ResponseFormatter::success($data, 'Data login logs berhasil ditampilkan.');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage(), 500);
        }
    }

    /**
     * Delete log single or bulk.
     */
    public function destroy(Request $request, $id)
    {
        if ($request->user() && !$request->user()->hasRole('system-admin')) {
            return ResponseFormatter::error('Unauthorized.', 403);
        }

        try {
            if ($id === 'bulk') {
                $ids = $request->ids;
                if ($ids && is_array($ids)) {
                    LoginLog::whereIn('id', $ids)->delete();
                    return ResponseFormatter::success(null, 'Data login logs terpilih berhasil dihapus.');
                }
                return ResponseFormatter::error('No log IDs provided for bulk deletion.', 400);
            }

            $log = LoginLog::findOrFail($id);
            $log->delete();

            return ResponseFormatter::success(null, 'Data login log berhasil dihapus.');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage(), 500);
        }
    }

    /**
     * Export login logs to XLSX (Simple stream implementation avoiding library issues).
     */
    public function export(Request $request)
    {
        if ($request->user() && !$request->user()->hasRole('system-admin')) {
            return ResponseFormatter::error('Unauthorized.', 403);
        }

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=login_logs_' . date('Ymd_His') . '.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $query = LoginLog::query()->orderBy('created_at', 'desc');

        if ($request->user_type) {
            $query->where('user_type', $request->user_type);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $callback = function () use ($query) {
            $file = fopen('php://output', 'w');
            
            // Add CSV BOM to fix Indonesian / Excel UTF-8 encoding issues
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['ID', 'Username', 'User Type', 'Login Method', 'Status', 'IP Address', 'User Agent', 'Failure Reason', 'Created At']);

            $query->chunk(200, function ($logs) use ($file) {
                foreach ($logs as $log) {
                    fputcsv($file, [
                        $log->id,
                        $log->username,
                        $log->user_type,
                        $log->login_method,
                        $log->status,
                        $log->ip_address,
                        $log->user_agent,
                        $log->failure_reason,
                        $log->created_at ? $log->created_at->toDateTimeString() : '',
                    ]);
                }
            });

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
