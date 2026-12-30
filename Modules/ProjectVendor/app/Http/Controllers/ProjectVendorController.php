<?php

namespace Modules\ProjectVendor\Http\Controllers;

use App\Models\BaAppWf;
use App\Models\Project;
use App\Models\Attachment;
use App\Models\BeritaAcara;
use App\Models\WorksheetBa;
use Illuminate\Http\Request;
use App\Models\OrchartApproval;
use App\Models\MasterLookupValue;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ProjectResource;
use App\Http\Controllers\Controller;

class ProjectVendorController extends Controller
{
    public function Index()
    {
        // Resolve user via JWT (header sent by Inertia) or fallback to session guards
        // Web routes use HandleInertiaRequests logic, so try parseToken first, then guards
        $vendor = null;
        try {
            $vendor = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            // No valid JWT in Authorization header
        }
        if (! $vendor) {
            $vendor = auth('api')->user() ?? auth('vendor')->user() ?? auth()->user();
        }

        // If still no vendor, return empty projects (frontend ProtectedRoute will redirect to login)
        // Do not abort 401 here — web Inertia pages return 200 so SPA can handle auth via validate-token
        if (! $vendor) {
            return inertia('ProjectVendor/Index', [
                'page_settings' => [
                    'title' => 'Transaction Vendor',
                    'subtitle' => 'Displays all Transaction Vendor data',
                ],
                'projects' => \App\Http\Resources\ProjectResource::collection(collect([])),
                'ba_types' => MasterLookupValue::select('Text', 'Value')->where('Group', 'BAType')->get(),
            ]);
        }

        return inertia('ProjectVendor/Index', [
            'page_settings' => [
                'title' => 'Transaction Vendor',
                'subtitle' => 'Displays all Transaction Vendor data',
            ],
            // Hanya project milik vendor yang login (kolom asli = UserName).
            // Req 4: project yang belum divalidasi procurement (stsDraft=1)
            // TIDAK boleh tampil, sama seperti filter di API listProjects.
            'projects' => ProjectResource::collection(
                Project::where('VendorId', trim((string) ($vendor->UserName ?? $vendor->username)))
                    ->where('stsDraft', 0)
                    ->get()
            ),
            'ba_types' => MasterLookupValue::select('Text', 'Value')->where('Group', 'BAType')->get(),
        ]);
    }

    public function detailProjectVendor($id, $key)
    {
        $cek = Project::where('key_protect', $key)->first();

        $worksheetBas = collect(); // default kosong

        if ($cek) {
            // Ambil berita acara beserta relasi
            $beritaAcara = BeritaAcara::with([
                'beritaAcaraApp' => function ($query) {
                    $query->select('id', 'berita_acara_id', 'DocNum', 'ApprovalStatus', 'project_id')
                        ->with(['baAppWfs' => function ($subQuery) {
                            $subQuery->select('id', 'ba_app_id', 'ApproverName', 'Action', 'ActionDate', 'ApprovalLevel');
                        }]);
                },
                'worksheetBa.worksheetProjects',
                'project' => function ($query) {
                    $query->select('id', 'ProjectName', 'Abbreviation', 'VendorId', 'ProjectValue', 'Currency', 'PICName', 'PICPosition', 'PICAddress', 'DpValue', 'WithRetency', 'PercentRetency')
                        ->with(['vendor' => function ($subQuery) {
                            $subQuery->select('VendorNo', 'VendorName');
                        }]);
                },
                'attachments' => function ($query) {
                    $query->select('id', 'berita_acara_id', 'AttchName', 'UrlPath', 'NameType');
                },
            ])
                ->where('id', $id)
                ->select('id', 'project_id', 'ProgressValue', 'BAType')
                ->first();

            // Jika WithRetency == 1, override worksheet_ba dengan semua worksheet_ba di project
            if ($beritaAcara && $beritaAcara->project && $beritaAcara->project->WithRetency == 1) {
                if ($beritaAcara->BAType === 'BAPP') {
                    // Jika BAType BAPP, hanya worksheetBa sesuai berita acara ini saja
                    $beritaAcara->setRelation(
                        'worksheetBa',
                        WorksheetBa::where('berita_acara_id', $beritaAcara->id)
                            ->with([
                                'worksheetProjects',
                                'beritaAcara:id,BAType,DocNum',
                            ])
                            ->get()
                    );
                } else {
                    // Selain BAPP, ambil semua worksheetBa di project yang sudah approved
                    $beritaAcara->setRelation(
                        'worksheetBa',
                        WorksheetBa::whereIn('berita_acara_id', function ($q) use ($beritaAcara) {
                            $q->select('berita_acaras.id')
                                ->from('berita_acaras')
                                ->join('ba_apps', 'ba_apps.berita_acara_id', '=', 'berita_acaras.id')
                                ->where('berita_acaras.project_id', $beritaAcara->project_id)
                                ->where('ba_apps.ApprovalStatus', 'Approved');
                        })
                            ->with([
                                'worksheetProjects',
                                'beritaAcara:id,BAType,DocNum',
                            ])
                            ->get()
                    );
                }
            }
        }

        return inertia('DetailBastBapp/Index', [
            'beritaAcara' => $beritaAcara,
        ]);
    }

    public function detailProjectVendorCheck($id, $key)
    {
        $cek = Project::where('key_protect', $key)->first();

        if (! $cek) {
            abort(403, 'Link tidak valid.');
        }

        // Cek status dokumen — blokir jika sudah Approved atau Completed
        $baApp = \App\Models\BaApp::where('berita_acara_id', $id)->first();
        if ($baApp && in_array($baApp->ApprovalStatus, ['Approved', 'Completed'])) {
            abort(403, 'Dokumen ini sudah selesai diproses dan tidak dapat diakses lagi.');
        }

        $worksheetBas = collect(); // default kosong

        if ($cek) {
            // Ambil berita acara beserta relasi
            $beritaAcara = BeritaAcara::with([
                'beritaAcaraApp' => function ($query) {
                    $query->select('id', 'berita_acara_id', 'DocNum', 'ApprovalStatus', 'project_id')
                        ->with(['baAppWfs' => function ($subQuery) {
                            $subQuery->select('id', 'ba_app_id', 'ApproverName', 'Action', 'ActionDate', 'ApprovalLevel');
                        }]);
                },
                'worksheetBa.worksheetProjects',
                'project' => function ($query) {
                    $query->select('id', 'ProjectName', 'Abbreviation', 'VendorId', 'ProjectValue', 'Currency', 'PICName', 'PICPosition', 'PICAddress', 'DpValue', 'WithRetency', 'PercentRetency')
                        ->with(['vendor' => function ($subQuery) {
                            $subQuery->select('VendorNo', 'VendorName');
                        }]);
                },
                'attachments' => function ($query) {
                    $query->select('id', 'berita_acara_id', 'AttchName', 'UrlPath', 'NameType');
                },
            ])
                ->where('id', $id)
                ->select('id', 'project_id', 'ProgressValue', 'BAType')
                ->first();

            // Jika WithRetency == 1, override worksheet_ba dengan semua worksheet_ba di project
            if ($beritaAcara && $beritaAcara->project && $beritaAcara->project->WithRetency == 1) {
                if ($beritaAcara->BAType === 'BAPP') {
                    // Jika BAType BAPP, hanya worksheetBa sesuai berita acara ini saja
                    $beritaAcara->setRelation(
                        'worksheetBa',
                        WorksheetBa::where('berita_acara_id', $beritaAcara->id)
                            ->with([
                                'worksheetProjects',
                                'beritaAcara:id,BAType,DocNum',
                            ])
                            ->get()
                    );
                } else {
                    // Selain BAPP, ambil semua worksheetBa di project yang sudah approved
                    $beritaAcara->setRelation(
                        'worksheetBa',
                        WorksheetBa::whereIn('berita_acara_id', function ($q) use ($beritaAcara) {
                            $q->select('berita_acaras.id')
                                ->from('berita_acaras')
                                ->join('ba_apps', 'ba_apps.berita_acara_id', '=', 'berita_acaras.id')
                                ->where('berita_acaras.project_id', $beritaAcara->project_id)
                                ->where('ba_apps.ApprovalStatus', 'Approved');
                        })
                            ->with([
                                'worksheetProjects',
                                'beritaAcara:id,BAType,DocNum',
                            ])
                            ->get()
                    );
                }
            }
        }

        $orchartApp = OrchartApproval::select('Name', 'Email', 'Position')
            ->get()
            ->unique(function ($item) {
                return $item['Name'].'|'.$item['Email'].'|'.$item['Position'];
            })
            ->values();

        // Tambahkan email manual
        $orchartApp->push([
            'Name' => 'demo.user3@example.com',
            'Email' => 'demo.user3@example.com',
            'Position' => null,
        ]);

        $skip_email = ['demo.user4@example.com', 'demo.user5@example.com', 'demo.user6@example.com'];

        // Tambahkan DeptId dari view ke setiap item
        $orchartApp = $orchartApp->map(function ($item) use ($skip_email) {
            $item['DeptGroup'] = null;

            if (in_array($item['Email'], $skip_email)) {
                $item['DeptId'] = null;
            } else {
                $deptId = DB::table('vw_orchartapproval')
                    ->where(function ($q) use ($item) {
                        $q->where('DeptheadEmail', $item['Email'])
                            ->orWhere('DivheadEmail', $item['Email'])
                            ->orWhere('DirectorEmail', $item['Email']);
                    })
                    ->value('DeptId');

                if ($deptId) {
                    $deptGroup = DB::table('master_lookup_values')
                        ->where('Group', 'DeptGroup')
                        ->where('Value', $deptId)
                        ->value('Text');

                    $item['DeptGroup'] = $deptGroup;
                }
            }

            return $item;
        });

        return inertia('DetailReviewBastBapp/index', [
            'beritaAcara' => $beritaAcara,
            'orchartApp' => $orchartApp,
            'projectKey' => $key,
        ]);
    }

    public function viewDokumenParaf(Request $request)
    {
        $request->validate([
            'attachment_id' => 'required|exists:attachments,id',
        ]);

        $attachment = Attachment::with(['beritaAcara.project.vendor'])->find($request->attachment_id);

        if (! $attachment) {
            return redirect()->back()->with('error', 'Dokumen tidak ditemukan');
        }

        $beritaAcara = $attachment->beritaAcara;

        if (! $beritaAcara) {
            return redirect()->back()->with('error', 'Berita Acara tidak ditemukan');
        }

        return inertia('DetailReviewBastBapp/DokumenParafV2', [
            'attachment' => [
                'id' => $attachment->id,
                'name' => $attachment->AttchName,
                'url' => $attachment->UrlPath,
                'type' => $attachment->NameType,
                'size' => $attachment->SizeKB,
            ],
            'beritaAcara' => [
                'id' => $beritaAcara->id,
                'doc_num' => $beritaAcara->DocNum,
                'ba_type' => $beritaAcara->BAType,
                'project' => $beritaAcara->project ? [
                    'id' => $beritaAcara->project->id,
                    'name' => $beritaAcara->project->ProjectName,
                    'vendor' => $beritaAcara->project->vendor ? $beritaAcara->project->vendor->VendorName : null,
                ] : null,
            ],
        ]);
    }
}
