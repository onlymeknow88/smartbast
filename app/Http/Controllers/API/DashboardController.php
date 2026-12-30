<?php
namespace App\Http\Controllers\API;
use Carbon\Carbon;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\Project;
use App\Models\BeritaAcara;
use Illuminate\Http\Request;
use GuzzleHttp\Psr7\Response;
use App\Helpers\ResponseFormatter;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\BeritaAcaraResource;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedStatus = $request->status;
        // Get the authenticated user
        $auth = auth('api')->user();

        // Fetch projects with related data
        $query = Project::with([
            'beritaAcara' => function ($q) use ($selectedStatus) {
                $q->select(
                    'berita_acaras.id',
                    'berita_acaras.project_id',
                    'berita_acaras.created_at',
                    'berita_acaras.BAType',
                    'berita_acaras.DocNum',
                    'berita_acaras.WorkProgressPercent',
                    'berita_acaras.DocStatus'
                );

                // Filter berita_acara based on status with proper per-approver logic
                if ($selectedStatus === 'OnTime' || $selectedStatus === 'Delayed') {
                    $q->whereHas('beritaAcaraApp', function ($q2) use ($selectedStatus) {
                        if ($selectedStatus === 'OnTime') {
                            // OnTime: No ONP AND No delayed approvers AND DocStatus != NotCompleted AND ApprovalStatus != Reject
                            $q2->whereRaw('
                                NOT EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.Action = \'ONP\'
                                    AND wf.deleted_at IS NULL
                                )
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.deleted_at IS NULL
                                    AND wf.Action != \'ONP\'
                                    AND wf.DateSend IS NOT NULL
                                    AND (
                                        -- Completed late (> 14 days)
                                        (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                                        OR
                                        -- Still pending and overdue (> 14 days)
                                        (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                                    )
                                )
                                AND ba_apps.ApprovalStatus != \'Reject\'
                                AND EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.deleted_at IS NULL
                                )
                            ');
                        } else { // Delayed — DIPERBAIKI: TIDAK ADA PENGECUALIAN ONP
    $q2->where(function ($delayedSub) {
        // Kondisi 1: Ada approver telat (>14 hari) — termasuk yang ONP
        $delayedSub->whereRaw("
            EXISTS (
                SELECT 1
                FROM ba_app_wfs wf
                WHERE wf.ba_app_id = ba_apps.id
                AND wf.deleted_at IS NULL
                AND wf.DateSend IS NOT NULL
                AND (
                    (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                    OR
                    (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                )
            )
        ")
        // Kondisi 2: ApprovalStatus = Reject
        ->orWhere('ba_apps.ApprovalStatus', 'Reject');
    })
    // Pastikan ada minimal 1 data workflow (bukan NotCompletedSubmit)
    ->whereRaw("
        EXISTS (
            SELECT 1
            FROM ba_app_wfs wf
            WHERE wf.ba_app_id = ba_apps.id
            AND wf.deleted_at IS NULL
        )
    ");
}
                    });

                    if ($selectedStatus === 'OnTime') {
                        $q->where('berita_acaras.DocStatus', '!=', 'NotCompleted');
                    }
                   if ($selectedStatus === 'Delayed') {
    $q->where(function($delayedMain) {
        // Kondisi 1: DocStatus = NotCompleted
        $delayedMain->where('berita_acaras.DocStatus', 'NotCompleted')
            // Kondisi 2: Ada kondisi delayed di approver (sudah ditangani di whereHas di atas)
            ->orWhereHas('beritaAcaraApp', function($q3) {
                // Kosongkan — logika sudah di-handle di whereHas beritaAcaraApp
            });
    });
}
                } elseif ($selectedStatus === 'NotCompleted') {
                    $q->where('berita_acaras.DocStatus', 'NotCompleted');
                } elseif ($selectedStatus === 'NotCompletedSubmit') {
                    // Filter for documents that have no approver data in ba_app_wfs
                    $q->whereHas('beritaAcaraApp', function ($q2) {
                        $q2->whereRaw('
                            NOT EXISTS (
                                SELECT 1
                                FROM ba_app_wfs wf
                                WHERE wf.ba_app_id = ba_apps.id
                                AND wf.deleted_at IS NULL
                            )
                        ');
                    });
                } elseif ($selectedStatus === 'Waiting') {
                    // Filter for ONP status - any ONP means waiting
                    $q->whereHas('beritaAcaraApp', function ($q2) {
                        $q2->whereRaw('
                            EXISTS (
                                SELECT 1
                                FROM ba_app_wfs wf
                                WHERE wf.ba_app_id = ba_apps.id
                                AND wf.Action = \'ONP\'
                                AND wf.deleted_at IS NULL
                            )
                        ');
                    });
                }

                // Load related ba_apps with computed keterangan using proper per-approver logic
                $q->with(['beritaAcaraApp' => function ($q2) use ($selectedStatus) {
                    $q2->select(
                        'ba_apps.id',
                        'ba_apps.DocNum',
                        'ba_apps.ApprovalStatus',
                        'ba_apps.berita_acara_id',
                        'ba_apps.approval_mode'
                    )->join('berita_acaras', 'berita_acaras.id', '=', 'ba_apps.berita_acara_id');

                    // Add computed keterangan with proper per-approver 14-day logic and ONP priority
                    $q2->addSelect(DB::raw("
    CASE
        -- Priority 1: No approver data exists (NotCompletedSubmit)
        WHEN NOT EXISTS (
            SELECT 1
            FROM ba_app_wfs wf
            WHERE wf.ba_app_id = ba_apps.id
            AND wf.deleted_at IS NULL
        ) AND NOT EXISTS (
            SELECT 1
            FROM ba_app_custom_steps cs
            WHERE cs.ba_app_id = ba_apps.id
        ) THEN 'NotCompletedSubmit'
        -- Priority 2: Rejection status
        WHEN ba_apps.ApprovalStatus = 'Reject' THEN 'Delayed'
        -- Priority 3: Document not completed
        WHEN berita_acaras.DocStatus = 'NotCompleted' THEN 'Delayed'
        -- Priority 4: Check individual approvers for delays (including ONP!)
        WHEN EXISTS (
            SELECT 1
            FROM ba_app_wfs wf
            WHERE wf.ba_app_id = ba_apps.id
            AND wf.deleted_at IS NULL
            AND wf.DateSend IS NOT NULL
            AND (
                (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                OR
                (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
            )
        ) THEN 'Delayed'
        -- Priority 5: ONP status — hanya jadi Waiting jika tidak ada kondisi di atas
        WHEN EXISTS (
            SELECT 1
            FROM ba_app_wfs wf
            WHERE wf.ba_app_id = ba_apps.id
            AND wf.Action = 'ONP'
            AND wf.deleted_at IS NULL
        ) OR EXISTS (
            SELECT 1
            FROM ba_app_custom_steps cs
            WHERE cs.ba_app_id = ba_apps.id
            AND cs.action = 'ONP'
        ) THEN 'Waiting'
        -- Priority 6: No workflow with DateSend exists (but approver data exists)
        WHEN ba_apps.approval_mode != 'CUSTOM' AND NOT EXISTS (
            SELECT 1
            FROM ba_app_wfs
            WHERE ba_app_wfs.ba_app_id = ba_apps.id
            AND ba_app_wfs.DateSend IS NOT NULL
            AND ba_app_wfs.deleted_at IS NULL
        ) THEN 'Delayed'
        -- Default: OnTime
        ELSE 'OnTime'
    END AS keterangan
"));

                    // Add detailed workflow statistics for debugging
                    $q2->addSelect(DB::raw("
                        CASE
                            WHEN ba_apps.approval_mode = 'CUSTOM' THEN (
                                SELECT COUNT(*)
                                FROM ba_app_custom_steps
                                WHERE ba_app_custom_steps.ba_app_id = ba_apps.id
                            )
                            ELSE (
                                SELECT COUNT(*)
                                FROM ba_app_wfs
                                WHERE ba_app_wfs.ba_app_id = ba_apps.id
                                AND ba_app_wfs.deleted_at IS NULL
                            )
                        END AS total_approvers
                    "));
                    $q2->addSelect(DB::raw("
                        CASE
                            WHEN ba_apps.approval_mode = 'CUSTOM' THEN (
                                SELECT COUNT(*)
                                FROM ba_app_custom_steps
                                WHERE ba_app_custom_steps.ba_app_id = ba_apps.id
                                AND ba_app_custom_steps.action IS NOT NULL
                            )
                            ELSE (
                                SELECT COUNT(*)
                                FROM ba_app_wfs
                                WHERE ba_app_wfs.ba_app_id = ba_apps.id
                                AND ba_app_wfs.ActionDate IS NOT NULL
                                AND ba_app_wfs.deleted_at IS NULL
                            )
                        END AS completed_approvers
                    "));
                    $q2->addSelect(DB::raw("
                        (SELECT COUNT(*)
                         FROM ba_app_wfs wf
                         WHERE wf.ba_app_id = ba_apps.id
                         AND wf.deleted_at IS NULL
                         AND wf.Action != 'ONP'
                         AND wf.DateSend IS NOT NULL
                         AND (
                             -- Count individual delayed approvers
                             (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                             OR
                             (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                         )
                        ) AS delayed_approvers
                    "));
                    $q2->addSelect(DB::raw("
                        (SELECT COUNT(*)
                         FROM ba_app_wfs wf
                         WHERE wf.ba_app_id = ba_apps.id
                         AND wf.Action = 'ONP'
                         AND wf.deleted_at IS NULL
                        ) AS waiting_approvers
                    "));
                    $q2->addSelect(DB::raw("
                        (SELECT COUNT(*)
                         FROM ba_app_wfs wf
                         WHERE wf.ba_app_id = ba_apps.id
                         AND wf.ActionDate IS NULL
                         AND wf.DateSend IS NOT NULL
                         AND wf.Action != 'ONP'
                         AND wf.deleted_at IS NULL
                         AND DATEDIFF(NOW(), wf.DateSend) <= 14
                        ) AS pending_ontime_approvers
                    "));

                    // Filter ba_apps based on status (redundant but ensures consistency)
                    if ($selectedStatus === 'OnTime') {
                        $q2->where(function ($query) {
                            $query->whereRaw("
                                EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.deleted_at IS NULL
                                )
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.Action = 'ONP'
                                    AND wf.deleted_at IS NULL
                                )
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM ba_app_wfs wf
                                    WHERE wf.ba_app_id = ba_apps.id
                                    AND wf.deleted_at IS NULL
                                    AND wf.Action != 'ONP'
                                    AND wf.DateSend IS NOT NULL
                                    AND (
                                        (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                                        OR
                                        (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                                    )
                                )
                            ");
                            $query->where('ba_apps.ApprovalStatus', '!=', 'Reject');
                            $query->where('berita_acaras.DocStatus', '!=', 'NotCompleted');
                        });
                    } elseif ($selectedStatus === 'Delayed') {
    $q2->where(function ($query) {
        $query->where(function ($subQuery) {
            // Gabung semua kondisi delayed — termasuk yang ada ONP
            $subQuery->where('berita_acaras.DocStatus', 'NotCompleted')
                ->orWhere('ba_apps.ApprovalStatus', 'Reject')
                ->orWhereRaw("
                    EXISTS (
                        SELECT 1
                        FROM ba_app_wfs wf
                        WHERE wf.ba_app_id = ba_apps.id
                        AND wf.deleted_at IS NULL
                        AND wf.DateSend IS NOT NULL
                        AND (
                            (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                            OR
                            (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                        )
                    )
                ");
        })
        // Tetap pastikan ada data workflow
        ->whereRaw("
            EXISTS (
                SELECT 1
                FROM ba_app_wfs wf
                WHERE wf.ba_app_id = ba_apps.id
                AND wf.deleted_at IS NULL
            )
        ");
    });
}elseif ($selectedStatus === 'NotCompletedSubmit') {
                        $q2->whereRaw('
                            NOT EXISTS (
                                SELECT 1
                                FROM ba_app_wfs wf
                                WHERE wf.ba_app_id = ba_apps.id
                                AND wf.deleted_at IS NULL
                            )
                        ');
                    } elseif ($selectedStatus === 'Waiting') {
                        $q2->whereRaw('
                            EXISTS (
                                SELECT 1
                                FROM ba_app_wfs wf
                                WHERE wf.ba_app_id = ba_apps.id
                                AND wf.Action = \'ONP\'
                                AND wf.deleted_at IS NULL
                            )
                        ');
                    }

                    // Load individual workflow steps with per-approver analysis
                    $q2->with(['baAppWfs' => function ($q3) {
                        $q3->select(
                            'ba_app_wfs.id',
                            'ba_app_wfs.ba_app_id',
                            'ba_app_wfs.Action',
                            'ba_app_wfs.ApproverName',
                            'ba_app_wfs.Comment',
                            'ba_app_wfs.DateSend',
                            'ba_app_wfs.ActionDate',
                            'ba_app_wfs.Approver',
                            'ba_app_wfs.ApprovalLevel'
                        )
                        ->addSelect(DB::raw("
                            CASE
                                WHEN ActionDate IS NOT NULL THEN DATEDIFF(ActionDate, DateSend)
                                WHEN DateSend IS NOT NULL THEN DATEDIFF(NOW(), DateSend)
                                ELSE NULL
                            END AS days_taken
                        "))
                        ->addSelect(DB::raw("
                            CASE
                                -- ONP status (highest priority)
                                WHEN Action = 'ONP' THEN 'Waiting'
                                -- Completed approvers
                                WHEN ActionDate IS NOT NULL AND DATEDIFF(ActionDate, DateSend) <= 14 THEN 'OnTime'
                                WHEN ActionDate IS NOT NULL AND DATEDIFF(ActionDate, DateSend) > 14 THEN 'Delayed'
                                -- Pending approvers
                                WHEN ActionDate IS NULL AND DateSend IS NOT NULL AND DATEDIFF(NOW(), DateSend) <= 14 THEN 'Pending'
                                WHEN ActionDate IS NULL AND DateSend IS NOT NULL AND DATEDIFF(NOW(), DateSend) > 14 THEN 'Overdue'
                                ELSE 'Unknown'
                            END AS individual_approver_status
                        "))
                        ->addSelect(DB::raw("
                            CASE
                                WHEN Action = 'ONP' THEN 'Document is on process (ONP) - Waiting for further action'
                                WHEN ActionDate IS NOT NULL AND DATEDIFF(ActionDate, DateSend) <= 14 THEN
                                    CONCAT('✓ Approved in ', DATEDIFF(ActionDate, DateSend), ' days (On Time)')
                                WHEN ActionDate IS NOT NULL AND DATEDIFF(ActionDate, DateSend) > 14 THEN
                                    CONCAT('⚠ Approved late in ', DATEDIFF(ActionDate, DateSend), ' days (Delayed)')
                                WHEN ActionDate IS NULL AND DateSend IS NOT NULL AND DATEDIFF(NOW(), DateSend) <= 14 THEN
                                    CONCAT('³ Pending for ', DATEDIFF(NOW(), DateSend), ' days (Still On Time)')
                                WHEN ActionDate IS NULL AND DateSend IS NOT NULL AND DATEDIFF(NOW(), DateSend) > 14 THEN
                                    CONCAT('🔴 Overdue for ', DATEDIFF(NOW(), DateSend), ' days (Delayed)')
                                ELSE 'Status unknown'
                            END AS detailed_status_description
                        "))
                        ->whereNull('deleted_at')
                        ->orderBy('id', 'asc');
                    }]);
                    $q2->with('customSteps');
                }]);
            },
            'vendor' => function ($q) {
                $q->select('vendors.VendorNo', 'vendors.VendorName');
            },
            'projectPos' => function ($q) {
                $q->select('project_pos.project_id')
                    ->selectRaw("GROUP_CONCAT(project_pos.PONum SEPARATOR ', ') as concatenated_PONum")
                    ->groupBy('project_pos.project_id');
            }
        ])
        ->select(
            'projects.id',
            'projects.ProjectName',
            'projects.ProjectType',
            'projects.VendorId',
            'projects.DeptId',
            'projects.created_at',
            'projects.ExecutionTimeStart',
            'projects.ExecutionTimeEnd',
            'projects.DpValidityPeriodStart',
            'projects.DpValidityPeriodEnd',
            'projects.ValidityPeriodGuaranteeStart',
            'projects.ValidityPeriodGuaranteeEnd'
        )
        ->orderBy('projects.created_at', 'desc');

        // Apply DeptId filter only if the user's ID is not 1
        if ($auth && $auth->id !== 1 && strtoupper(trim($auth->DeptId ?? '')) !== 'PM' && strtoupper(trim($auth->DeptId ?? '')) !== 'ADMIN') {
            $query->where('projects.DeptId', $auth->DeptId);
        }

        // Apply vendor filter if provided
        $selectedVendor = $request->input('vendor');
        if (!empty($selectedVendor)) {
            $query->where('projects.VendorId', $selectedVendor);
        }

        // Paginate the results
        $perPage = $request->input('load', 10); // Default to 10 items per page if 'load' is not provided
        $paginatedData = $query->paginate($perPage);

        // Ensure custom flow steps are mapped to ba_app_wfs for each document
        foreach ($paginatedData as $project) {
            foreach ($project->beritaAcara ?? [] as $ba) {
                if ($ba->beritaAcaraApp) {
                    $ba->beritaAcaraApp->ensureApproversLoaded();
                }
            }
        }

        // Hide sensitive fields
        $paginatedData->getCollection()->makeHidden('key_protect');

        // Add paginated data to the response
        $data['projects'] = $paginatedData;

        // Count of BaApp statuses
        $data['status'] = [
            'wait' => [
                'name' => 'Waiting for Approval',
                'value' => BaApp::where('ApprovalStatus', 'Waiting')
                    ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN', function ($query) use ($auth) {
                        $query->whereHas('project', function ($q) use ($auth) {
                            $q->where('DeptId', $auth->DeptId);
                        });
                    })
                    ->count(),
            ],
            'reject' => [
                'name' => 'Reject',
                'value' => BaApp::where('ApprovalStatus', 'Reject')
                    ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN', function ($query) use ($auth) {
                        $query->whereHas('project', function ($q) use ($auth) {
                            $q->where('DeptId', $auth->DeptId);
                        });
                    })
                    ->count(),
            ],
            'approve' => [
                'name' => 'Approved',
                'value' => BaApp::where('ApprovalStatus', 'Approved')
                    ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN', function ($query) use ($auth) {
                        $query->whereHas('project', function ($q) use ($auth) {
                            $q->where('DeptId', $auth->DeptId);
                        });
                    })
                    ->count(),
            ],
            'draft' => [
                'name' => 'Draft',
                'value' => BeritaAcara::where('DocStatus', 'Draft')
                    ->whereHas('beritaAcaraApp', function ($query) {
                        $query->where('ApprovalStatus', 'Draft');
                    })
                    ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN', function ($query) use ($auth) {
                        $query->whereHas('project', function ($q) use ($auth) {
                            $q->where('DeptId', $auth->DeptId);
                        });
                    })
                    ->count(),
            ],
            'onprogres' => [
                'name' => 'OnProgress',
                'value' => BaApp::where('ApprovalStatus', 'OnProgress')
                    ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN', function ($query) use ($auth) {
                        $query->whereHas('project', function ($q) use ($auth) {
                            $q->where('DeptId', $auth->DeptId);
                        });
                    })
                    ->count(),
            ],
        ];

        // Query for OnTime count - Fixed version with proper delayed logic
        $counts = DB::table('ba_apps')
            ->join('berita_acaras', 'ba_apps.berita_acara_id', '=', 'berita_acaras.id')
            ->where('berita_acaras.DocStatus', '!=', 'Draft'); // tetap exclude Draft

        // Tambahkan filter DeptId jika user bukan admin
         if ($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
            $counts->join('projects', 'berita_acaras.project_id', '=', 'projects.id')
                ->where('projects.DeptId', $auth->DeptId);
        }

        $counts->selectRaw("
            SUM(
                CASE
                    -- Kondisi 1: DocStatus = NotCompleted (selalu delayed)
                    WHEN berita_acaras.DocStatus = 'NotCompleted' THEN 1
                    -- Kondisi 2: ApprovalStatus = Reject (selalu delayed)
                    WHEN ba_apps.ApprovalStatus = 'Reject' THEN 1
                    -- Kondisi 3: Tidak ada workflow data (NotCompletedSubmit - considered delayed)
                    WHEN NOT EXISTS (
                        SELECT 1
                        FROM ba_app_wfs
                        WHERE ba_app_wfs.ba_app_id = ba_apps.id
                          AND ba_app_wfs.deleted_at IS NULL
                    ) THEN 1
                    -- Kondisi 4: Ada approver yang delayed (termasuk yang ONP jika overdue)
                    WHEN EXISTS (
                        SELECT 1
                        FROM ba_app_wfs wf
                        WHERE wf.ba_app_id = ba_apps.id
                          AND wf.deleted_at IS NULL
                          AND wf.DateSend IS NOT NULL
                          AND (
                              -- Completed late (> 14 days)
                              (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                              OR
                              -- Still pending and overdue (> 14 days)
                              (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                          )
                    ) THEN 1
                    ELSE 0
                END
            ) AS delayed_count,
            SUM(
                CASE
                    -- Hanya OnTime jika:
                    -- 1. DocStatus != NotCompleted
                    -- 2. ApprovalStatus != Reject
                    -- 3. Ada workflow data
                    -- 4. Tidak ada ONP yang overdue
                    -- 5. Tidak ada approver yang delayed
                    WHEN berita_acaras.DocStatus = 'NotCompleted' THEN 0
                    WHEN ba_apps.ApprovalStatus = 'Reject' THEN 0
                    WHEN NOT EXISTS (
                        SELECT 1
                        FROM ba_app_wfs
                        WHERE ba_app_wfs.ba_app_id = ba_apps.id
                          AND ba_app_wfs.deleted_at IS NULL
                    ) THEN 0
                    WHEN EXISTS (
                        SELECT 1
                        FROM ba_app_wfs wf
                        WHERE wf.ba_app_id = ba_apps.id
                          AND wf.deleted_at IS NULL
                          AND wf.DateSend IS NOT NULL
                          AND (
                              (wf.ActionDate IS NOT NULL AND DATEDIFF(wf.ActionDate, wf.DateSend) > 14)
                              OR
                              (wf.ActionDate IS NULL AND DATEDIFF(NOW(), wf.DateSend) > 14)
                          )
                    ) THEN 0
                    -- Jika ada ONP tapi tidak overdue, masih bisa OnTime
                    WHEN EXISTS (
                        SELECT 1
                        FROM ba_app_wfs wf
                        WHERE wf.ba_app_id = ba_apps.id
                          AND wf.Action = 'ONP'
                          AND wf.deleted_at IS NULL
                    ) THEN 0  -- ONP dianggap waiting, bukan OnTime
                    ELSE 1
                END
            ) AS on_time_count
        ");

        // Jalankan query
        $result = $counts->first();

        // Hasil akhir
        $onTime = $result ? $result->on_time_count : 0;
        $delayed = $result ? $result->delayed_count : 0;
        $allData = BaApp::select('ba_apps.*')
            ->when($auth->id !== 1 && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN',  function ($query) use ($auth) {
                $query->whereHas('project', function ($q) use ($auth) {
                    $q->where('DeptId', $auth->DeptId);
                });
            })->count();

        // Prepare the data array
        $charts = [
            [
                'label' => 'All',
                'allData' => $allData,
            ],
            [
                'label' => 'Delayed',
                'delayed' => $delayed,
            ],
            [
                'label' => 'OnTime',
                'onTime' => $onTime,
            ],
        ];

        // Prepare the final output
        $data['charts'] = [
            'data' => $charts,
            'config' => [
                'allData' => [
                    'label' => 'All',
                    'color' => '#517789',
                ],
                'delayed' => [
                    'label' => 'Delayed',
                    'color' => '#f7b750',
                ],
                'onTime' => [
                    'label' => 'OnTime',
                    'color' => '#45d483',
                ],
            ],
        ];

        return ResponseFormatter::success($data, 'Data Project berhasil diambil');
    }

    public function indexVendor(Request $request)
    {
        $vendorId = auth('api')->user()->username;
        $query = BeritaAcara::with([
            'project' => function ($query) {
                $query->select('id', 'ProjectName');
            },
            'beritaAcaraApp' => function ($q) {
                $q->select('berita_acara_id', 'ApprovalStatus');
            }
        ])
        ->select('id', 'BAType', 'project_id', 'DocNum', 'WorkProgressPercent', 'DocStatus')
        ->whereHas('project', function ($query) use ($vendorId) {
            // Filter projects where VendorId matches the authenticated user's username
            $query->where('VendorId', $vendorId);
        })
        ->orderBy('created_at', 'desc');

        // Paginate the results
        $perPage = $request->input('load', 10); // Default to 10 items per page if 'load' is not provided
        $paginatedData = $query->paginate($perPage);
        $data['beritaAcara'] = $paginatedData;

        $data['status'] = [
            'wait' => [
                'name' => 'Waiting for Approval',
                'value' => BaApp::with('project')
                    ->whereHas('project', function ($query) use ($vendorId) {
                        // Filter projects where VendorId matches the authenticated user's username
                        $query->where('VendorId', $vendorId);
                    })
                    ->where('ApprovalStatus', 'Waiting')
                    ->count()
            ],
            'reject' => [
                'name' => 'Reject',
                'value' => BaApp::with('project')
                    ->whereHas('project', function ($query) use ($vendorId) {
                        // Filter projects where VendorId matches the authenticated user's username
                        $query->where('VendorId', $vendorId);
                    })
                    ->where('ApprovalStatus', 'Reject')
                    ->count()
            ],
            'approve' => [
                'name' => 'Approved',
                'value' => BaApp::with('project')
                    ->whereHas('project', function ($query) use ($vendorId) {
                        // Filter projects where VendorId matches the authenticated user's username
                        $query->where('VendorId', $vendorId);
                    })
                    ->where('ApprovalStatus', 'Approved')
                    ->count()
            ],
            'draft' => [
                'name' => 'Draft',
                'value' => BeritaAcara::whereHas('project', function ($query) use ($vendorId) {
                    $query->where('VendorId', $vendorId);
                })
                ->where(function ($q) {
                    $q->where('DocStatus', 'Draft')
                        ->orWhereHas('beritaAcaraApp', function ($q2) {
                            $q2->where('ApprovalStatus', 'Draft');
                        });
                })
                ->count()
            ],
            'onprogres' => [
                'name' => 'OnProgress',
                'value' => BaApp::with('project')
                    ->whereHas('project', function ($query) use ($vendorId) {
                        // Filter projects where VendorId matches the authenticated user's username
                        $query->where('VendorId', $vendorId);
                    })
                    ->where('ApprovalStatus', 'OnProgress')
                    ->count()
            ],
        ];

        return ResponseFormatter::success($data, 'Data Berita Acara berhasil diambil');
    }
}
