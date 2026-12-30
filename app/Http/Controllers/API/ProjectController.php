<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\Currency;
use App\Models\EInvoice\Vendor;
use App\Models\MasterLookupValue;
use App\Models\Office365;
use App\Models\Project;
use App\Models\BeritaAcara;
use App\Models\ProjectPO;
use App\Models\WorksheetProject;
use App\Services\ApprovalTrackingService;
use App\Services\ReadOnlyApprovalTrackingService;
use App\Traits\ModelLog;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BaAppCustomStep;
use App\Models\OrchartApproval;
use App\Services\PdfGeneratorService;
use App\Services\SharePointUploadService;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ProjectController extends Controller
{
    use ModelLog;

    protected $approvalTracker;

    protected $readOnlyApprovalTracker;

    public function __construct(
        ApprovalTrackingService $approvalTracker,
        ReadOnlyApprovalTrackingService $readOnlyApprovalTracker
    ) {
        $this->approvalTracker = $approvalTracker;
        $this->readOnlyApprovalTracker = $readOnlyApprovalTracker;
    }

    public function index(Request $request)
    {
        $auth = auth('api')->user();

        $data = Project::query()->with([
            'vendor',
            'worksheetProjects:id,project_id,Group,CostComponent,Target,Realisation,Invoice,Unit,UnitPriceRP',
            // DateOrdered/DateReceived WAJIB ikut: tabel Edit membaca dari
            // endpoint list ini; tanpa mereka kolom tampil '-' dan submit
            // berikutnya menimpa tanggal di DB menjadi NULL.
            'projectPos:id,project_id,PONum,AgreementNum,TotalValue,DateOrdered,DateReceived',
        ]);

        // Only apply auth restrictions if user is authenticated
        if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
            $data->where('DeptId', $auth->DeptId);
        }

        if ($request->search) {
            $search = trim($request->search);
            $data->where(function ($q) use ($search) {
                $q->where('PRNum', 'like', '%'.$search.'%')
                    ->orWhere('ProjectName', 'like', '%'.$search.'%')
                    ->orWhere('VendorId', 'like', '%'.$search.'%')
                    ->orWhere('PICName', 'like', '%'.$search.'%')
                    ->orWhere('PICPosition', 'like', '%'.$search.'%')
                    ->orWhereHas('vendor', function ($vq) use ($search) {
                        $vq->where('VendorName', 'like', '%'.$search.'%')
                            ->orWhere('Abbreviation', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('projectPos', function ($pq) use ($search) {
                        $pq->where('PONum', 'like', '%'.$search.'%')
                            ->orWhere('AgreementNum', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($request->filter && $request->direction) {
            // Whitelist kolom agar tidak ada identifier arbitrer dari request
            $allowedSorts = [
                'id', 'PRNum', 'ProjectName', 'VendorId', 'PICName', 'PICPosition',
                'DeptId', 'Company', 'ProjectType', 'ProjectValue', 'Currency',
                'stsDraft', 'ExecutionTimeEnd', 'DpValidityPeriodEnd',
                'ValidityPeriodGuaranteeEnd', 'created_at', 'updated_at',
            ];

            if (in_array($request->filter, $allowedSorts, true)) {
                $direction = strtolower($request->direction) === 'asc' ? 'asc' : 'desc';
                $data->orderBy($request->filter, $direction);
            }
        }

        if ($request->id) {
            $data = Project::with([
                'beritaAcara',
                'beritaAcara.attachments' => function ($query) {
                    $query->where('NameType', 'FullApprove')
                        ->latest('created_at')
                        ->limit(1);
                },
                'beritaAcara.beritaAcaraApp' => function ($query) {
                    $query->select(
                        'id',
                        'project_id',
                        'berita_acara_id',
                        'DocNum',
                        'ApprovalStatus',
                        'first_submitted_at',
                        'final_approved_at',
                        'total_approval_days',
                        'resubmission_count',
                        'is_fully_approved',
                        'approval_mode',
                        // 'approval_timeline'
                    );
                },
                'beritaAcara.beritaAcaraApp.baAppWfs' => function ($query) {
                    $query->select('id', 'ba_app_id', 'ApproverName', 'Action', 'Comment', 'ActionDate', 'ApprovalLevel', 'Approver')
                        ->whereNull('deleted_at')
                        ->orderBy('created_at');
                },
                'beritaAcara.beritaAcaraApp.customSteps',
                'beritaAcara.beritaAcaraApp.customFlow',
                'beritaAcara.beritaAcaraApp.historyBaAppWfs' => function ($query) {
                    $query->select('id', 'ba_app_id', 'ApproverName', 'Action', 'Comment', 'ActionDate', 'ApprovalLevel', 'Approver','deleted_at')
                        // ->whereNull('deleted_at')
                        ->orderBy('created_at');
                },
                'worksheetProjects',
            ])->find($request->id);

            if ($data) {

                // Gabungkan BA dari project lain milik vendor yang sama
                // (kontrak awal + amandemen) agar riwayat terlihat lengkap.
                $relatedProjectIds = Project::where('VendorId', $data->VendorId)
                    ->where('id', '!=', $data->id)
                    ->where('stsDraft', 0)
                    ->pluck('id');

                if ($relatedProjectIds->isNotEmpty()) {
                    $extraBeritaAcara = BeritaAcara::with([
                        'attachments' => function ($query) {
                            $query->where('NameType', 'FullApprove')
                                ->latest('created_at')
                                ->limit(1);
                        },
                        'beritaAcaraApp' => function ($query) {
                            $query->select(
                                'id',
                                'project_id',
                                'berita_acara_id',
                                'DocNum',
                                'ApprovalStatus',
                                'first_submitted_at',
                                'final_approved_at',
                                'total_approval_days',
                                'resubmission_count',
                                'is_fully_approved',
                                'approval_mode',
                            );
                        },
                        'beritaAcaraApp.baAppWfs' => function ($query) {
                            $query->select('id', 'ba_app_id', 'ApproverName', 'Action', 'Comment', 'ActionDate', 'ApprovalLevel', 'Approver')
                                ->whereNull('deleted_at')
                                ->orderBy('created_at');
                        },
                        'beritaAcaraApp.customSteps',
                        'beritaAcaraApp.customFlow',
                        'beritaAcaraApp.historyBaAppWfs' => function ($query) {
                            $query->select('id', 'ba_app_id', 'ApproverName', 'Action', 'Comment', 'ActionDate', 'ApprovalLevel', 'Approver', 'deleted_at')
                                ->orderBy('created_at');
                        },
                    ])
                        ->whereIn('project_id', $relatedProjectIds)
                        ->get();

                    $data->setRelation('beritaAcara', $data->beritaAcara->merge($extraBeritaAcara));
                }

                $approvalTrackingData = [];

                foreach ($data->beritaAcara as $beritaAcara) {
                    if ($beritaAcara->beritaAcaraApp) {
                        $baApp = $beritaAcara->beritaAcaraApp;
                        $baApp->ensureApproversLoaded();

                        // Get approval summary - READ ONLY (SAFE)
                        $approvalSummary = $this->readOnlyApprovalTracker->getApprovalSummary($baApp);

                        $approvalTrackingData[] = [
                            'berita_acara_id' => $beritaAcara->id,
                            'doc_num' => $beritaAcara->DocNum,
                            'ba_type' => $beritaAcara->BAType,
                            'doc_status' => $beritaAcara->DocStatus,
                            'progress_percent' => $beritaAcara->WorkProgressPercent,
                            'progress_value' => $beritaAcara->ProgressValue,
                            'approval_tracking' => $approvalSummary,
                        ];
                    }
                }

                $data['summary'] = [
                    'approval_tracking_data' => $approvalTrackingData,
                ];


                return ResponseFormatter::success($data, 'Berhasil mengambil data', ProjectResource::class);
            } else {
                return ResponseFormatter::error('Data tidak ditemukan', 404);
            }
        }

        $paginatedData = $data->paginate($request->load ?? 10);

        return ResponseFormatter::success(
            $paginatedData,
            'Berhasil mengambil data',
            ProjectResource::class
        );
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                // Validate main project fields
                'PRNum' => 'required|string',
                'ProjectName' => 'required|string',
                'VendorId' => 'required|integer',
                'ProjectValue' => 'required|numeric',
                // 'DpValue' => 'required|numeric',
                'ProjectType' => 'required|string',
                'DeptId' => 'required|string',
                'Company' => 'required',

                // Alur approval kustom (req 3). Saat 'Other' dipilih, dua slot
                // manual wajib diisi.
                'approval_flow_id' => 'nullable|integer|exists:master_approval_flows,id',
                'custom_manual'    => 'nullable|array',
                'custom_manual.depthead2_email' => 'nullable|email|max:150',
                'custom_manual.divhead2_email'  => 'nullable|email|max:150',
                'custom_manual.depthead2_name'  => 'nullable|string|max:255',
                'custom_manual.divhead2_name'   => 'nullable|string|max:255',

                // Validate worksheet_projects array
                // 'worksheet_projects' => 'required|array',
                'worksheet_projects.*.Group' => 'required|string',
                // 'worksheet_projects.*.JobDescription' => 'required|string',
                // 'worksheet_projects.*.Unit' => 'required|string',
                // 'worksheet_projects.*.UnitPriceRP' => 'required|numeric',

                // Validate project_pos array
                // 'project_pos' => 'required|array',
                'project_pos.*.PONum' => 'required|string',
                // 'project_pos.*.TotalValue' => 'required|numeric',
            ]);

            // Check for validation errors
            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors(),
                ], 422);
            }

            $data = $request->except('stsDraft', 'ProjectValue', 'EmailPIC', 'VendorId', 'CostComponent', 'Group', 'Unit', 'UnitPriceRP', 'Quantity', 'worksheet_projects', 'Currency', 'project_pos', 'OrderStatus', 'TotalValue', 'WithRetency', 'PercentRetency', 'WithGuarantee', 'ContractSign', 'WithPotongDiakhir', 'PotongDiakhir', 'WithPotongProposional', 'PotongProposional', 'RealisasiSama', 'RealisasiTidakSama', 'CustomMaxProgress', 'approval_flow_id', 'project_filter', 'custom_manual');

            // Req 3: terapkan konfigurasi alur approval kustom (dropdown 'Other').
            try {
                app(\App\Services\CustomApproval\ProjectFlowConfigurator::class)->apply($request, $data);
            } catch (\RuntimeException $e) {
                return response()->json(['error' => true, 'message' => $e->getMessage()], 422);
            }

            $vendor = Vendor::where('VendorNo', $request->VendorId)->first();

            if (!$vendor) {
                return ResponseFormatter::error('Vendor not found with VendorNo: ' . $request->VendorId, 404);
            }

            $auth = auth('api')->user() ?? auth()->user();
            if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId ?? '')) !== 'PM' && strtoupper(trim($auth->DeptId ?? '')) !== 'ADMIN') {
                $data['DeptId'] = $auth->DeptId;
            }

            // Req 4 (alur manual): project BARU belum mungkin Confirmed
            // (belum ada yang bisa divalidasi), jadi langsung-aktif ditolak.
            // Alurnya: simpan draft -> tombol validasi -> Confirmed -> update aktif.
            $guard = $this->guardProcurementActivation(null, $request);
            if ($guard) {
                return $guard;
            }

            DB::beginTransaction();
            if ($request->WithRetency == 0 || $request->WithRetency === false || $request->WithRetency === null || $request->WithRetency === 'false') {
                $data['WithRetency'] = 0;
                $data['PercentRetency'] = null;
            } else {
                $data['WithRetency'] = 1;
                $data['PercentRetency'] = $request->PercentRetency;
            }
            if ($request->WithGuarantee == 0 || $request->WithGuarantee === false || $request->WithGuarantee === null || $request->WithGuarantee === 'false') {
                $data['WithGuarantee'] = 0;
            } else {
                $data['WithGuarantee'] = 1;
            }
            if ($request->ContractSign == 0 || $request->ContractSign === false || $request->ContractSign === null || $request->ContractSign === 'false') {
                $data['ContractSign'] = 0;
            } else {
                $data['ContractSign'] = 1;
            }

            if ($request->WithPotongDiakhir == 0 || $request->WithPotongDiakhir === false || $request->WithPotongDiakhir === null || $request->WithPotongDiakhir === 'false') {
                $data['WithPotongDiakhir'] = 0;
                $data['PotongDiakhir'] = null;
            } else {
                $data['WithPotongDiakhir'] = 1;
                $data['PotongDiakhir'] = $request->PotongDiakhir;
            }

            if ($request->WithPotongProposional == 0 || $request->WithPotongProposional === false || $request->WithPotongProposional === null || $request->WithPotongProposional === 'false') {
                $data['WithPotongProposional'] = 0;
                $data['PotongProposional'] = null;
            } else {
                $data['WithPotongProposional'] = 1;
                $data['PotongProposional'] = $request->PotongProposional;
            }

            // Handle RealisasiSama field
            if ($request->RealisasiSama == 0 || $request->RealisasiSama === false || $request->RealisasiSama === null) {
                $data['RealisasiSama'] = 'N';
            } else {
                $data['RealisasiSama'] = 'Y';
            }

            // Handle RealisasiTidakSama field
            if ($request->RealisasiTidakSama == 0 || $request->RealisasiTidakSama === false || $request->RealisasiTidakSama === null) {
                $data['RealisasiTidakSama'] = 'N';
            } else {
                $data['RealisasiTidakSama'] = 'Y';
            }

            // Handle CustomMaxProgress field
            if ($request->has('CustomMaxProgress') && $request->CustomMaxProgress !== null && $request->CustomMaxProgress !== '') {
                $data['CustomMaxProgress'] = $request->CustomMaxProgress;
            } else {
                $data['CustomMaxProgress'] = null;
            }

            $data['Currency'] = $request->Currency;
            $data['Abbreviation'] = $vendor->Abbreviation;
            $data['VendorId'] = $vendor->VendorNo;
            $data['CreatedBy'] = auth('api')->user()->name;
            $data['UpdatedBy'] = auth('api')->user()->name;
            // TDD FIX: ProjectValue is NOT NULL, set default 0 sebelum create
            // nanti di-update dengan sum TotalValue dari POs agar kalkulasi akurat
            $data['ProjectValue'] = 0;

            if ($request->stsDraft == true) {
                $data['stsDraft'] = 1;
            } else {
                $data['stsDraft'] = 0;
            }

            $vendor->update([
                'EmailPIC' => $request->EmailPIC,
            ]);

            // Create the main project
            $project = Project::create($data);

            // Initialize an array to store worksheet projects
            $worksheetProjects = [];

            // Loop through the worksheet_projects array in the request
            foreach ($request->worksheet_projects ?? [] as $worksheet) {
                $unitPriceRP = isset($worksheet['UnitPriceRP']) && is_numeric($worksheet['UnitPriceRP'])
                    ? (float) $worksheet['UnitPriceRP']
                    : null;
                $worksheetProjects[] = WorksheetProject::create([
                    'project_id'    => $project->id,
                    'CostComponent' => $worksheet['CostComponent'] ?? null,
                    'Group'         => $worksheet['Group'] ?? null,
                    'Target'        => $worksheet['Target'] ?? 0,
                    'Realisation'   => 0,
                    'Invoice'       => 0,
                    'Unit'          => $worksheet['Unit'] ?? null,
                    'UnitPriceRP'   => $unitPriceRP,
                    'CreatedBy'     => auth('api')->user()->name,
                    'UpdatedBy'     => auth('api')->user()->name,
                ]);

                $this->LogActivity(auth('api')->user()->name, 'Created WorksheetProject - '.($worksheet['Group'] ?? '').'-'.($worksheet['CostComponent'] ?? '').'-'.($worksheet['Unit'] ?? '').'-'.($unitPriceRP ?? ''), null, '');
            }

            // Initialize an array to store project po
            $projectPOs = [];

            // Loop through the project_pos array in the request
            foreach ($request->project_pos ?? [] as $projectPO) {
                $dateOrdered  = !empty($projectPO['DateOrdered'])  ? Carbon::parse($projectPO['DateOrdered'])->format('Y-m-d H:i:s')  : null;
                $dateReceived = !empty($projectPO['DateReceived']) ? Carbon::parse($projectPO['DateReceived'])->format('Y-m-d H:i:s') : null;

                $projectPOs[] = ProjectPO::create([
                    'project_id'   => $project->id,
                    'AgreementNum' => $projectPO['AgreementNum'] ?? null,
                    'PONum'        => $projectPO['PONum'],
                    'OrderStatus'  => null,
                    'DateOrdered'  => $dateOrdered,
                    'DateReceived' => $dateReceived,
                    'TotalValue'   => $projectPO['TotalValue'],
                    'CreatedBy'    => auth('api')->user()->name,
                    'UpdatedBy'    => auth('api')->user()->name,
                ]);

                $this->LogActivity(auth('api')->user()->name, 'Created projectPO - '.($projectPO['PONum'] ?? '').'-'.($projectPO['AgreementNum'] ?? ''), null, '');
            }

            $project->update([
                'ProjectValue' => ProjectPO::where('project_id', $project->id)->sum('TotalValue'),
                'key_protect' => Str::uuid()->toString(),
            ]);

            DB::commit();

            // Return result with both the main project and worksheet projects
            $result = [
                'project' => $project->fresh(),
                'worksheetProjects' => $worksheetProjects,
                'projectPOs' => $projectPOs,
            ];

            $this->LogActivity(auth('api')->user()->name, 'Created Project - '.($project->ProjectName ?? ''), null, '');

            return ResponseFormatter::success($result, 'Data berhasil ditambahkan');
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseFormatter::error($e->getMessage());
        }
    }

    /**
     * Req 4 - guard aktivasi project.
     *
     * Project hanya boleh aktif (stsDraft = 0/visible vendor) bila status
     * procurement-nya Confirmed. Nilai null = data lama sebelum fitur ini ada
     * (tetap diizinkan agar backward compatible).
     *
     * Untuk project BARU ($project = null): langsung-aktif SELALU ditolak
     * karena belum ada validasi yang mungkin terjadi (butuh ID dulu).
     *
     * @return null|\Illuminate\Http\JsonResponse null bila lolos, 422 bila ditolak
     */
    private function guardProcurementActivation($project, Request $request)
    {
        // Fitur validasi procurement dinonaktifkan via app_settings / config
        if (! AppSetting::isProcurementValidationEnabled()) {
            return null;
        }

        // Hanya yang mengaktifkan yang dijaga; menyimpan draft selalu boleh.
        $wantsActive = ! $request->filled('stsDraft')
            || $request->stsDraft == false
            || $request->stsDraft === 0
            || $request->stsDraft === '0';

        if (! $wantsActive) {
            return null;
        }

        if ($project === null) {
            return response()->json([
                'error' => true,
                'message' => 'Simpan sebagai draft dulu, lalu klik "Submit Validasi Procurement" dan tunggu Confirmed sebelum mengaktifkan.',
                'data' => ['procurement_status' => 'Pending'],
            ], 422);
        }

        $status = $project->procurement_status ?? null;

        if ($status === null || $status === \App\Http\Controllers\Procurement\ProcurementProjectController::STATUS_CONFIRMED) {
            return null;
        }

        return response()->json([
            'error' => true,
            'message' => 'Project belum divalidasi procurement (status: '.$status.'). Kirim dulu lewat tombol "Submit Validasi Procurement" dan tunggu Confirmed.',
            'data' => ['procurement_status' => $status],
        ], 422);
    }

    /**
     * Req 4 - endpoint manual: POST /api/demo/transaction/{id}/submit-procurement-check
     * Body: { procurement_email }.
     */
    public function submitProcurementCheck(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'procurement_email' => 'required|email|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => $validator->errors()->first(),
                'data' => $validator->errors(),
            ], 422);
        }

        $project = Project::find($id);
        if (! $project) {
            return ResponseFormatter::error('Project not found', 404);
        }

        $auth = auth('api')->user() ?? auth()->user();

        try {
            $result = app(\App\Http\Controllers\Procurement\ProcurementProjectController::class)
                ->submitForCheck($project, $auth?->name ?? 'SYS', $request->procurement_email);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Procurement: gagal kirim permintaan validasi project', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => true,
                'message' => 'Gagal mengirim permintaan validasi procurement.',
            ], 500);
        }

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200, 'message' => $result['message']],
            'result' => array_merge($result, app(\App\Http\Controllers\Procurement\ProcurementProjectController::class)->projectStatus($project->fresh())),
        ], $result['ok'] ? 200 : 422);
    }

    /**
     * Req 4 - endpoint polling: GET /api/demo/transaction/{id}/procurement-status
     */
    public function procurementStatus($id)
    {
        $project = Project::find($id);
        if (! $project) {
            return ResponseFormatter::error('Project not found', 404);
        }

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200],
            'result' => app(\App\Http\Controllers\Procurement\ProcurementProjectController::class)->projectStatus($project),
        ]);
    }

    /**
     * Req 4 - kirim project ke procurement agent untuk validasi.
     * Tidak melempar exception: kegagalan tidak boleh menggagalkan submit.
     * @deprecated Alur manual memakai submitProcurementCheck(). Method ini
     *             dipertahankan agar tidak merusak pemanggil lama.
     */
    private function submitProjectForProcurementCheck($project, $auth): array
    {
        try {
            return app(\App\Http\Controllers\Procurement\ProcurementProjectController::class)
                ->submitForCheck($project, $auth?->name ?? 'SYS');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Procurement: gagal kirim permintaan validasi project', [
                'project_id' => $project->id,
                'error'      => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Gagal mengirim permintaan validasi procurement.'];
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                // Validate main project fields
                'PRNum' => 'required|string',
                'ProjectName' => 'required|string',
                'VendorId' => 'required|integer',
                'ProjectValue' => 'required|numeric',
                'Company' => 'required',
                'ProjectType' => 'required|string',
                'DeptId' => 'required|string',

                // Alur approval kustom (req 3)
                'approval_flow_id' => 'nullable|integer|exists:master_approval_flows,id',
                'custom_manual'    => 'nullable|array',
                'custom_manual.depthead2_email' => 'nullable|email|max:150',
                'custom_manual.divhead2_email'  => 'nullable|email|max:150',
                'custom_manual.depthead2_name'  => 'nullable|string|max:255',
                'custom_manual.divhead2_name'   => 'nullable|string|max:255',

                // Validate worksheet_projects array
                // 'worksheet_projects' => 'required|array',
                // 'worksheet_projects.*.CostComponent' => 'required|string',
                // 'worksheet_projects.*.JobDescription' => 'required|string',
                // 'worksheet_projects.*.Unit' => 'required|string',
                // 'worksheet_projects.*.UnitPriceRP' => 'required|numeric',

                // // Validate project_pos array
                // 'project_pos' => 'required|array',
                'project_pos.*.PONum' => 'required|string',
                // 'project_pos.*.TotalValue' => 'required|numeric',
            ]);

            // Check for validation errors
            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors(),
                ], 422);
            }

            $data = $request->except('ProjectValue', 'EmailPIC', 'VendorId', 'CostComponent', 'Unit', 'UnitPriceRP', 'Quantity', 'Target', 'Group', 'worksheet_projects', 'Currency', 'project_pos', 'AggreementNum', 'PONum', 'OrderStatus', 'DateReceived', 'TotalValue', 'WithRetency', 'WithRetency', 'Currency', 'project_pos', 'PercentRetency', 'WithGuarantee', 'ContractSign', 'WithPotongDiakhir', 'PotongDiakhir', 'WithPotongProposional', 'PotongProposional', 'RealisasiSama', 'RealisasiTidakSama', 'CustomMaxProgress', 'approval_flow_id', 'project_filter', 'custom_manual');

            // Req 3: terapkan konfigurasi alur approval kustom (dropdown 'Other').
            try {
                app(\App\Services\CustomApproval\ProjectFlowConfigurator::class)->apply($request, $data);
            } catch (\RuntimeException $e) {
                return response()->json(['error' => true, 'message' => $e->getMessage()], 422);
            }

            $vendor = Vendor::where('VendorNo', $request->VendorId)->first();

            if (!$vendor) {
                return ResponseFormatter::error('Vendor not found with VendorNo: ' . $request->VendorId, 404);
            }

            $project = Project::find($id);

            if (!$project) {
                return ResponseFormatter::error('Project not found', 404);
            }

            // Req 4 (alur manual): aktivasi tanpa Confirmed ditolak.
            $guard = $this->guardProcurementActivation($project, $request);
            if ($guard) {
                return $guard;
            }

            $auth = auth('api')->user() ?? auth()->user();
            if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId ?? '')) !== 'PM' && strtoupper(trim($auth->DeptId ?? '')) !== 'ADMIN') {
                if ($project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to this project.', 403);
                }
                $data['DeptId'] = $auth->DeptId;
            }

            DB::beginTransaction();

            $vendor->update([
                'EmailPIC' => $request->EmailPIC,
            ]);

            if ($request->WithRetency == 0 || $request->WithRetency === false || $request->WithRetency === null || $request->WithRetency === 'false') {
                $data['WithRetency'] = 0;
                $data['PercentRetency'] = null;
            } else {
                $data['WithRetency'] = 1;
                $data['PercentRetency'] = $request->PercentRetency;
            }

            if ($request->WithGuarantee == 0 || $request->WithGuarantee === false || $request->WithGuarantee === null || $request->WithGuarantee === 'false') {
                $data['WithGuarantee'] = 0;
            } else {
                $data['WithGuarantee'] = 1;
            }

            if ($request->ContractSign == 0 || $request->ContractSign === false || $request->ContractSign === null || $request->ContractSign === 'false') {
                $data['ContractSign'] = 0;
                $data['ContractDateSign'] = null;
                $data['ContractName'] = null;
            } else {
                $data['ContractSign'] = 1;
            }

              if ($request->WithPotongDiakhir == 0 || $request->WithPotongDiakhir === false || $request->WithPotongDiakhir === null) {
                $data['WithPotongDiakhir'] = 0;
                $data['PotongDiakhir'] = null;
            } else {
                $data['WithPotongDiakhir'] = 1;
                $data['PotongDiakhir'] = $request->PotongDiakhir;
            }

            if ($request->WithPotongProposional == 0 || $request->WithPotongProposional === false || $request->WithPotongProposional === null) {
                $data['WithPotongProposional'] = 0;
                $data['PotongProposional'] = null;
            } else {
                $data['WithPotongProposional'] = 1;
                $data['PotongProposional'] = $request->PotongProposional;
            }

            // Handle RealisasiSama field
            if ($request->RealisasiSama == 0 || $request->RealisasiSama === false || $request->RealisasiSama === null) {
                $data['RealisasiSama'] = 'N';
            } else {
                $data['RealisasiSama'] = 'Y';
            }

            // Handle RealisasiTidakSama field
            if ($request->RealisasiTidakSama == 0 || $request->RealisasiTidakSama === false || $request->RealisasiTidakSama === null) {
                $data['RealisasiTidakSama'] = 'N';
            } else {
                $data['RealisasiTidakSama'] = 'Y';
            }

            // Handle CustomMaxProgress field
            if ($request->has('CustomMaxProgress') && $request->CustomMaxProgress !== null && $request->CustomMaxProgress !== '') {
                $data['CustomMaxProgress'] = $request->CustomMaxProgress;
            } else {
                $data['CustomMaxProgress'] = null;
            }

            $data['Currency'] = $request->Currency;
            $data['Abbreviation'] = $vendor->Abbreviation;
            $data['VendorId'] = $vendor->VendorNo;
            $data['CreatedBy'] = auth('api')->user()->name;
            $data['UpdatedBy'] = auth('api')->user()->name;

            // Create the main project
            $project = Project::find($id);
            $project->update($data);

            // Initialize an array to store worksheet projects
            $worksheetProjects = [];

            if (! empty($request->worksheet_projects)) {

                foreach ($request->worksheet_projects as $worksheet) {
                    try {
                        $unitPriceRP = isset($worksheet['UnitPriceRP']) && is_numeric($worksheet['UnitPriceRP'])
                            ? (float) $worksheet['UnitPriceRP']
                            : null;
                        // Use a unique combination of fields to identify existing records
                        $worksheetProjects[] = WorksheetProject::updateOrCreate(
                            [
                                'project_id' => $project->id,
                                'Group' => $worksheet['Group'] ?? null,
                                'CostComponent' => $worksheet['CostComponent'] ?? null, // Unique identifier
                            ],
                            [
                                'Target'    => $worksheet['Target'] ?? 0,
                                'Unit'      => $worksheet['Unit'] ?? null,
                                'UnitPriceRP' => $unitPriceRP,
                                'UpdatedBy' => auth('api')->user()->name,
                                'CreatedBy' => $project->CreatedBy,
                            ]
                        );
                        $this->LogActivity(auth('api')->user()->name, 'Updated WorksheetProject - '.($worksheet['Group'] ?? '').'-'.($worksheet['CostComponent'] ?? '').'-'.($worksheet['Unit'] ?? '').'-'.($unitPriceRP ?? ''), null, '');
                    } catch (\Exception $e) {
                        Log::error('Error processing worksheet: '.json_encode($worksheet));
                        Log::error('Exception: '.$e->getMessage());
                        throw $e;
                    }
                }
            } else {
                // Delete all records related to this project in WorksheetProject table
                WorksheetProject::where('project_id', $project->id)->delete();
            }

            // dd($worksheetProjects);
            // Initialize an array to store project po
            $projectPOs = [];

            if (! empty($request->project_pos)) {
                // Loop through the project_po array in the request
                foreach ($request->project_pos as $projectPO) {
                    $dateOrdered  = !empty($projectPO['DateOrdered'])  ? Carbon::parse($projectPO['DateOrdered'])->format('Y-m-d H:i:s')  : null;
                    $dateReceived = !empty($projectPO['DateReceived']) ? Carbon::parse($projectPO['DateReceived'])->format('Y-m-d H:i:s') : null;

                    // Upsert idempoten: hanya id numerik milik project ini yang
                    // di-match. Id sementara dari frontend (temp-xxx / timestamp)
                    // tidak boleh disimpan sebagai PK dan tidak boleh gagal
                    // match diam-diam menjadi create berulang (duplikasi PO
                    // setiap submit ulang). Frontend wajib menyinkronkan id asli
                    // dari respons setiap save (DynamicTablePO.syncRows).
                    $poId = $projectPO['id'] ?? null;
                    $existingPO = null;
                    if (is_numeric($poId) && (int) $poId > 0) {
                        $existingPO = ProjectPO::where('project_id', $project->id)
                            ->where('id', (int) $poId)
                            ->first();
                    }

                    $poPayload = [
                        'AgreementNum' => $projectPO['AgreementNum'] ?? null,
                        'PONum'        => $projectPO['PONum'],
                        'OrderStatus'  => null,
                        'DateOrdered'  => $dateOrdered,
                        'DateReceived' => $dateReceived,
                        'TotalValue'   => $projectPO['TotalValue'],
                        'CreatedBy'    => auth('api')->user()->name,
                        'UpdatedBy'    => auth('api')->user()->name,
                    ];

                    if ($existingPO) {
                        $existingPO->update($poPayload);
                        $projectPOs[] = $existingPO->fresh();
                    } else {
                        $projectPOs[] = ProjectPO::create(
                            array_merge(['project_id' => $project->id], $poPayload)
                        );
                    }
                    $this->LogActivity(auth('api')->user()->name, 'Updated projectPO - '.($projectPO['PONum'] ?? '').'-'.($projectPO['AgreementNum'] ?? ''), null, '');
                }

                // Update the project value
                $project->update([
                    'ProjectValue' => ProjectPO::where('project_id', $project->id)->sum('TotalValue'),
                ]);
            } else {
                // If no project_pos is provided, delete all associated ProjectPOs
                ProjectPO::where('project_id', $project->id)->delete();

                // Update the project value to zero
                $project->update([
                    'ProjectValue' => 0,
                ]);
            }

            // Return result with both the main project and worksheet projects
            $result = [
                'project'           => $project,
                'worksheetProjects' => $worksheetProjects,
                'projectPOs'        => $projectPOs,
            ];

            $this->LogActivity(auth('api')->user()->name, 'Updated Project - '.($project->ProjectName ?? ''), null, '');

            DB::commit();

            return ResponseFormatter::success(
                $result,
                'Data berhasil diupdate',
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $project = Project::find($id);
            if (! $project) {
                return ResponseFormatter::error('Project not found', 404);
            }

            $auth = auth('api')->user();
            if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
                if ($project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to this project.', 403);
                }
            }

            // Begin a transaction
            DB::beginTransaction();

            $this->LogActivity(auth('api')->user()->name, 'Deleted Project - '.strtoupper($project->ProjectName), null, '');
            // Delete the project
            $project->delete();

            // Commit the transaction
            DB::commit();

            return ResponseFormatter::success($project, 'Data berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();

            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function worksheetDestroy($id)
    {
        try {
            $worksheet = WorksheetProject::where('id', $id)->first();
            if (!$worksheet) {
                return ResponseFormatter::error('Worksheet project not found', 404);
            }

            $project = Project::find($worksheet->project_id);
            $auth = auth('api')->user();
            if ($project && $auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
                if ($project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to this project.', 403);
                }
            }

            $this->LogActivity(auth('api')->user()->name, 'Deleted WorksheetProject - '.strtoupper($worksheet->Group).'-'.strtoupper($worksheet->CostComponent), null, '');
            $worksheet->delete();

            return ResponseFormatter::success($worksheet, 'Data Worksheet Project berhasil dihapus - '.$worksheet->id);
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function projectPosDestroy($id)
    {
        try {
            $projectPo = ProjectPO::where('id', $id)->first();
            if (!$projectPo) {
                return ResponseFormatter::error('Project PO not found', 404);
            }

            $project = Project::find($projectPo->project_id);
            $auth = auth('api')->user();
            if ($project && $auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
                if ($project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to this project.', 403);
                }
            }

            $this->LogActivity(auth('api')->user()->name, 'Deleted ProjectPO - '.strtoupper($projectPo->PONum).'-'.strtoupper($projectPo->AgreementNum), null, '');
            $projectPo->delete();

            return ResponseFormatter::success($projectPo, 'Data Project PO berhasil dihapus - '.$projectPo->id);
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function bulkDelete(Request $request)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'ids' => 'array',
            'ids.*' => 'exists:worksheet_projects,id', // Ensure each ID exists in the projects table
        ]);

        $auth = auth('api')->user();
        if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId)) !== 'PM' && strtoupper(trim($auth->DeptId)) !== 'ADMIN') {
            $worksheets = WorksheetProject::whereIn('id', $validated['ids'])->get();
            foreach ($worksheets as $ws) {
                $project = Project::find($ws->project_id);
                if ($project && $project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to some of these worksheet projects.', 403);
                }
            }
        }

        $this->LogActivity(auth('api')->user()->name, 'Deleted ALL WorksheetProject - '.implode(',', $validated['ids']), null, '');

        // Delete the rows with the specified IDs
        WorksheetProject::whereIn('id', $validated['ids'])->delete();

        // Return a success response
        return ResponseFormatter::success($validated, 'Data Worksheet Project berhasil dihapus');
    }

    public function bulkDeleteProjectPos(Request $request)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:project_pos,id', // Ensure each ID exists in the projects table
        ]);

        // Ownership check: user non-admin hanya boleh hapus PO project di dept-nya sendiri
        $auth = auth('api')->user();
        if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId ?? '')) !== 'PM' && strtoupper(trim($auth->DeptId ?? '')) !== 'ADMIN') {
            $pos = ProjectPO::whereIn('id', $validated['ids'])->get();
            foreach ($pos as $po) {
                $project = Project::find($po->project_id);
                if ($project && $project->DeptId !== $auth->DeptId) {
                    return ResponseFormatter::error('Unauthorized access to some of these Project POs.', 403);
                }
            }
        }

        $this->LogActivity(auth('api')->user()->name, 'Deleted ALL ProjectPo - '.implode(',', $validated['ids']), null, '');
        // Delete the rows with the specified IDs
        ProjectPO::whereIn('id', $validated['ids'])->delete();

        // Return a success response
        return ResponseFormatter::success($validated, 'Data Project PO berhasil dihapus');
    }

    // public function parseExcel(Request $request)
    // {
    //     $request->validate([
    //         'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
    //     ]);

    //     try {
    //         $file = $request->file('file');
    //         $path = $file->getRealPath();

    //         // Load the spreadsheet
    //         $spreadsheet = IOFactory::load($path);
    //         $worksheet = $spreadsheet->getActiveSheet();

    //         // Convert to array
    //         $rows = $worksheet->toArray();

    //         // dd($rows);

    //         // Extract headers and data
    //         $headers = array_shift($rows);

    //         // Create an associative array for each row using the headers
    //         $formattedData = [];
    //         foreach ($rows as $row) {
    //             if (!$this->isEmptyRow($row)) {
    //                 $rowData = [];
    //                 foreach ($headers as $index => $header) {
    //                     $trimmedHeader = trim($header);
    //                     $value = $row[$index] ?? '';

    //                     // Format Unit Price with thousand separators
    //                     if ($trimmedHeader === 'Unit Rate') {
    //                         // For custom Excel format #.##0 with periods as thousand separators

    //                         // Step 1: Remove all thousand separators (periods)
    //                         $cleanValue = str_replace(',', '', $value);

    //                         // Step 2: Convert the clean string to a numeric value
    //                         $value = (float) $cleanValue;
    //                     }

    //                     $rowData[$trimmedHeader] = $value;
    //                 }
    //                 $formattedData[] = $rowData;
    //             }
    //         }

    //         return response()->json([
    //             'success' => true,
    //             'data' => $formattedData,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to parse Excel file: ' . $e->getMessage(),
    //         ], 422);
    //     }
    // }

    // public function parseExcel(Request $request)
    // {
    //     $request->validate([
    //         'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
    //     ]);

    //     try {
    //         $file = $request->file('file');
    //         $path = $file->getRealPath();

    //         // Load the spreadsheet
    //         $spreadsheet = IOFactory::load($path);
    //         $worksheet = $spreadsheet->getActiveSheet();

    //         // Convert to array
    //         $rows = $worksheet->toArray();

    //         // Extract headers and data
    //         $headers = array_shift($rows);

    //         // Create an associative array for each row using the headers
    //         $formattedData = [];
    //         foreach ($rows as $row) {
    //             if (!$this->isEmptyRow($row)) {
    //                 $rowData = [];
    //                 foreach ($headers as $index => $header) {
    //                     $trimmedHeader = trim($header);
    //                     $value = $row[$index] ?? '';

    //                     // Process Unit Rate and Quantity
    //                     if ($trimmedHeader === 'Unit Rate') {
    //                         // Remove all non-numeric characters (e.g., "Rp 1.000.000" → 1000000)
    //                         $cleanValue = preg_replace('/[^0-9]/', '', $value);
    //                         $value = $cleanValue !== '' ? (float) $cleanValue : null;
    //                     } elseif ($trimmedHeader === 'Quantity') {
    //                         // Remove commas and convert to float (e.g., "1,000" → 1000)
    //                         $cleanValue = str_replace(',', '', $value);
    //                         $value = $cleanValue !== '' ? (float) $cleanValue : null;
    //                     }

    //                     $rowData[$trimmedHeader] = $value;
    //                 }
    //                 $formattedData[] = $rowData;
    //             }
    //         }

    //         // dd($formattedData);

    //         return response()->json([
    //             'success' => true,
    //             'data' => $formattedData,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to parse Excel file: ' . $e->getMessage(),
    //         ], 422);
    //     }
    // }

    public function parseExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            $file = $request->file('file');
            $path = $file->getRealPath();

            // Load the spreadsheet
            $spreadsheet = IOFactory::load($path);
            $worksheet = $spreadsheet->getActiveSheet();

            // Convert to array
            $rows = $worksheet->toArray();

            // Extract headers and data
            $headers = array_shift($rows);

            // Create an associative array for each row using the headers
            $formattedData = [];
            foreach ($rows as $row) {
                if (! $this->isEmptyRow($row)) {
                    $rowData = [];
                    foreach ($headers as $index => $header) {
                        $trimmedHeader = trim($header);
                        $value = $row[$index] ?? '';

                        // Process Unit Rate and Quantity
                        if ($trimmedHeader === 'Unit Rate') {
                            // Remove all non-numeric characters (e.g., "Rp 1.000.000" → 1000000)
                            $cleanValue = preg_replace('/[^0-9]/', '', $value);
                            $value = $cleanValue !== '' ? (float) $cleanValue : null;
                        } elseif ($trimmedHeader === 'Quantity') {
                            // Remove commas and convert to float (e.g., "1,000" → 1000)
                            $cleanValue = str_replace(',', '', $value);
                            $value = $cleanValue !== '' ? (float) $cleanValue : null;
                        }

                        $rowData[$trimmedHeader] = $value;
                    }

                    // Skip rows where "Komponen Biaya" exists but others are empty
                    if (
                        ! empty(trim($rowData['Komponen Biaya'] ?? '')) &&
                        trim($rowData['Unit'] ?? '') === '' &&
                        $rowData['Unit Rate'] === null &&
                        trim($rowData['Subtotal Harga'] ?? '') === ''
                    ) {
                        continue; // Skip this row
                    }

                    $formattedData[] = $rowData;
                }
            }

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to parse Excel file: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Check if a row is empty
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (! empty($cell)) {
                return false;
            }
        }

        return true;
    }

    public function kurs(Request $request)
    {
        $data = Currency::select('Currency', 'Value')->get();

        return ResponseFormatter::success($data, 'Success');
    }

    public function vendorEmailPIC(Request $request)
    {
        $vendor = Vendor::where('VendorNo', $request->VendorNo)->first();

        return ResponseFormatter::success($vendor->EmailPIC, 'Success');
    }

    public function printPDF($id)
    {
        $attachment = Attachment::where('id', $id)->where('NameType', 'FullApprove')->first();

        if (! $attachment) {
            return ResponseFormatter::error('Attachment not found', 404);
        }

        $pattern = '~/AppDigDat/(.*?)/[^/]+$~';

        // Match the pattern
        preg_match($pattern, $attachment->UrlPath, $matches);

        // Extract the desired path
        $desiredPath = $matches[1] ?? null;

        $folderPath = $desiredPath;
        $siteId = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 62)->first()?->Value;
        $folderName = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 63)->first()?->Value;

        if (empty($siteId) || empty($folderName) || empty($folderPath)) {
            Log::error('Error fetching SharePoint file: missing config', [
                'attachment_id' => $id,
                'has_site' => ! empty($siteId),
                'has_folder' => ! empty($folderName),
                'folderPath' => $folderPath,
            ]);

            return response()->json(['error' => 'SharePoint configuration incomplete'], 500);
        }

        // Construct the SharePoint file URL (encode tiap segmen agar '(' ')' spasi aman)
        $filePath = $folderPath.'/'.$attachment->AttchName;
        $enc = fn (string $p): string => implode('/', array_map('rawurlencode', explode('/', $p)));
        $relativePath = str_starts_with($filePath, 'ApprovalDoc/') ? substr($filePath, strlen('ApprovalDoc/')) : $filePath;
        // dd($filePath);

        // Coba beberapa varian path karena drive root bisa berupa library ApprovalDoc
        // (path relatif tanpa prefix) atau site drive (dengan prefix AppDigDat/).
        $candidates = array_values(array_unique(array_filter([
            $relativePath,
            $filePath,
            'AppDigDat/'.$filePath,
        ])));
        $urlsToTry = [];
        foreach ($candidates as $cp) {
            $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/lists/{$folderName}/drive/root:/{$enc($cp)}";
        }
        $urlsToTry[] = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root:/{$enc('AppDigDat/'.$filePath)}";

        // Fetch the file content using the access token
        $client = new Client;
        try {
            // Token GRAPH punya scope Sites.Read.All/Files.Read untuk SharePoint.
            // Token LOGIN minimal (User.Read) pasti 403 — hanya dipakai fallback.
            // NOTE: getToken(GRAPH) diam-diam fallback ke baris LOGIN bila baris GRAPH
            // tidak ada, jadi deteksi sumber token secara eksplisit untuk logging.
            $graphRow = Office365::for(Office365::PURPOSE_GRAPH);
            $loginRow = Office365::for(Office365::PURPOSE_LOGIN);
            $tokenService = app(\App\Services\Office365TokenService::class);
            $token = $tokenService->getToken(Office365::PURPOSE_GRAPH)
                ?? $tokenService->getToken(Office365::PURPOSE_LOGIN);
            $usedPurpose = ($graphRow && ! empty($graphRow->access_token)) ? 'graph' : 'login';

            if (! $token) {
                Log::error('Error fetching SharePoint file: no token', [
                    'attachment_id' => $id,
                    'has_graph_row' => (bool) $graphRow,
                    'has_login_row' => (bool) $loginRow,
                ]);

                return ResponseFormatter::error('SharePoint access token not available', 503);
            }

            // Decode klaim scp/roles JWT untuk log (tanpa membocorkan token).
            $tokenScopes = null;
            try {
                $parts = explode('.', $token);
                if (count($parts) === 3) {
                    $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                    $tokenScopes = $payload['scp'] ?? ($payload['roles'] ?? null);
                }
            } catch (\Throwable $ignored) {
            }
            Log::info('printPDF: SharePoint token selected', [
                'attachment_id' => $id,
                'used_purpose' => $usedPurpose,
                'graph_row_id' => $graphRow?->id,
                'login_row_id' => $loginRow?->id,
                'graph_expires' => $graphRow?->expires_at,
                'token_scopes' => $tokenScopes,
            ]);

            // 1) Ambil metadata untuk dapatkan @microsoft.graph.downloadUrl (lebih
            // toleran terhadap encoding dibanding direct :/content).
            $data = null;
            $lastStatus = null;
            $lastBody = null;
            $metaUrlUsed = null;
            foreach ($urlsToTry as $metaUrl) {
                try {
                    $metaResp = $client->get($metaUrl, [
                        'headers' => [
                            'Authorization' => 'Bearer '.$token,
                            'Accept' => 'application/json',
                        ],
                    ]);
                    if ($metaResp->getStatusCode() === 200) {
                        $tmp = json_decode((string) $metaResp->getBody(), true);
                        if (isset($tmp['@microsoft.graph.downloadUrl'])) {
                            $data = $tmp;
                            $metaUrlUsed = $metaUrl;
                            break;
                        }
                    }
                } catch (\GuzzleHttp\Exception\RequestException $e) {
                    $lastStatus = $e->getResponse()?->getStatusCode();
                    $lastBody = $e->getResponse() ? substr((string) $e->getResponse()->getBody(), 0, 1000) : null;
                    Log::warning('printPDF: SharePoint metadata try failed', [
                        'attachment_id' => $id,
                        'url' => $metaUrl,
                        'status' => $lastStatus,
                        'graph_body' => $lastBody,
                    ]);
                    continue;
                }
            }

            if (! isset($data['@microsoft.graph.downloadUrl'])) {
                Log::error('Error fetching SharePoint file: all metadata candidates failed', [
                    'attachment_id' => $id,
                    'tried' => $urlsToTry,
                    'used_purpose' => $usedPurpose,
                    'token_scopes' => $tokenScopes,
                    'status' => $lastStatus,
                    'graph_body' => $lastBody,
                ]);

                return response()->json(['error' => 'Failed to fetch file'], 500);
            }

            // 2) Download konten via downloadUrl (URL short-lived, tidak perlu Authorization).
            $fileResp = $client->get($data['@microsoft.graph.downloadUrl'], ['stream' => true]);
            $content = $fileResp->getBody();
            $contentType = $fileResp->getHeaderLine('Content-Type');

            // Return the file as a response
            return response($content, 200)
                ->header('Content-Type', $contentType ?: 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="'.$attachment->AttchName.'"');
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $status = $e->getResponse()?->getStatusCode();
            $body = $e->getResponse() ? substr((string) $e->getResponse()->getBody(), 0, 1000) : null;
            Log::error('Error fetching SharePoint file: '.$e->getMessage(), [
                'attachment_id' => $id,
                'tried' => $urlsToTry ?? [],
                'status' => $status,
                'graph_body' => $body,
            ]);

            return response()->json(['error' => 'Failed to fetch file'], 500);
        } catch (\Exception $e) {
            Log::error('Error fetching SharePoint file: '.$e->getMessage(), [
                'attachment_id' => $id,
                'tried' => $urlsToTry ?? [],
            ]);

            return response()->json(['error' => 'Failed to fetch file'], 500);
        }
    }

    // /**
    //  * Get detailed approval tracking for a specific project
    //  *
    //  * @param int $id Project ID
    //  * @return \Illuminate\Http\JsonResponse
    //  */
    // public function getProjectApprovalTracking($id)
    // {
    //     try {
    //         $project = Project::with([
    //             'beritaAcara',
    //             'beritaAcara.beritaAcaraApp' => function ($query) {
    //                 $query->whereNotNull('first_submitted_at');
    //             },
    //             'beritaAcara.beritaAcaraApp.baAppWfs' => function ($query) {
    //                 $query->whereNull('deleted_at')->orderBy('created_at');
    //             }
    //         ])->find($id);

    //         if (!$project) {
    //             return ResponseFormatter::error('Project not found', 404);
    //         }

    //         $approvalTrackingData = [];

    //         foreach ($project->beritaAcara as $beritaAcara) {
    //             if ($beritaAcara->beritaAcaraApp) {
    //                 $baApp = $beritaAcara->beritaAcaraApp;

    //                 // Get approval summary - READ ONLY (SAFE)
    //                 $approvalSummary = $this->readOnlyApprovalTracker->getApprovalSummary($baApp);

    //                 $approvalTrackingData[] = [
    //                     'berita_acara_id' => $beritaAcara->id,
    //                     'doc_num' => $beritaAcara->DocNum,
    //                     'ba_type' => $beritaAcara->BAType,
    //                     'doc_status' => $beritaAcara->DocStatus,
    //                     'progress_percent' => $beritaAcara->WorkProgressPercent,
    //                     'progress_value' => $beritaAcara->ProgressValue,
    //                     'approval_tracking' => $approvalSummary
    //                 ];
    //             }
    //         }

    //         $result = [
    //             'project_id' => $project->id,
    //             'project_name' => $project->ProjectName,
    //             'vendor_id' => $project->VendorId,
    //             'project_value' => $project->ProjectValue,
    //             'documents' => $approvalTrackingData,
    //             'summary' => [
    //                 'total_documents' => count($approvalTrackingData),
    //                 'pending_approvals' => collect($approvalTrackingData)->where('approval_tracking.approval_metrics.is_fully_approved', false)->count(),
    //                 'approved_documents' => collect($approvalTrackingData)->where('approval_tracking.approval_metrics.is_fully_approved', true)->count(),
    //                 'total_resubmissions' => collect($approvalTrackingData)->sum('approval_tracking.approval_metrics.resubmission_count'),
    //                 'average_approval_days' => collect($approvalTrackingData)
    //                     ->where('approval_tracking.approval_metrics.is_fully_approved', true)
    //                     ->avg('approval_tracking.approval_metrics.total_approval_days')
    //             ]
    //         ];

    //         return ResponseFormatter::success($result, 'Project approval tracking data retrieved successfully');

    //     } catch (\Exception $e) {
    //         Log::error("Error getting project approval tracking for Project ID: {$id}", [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString()
    //         ]);

    //         return ResponseFormatter::error('Failed to get project approval tracking data: ' . $e->getMessage(), 500);
    //     }
    // }

    // /**
    //  * Get approval statistics for admin dashboard
    //  *
    //  * @param Request $request
    //  * @return \Illuminate\Http\JsonResponse
    //  */
    // public function getAdminApprovalStatistics(Request $request)
    // {
    //     try {
    //         $auth = auth('api')->user();

    //         $validator = Validator::make($request->all(), [
    //             'date_from' => 'nullable|date',
    //             'date_to' => 'nullable|date|after_or_equal:date_from',
    //             'project_id' => 'nullable|exists:projects,id',
    //             'dept_id' => 'nullable|string',
    //             'ba_type' => 'nullable|in:BAPP,BAST'
    //         ]);

    //         if ($validator->fails()) {
    //             return ResponseFormatter::error('Validation failed: ' . $validator->errors()->first(), 422);
    //         }

    //         // Build base query
    //         $projectsQuery = Project::query();

    //         // Apply department filter based on user permissions
    //         if ($auth->id !== 1 && $auth->DeptId != 'PM') {
    //             $projectsQuery->where('DeptId', $auth->DeptId);
    //         } elseif ($request->filled('dept_id')) {
    //             $projectsQuery->where('DeptId', $request->dept_id);
    //         }

    //         // Apply project filter
    //         if ($request->filled('project_id')) {
    //             $projectsQuery->where('id', $request->project_id);
    //         }

    //         $projects = $projectsQuery->with([
    //             'beritaAcara.beritaAcaraApp' => function($query) use ($request) {
    //                 $query->whereNotNull('first_submitted_at');

    //                 if ($request->filled('date_from')) {
    //                     $query->where('first_submitted_at', '>=', $request->date_from);
    //                 }
    //                 if ($request->filled('date_to')) {
    //                     $query->where('first_submitted_at', '<=', $request->date_to . ' 23:59:59');
    //                 }
    //             },
    //             'beritaAcara' => function($query) use ($request) {
    //                 if ($request->filled('ba_type')) {
    //                     $query->where('BAType', $request->ba_type);
    //                 }
    //             }
    //         ])->get();

    //         // Collect all BaApps
    //         $baApps = collect();
    //         foreach ($projects as $project) {
    //             foreach ($project->beritaAcara as $beritaAcara) {
    //                 if ($beritaAcara->beritaAcaraApp) {
    //                     $baApps->push($beritaAcara->beritaAcaraApp);
    //                 }
    //             }
    //         }

    //         $statistics = [
    //             'admin_info' => [
    //                 'user_id' => $auth->id,
    //                 'dept_id' => $auth->DeptId,
    //                 'is_super_admin' => $auth->id === 1,
    //                 'is_pm' => $auth->DeptId === 'PM'
    //             ],
    //             'filter_applied' => [
    //                 'date_from' => $request->date_from,
    //                 'date_to' => $request->date_to,
    //                 'project_id' => $request->project_id,
    //                 'dept_id' => $request->dept_id,
    //                 'ba_type' => $request->ba_type
    //             ],
    //             'total_projects' => $projects->count(),
    //             'total_documents' => $baApps->count(),
    //             'fully_approved' => $baApps->where('is_fully_approved', true)->count(),
    //             'pending_approval' => $baApps->where('is_fully_approved', false)->count(),
    //             'with_resubmissions' => $baApps->where('resubmission_count', '>', 0)->count(),
    //             'average_approval_days' => $baApps->where('is_fully_approved', true)->avg('total_approval_days'),
    //             'total_resubmissions' => $baApps->sum('resubmission_count'),
    //             'approval_rate' => $baApps->count() > 0
    //                 ? round(($baApps->where('is_fully_approved', true)->count() / $baApps->count()) * 100, 2)
    //                 : 0,
    //             'by_department' => $projects->groupBy('DeptId')->map(function($deptProjects, $deptId) {
    //                 $deptBaApps = collect();
    //                 foreach ($deptProjects as $project) {
    //                     foreach ($project->beritaAcara as $beritaAcara) {
    //                         if ($beritaAcara->beritaAcaraApp) {
    //                             $deptBaApps->push($beritaAcara->beritaAcaraApp);
    //                         }
    //                     }
    //                 }

    //                 return [
    //                     'dept_id' => $deptId,
    //                     'projects' => $deptProjects->count(),
    //                     'documents' => $deptBaApps->count(),
    //                     'approved' => $deptBaApps->where('is_fully_approved', true)->count(),
    //                     'pending' => $deptBaApps->where('is_fully_approved', false)->count(),
    //                     'avg_days' => $deptBaApps->where('is_fully_approved', true)->avg('total_approval_days')
    //                 ];
    //             })->values(),
    //             'by_document_type' => [
    //                 'BAPP' => [
    //                     'total' => $baApps->filter(function($ba) {
    //                         return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAPP';
    //                     })->count(),
    //                     'approved' => $baApps->filter(function($ba) {
    //                         return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAPP' && $ba->is_fully_approved;
    //                     })->count()
    //                 ],
    //                 'BAST' => [
    //                     'total' => $baApps->filter(function($ba) {
    //                         return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAST';
    //                     })->count(),
    //                     'approved' => $baApps->filter(function($ba) {
    //                         return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAST' && $ba->is_fully_approved;
    //                     })->count()
    //                 ]
    //             ]
    //         ];

    //         return ResponseFormatter::success($statistics, 'Admin approval statistics retrieved successfully');

    //     } catch (\Exception $e) {
    //         Log::error("Error getting admin approval statistics", [
    //             'user_id' => $auth->id ?? 'unknown',
    //             'error' => $e->getMessage()
    //         ]);

    //         return ResponseFormatter::error('Failed to get admin approval statistics: ' . $e->getMessage(), 500);
    //     }
    // }

    /**
     * Update email (dan nama) Approver pada Berita Acara yang sudah Full Approval (Checker, Depthead, Divhead, Director, dll.)
     * Khusus role System Admin. Otomatis re-generate PDF FullApprove dan update ke SharePoint.
     */
    public function updateCheckerEmail(Request $request, $baAppId)
    {
        $user = auth()->user();
        if (! $user || ! $user->roles()->where('slug', 'system-admin')->exists()) {
            return ResponseFormatter::error(null, 'Hanya System Admin yang memiliki akses mengubah data approval.', 403);
        }

        $validator = Validator::make($request->all(), [
            'wf_id' => 'nullable|integer',
            'new_email' => 'required|email|max:100',
            'new_name' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 'Validasi input gagal.', 422);
        }

        $baApp = BaApp::with(['baAppWfs', 'customSteps'])->find($baAppId);
        if (! $baApp) {
            return ResponseFormatter::error(null, 'Data Berita Acara App tidak ditemukan.', 404);
        }

        $beritaAcara = BeritaAcara::with(['project', 'worksheetBa'])->find($baApp->berita_acara_id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Data Berita Acara tidak ditemukan.', 404);
        }

        $project = $beritaAcara->project ?? Project::find($baApp->project_id);
        if (! $project) {
            return ResponseFormatter::error(null, 'Data Project tidak ditemukan.', 404);
        }

        $wfId = $request->input('wf_id');
        $newEmail = trim($request->input('new_email'));
        $newName = $request->filled('new_name') ? trim($request->input('new_name')) : null;
        $reason = $request->input('reason', '-');

        DB::beginTransaction();
        try {
            $updatedWfCount = 0;
            $oldEmails = [];

            // 1. Update di ba_app_wfs (jika ada wf_id spesifik, update baris tersebut; jika tidak, update checker)
            if ($wfId) {
                $targetWfs = BaAppWf::where('ba_app_id', $baApp->id)->where('id', $wfId)->get();
            } else {
                $targetWfs = BaAppWf::where('ba_app_id', $baApp->id)
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(ApprovalLevel) LIKE ?', ['%checker%'])
                          ->orWhereRaw('LOWER(ApprovalLevel) LIKE ?', ['%reviewer%']);
                    })
                    ->get();
            }

            foreach ($targetWfs as $wf) {
                $oldEmails[] = $wf->Approver;
                $updateData = ['Approver' => $newEmail];
                if ($newName) {
                    $updateData['ApproverName'] = $newName;
                }
                // JANGAN UBAH Action atau ActionDate
                $wf->update($updateData);
                $updatedWfCount++;
            }

            // 2. Jika alur CUSTOM, update ba_app_custom_steps
            if ($baApp->approval_mode === 'CUSTOM') {
                $customStepsQuery = BaAppCustomStep::where('ba_app_id', $baApp->id);
                if ($wfId) {
                    $customStepsQuery->where('id', $wfId);
                } else {
                    $customStepsQuery->where(function ($q) {
                        $q->whereRaw('LOWER(level_code) LIKE ?', ['%checker%'])
                          ->orWhereRaw('LOWER(level_label) LIKE ?', ['%checker%'])
                          ->orWhereRaw('LOWER(level_code) LIKE ?', ['%reviewer%'])
                          ->orWhereRaw('LOWER(level_label) LIKE ?', ['%reviewer%']);
                    });
                }
                $customSteps = $customStepsQuery->get();

                foreach ($customSteps as $step) {
                    $oldEmails[] = $step->approver_email;
                    $stepUpdate = ['approver_email' => $newEmail];
                    if ($newName) {
                        $stepUpdate['approver_name'] = $newName;
                    }
                    $step->update($stepUpdate);
                    $updatedWfCount++;
                }
            }

            // 3. Update kolom string Approvers di ba_apps tanpa mengubah status completed
            $oldApprovers = $baApp->Approvers ?? '';
            $newApprovers = $oldApprovers;
            $uniqueOld = array_filter(array_unique($oldEmails));

            if (!empty($uniqueOld)) {
                foreach ($uniqueOld as $oldE) {
                    if (!empty($oldE)) {
                        $newApprovers = str_ireplace($oldE, $newEmail, $newApprovers);
                    }
                }
            } else {
                $newApprovers = $newEmail . ';' . $oldApprovers;
            }

            // Pastikan ApprovalStatus dan is_fully_approved TIDAK BERUBAH
            BaApp::where('id', $baApp->id)->update([
                'Approvers' => $newApprovers,
                'UpdatedBy' => $user->username ?? $user->name ?? 'SYS_ADMIN',
            ]);

            // 4. Opsi B: Sinkronisasi ke Master Orchart Approval jika sync_orchart = true
            $orchartUpdated = false;
            if ($request->boolean('sync_orchart') && !empty($project->DeptId)) {
                $targetLvl = '';
                if ($wfId && isset($targetWfs[0])) {
                    $targetLvl = strtolower($targetWfs[0]->ApprovalLevel ?? '');
                } else {
                    $targetLvl = 'checker';
                }

                $deptOrchart = OrchartApproval::where('DeptId', $project->DeptId)->first();
                if ($deptOrchart) {
                    if (str_contains($targetLvl, 'checker') || str_contains($targetLvl, 'reviewer')) {
                        // Update kolom Checker pada orchart_approvals departemen terkait
                        $currChecker = $deptOrchart->Checker ?? '';
                        if (!empty($currChecker)) {
                            foreach ($uniqueOld as $oldE) {
                                $currChecker = str_ireplace($oldE, $newEmail, $currChecker);
                            }
                        } else {
                            $currChecker = $newEmail;
                        }
                        $deptOrchart->update(['Checker' => $currChecker]);
                        $orchartUpdated = true;
                    } elseif (str_contains($targetLvl, 'depthead') || str_contains($targetLvl, 'dept_head') || str_contains($targetLvl, 'dept head')) {
                        // Update record Depthead
                        $depthead = OrchartApproval::where('id', $deptOrchart->ReportTo)
                            ->where('Position', 'DeptHead')
                            ->first();
                        if ($depthead) {
                            $updateDept = ['Email' => $newEmail];
                            if ($newName) $updateDept['Name'] = $newName;
                            $depthead->update($updateDept);
                            $orchartUpdated = true;
                        }
                    } elseif (str_contains($targetLvl, 'divhead') || str_contains($targetLvl, 'div_head') || str_contains($targetLvl, 'div head')) {
                        // Update record Divhead
                        $depthead = OrchartApproval::where('id', $deptOrchart->ReportTo)->first();
                        if ($depthead) {
                            $divhead = OrchartApproval::where('id', $depthead->ReportTo)
                                ->where('Position', 'DivHead')
                                ->first();
                            if ($divhead) {
                                $updateDiv = ['Email' => $newEmail];
                                if ($newName) $updateDiv['Name'] = $newName;
                                $divhead->update($updateDiv);
                                $orchartUpdated = true;
                            }
                        }
                    } elseif (str_contains($targetLvl, 'director')) {
                        // Update record Director
                        $depthead = OrchartApproval::where('id', $deptOrchart->ReportTo)->first();
                        if ($depthead) {
                            $divhead = OrchartApproval::where('id', $depthead->ReportTo)->first();
                            if ($divhead) {
                                $director = OrchartApproval::where('id', $divhead->ReportTo)
                                    ->where('Position', 'Director')
                                    ->first();
                                if ($director) {
                                    $updateDir = ['Email' => $newEmail];
                                    if ($newName) $updateDir['Name'] = $newName;
                                    $director->update($updateDir);
                                    $orchartUpdated = true;
                                }
                            }
                        }
                    }
                }
            }

            // Audit log
            Log::info('Approver email/name updated on fully approved Berita Acara', [
                'ba_app_id' => $baApp->id,
                'berita_acara_id' => $beritaAcara->id,
                'doc_num' => $beritaAcara->DocNum,
                'admin_user' => $user->username ?? $user->email,
                'old_emails' => $uniqueOld,
                'new_email' => $newEmail,
                'new_name' => $newName,
                'reason' => $reason,
                'sync_orchart' => $request->boolean('sync_orchart'),
                'orchart_updated' => $orchartUpdated,
                'updated_wfs' => $updatedWfCount,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal mengupdate approver email', [
                'ba_app_id' => $baAppId,
                'error' => $e->getMessage(),
            ]);
            return ResponseFormatter::error(null, 'Gagal mengupdate approver: ' . $e->getMessage(), 500);
        }

        // Reload fresh data baApp beserta baAppWfs
        $baApp->refresh();
        $baApp->load(['baAppWfs', 'customSteps']);
        $baApp->ensureApproversLoaded();

        return ResponseFormatter::success([
            'ba_app' => $baApp,
        ], 'Data approver berhasil diperbarui. Silakan klik tombol Regenerate PDF jika ingin memperbarui berkas.');
    }

    /**
     * Endpoint khusus Super Admin untuk me-regenerate berkas PDF Full Approve Berita Acara & upload ke SharePoint.
     */
    public function regenerateFullApprovePdf(Request $request, $baId)
    {
        $user = auth()->user();
        if (! $user || ! $user->roles()->where('slug', 'system-admin')->exists()) {
            return ResponseFormatter::error(null, 'Hanya System Admin yang memiliki akses me-regenerate dokumen PDF.', 403);
        }

        $beritaAcara = BeritaAcara::with(['project', 'worksheetBa'])->find($baId);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Data Berita Acara tidak ditemukan.', 404);
        }

        $project = $beritaAcara->project;
        if (! $project) {
            return ResponseFormatter::error(null, 'Data Project tidak ditemukan.', 404);
        }

        try {
            $pdfService = app(PdfGeneratorService::class);
            $generated = $pdfService->generateBeritaAcaraPdf($beritaAcara, $project);
            $pdfPath = $generated['filePath'];

            if (! file_exists($pdfPath)) {
                return ResponseFormatter::error(null, 'Gagal menghasilkan berkas PDF.', 500);
            }

            $fileContent = file_get_contents($pdfPath);
            $filename = basename($pdfPath);

            // Buat folderPath resmi BAPPBAST (Dilarang TimeSheet!)
            $yearFolder = date('y', strtotime($beritaAcara->created_at ?? now()));
            $docClean = str_replace('/', '', $beritaAcara->DocNum);
            $folderPath = 'ApprovalDoc/BAPPBAST/' . $yearFolder . '/' . $project->VendorId . $project->Abbreviation . '/' . $docClean;

            $spService = app(SharePointUploadService::class);
            $sharepointResult = $spService->uploadToSharePoint(
                $fileContent,
                $filename,
                $folderPath,
                $beritaAcara->id,
                'FullApprove'
            );

            if (file_exists($pdfPath)) {
                @unlink($pdfPath);
            }

            Log::info('Berita Acara PDF regenerated manually by Super Admin', [
                'berita_acara_id' => $beritaAcara->id,
                'doc_num' => $beritaAcara->DocNum,
                'admin_user' => $user->username ?? $user->email,
                'sharepoint_result' => $sharepointResult,
            ]);

            return ResponseFormatter::success([
                'sharepoint' => $sharepointResult,
            ], 'Dokumen PDF berhasil di-regenerate ulang dan diunggah ke SharePoint.');

        } catch (\Exception $e) {
            Log::error('Error manual regenerate PDF Berita Acara', [
                'berita_acara_id' => $baId,
                'error' => $e->getMessage(),
            ]);
            return ResponseFormatter::error(null, 'Gagal me-regenerate PDF: ' . $e->getMessage(), 500);
        }
    }
}
