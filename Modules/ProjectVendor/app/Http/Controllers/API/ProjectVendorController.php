<?php

namespace Modules\ProjectVendor\Http\Controllers\API;

use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\BeritaAcaraSummary;
use App\Models\Attachment;
use App\Models\Currency;
use App\Models\MasterLookupValue;
use App\Models\MasterMatrixApproval;
use App\Models\Office365;
use App\Models\AppSetting;
use App\Models\Project;
use App\Models\WorksheetBa;
use App\Models\WorksheetProject;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Resources\BeritaAcaraResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\WorksheetProjectResource;
use App\Services\ApprovalTrackingService;
use App\Traits\ModelLog;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use setasign\Fpdi\Fpdi;
use Modules\ProjectVendor\Services\BeritaAcaraService;
use Modules\ProjectVendor\Services\DocumentDraftService;
use Modules\ProjectVendor\Services\SharePointService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProjectVendorController extends Controller
{
    use ModelLog;

    /**
     * NameType untuk draft hasil generate otomatis (print -> TTD basah -> upload).
     */
    public const DRAFT_NAMETYPE = 'draft_bapp_bast';

    /**
     * NameType mandatory: scancopy draft yang sudah ditandatangani basah PIC vendor.
     * Wajib ada sebelum Submit for Approval.
     */
    public const SIGNED_NAMETYPE = 'signed_bapp_bast';

    /**
     * Alias NameType dari frontend -> NameType canonical di tabel attachments.
     */
    public const UPLOAD_NAMETYPE_ALIASES = [
        'signedBappBast'  => self::SIGNED_NAMETYPE,
        'signed_bapp_bast' => self::SIGNED_NAMETYPE,
        'dokumenSigned'   => self::SIGNED_NAMETYPE,
        'draft_bapp_bast' => self::DRAFT_NAMETYPE,
    ];

    /**
     * Aturan validasi upload per NameType (dicerminkan dari batas frontend).
     * PDF wajib karena hasil upload digabung via FPDI saat Submit.
     */
    public const UPLOAD_RULES = [
        'appSCurvedFile'      => ['pdf', 3072],
        'dokumentasiProgress' => ['pdf', 3072],
        'rincianProgress'     => ['pdf', 3072],
        'dokumenScan'         => ['pdf', 10240],
        'signedBappBast'      => ['pdf', 10240],
        'otherDokumen'        => ['pdf,docx,xlsx,zip', 51200],
        'dokumenGuarantee'    => ['pdf,docx,xlsx', 51200],
    ];

    protected ApprovalTrackingService $approvalTracker;
    protected BeritaAcaraService $beritaAcaraService;
    protected SharePointService $sharePointService;
    protected ?DocumentDraftService $documentDraftService = null;

    public function __construct(
        ApprovalTrackingService $approvalTracker,
        BeritaAcaraService $beritaAcaraService,
        SharePointService $sharePointService,
        ?DocumentDraftService $documentDraftService = null
    ) {
        $this->approvalTracker     = $approvalTracker;
        $this->beritaAcaraService = $beritaAcaraService;
        $this->sharePointService  = $sharePointService;
        $this->documentDraftService = $documentDraftService ?? (class_exists(DocumentDraftService::class) ? new DocumentDraftService() : null);
    }

    public function index(Request $request)
    {
        $authVendor = auth('api')->user();

        $data = BeritaAcara::query()->with([
            'project',
            'beritaAcaraApp',
            'worksheetBa',
            'worksheetBa.worksheetProjects',
            'beritaAcaraApp.baAppWfs',
            'beritaAcaraApp.customSteps',
            'beritaAcaraApp.customFlow',
            'beritaAcaraApp.historyBaAppWfs',
            'summary',
            'attachments',
        ])->whereHas('project', function ($query) use ($authVendor) {
            $query->where('VendorId', $this->currentVendorIdentifier($authVendor))
                ->where('stsDraft', 0);
        });

        if ($request->search) {
            $search = trim($request->search);
            $data->where(function ($q) use ($search) {
                $q->where('DocNum', 'like', '%' . $search . '%')
                    ->orWhereHas('project', function ($pq) use ($search) {
                        $pq->where('ProjectName', 'like', '%' . $search . '%')
                            ->orWhere('PRNum', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('worksheetBa', function ($wq) use ($search) {
                        $wq->where('PONum', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->id) {
            $authVendor = auth('api')->user();

            $data = BeritaAcara::with([
                'project',
                'project.beritaAcara' => function ($query) {
                    $query->whereHas('beritaAcaraApp', function ($q) {
                        $q->where('ApprovalStatus', 'Approved');
                    })->with([
                        'beritaAcaraApp' => function ($q) {
                            $q->where('ApprovalStatus', 'Approved');
                        },
                    ]);
                },
                'beritaAcaraApp',
                'worksheetBa',
                'worksheetBa.worksheetProjects',
                'projectPos',
                'beritaAcaraApp.baAppWfs',
                'beritaAcaraApp.customSteps',
                'beritaAcaraApp.customFlow',
                'summary',
            ])
                ->whereHas('project', function ($query) use ($authVendor) {
                    $query->where('VendorId', $this->currentVendorIdentifier($authVendor))
                        ->where('stsDraft', 0);
                })
                ->find($request->id);

            if ($data) {
                $data->beritaAcaraApp?->ensureApproversLoaded();

                return ResponseFormatter::success(
                    $data,
                    'Berhasil mengambil data',
                    BeritaAcaraResource::class
                );
            } else {
                return ResponseFormatter::error(null, 'Data not found', 404);
            }
        }

        if ($request->filter && $request->direction) {
            // Whitelist kolom agar tidak ada identifier arbitrer dari request
            $allowedSorts = ['id', 'DocNum', 'BAType', 'DocStatus', 'ProgressValue',
                'WorkProgressPercent', 'NilaiTagihan', 'created_at', 'updated_at'];

            if (in_array($request->filter, $allowedSorts, true)) {
                $direction = strtolower($request->direction) === 'asc' ? 'asc' : 'desc';
                $data->orderBy($request->filter, $direction);
            }
        }

        $paginatedData = $data->paginate($request->load ?? 10);

        $paginatedData->getCollection()->each(function ($ba) {
            $ba->beritaAcaraApp?->ensureApproversLoaded();
        });

        return ResponseFormatter::success(
            $paginatedData,
            'Berhasil mengambil data',
            BeritaAcaraResource::class
        );
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'WorkProgressPercent'   => 'required',
                'PICName'               => 'required',
                'PICAddress'            => 'required',
                'PICPosition'           => 'required',
                'BAType'                => 'required',
                'ProgressValue'         => 'required',
                'is_progress_pekerjaan' => 'nullable|integer|in:0,1',
            ]);
            if ($validator->fails()) {
                return $this->validationErrorResponse($validator);
            }

            $project = Project::findOrFail($request->idProject);
            $this->authorizeProject($project);

            DB::beginTransaction();
            try {
                $this->updateProjectPIC($project, $request);

                $docNum              = $this->generateDocNum($project, $request->BAType);
                $WorkProgressPercent = $this->getWorkProgressPercent($request, $project->id);
                $ProgressValue       = $this->getProgressValue($request, $project->id);
                $WithDeviasi         = $request->WithDeviasi ? 1 : 0;

                $beritaAcara = BeritaAcara::create([
                    'project_id'            => $project->id,
                    'po_id'                 => null,
                    'WithDeviasi'           => $WithDeviasi,
                    'KetDeviasi'            => $request->KetDeviasi,
                    'BAType'                => $request->BAType,
                    'DocNum'                => $docNum,
                    'DocStatus'             => $request->type,
                    'ProgressValue'         => $ProgressValue,
                    'WorkProgressPercent'   => $WorkProgressPercent,
                    'is_progress_pekerjaan' => $request->has('is_progress_pekerjaan') ? (int) $request->is_progress_pekerjaan : null,
                    'NilaiTagihan'          => $request->NilaiTagihan ?? 0,
                    'PotonganUangMuka'      => $request->PotonganUangMuka ?? 0,
                    'PotonganRetensi'       => $request->PotonganRetensi ?? 0,
                    'isAdjusmentActive'     => filter_var($request->isAdjusmentActive, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                    'adjusment'             => $request->adjusment ?? 0,
                    'adjusmentMode'         => $request->adjusmentMode ?? 'plus',
                    'CreatedBy'             => auth('api')->user()->name,
                ]);

                if ($request->BAType == 'BAST' && $request->filled('berita_acara_summary')) {
                    $this->saveBeritaAcaraSummary($beritaAcara, $request->berita_acara_summary);
                }

                $this->createBeritaAcaraApp($beritaAcara, $project, $docNum);

                $worksheetBA = $this->saveWorksheetBA($beritaAcara, $request->worksheet_projects);

                if ($request->type == 'Draft') {
                    $beritaAcara->beritaAcaraApp()->update(['ApprovalStatus' => 'Draft']);
                    DB::commit();

                    return ResponseFormatter::success([
                        'project'      => $project,
                        'berita_acara' => $beritaAcara,
                        'worksheet_ba' => $worksheetBA,
                    ], 'Data berhasil ditambahkan');
                } elseif ($request->type == 'Submit') {
                    $baApp = $beritaAcara->beritaAcaraApp;
                    $baApp->update(['ApprovalStatus' => 'Submit']);
                    $this->trackApprovalSubmission($baApp, $beritaAcara);
                    DB::commit();

                    return ResponseFormatter::success([
                        'project'           => $project,
                        'berita_acara'      => $beritaAcara,
                        'worksheet_ba'      => $worksheetBA,
                        'approval_tracking' => [
                            'first_submitted_at'  => $baApp->first_submitted_at,
                            'total_approval_days' => $baApp->total_approval_days ?? 0,
                            'resubmission_count'  => $baApp->resubmission_count ?? 0,
                            'is_fully_approved'   => $baApp->is_fully_approved ?? false,
                        ],
                    ], 'Data berhasil ditambahkan dan disubmit for approval');
                } else {
                    DB::rollBack();
                    return ResponseFormatter::error(null, "Invalid type: {$request->type}. Allowed values are Draft or Submit", 422);
                }
            } catch (\Exception $inner) {
                DB::rollBack();
                throw $inner;
            }
        } catch (ModelNotFoundException $e) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage(), 'Internal error', 500);
        }
    }

    private function validationErrorResponse($validator)
    {
        return response()->json([
            'error'   => true,
            'message' => 'Validation error',
            'data'    => $validator->errors(),
        ], 422);
    }

    /**
     * Identitas vendor dari user yang login.
     * Model Vendor menyimpan kolom 'UserName', model User (internal) 'username'.
     */
    private function currentVendorIdentifier($auth): string
    {
        if (! $auth) {
            return '';
        }

        return trim((string) ($auth->UserName ?? $auth->username ?? ''));
    }

    private function isInternalAdmin($auth): bool
    {
        if (! $auth) {
            return false;
        }

        if ((int) ($auth->id ?? 0) === 1) {
            return true;
        }

        if (strtolower(trim((string) ($auth->username ?? ''))) === 'admin') {
            return true;
        }

        $dept = strtoupper(trim((string) ($auth->DeptId ?? '')));

        return in_array($dept, ['PM', 'ADMIN'], true);
    }

    /**
     * Pastikan project yang diakses milik vendor yang login (atau internal admin).
     */
    private function authorizeProject(Project $project): void
    {
        $auth = auth('api')->user();

        if ($this->isInternalAdmin($auth)) {
            return;
        }

        $identifier = $this->currentVendorIdentifier($auth);

        abort_unless(
            $identifier !== '' && strcasecmp($identifier, (string) $project->VendorId) === 0,
            403,
            'Unauthorized access to this document.'
        );
    }

    private function authorizeBeritaAcara(BeritaAcara $beritaAcara): void
    {
        $project = $beritaAcara->relationLoaded('project')
            ? $beritaAcara->project
            : Project::find($beritaAcara->project_id);

        abort_unless($project !== null, 404, 'Project not found');

        $this->authorizeProject($project);
    }

    /**
     * Cek apakah scancopy TTD basah (mandatory) sudah diupload.
     */
    private function hasMandatorySigned(int $beritaAcaraId): bool
    {
        return Attachment::where('berita_acara_id', $beritaAcaraId)
            ->where('NameType', self::SIGNED_NAMETYPE)
            ->exists();
    }

    /**
     * Normalisasi alias NameType dari frontend ke nilai canonical attachments.
     */
    private function normalizeNameType(?string $nameType): string
    {
        if ($nameType === null || $nameType === '') {
            return 'otherDokumen';
        }

        return self::UPLOAD_NAMETYPE_ALIASES[$nameType] ?? $nameType;
    }

    /**
     * Kembalikan error 422 bila mandatory signed belum ada.
     * Dipakai sebelum Submit / approval (tanpa ubah routing).
     */
    private function requireMandatorySigned(int $beritaAcaraId): ?\Illuminate\Http\JsonResponse
    {
        if (! $this->hasMandatorySigned($beritaAcaraId)) {
            return ResponseFormatter::error(
                null,
                'Dokumen mandatory belum lengkap: upload scancopy draft BAPP/BAST yang sudah ditandatangani basah PIC vendor (signed_bapp_bast).',
                422
            );
        }

        return null;
    }

    private function updateProjectPIC($project, $request)
    {
        $project->update([
            'PICName'     => $request->PICName,
            'PICPosition' => $request->PICPosition,
            'PICAddress'  => $request->PICAddress,
        ]);
    }

    private function generateDocNum($project, $BAType)
    {
        $projectName = collect(explode(' ', $project->ProjectName))
            ->map(fn($word) => substr($word, 0, 1))
            ->implode('');
        $lastDoc = BeritaAcara::where('project_id', $project->id)
            ->where('BAType', $BAType)
            ->orderByDesc('id')
            ->first();
        if ($lastDoc) {
            preg_match('/' . preg_quote($BAType, '/') . '-(\d+)/', $lastDoc->DocNum, $matches);
            $lastNumber = isset($matches[1]) ? intval($matches[1]) : 1;
            $AutoNumberBAPP = $lastNumber + 1;

            return $project->Company . '/' . $BAType . '-' . $AutoNumberBAPP . '/' . $project->Abbreviation . '/' . $projectName . '/' . date('m') . '/' . date('y');
        }

        return $project->Company . '/' . $BAType . '-1/' . $project->Abbreviation . '/' . $projectName . '/' . date('m') . '/' . date('y');
    }

    private function getWorkProgressPercent($request, $projectId)
    {
        if (! empty($request->WorkProgressPercent)) {
            return $request->WorkProgressPercent;
        }
        $approvedBAPPs = BeritaAcara::where('project_id', $projectId)
            ->where('BAType', 'BAPP')
            ->whereHas('beritaAcaraApp', fn($q) => $q->where('ApprovalStatus', 'Approved'))
            ->get();
        $totalBAPPPercent = $approvedBAPPs->sum('WorkProgressPercent');

        return $totalBAPPPercent > 0 ? round($totalBAPPPercent, 2) : 0;
    }

    private function getProgressValue($request, $projectId)
    {
        if (! empty($request->ProgressValue)) {
            return $request->ProgressValue;
        }
        $approvedBAPPs = BeritaAcara::where('project_id', $projectId)
            ->where('BAType', 'BAPP')
            ->whereHas('beritaAcaraApp', fn($q) => $q->where('ApprovalStatus', 'Approved'))
            ->get();
        $totalProgressValue = $approvedBAPPs->sum('ProgressValue');

        return $totalProgressValue > 0 ? round($totalProgressValue, 2) : 0;
    }

    private function saveBeritaAcaraSummary($beritaAcara, $summary)
    {
        $beritaAcara->summary()->create([
            'nilai_retensi'         => $summary['nilai_retensi'] ?? 0,
            'total_nilai'           => $summary['potongan_retensi'] ?? $summary['total_nilai'] ?? 0,
            'total_nilai_pekerjaan' => $summary['nilai_bast'] ?? $summary['total_nilai_pekerjaan'] ?? 0,
        ]);
    }

    private function createBeritaAcaraApp($beritaAcara, $project, $docNum)
    {
        $beritaAcara->beritaAcaraApp()->create([
            'project_id'      => $project->id,
            'ApprovalName'    => '-',
            'CreatedBy'       => auth('api')->user()->name,
            'DocNum'          => $docNum,
            'ApprovalStatus'  => '-',
            'Approvers'       => '-',
            'berita_acara_id' => $beritaAcara->id,
        ]);
    }

    private function saveWorksheetBA($beritaAcara, $worksheetProjects)
    {
        $worksheetBA = [];
        if (! empty($worksheetProjects) && is_array($worksheetProjects)) {
            foreach ($worksheetProjects as $worksheet_project) {
                $PONum = $worksheet_project['PONum'] ?? null;
                $worksheetBA[] = WorksheetBa::create([
                    'berita_acara_id'      => $beritaAcara->id,
                    'PONum'                => $PONum,
                    'worksheet_project_id' => $worksheet_project['id'],
                    'Invoice'              => $worksheet_project['Invoice'] ?? 0,
                    'Realisation'          => $worksheet_project['Realisation'] ?? 0,
                    'CreatedBy'            => auth('api')->user() ? auth('api')->user()->name : 'System',
                ]);
            }
        }

        $this->applyPreviousAdjustments($beritaAcara);

        return $worksheetBA;
    }

    private function applyPreviousAdjustments(BeritaAcara $beritaAcara): void
    {
        $previousAdjustedBAs = BeritaAcara::where('project_id', $beritaAcara->project_id)
            ->where('BAType', $beritaAcara->BAType)
            ->where('id', '<', $beritaAcara->id)
            ->where('isAdjusmentActive', 1)
            ->where('adjusment', '>', 0)
            ->whereIn('adjusmentMode', ['plus', 'minus'])
            ->whereHas('beritaAcaraApp', fn($q) => $q->where('ApprovalStatus', 'Approved'))
            ->get();

        $activeSourceBaIds = $previousAdjustedBAs->pluck('id')->toArray();

        WorksheetBa::where('berita_acara_id', $beritaAcara->id)
            ->where('is_adjusment', 1)
            ->whereNotIn('source_ba_id', $activeSourceBaIds)
            ->delete();

        if ($previousAdjustedBAs->isEmpty()) {
            return;
        }

        $currentPONums = WorksheetBa::where('berita_acara_id', $beritaAcara->id)
            ->where('is_adjusment', 0)
            ->pluck('PONum')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        foreach ($previousAdjustedBAs as $adjustedBA) {
            $adjusmentValue = floatval($adjustedBA->adjusment);
            $mode = $adjustedBA->adjusmentMode;

            $uniquePONums = WorksheetBa::where('berita_acara_id', $adjustedBA->id)
                ->pluck('PONum')
                ->filter()
                ->unique()
                ->values();

            if ($uniquePONums->isEmpty()) {
                continue;
            }

            $jumlahPO = $uniquePONums->count();
            $adjusmentPerPO = $adjusmentValue / $jumlahPO;

            foreach ($uniquePONums as $poNum) {
                if (!in_array($poNum, $currentPONums)) {
                    continue;
                }

                $worksheetBaRows = WorksheetBa::where('berita_acara_id', $adjustedBA->id)
                    ->where('PONum', $poNum)
                    ->get();

                foreach ($worksheetBaRows as $wbRow) {
                    $worksheetProjectId = $wbRow->worksheet_project_id;
                    $worksheetProject = WorksheetProject::find($worksheetProjectId);
                    if (!$worksheetProject) continue;

                    $unitPrice = floatval($worksheetProject->UnitPriceRP);
                    if ($unitPrice == 0) continue;

                    $realisasiDelta = $adjusmentPerPO / $unitPrice;
                    if ($mode === 'minus') {
                        $realisasiDelta = -$realisasiDelta;
                    }

                    $existingAdj = WorksheetBa::where('berita_acara_id', $beritaAcara->id)
                        ->where('worksheet_project_id', $worksheetProjectId)
                        ->where('PONum', $poNum)
                        ->where('is_adjusment', 1)
                        ->where('source_ba_id', $adjustedBA->id)
                        ->first();

                    if ($existingAdj) {
                        $existingAdj->update(['Realisation' => $realisasiDelta]);
                    } else {
                        WorksheetBa::create([
                            'berita_acara_id'      => $beritaAcara->id,
                            'worksheet_project_id' => $worksheetProjectId,
                            'PONum'                => $poNum,
                            'Realisation'          => $realisasiDelta,
                            'Invoice'              => 0,
                            'is_adjusment'         => 1,
                            'source_ba_id'         => $adjustedBA->id,
                            'CreatedBy'            => auth('api')->user() ? auth('api')->user()->name : 'System',
                        ]);
                    }
                }
            }
        }
    }

    private function trackApprovalSubmission($baApp, $beritaAcara)
    {
        try {
            $approvalMetrics = $this->approvalTracker->trackSubmission($baApp);
            Log::info('BeritaAcara submitted with approval tracking', [
                'berita_acara_id'    => $beritaAcara->id,
                'ba_app_id'          => $baApp->id,
                'doc_num'            => $beritaAcara->DocNum,
                'first_submitted_at' => $approvalMetrics['first_submitted_at'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track approval submission', [
                'berita_acara_id' => $beritaAcara->id,
                'ba_app_id'       => $baApp->id,
                'error'           => $e->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'WorkProgressPercent' => 'required',
                'PICName'             => 'required',
                'PICAddress'          => 'required',
                'PICPosition'         => 'required',
                'BAType'              => 'required',
                'ProgressValue'       => 'required',
            ]);
            if ($validator->fails()) {
                return $this->validationErrorResponse($validator);
            }

            $beritaAcara = BeritaAcara::with('project')->find($request->idBeritaAcara);
            if (! $beritaAcara) {
                return ResponseFormatter::error(null, 'Berita Acara not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            // Gate keras Submit for Approval: scancopy TTD basah wajib ada.
            if (($request->type ?? null) === 'Submit' && ($beritaAcara->DocStatus !== 'Completed')) {
                if ($missing = $this->requireMandatorySigned($beritaAcara->id)) {
                    return $missing;
                }
            }

            $project = Project::find($request->idProject);
            if (! $project) {
                return ResponseFormatter::error(null, 'Project not found', 404);
            }
            $this->authorizeProject($project);

            $isCompleted = $beritaAcara->DocStatus === 'Completed';

            $this->updateProjectPIC($project, $request);

            $docNum = $this->getOrGenerateDocNumForUpdate($beritaAcara, $project, $request);

            $WithDeviasi         = $request->WithDeviasi ? 1 : 0;
            $WorkProgressPercent = $this->getWorkProgressPercent($request, $project->id);
            $ProgressValue       = $request->ProgressValue;

            $beritaAcara->update([
                'project_id'            => $project->id,
                'po_id'                 => null,
                'BAType'                => $request->BAType,
                'DocNum'                => $docNum,
                'WithDeviasi'           => $WithDeviasi,
                'KetDeviasi'            => $request->KetDeviasi,
                'ProgressValue'         => $ProgressValue,
                'WorkProgressPercent'   => $WorkProgressPercent,
                'is_progress_pekerjaan' => $request->has('is_progress_pekerjaan') ? (int) $request->is_progress_pekerjaan : null,
                'DocStatus'             => $isCompleted ? 'Completed' : ($request->type == 'Draft' ? 'Draft' : 'Submit'),
                'NilaiTagihan'          => $request->NilaiTagihan ?? 0,
                'PotonganUangMuka'      => $request->PotonganUangMuka ?? 0,
                'PotonganRetensi'       => $request->PotonganRetensi ?? 0,
                'adjusment'             => $request->adjusment ?? 0,
                'adjusmentMode'         => $request->adjusmentMode ?? 'plus',
                'isAdjusmentActive'     => filter_var($request->isAdjusmentActive, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'UpdatedBy'             => auth('api')->user()->name,
            ]);

            if ($request->BAType == 'BAST' && $request->filled('berita_acara_summary')) {
                $this->updateBeritaAcaraSummary($beritaAcara, $request->berita_acara_summary);
            }

            if (! $isCompleted) {
                $this->updateOrCreateBaApp($beritaAcara, $project, $docNum, $request->type);
            }

            $worksheetBA = $this->updateWorksheetBA($beritaAcara, $request->worksheet_bas);

            if ($isCompleted) {
                $this->LogActivity(null, 'Updated Completed - ' . strtoupper($beritaAcara->DocNum), auth('api')->user()->name, '');
            } else {
                $this->handleApprovalTrackingAndLog($beritaAcara, $project, $request->type);
            }

            $approvalTrackingData = $this->getApprovalTrackingData($beritaAcara, $request->type);

            return ResponseFormatter::success([
                'project'           => $project,
                'berita_acara'      => $beritaAcara,
                'worksheet_ba'      => $worksheetBA,
                'approval_tracking' => $approvalTrackingData,
            ], 'Data berhasil diupdate');
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage(), 'Internal error', 500);
        }
    }

    private function getOrGenerateDocNumForUpdate($beritaAcara, $project, $request)
    {
        $projectName = collect(explode(' ', $project->ProjectName))
            ->map(fn($word) => substr($word, 0, 1))
            ->implode('');
        if (empty($beritaAcara->DocNum)) {
            return $this->generateDocNum($project, $request->BAType);
        }
        $isDuplicate = BeritaAcara::where('DocNum', $beritaAcara->DocNum)
            ->where('id', '!=', $beritaAcara->id)
            ->exists();
        if ($isDuplicate) {
            return $this->generateDocNum($project, $request->BAType);
        }

        return $beritaAcara->DocNum;
    }

    private function updateBeritaAcaraSummary($beritaAcara, $summary)
    {
        $beritaAcara->summary()->updateOrCreate(
            ['berita_acara_id' => $beritaAcara->id],
            [
                'nilai_retensi'         => $summary['nilai_retensi'] ?? 0,
                'total_nilai'           => $summary['potongan_retensi'] ?? $summary['total_nilai'] ?? 0,
                'total_nilai_pekerjaan' => $summary['nilai_bast'] ?? $summary['total_nilai_pekerjaan'] ?? 0,
            ]
        );
    }

    private function updateOrCreateBaApp($beritaAcara, $project, $docNum, $type)
    {
        $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
        if ($baApp && $type !== 'Draft' && $baApp->ApprovalStatus === 'Waiting') {
            $baApp->update([
                'project_id' => $project->id,
                'DocNum'     => $docNum,
            ]);
            return;
        }
        $data = [
            'project_id'     => $project->id,
            'ApprovalStatus' => $type == 'Draft' ? 'Draft' : 'OnProgress',
            'ApprovalName'   => '-',
            'CreatedBy'      => auth('api')->user()->name,
            'DocNum'         => $docNum,
            'Approvers'      => '-',
        ];
        if ($baApp) {
            $baApp->update($data);
        } else {
            BaApp::create(array_merge(['berita_acara_id' => $beritaAcara->id], $data));
        }
    }

    private function updateWorksheetBA($beritaAcara, $worksheetBas)
    {
        $worksheetBA = [];
        if (! empty($worksheetBas) && is_array($worksheetBas)) {
            foreach ($worksheetBas as $worksheet_ba) {
                $PONum = $worksheet_ba['PONum'] ?? null;
                $worksheetBA[] = WorksheetBa::updateOrCreate(
                    [
                        'berita_acara_id'      => $beritaAcara->id,
                        'worksheet_project_id' => $worksheet_ba['worksheet_project_id'],
                        'is_adjusment'         => 0,
                    ],
                    [
                        'Invoice'     => $worksheet_ba['Invoice'] ?? 0,
                        'PONum'       => $PONum,
                        'Realisation' => $worksheet_ba['Realisation'] ?? 0,
                        'CreatedBy'   => auth('api')->user() ? auth('api')->user()->name : 'System',
                    ]
                );
            }
        }

        $this->applyPreviousAdjustments($beritaAcara);

        return $worksheetBA;
    }

    private function handleApprovalTrackingAndLog($beritaAcara, $project, $type)
    {
        if ($type == 'Draft') {
            $beritaAcara->update(['DocStatus' => 'Draft']);
            $this->LogActivity(null, 'Updated Draft - ' . strtoupper($beritaAcara->DocNum), auth('api')->user()->name, '');
        } elseif ($type == 'Submit') {
            $beritaAcara->update(['DocStatus' => 'Submit']);
            $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
            if ($baApp) {
                try {
                    $approvalMetrics = $this->approvalTracker->trackSubmission($baApp);
                    Log::info('BeritaAcara updated and submitted with approval tracking', [
                        'berita_acara_id'    => $beritaAcara->id,
                        'ba_app_id'          => $baApp->id,
                        'doc_num'            => $beritaAcara->DocNum,
                        'is_resubmission'    => $baApp->needsResubmission(),
                        'resubmission_count' => $approvalMetrics['resubmission_count'] ?? 0,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to track approval submission on update', [
                        'berita_acara_id' => $beritaAcara->id,
                        'ba_app_id'       => $baApp->id,
                        'error'           => $e->getMessage(),
                    ]);
                }
            }
            $this->LogActivity(null, 'Submited Draft - ' . strtoupper($beritaAcara->DocNum), auth('api')->user()->name, '');
        }
    }

    private function getApprovalTrackingData($beritaAcara, $type)
    {
        $approvalTrackingData = [];
        $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
        if ($baApp && $type == 'Submit') {
            $approvalTrackingData = [
                'first_submitted_at'  => $baApp->first_submitted_at,
                'total_approval_days' => $baApp->total_approval_days ?? 0,
                'resubmission_count'  => $baApp->resubmission_count ?? 0,
                'is_fully_approved'   => $baApp->is_fully_approved ?? false,
                'needs_resubmission'  => $baApp->needsResubmission(),
            ];
        }

        return $approvalTrackingData;
    }

    public function destroy($id)
    {
        try {
            $data = BeritaAcara::with(['project', 'worksheetBa'])->find($id);
            if (! $data) {
                return ResponseFormatter::error(null, 'Data not found', 404);
            }
            $this->authorizeBeritaAcara($data);

            DB::beginTransaction();
            try {
                $data->project()->update([
                    'PICName'     => null,
                    'PICAddress'  => null,
                    'PICPosition' => null,
                    'UpdatedBy'   => auth('api')->user()->name,
                ]);

                foreach ($data->worksheetBa as $item) {
                    WorksheetProject::where('id', $item->worksheet_project_id)->update([
                        'Invoice'     => 0,
                        'Realisation' => 0,
                        'UpdatedBy'   => auth('api')->user()->name,
                    ]);
                }

                Attachment::where('berita_acara_id', $data->id)->delete();
                BeritaAcaraSummary::where('berita_acara_id', $data->id)->delete();

                $baApp = BaApp::where('berita_acara_id', $data->id);
                $baApp->delete();
                WorksheetBa::where('berita_acara_id', $data->id)->delete();

                $this->LogActivity(null, 'Deleted - ' . strtoupper($data->DocNum), auth('api')->user()->name, '');

                $data->delete();

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

            return ResponseFormatter::success($data, 'Data berhasil di hapus');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function listProjects(Request $request)
    {
        $auth = auth('api')->user();
        $identifier = $this->currentVendorIdentifier($auth);
        $query = Project::with(['vendor', 'projectPos', 'worksheetProjects'])
            ->where('VendorId', $identifier)
            ->where('stsDraft', 0);
        return ResponseFormatter::success(
            $query->get(),
            'Berhasil mengambil data',
            ProjectResource::class
        );
    }

    public function showProject($id)
    {
        $data = Project::with([
            'vendor',
            'worksheetProjects',
            'projectPos',
            'worksheetBa' => function ($q) {
                $q->whereHas('beritaAcara', function ($sub) {
                    $sub->where('BAType', 'BAPP')
                        ->whereHas('beritaAcaraApp', function ($qq) {
                            $qq->where('ApprovalStatus', 'Approved');
                        });
                })->with([
                    'worksheetProjects',
                    'beritaAcara:id,BAType,DocNum',
                ]);
            },
            'beritaAcara' => function ($query) {
                $query->where('BAType', 'BAPP')
                    ->whereHas('beritaAcaraApp', function ($q) {
                        $q->where('ApprovalStatus', 'Approved');
                    })->with(['beritaAcaraApp' => function ($q) {
                        $q->where('ApprovalStatus', 'Approved');
                    }]);
            },
            'bastFirst.summary',
        ])
            ->where('id', $id)->first();

        if ($data) {
            $this->authorizeProject($data);

            return ResponseFormatter::success(
                $data,
                'Berhasil mengambil data',
                ProjectResource::class
            );
        } else {
            return ResponseFormatter::error(null, 'Data not found', 404);
        }
    }

    public function worksheetIndex($id)
    {
        $project = Project::find($id);

        if ($project) {
            $this->authorizeProject($project);
        }

        $data = WorksheetProject::with('worksheet_bas')->where('project_id', $id)->get();

        if ($data) {
            return ResponseFormatter::success(
                $data,
                'Berhasil mengambil data',
                WorksheetProjectResource::class
            );
        } else {
            return ResponseFormatter::error(null, 'Data not found', 404);
        }
    }

    public function getApprovalTracking($id)
    {
        try {
            $beritaAcara = BeritaAcara::with('beritaAcaraApp', 'project')->find($id);

            if (! $beritaAcara) {
                return ResponseFormatter::error(null, 'BeritaAcara not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            $baApp = $beritaAcara->beritaAcaraApp;
            if (! $baApp) {
                return ResponseFormatter::error(null, 'BaApp not found', 404);
            }

            $approvalSummary = $this->approvalTracker->getApprovalSummary($baApp);

            return ResponseFormatter::success($approvalSummary, 'Approval tracking data retrieved successfully');
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error("Error getting approval tracking for BeritaAcara ID: {$id}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ResponseFormatter::error($e->getMessage(), 'Failed to get approval tracking data', 500);
        }
    }

    public function getApprovalTimeline($id)
    {
        try {
            $beritaAcara = BeritaAcara::with('beritaAcaraApp', 'project')->find($id);

            if (! $beritaAcara) {
                return ResponseFormatter::error(null, 'BeritaAcara not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            $baApp = $beritaAcara->beritaAcaraApp;
            if (! $baApp) {
                return ResponseFormatter::error(null, 'BaApp not found', 404);
            }

            $timeline = $baApp->getFormattedTimeline();

            $result = [
                'berita_acara_id' => $beritaAcara->id,
                'doc_num'         => $beritaAcara->DocNum,
                'ba_app_id'       => $baApp->id,
                'timeline'        => $timeline,
                'summary'         => [
                    'total_days'         => $baApp->total_approval_days,
                    'resubmission_count' => $baApp->resubmission_count,
                    'is_fully_approved'  => $baApp->is_fully_approved,
                    'needs_resubmission' => $baApp->needsResubmission(),
                ],
            ];

            return ResponseFormatter::success($result, 'Approval timeline retrieved successfully');
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error("Error getting approval timeline for BeritaAcara ID: {$id}", [
                'error' => $e->getMessage(),
            ]);

            return ResponseFormatter::error($e->getMessage(), 'Failed to get approval timeline', 500);
        }
    }

    public function recalculateApprovalMetrics($id)
    {
        try {
            $beritaAcara = BeritaAcara::with('beritaAcaraApp', 'project')->find($id);

            if (! $beritaAcara) {
                return ResponseFormatter::error(null, 'BeritaAcara not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            $baApp = $beritaAcara->beritaAcaraApp;
            if (! $baApp) {
                return ResponseFormatter::error(null, 'BaApp not found', 404);
            }

            $metrics = $this->approvalTracker->updateApprovalMetrics($baApp);

            Log::info("Approval metrics recalculated for BeritaAcara ID: {$id}", [
                'berita_acara_id' => $id,
                'ba_app_id'       => $baApp->id,
                'metrics'         => $metrics,
            ]);

            return ResponseFormatter::success($metrics, 'Approval metrics recalculated successfully');
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error("Error recalculating approval metrics for BeritaAcara ID: {$id}", [
                'error' => $e->getMessage(),
            ]);

            return ResponseFormatter::error($e->getMessage(), 'Failed to recalculate approval metrics', 500);
        }
    }

    public function getApprovalStatistics(Request $request)
    {
        try {
            $authVendor = auth('api')->user();

            $validator = Validator::make($request->all(), [
                'date_from' => 'nullable|date',
                'date_to'   => 'nullable|date|after_or_equal:date_from',
                'ba_type'   => 'nullable|in:BAPP,BAST',
            ]);

            if ($validator->fails()) {
                return ResponseFormatter::error($validator->errors(), 'Validation failed', 422);
            }

            $query = BaApp::whereHas('beritaAcara.project', function ($q) use ($authVendor) {
                $q->where('VendorId', $this->currentVendorIdentifier($authVendor))
                    ->where('stsDraft', 0);
            })
                ->whereNotNull('first_submitted_at');

            if ($request->filled('date_from')) {
                $query->where('first_submitted_at', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->where('first_submitted_at', '<=', $request->date_to . ' 23:59:59');
            }

            if ($request->filled('ba_type')) {
                $query->whereHas('beritaAcara', function ($q) use ($request) {
                    $q->where('BAType', $request->ba_type);
                });
            }

            $baApps = $query->get();

            $statistics = [
                'vendor_info' => [
                    'vendor_id'   => $this->currentVendorIdentifier($authVendor),
                    'vendor_name' => $authVendor->name,
                ],
                'total_documents'       => $baApps->count(),
                'fully_approved'        => $baApps->where('is_fully_approved', true)->count(),
                'pending_approval'      => $baApps->where('is_fully_approved', false)->count(),
                'with_resubmissions'    => $baApps->where('resubmission_count', '>', 0)->count(),
                'average_approval_days' => $baApps->where('is_fully_approved', true)->avg('total_approval_days'),
                'total_resubmissions'   => $baApps->sum('resubmission_count'),
                'approval_rate'         => $baApps->count() > 0
                    ? round(($baApps->where('is_fully_approved', true)->count() / $baApps->count()) * 100, 2)
                    : 0,
                'by_document_type' => [
                    'BAPP' => [
                        'total' => $baApps->filter(function ($ba) {
                            return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAPP';
                        })->count(),
                        'approved' => $baApps->filter(function ($ba) {
                            return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAPP' && $ba->is_fully_approved;
                        })->count(),
                    ],
                    'BAST' => [
                        'total' => $baApps->filter(function ($ba) {
                            return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAST';
                        })->count(),
                        'approved' => $baApps->filter(function ($ba) {
                            return $ba->beritaAcara && $ba->beritaAcara->BAType === 'BAST' && $ba->is_fully_approved;
                        })->count(),
                    ],
                ],
            ];

            return ResponseFormatter::success($statistics, 'Approval statistics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error getting vendor approval statistics', [
                'vendor_id' => $this->currentVendorIdentifier($authVendor) ?: 'unknown',
                'error'     => $e->getMessage(),
            ]);

            return ResponseFormatter::error($e->getMessage(), 'Failed to get approval statistics', 500);
        }
    }

    /**
     * Generate draft dokumen BAPP/BAST otomatis dari data input vendor.
     * GET /api/vendor/transaction-vendor/{id}/generate-draft
     *
     * Menghasilkan PDF untuk di-print -> TTD basah PIC -> upload sebagai signed_bapp_bast.
     * Tidak disimpan ke SharePoint / attachments — langsung return PDF binary.
     */
    public function generateDraft($id)
    {
        $beritaAcara = BeritaAcara::with(['project.vendor', 'worksheetBa.worksheetProjects', 'summary', 'beritaAcaraApp'])->find($id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);

        $project = $beritaAcara->project ?? Project::with('vendor')->find($beritaAcara->project_id);
        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }

        if (! $this->documentDraftService) {
            return ResponseFormatter::error('DocumentDraftService belum tersedia', 503);
        }

        try {
            $pdfBinary = $this->documentDraftService->renderDraftPdf($beritaAcara, $project);
        } catch (\Exception $e) {
            Log::error('generateDraft failed', ['berita_acara_id' => $id, 'error' => $e->getMessage()]);

            return ResponseFormatter::error('Gagal generate draft: ' . $e->getMessage(), 500);
        }

        $fileName = $this->documentDraftService->draftFileName($beritaAcara);

        $this->LogActivity(null, 'Generate Draft - ' . strtoupper($beritaAcara->DocNum ?? ('BA-' . $beritaAcara->id)), auth('api')->user()->name ?? 'system', '');

        // Langsung kembalikan PDF binary untuk print — tanpa simpan SharePoint.
        return response($pdfBinary, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->header('X-Draft-NameType', self::DRAFT_NAMETYPE);
    }

    /**
     * Info status dokumen draft + mandatory signed untuk frontend checklist.
     * GET /api/vendor/transaction-vendor/{id}/draft-status
     */
    public function draftStatus($id)
    {
        $beritaAcara = BeritaAcara::with('beritaAcaraApp')->find($id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);

        $draft = Attachment::where('berita_acara_id', $id)->where('NameType', self::DRAFT_NAMETYPE)->latest()->first();
        $signed = Attachment::where('berita_acara_id', $id)->where('NameType', self::SIGNED_NAMETYPE)->latest()->first();
        $baApp = $beritaAcara->beritaAcaraApp ?? BaApp::where('berita_acara_id', $id)->first();

        return ResponseFormatter::success([
            'berita_acara_id' => (int) $id,
            'doc_num' => $beritaAcara->DocNum,
            'ba_type' => $beritaAcara->BAType,
            'doc_status' => $beritaAcara->DocStatus,
            'draft' => $draft ? ['id' => $draft->id, 'name' => $draft->AttchName, 'url' => $draft->UrlPath] : null,
            'signed' => $signed ? ['id' => $signed->id, 'name' => $signed->AttchName, 'url' => $signed->UrlPath] : null,
            'has_mandatory_signed' => $signed !== null,
            'can_submit' => $signed !== null,
            'approval_status' => $baApp->ApprovalStatus ?? null,
            'next_step' => $signed === null
                ? 'Generate draft PDF, print, tanda tangan basah PIC vendor, lalu upload scancopy sebagai signed_bapp_bast.'
                : 'Dokumen mandatory lengkap, siap Submit for Approval.',
        ], 'Draft status retrieved');
    }

    /**
     * Upload scancopy draft yang sudah ditandatangani basah (MANDATORY).
     * POST /api/vendor/transaction-vendor/upload-signed-bapp-bast
     * Field: id/berita_acara_id, file (pdf, max 10MB)
     */
    public function uploadSignedBappBast(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'berita_acara_id' => 'nullable|integer',
            'file' => 'required|file|mimes:pdf|max:10240',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => true, 'message' => 'Validation error', 'data' => $validator->errors()], 422);
        }

        $id = $request->id ?? $request->berita_acara_id;
        $beritaAcara = BeritaAcara::with('project')->find($id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);

        $project = $beritaAcara->project ?? Project::find($beritaAcara->project_id);
        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }

        $file = $request->file('file');
        $modified = str_replace('/', '', $beritaAcara->DocNum ?? ('BA-' . $beritaAcara->id));
        $fileName = $modified . '_SignedBAPPBAST.pdf';
        $folderPath = $this->sharePointService->buildFolderPath($project, $beritaAcara);

        $response = $this->sharePointService->uploadFile(file_get_contents($file->getPathname()), $fileName, $folderPath);
        if (! $response->successful()) {
            return ResponseFormatter::error($response->body(), 'Failed to upload signed document', $response->status() ?: 500);
        }

        $validUrl = $this->sharePointService->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $fileName);

        // Upsert mandatory signed: satu file aktif per BA.
        Attachment::where('berita_acara_id', $beritaAcara->id)->where('NameType', self::SIGNED_NAMETYPE)->delete();
        $attachment = Attachment::create([
            'NameType' => self::SIGNED_NAMETYPE,
            'berita_acara_id' => $beritaAcara->id,
            'SizeKB' => $response->json('FileSize') ?? round($file->getSize() / 1024, 2),
            'AttchName' => $fileName,
            'UrlPath' => $validUrl,
            'CreatedBy' => auth('api')->user()->name ?? 'system',
        ]);

        $this->LogActivity(null, 'Upload Signed Mandatory - ' . strtoupper($beritaAcara->DocNum ?? ('BA-' . $beritaAcara->id)), auth('api')->user()->name ?? 'system', '');

        return ResponseFormatter::success($attachment, 'Scancopy TTD basah berhasil diupload dan menjadi bagian mandatory review.');
    }

    public function uploadFile(Request $request)
    {
        $result = [];
        $id = $request->id ?? $request->berita_acara_id;
        $beritaAcara = BeritaAcara::with('project')->find($id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);

        // Gate mandatory: Submit wajib menyertakan scancopy TTD basah.
        // Cek di awal agar vendor langsung dapat pesan jelas sebelum upload file lain.
        // Pengecualian: file yang sedang diupload adalah signed itu sendiri
        // (NameType[] mengandung signed_bapp_bast) — tetap lanjutkan.
        if (($request->type ?? null) === 'Submit') {
            $nameTypes = (array) ($request->input('NameType') ?? []);
            $isUploadingSigned = in_array(self::SIGNED_NAMETYPE, $nameTypes, true)
                || in_array('signedBappBast', $nameTypes, true);
            if (! $isUploadingSigned && ! $this->hasMandatorySigned((int) $id)) {
                return ResponseFormatter::error(
                    null,
                    'Submit ditolak: upload dulu scancopy draft BAPP/BAST yang sudah ditandatangani basah PIC vendor via endpoint upload-signed-bapp-bast.',
                    422
                );
            }
        }

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $attachmentCheck = Attachment::where('berita_acara_id', $id)
            ->where('AttchName', $modifiedString . '_AllAttachment.pdf')
            ->where('NameType', 'AllAttachment')
            ->first();

        if ($attachmentCheck) {
            $attachmentCheck->delete();
        }

        $url    = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();
        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }

        $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);
        $folderTemp = 'uploads/' . $id . '/';

        if ($request->file('files')) {
            // Validasi backend per file sesuai NameType (rules frontend bisa dilewati).
            $uploadErrors = [];
            $normalizedNameTypes = [];
            foreach ($request->file('files') as $index => $file) {
                $nameType = $this->normalizeNameType($request->input('NameType')[$index] ?? null);
                $normalizedNameTypes[$index] = $nameType;

                [$mimes, $maxKb] = self::UPLOAD_RULES[$nameType] ?? ['pdf', 10240];
                $validator = Validator::make(
                    ['file' => $file],
                    ['file' => 'required|file|mimes:' . $mimes . '|max:' . $maxKb]
                );
                if ($validator->fails()) {
                    $uploadErrors[$file->getClientOriginalName()] = $validator->errors()->get('file');
                }
            }
            if ($uploadErrors) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Validasi upload gagal. Periksa tipe file (PDF) dan batas ukuran.',
                    'data'    => $uploadErrors,
                ], 422);
            }

            $tempPaths = [];

            foreach ($request->file('files') as $index => $file) {
                $filename = $file->getClientOriginalName();
                $nameType = $normalizedNameTypes[$index];

                $response = $this->sharePointService->uploadFile(
                    file_get_contents($file->getPathname()),
                    $filename,
                    $folderPath
                );

                if ($response->successful()) {
                    $spUrl = $response->json('SpUrl');
                    $validUrl = $this->sharePointService->sanitizeUrlPath($spUrl, $folderPath, $filename);

                    // Satu file aktif per NameType: buang versi lama sebelum insert baru
                    // agar tidak terbentuk duplikat (gate hanya butuh satu signed).
                    Attachment::where('berita_acara_id', $id)
                        ->where('NameType', $nameType)
                        ->where('NameType', '!=', 'AllAttachment')
                        ->delete();

                    $attachmentData = [
                        'NameType'        => $nameType,
                        'berita_acara_id' => $id,
                        'SizeKB'          => $response->json('FileSize'),
                        'AttchName'       => $filename,
                        'UrlPath'         => $validUrl,
                        'CreatedBy'       => auth('api')->user()->name ?? 'system',
                    ];

                    $result[] = Attachment::create($attachmentData);

                    $this->LogActivity(null, 'Upload File - ' . strtoupper($beritaAcara->DocNum) . '_' . $filename, auth('api')->user()->name ?? 'system', '');
                } else {
                    return ResponseFormatter::error($response->body(), 'Failed to upload file: ' . $filename, $response->status());
                }

                $tempFileName = 'temp_' . $index . '.pdf';
                $tempFilePath = storage_path('app/public/' . $folderTemp . $tempFileName);

                $file->storeAs($folderTemp, $tempFileName, 'public');

                $tempPaths[] = $tempFilePath;
            }

            $mergedFilePath = storage_path('app/public/uploads/mergePDF/' . $modifiedString . '_AllAttachment.pdf');
            $mergeDir       = storage_path('app/public/uploads/mergePDF');
            if (! is_dir($mergeDir)) {
                mkdir($mergeDir, 0755, true);
            }

            try {
                $tempPaths = [];
                foreach ($request->file('files') as $index => $file) {
                    $tempPaths[] = storage_path('app/public/' . $folderTemp . 'temp_' . $index . '.pdf');
                }
                $this->mergePdfsWithFpdi($tempPaths, $mergedFilePath);
            } catch (\Exception $e) {
                Log::error('PDF merge failed, continuing without merged file', [
                    'berita_acara_id' => $id,
                    'error'           => $e->getMessage(),
                ]);
                $mergedFilePath = null;
            }

            foreach ($request->file('files') as $index => $file) {
                $tempFileName = 'temp_' . $index . '.pdf';
                $tempFilePath = storage_path('app/public/' . $folderTemp . $tempFileName);
                if (file_exists($tempFilePath)) {
                    unlink($tempFilePath);
                }
            }

            Storage::disk('public')->deleteDirectory($folderTemp);

            if ($request->type == 'Submit') {
                $this->sendFileSubmitMerge($beritaAcara->id, $request->type);
            }
        } else {
            if ($request->type == 'Submit') {
                $this->sendFileSubmitMerge($beritaAcara->id, $request->type);
            }
        }

        return ResponseFormatter::success($result, 'Data berhasil di upload');
    }

    public function uploadFileSupport(Request $request)
    {
        $id = $request->id ?? $request->berita_acara_id;
        $beritaAcara = BeritaAcara::with('project')->find($id);

        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);
        $url    = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();
        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }

        $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

        $uploadedFiles = [];

        $files = $request->hasFile('fileSupport') ? $request->file('fileSupport') : ($request->file('files') ?? []);
        $files = is_array($files) ? $files : [$files];

        foreach ($files as $index => $file) {
            if (! $file) continue;
            $filename = $file->getClientOriginalName();
            $nameTypeInput = $request->input('NameType');
            $nameType = is_array($nameTypeInput) ? ($nameTypeInput[$index] ?? 'otherDokumen') : ($nameTypeInput ?? 'otherDokumen');

            $response = $this->sharePointService->uploadFile(
                file_get_contents($file->getPathname()),
                $filename,
                $folderPath
            );

            if ($response->successful()) {
                $validUrl = $this->sharePointService->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $filename);
                $attachmentData = [
                    'NameType'        => $nameType,
                    'berita_acara_id' => $id,
                    'SizeKB'          => $response->json('FileSize'),
                    'AttchName'       => $filename,
                    'UrlPath'         => $validUrl,
                    'CreatedBy'       => auth('api')->user()->name ?? 'system',
                ];

                $result = Attachment::create($attachmentData);
                $uploadedFiles[] = $result;
            } else {
                return ResponseFormatter::error(null, "Failed to upload file: {$filename}", 500);
            }
        }

        return ResponseFormatter::success($uploadedFiles, 'All files uploaded successfully');
    }

    public function uploadFileGuarantee(Request $request)
    {
        $id = $request->id ?? $request->berita_acara_id;
        $beritaAcara = BeritaAcara::with('project')->find($id);
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);
        $url    = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();
        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }

        $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

        $uploadedFiles = [];

        $files = $request->hasFile('fileSupport') ? $request->file('fileSupport') : ($request->file('file') ?? []);
        $files = is_array($files) ? $files : [$files];

        foreach ($files as $file) {
            if (! $file) continue;
            $filename = $file->getClientOriginalName();
            $nameType = $request->input('NameType', 'dokumenGuarantee');

            $response = $this->sharePointService->uploadFile(
                file_get_contents($file->getPathname()),
                $filename,
                $folderPath
            );

            if ($response->successful()) {
                $validUrl = $this->sharePointService->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $filename);
                $attachmentData = [
                    'NameType'        => $nameType,
                    'berita_acara_id' => $id,
                    'SizeKB'          => $response->json('FileSize'),
                    'AttchName'       => $filename,
                    'UrlPath'         => $validUrl,
                    'CreatedBy'       => auth('api')->user()->name ?? 'system',
                ];

                $result = Attachment::create($attachmentData);
                $uploadedFiles[] = $result;
            } else {
                return ResponseFormatter::error(null, "Failed to upload file: {$filename}", 500);
            }
        }

        return ResponseFormatter::success($uploadedFiles, 'All files uploaded successfully');
    }

    public function sendFileMerge(Request $request)
    {
        $beritaAcara = BeritaAcara::with('project')->find($request->id ?? $request->berita_acara_id);

        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Berita Acara not found', 404);
        }
        $this->authorizeBeritaAcara($beritaAcara);

        $this->sendFileSubmitMerge($beritaAcara->id, $request->type ?? 'Submit');
        return ResponseFormatter::success(null, 'File merge sent successfully');
    }

    public function sendFileSubmitMerge($id, $type)
    {
        $beritaAcara = BeritaAcara::find($id);

        if (! $beritaAcara) {
            return;
        }

        // Gate — mandatory signed harus ada sebelum lanjut (tanpa validasi isi TTD otomatis).
        if ($type === 'Submit' && ! $this->hasMandatorySigned((int) $id)) {
            Log::warning('sendFileSubmitMerge blocked: mandatory signed missing', ['berita_acara_id' => $id]);

            return;
        }

        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();

        if (! $project) {
            return;
        }

        $url    = setting('power_automate_upload_file_sharepoint');
        $apiKey = setting('api_key_upload_file_sharepoint');

        $attachment = Attachment::where('berita_acara_id', $id)->get();

        if (! $attachment) {
            return;
        }

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $path = storage_path('app/public/uploads/mergePDF/' . $modifiedString . '_AllAttachment.pdf');

        if (! file_exists($path)) {
            return;
        }

        $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);
        $filename   = $modifiedString . '_AllAttachment.pdf';

        $response = $this->sharePointService->uploadFile(
            file_get_contents($path),
            $filename,
            $folderPath
        );

        if ($response->successful()) {
            $validUrl = $this->sharePointService->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $filename);

            $attachmentData = [
                'NameType'        => 'AllAttachment',
                'berita_acara_id' => $id,
                'SizeKB'          => $response->json('FileSize'),
                'AttchName'       => $filename,
                'UrlPath'         => $validUrl,
                'CreatedBy'       => auth('api')->user()->name ?? 'system',
            ];

            $attachment = Attachment::create($attachmentData);

            if ($attachment) {
                if ($type == 'Submit') {
                    if (file_exists($path)) {
                        unlink($path);
                    }
                }

                $currency = Currency::where('CursExchange', $project->Currency)->first();

                if ($currency) {
                    $progressValue = $beritaAcara->ProgressValue / $currency->Value;
                } else {
                    $progressValue = $beritaAcara->ProgressValue;
                }

                $checkApproval = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first();

                $dbName = config('database.connections.mysql.database') ?: env('DB_DATABASE') ?: 'db_docapp';
                $approval = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
                    $project->DeptId,
                    $checkApproval->Approval ?? 1,
                ]);

                if ($type == 'Draft' || $type == 'Submit') {
                    $bapApp = BaApp::where('berita_acara_id', $beritaAcara->id)
                        ->where('ApprovalStatus', 'like', '%Draft%')
                        ->first();

                    if ($bapApp) {
                        $bapApp->delete();
                    }
                }

                $approvers = '';
                foreach ($approval as $item) {
                    if (isset($item->EmailApproval)) {
                        $approvers .= trim($item->EmailApproval) . '; ';
                    }
                }
                $approvers = trim($approvers);

                $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->where('ApprovalStatus', 'OnProgress')->first();

                if ($baApp) {
                    BaAppWf::where('ba_app_id', $baApp->id)->delete();
                }

                $baApps = BaApp::updateOrCreate([
                    'berita_acara_id' => $beritaAcara->id,
                ], [
                    'project_id'     => $project->id,
                    'AttachmentPath' => $folderPath,
                    'AttachmentName' => $modifiedString . '_AllAttachment.pdf',
                    'ApprovalStatus' => 'Waiting',
                    'ApprovalName'   => 'BAST',
                    'CreatedBy'      => auth('api')->user()->name ?? 'system',
                    'DocNum'         => $beritaAcara->DocNum,
                    'Approvers'      => $approvers,
                    'UrlCallBack'    => config('projectvendor.callback_url', rtrim(config('app.url'), '/') . '/api/updateWf'),
                ]);

                // Dokumen alur kustom (project_filter Other) TIDAK BOLEH punya
                // baris ba_app_wfs sama sekali — chain-nya hidup di
                // ba_app_custom_steps. Lewati pembuatan agar tidak perlu
                // mengandalkan penghapusan susulan oleh observer.
                $hasCustomFlow = \App\Models\BaAppCustomFlow::where('ba_app_id', $baApps->id)
                    ->whereIn('status', [
                        \App\Models\BaAppCustomFlow::STATUS_PENDING_SETUP,
                        \App\Models\BaAppCustomFlow::STATUS_IN_PROGRESS,
                    ])
                    ->exists();

                if ($hasCustomFlow) {
                    Log::info('sendFileSubmitMerge: lewati baris ba_app_wfs (alur kustom)', [
                        'ba_app_id' => $baApps->id,
                        'berita_acara_id' => $beritaAcara->id,
                    ]);
                } else {
                    foreach ($approval as $item) {
                        try {
                            BaAppWf::updateOrCreate(
                                [
                                    'ba_app_id'     => $baApps->id,
                                    'Approver'      => $item->EmailApproval,
                                    'ApprovalLevel' => $item->AppLevel,
                                ],
                                [
                                    'ApprovalType' => $item->AppLevel == 'Checker' ? 'CHECK' : 'FIRST RESPONSE',
                                    'CreatedBy'    => auth('api')->user()->name ?? 'system',
                                ]
                            );
                        } catch (\Exception $e) {
                            Log::error('Error processing BaAppWf', [
                                'error'      => $e->getMessage(),
                                'ba_app_id'  => $baApps->id ?? null,
                                'approvers'  => $item->EmailApproval ?? null,
                                'project_id' => $project->id,
                                'doc_num'    => $beritaAcara->DocNum,
                            ]);
                        }
                    }
                }
            } else {
                Log::error('Attachment creation failed for berita_acara_id: ' . $beritaAcara->id);
            }
        } else {
            Log::error('HTTP request failed with status: ' . $response->status());
        }
    }

    public function deleteFile($id)
    {
        $attachment = Attachment::with('beritaAcara.project')->find($id);

        if (! $attachment) {
            return ResponseFormatter::error('Data not found', 404);
        }
        if ($attachment->beritaAcara) {
            $this->authorizeBeritaAcara($attachment->beritaAcara);
        }

        // Lindungi dokumen mandatory signed agar tidak terhapus saat sudah masuk flow.
        if (in_array($attachment->NameType, [self::SIGNED_NAMETYPE, 'signedBappBast'], true)) {
            $baAppGuard = $attachment->beritaAcara
                ? BaApp::where('berita_acara_id', $attachment->berita_acara_id)->first()
                : null;
            $statusGuard = $baAppGuard->ApprovalStatus ?? null;
            if (in_array($statusGuard, ['Waiting', 'OnProgress', 'Approved', 'Completed'], true)) {
                return ResponseFormatter::error(null, 'Dokumen mandatory TTD basah tidak dapat dihapus setelah masuk flow approval.', 422);
            }
        }

        if ($attachment->NameType === 'rincianProgress') {
            Attachment::where('berita_acara_id', $attachment->berita_acara_id)->where('NameType', 'AllAttachment')->delete();
        }

        $attachment->delete();

        return ResponseFormatter::success(null, 'Data deleted successfully');
    }

    public function deleteWorksheetBa($id)
    {
        $worksheetBa = WorksheetBa::with('beritaAcara.project')->find($id);

        if (! $worksheetBa) {
            return ResponseFormatter::error(null, 'Data not found', 404);
        }
        if ($worksheetBa->beritaAcara) {
            $this->authorizeBeritaAcara($worksheetBa->beritaAcara);
        }

        $worksheetBa->delete();

        return ResponseFormatter::success(null, 'Data deleted successfully');
    }

    public function deleteWorksheetBaByProjectId($id)
    {
        $project = Project::find($id);

        if (! $project) {
            return ResponseFormatter::error(null, 'Project not found', 404);
        }
        $this->authorizeProject($project);

        $deleted = $this->beritaAcaraService->deleteWorksheetBaByProjectId($id);

        return ResponseFormatter::success(['deleted' => $deleted], 'Data deleted successfully');
    }

    public function sendReviewEmail(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'berita_acara_id' => 'required|exists:berita_acaras,id',
                'reviewer_emails' => 'required',
                'reviewer_name'   => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return ResponseFormatter::error($validator->errors()->first(), 422);
            }

            $beritaAcara = BeritaAcara::with(['project', 'beritaAcaraApp'])->find($request->berita_acara_id);
            if (! $beritaAcara) {
                return ResponseFormatter::error('BeritaAcara not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            $attachment = Attachment::where('berita_acara_id', $beritaAcara->id)
                ->where('NameType', 'AllAttachment')
                ->first();

            if (is_array($request->reviewer_emails)) {
                $reviewerEmails = array_filter(array_map('trim', $request->reviewer_emails));
            } else {
                $reviewerEmails = explode(';', $request->reviewer_emails);
                $reviewerEmails = array_filter(array_map('trim', $reviewerEmails));
            }

            foreach ($reviewerEmails as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ResponseFormatter::error("Invalid reviewer email: {$email}", 422);
                }
            }

            if (count($reviewerEmails) > 10) {
                return ResponseFormatter::error('Too many reviewer emails (max 10)', 422);
            }

            if (empty($reviewerEmails)) {
                return ResponseFormatter::error('No valid reviewer emails provided', 422);
            }

            $project   = $beritaAcara->project;
            $emailData = [
                'doc_num'               => $beritaAcara->DocNum,
                'ba_type'               => $beritaAcara->BAType,
                'project_name'          => $project->ProjectName,
                'vendor_name'           => $project->vendor->VendorName ?? '',
                'progress_value'        => $beritaAcara->ProgressValue,
                'work_progress_percent' => $beritaAcara->WorkProgressPercent,
                'reviewer_emails'       => implode(';', $reviewerEmails),
                'reviewer_name'         => $request->reviewer_name ?? '',
                'url'                   => rtrim(config('app.url'), '/') . '/dokumen-paraf?attachment_id=' . ($attachment->id ?? '')
                                            . '&key=' . ($project->key_protect ?? ''),
            ];

            $url = setting('power_automate_email');

            $msgBody = View::make('email.review_dokumen_message', [
                'emailData' => $emailData,
            ])->render();

            $data = [
                'Title'         => 'Review Request for ' . $beritaAcara->DocNum,
                'AttchmentPath' => '',
                'AttchmentName' => '',
                'MsgBody'       => $msgBody,
                'SendTo'        => implode(';', $reviewerEmails),
                'SendCC'        => '',
                'Key' => setting('power_automate_notification_key'),
            ];

            Http::post($url, $data);

            $this->LogActivity(
                null,
                'Send Review Email - ' . strtoupper($beritaAcara->DocNum) . ' to: ' . implode(', ', $reviewerEmails),
                auth('api')->user()->name ?? 'system',
                ''
            );

            Log::info('Review email sent', [
                'berita_acara_id' => $beritaAcara->id,
                'doc_num'         => $beritaAcara->DocNum,
                'reviewer_emails' => $reviewerEmails,
                'sent_by'         => auth('api')->user()->name ?? 'system',
            ]);

            return ResponseFormatter::success([
                'berita_acara_id' => $beritaAcara->id,
                'doc_num'         => $beritaAcara->DocNum,
                'reviewer_emails' => $reviewerEmails,
                'email_data'      => $emailData,
            ], 'Review email sent successfully');
        } catch (\Exception $e) {
            Log::error('Error sending review email', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ResponseFormatter::error('Failed to send review email: ' . $e->getMessage(), 500);
        }
    }

    public function uploadSignedDocument(Request $request)
    {
        try {
            $request->validate([
                'file'            => 'required|file|mimes:pdf|max:10240',
                'attachment_id'   => 'required|exists:attachments,id',
                'berita_acara_id' => 'required|exists:berita_acaras,id',
            ]);

            $url    = setting('power_automate_upload_file_sharepoint');
            $apiKey = setting('api_key_upload_file_sharepoint');

            $attachment  = Attachment::find($request->attachment_id);
            $beritaAcara = BeritaAcara::with('project')->find($request->berita_acara_id);

            // Cross-check: attachment harus benar-benar milik berita acara ini
            // dan bertipe AllAttachment agar tidak bisa menimpa dokumen arbitrer.
            if (! $attachment || ! $beritaAcara || $attachment->berita_acara_id !== $beritaAcara->id) {
                return ResponseFormatter::error(null, 'Data not found', 404);
            }
            $this->authorizeBeritaAcara($beritaAcara);

            if ($attachment->NameType !== 'AllAttachment') {
                return ResponseFormatter::error(null, 'Only AllAttachment document can be replaced with signed version', 422);
            }

            $file     = $request->file('file');
            $fileName = $attachment->AttchName;

            $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $beritaAcara->project->VendorId . $beritaAcara->project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

            $file->storeAs('temp/signed', $fileName, 'public');

            $signedAttachment = Attachment::where('berita_acara_id', $beritaAcara->id)
                ->where('AttchName', $fileName)
                ->where('NameType', 'AllAttachment')
                ->first();

            if ($signedAttachment) {
                $response = $this->sharePointService->uploadFile(
                    file_get_contents($file->getPathname()),
                    $fileName,
                    $folderPath
                );

                if ($response->successful()) {
                    $validUrl = $this->sharePointService->sanitizeUrlPath($response->json('SpUrl'), $folderPath, $fileName);
                    $attachmentData = [
                        'SizeKB'    => $response->json('FileSize'),
                        'AttchName' => $fileName,
                        'UrlPath'   => $validUrl,
                        'UpdatedBy' => 'system',
                    ];

                    $signedAttachment->update($attachmentData);
                }
            }

            return ResponseFormatter::success([
                'attachment_id' => $signedAttachment?->id,
                'file_name'     => $fileName,
                'url'           => $signedAttachment?->UrlPath,
            ], 'Dokumen berhasil disimpan');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseFormatter::error($e->errors(), 'Validation error', 422);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Failed to upload signed document: ' . $e->getMessage(), 500);
        }
    }

    public function printPDF($id)
    {
        $attachment = Attachment::where('berita_acara_id', $id)->where('NameType', 'FullApprove')->first();

        if (! $attachment) {
            $attachment = Attachment::where('berita_acara_id', $id)->first();
        }

        if (! $attachment) {
            return ResponseFormatter::error(null, 'Attachment not found', 404);
        }

        $pattern = '~/AppDigDat/(.*?)/[^/]+$~';
        preg_match($pattern, $attachment->UrlPath, $matches);
        $folderPath = $matches[1] ?? null;

        $siteId     = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 62)->value('Value');
        $folderName = MasterLookupValue::where('Group', 'Sharepoint')->where('id', 63)->value('Value');

        if (empty($siteId) || empty($folderName) || empty($folderPath)) {
            Log::error('Error fetching SharePoint file: missing config', [
                'berita_acara_id' => $id,
                'has_site' => ! empty($siteId),
                'has_folder' => ! empty($folderName),
                'folderPath' => $folderPath,
            ]);

            return ResponseFormatter::error('SharePoint configuration incomplete', 500);
        }

        $filePath = ($folderPath ? $folderPath . '/' : '') . $attachment->AttchName;
        $enc = fn (string $p): string => implode('/', array_map('rawurlencode', explode('/', $p)));
        $relativePath = str_starts_with($filePath, 'ApprovalDoc/') ? substr($filePath, strlen('ApprovalDoc/')) : $filePath;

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
                    'berita_acara_id' => $id,
                    'has_graph_row' => (bool) $graphRow,
                    'has_login_row' => (bool) $loginRow,
                ]);

                return ResponseFormatter::error('SharePoint access token not available', 503);
            }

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
                'berita_acara_id' => $id,
                'used_purpose' => $usedPurpose,
                'graph_row_id' => $graphRow?->id,
                'login_row_id' => $loginRow?->id,
                'graph_expires' => $graphRow?->expires_at,
                'token_scopes' => $tokenScopes,
            ]);

            $data = null;
            $lastStatus = null;
            $lastBody = null;
            foreach ($urlsToTry as $metaUrl) {
                try {
                    $metaResp = $client->get($metaUrl, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $token,
                            'Accept' => 'application/json',
                        ],
                    ]);
                    if ($metaResp->getStatusCode() === 200) {
                        $tmp = json_decode((string) $metaResp->getBody(), true);
                        if (isset($tmp['@microsoft.graph.downloadUrl'])) {
                            $data = $tmp;
                            break;
                        }
                    }
                } catch (\GuzzleHttp\Exception\RequestException $e) {
                    $lastStatus = $e->getResponse()?->getStatusCode();
                    $lastBody = $e->getResponse() ? substr((string) $e->getResponse()->getBody(), 0, 1000) : null;
                    Log::warning('printPDF: SharePoint metadata try failed', [
                        'berita_acara_id' => $id,
                        'url' => $metaUrl,
                        'status' => $lastStatus,
                        'graph_body' => $lastBody,
                    ]);
                    continue;
                }
            }

            if (! isset($data['@microsoft.graph.downloadUrl'])) {
                Log::error('Error fetching SharePoint file: all metadata candidates failed', [
                    'berita_acara_id' => $id,
                    'tried' => $urlsToTry,
                    'used_purpose' => $usedPurpose,
                    'token_scopes' => $tokenScopes,
                    'status' => $lastStatus,
                    'graph_body' => $lastBody,
                ]);

                return ResponseFormatter::error('Failed to fetch file: ' . ($lastBody ?: 'metadata not found'), 500);
            }

            $fileResp = $client->get($data['@microsoft.graph.downloadUrl'], ['stream' => true]);

            $content     = $fileResp->getBody();
            $contentType = $fileResp->getHeaderLine('Content-Type');

            return response($content, 200)
                ->header('Content-Type', $contentType ?: 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $attachment->AttchName . '"');
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $status = $e->getResponse()?->getStatusCode();
            $body = $e->getResponse() ? substr((string) $e->getResponse()->getBody(), 0, 1000) : null;
            Log::error('Error fetching SharePoint file: ' . $e->getMessage(), [
                'berita_acara_id' => $id,
                'tried' => $urlsToTry ?? [],
                'status' => $status,
                'graph_body' => $body,
            ]);

            return ResponseFormatter::error('Failed to fetch file: ' . $e->getMessage(), 500);
        } catch (\Exception $e) {
            Log::error('Error fetching SharePoint file: ' . $e->getMessage(), [
                'berita_acara_id' => $id,
                'tried' => $urlsToTry ?? [],
            ]);

            return ResponseFormatter::error('Failed to fetch file: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Merge multiple PDF files into one using FPDI.
     * Lebih robust dari lara-pdf-merger untuk PDF non-standar.
     *
     * @param  array  $inputPaths  Array path file PDF yang akan di-merge
     * @param  string $outputPath  Path output file PDF hasil merge
     * @throws \Exception
     */
    private function mergePdfsWithFpdi(array $inputPaths, string $outputPath): void
    {
        $fpdi = new Fpdi();
        $fpdi->SetAutoPageBreak(false);

        $totalPages = 0;
        $cleanedTempFiles = [];

        foreach ($inputPaths as $pdfPath) {
            if (! file_exists($pdfPath)) {
                Log::warning('mergePdfsWithFpdi: file not found, skipping', ['path' => $pdfPath]);
                continue;
            }

            try {
                $pageCount = $fpdi->setSourceFile($pdfPath);
                for ($i = 1; $i <= $pageCount; $i++) {
                    $tplIdx = $fpdi->importPage($i);
                    $size   = $fpdi->getTemplateSize($tplIdx);

                    $fpdi->AddPage(
                        $size['width'] > $size['height'] ? 'L' : 'P',
                        [$size['width'], $size['height']]
                    );
                    $fpdi->useTemplate($tplIdx);
                    $totalPages++;
                }
            } catch (\Exception $e) {
                // FPDI gratis gagal untuk PDF 1.5+ (ObjStm/XRef stream, mis. output Adobe/Chrome).
                // Coba normalisasi dulu (expand ObjStm -> xref klasik 1.4) lalu import ulang.
                Log::warning('mergePdfsWithFpdi: direct import failed, trying clean', [
                    'path'  => $pdfPath,
                    'error' => $e->getMessage(),
                ]);

                $cleanedPath = $this->normalizePdfForFpdi($pdfPath);
                if ($cleanedPath === null || ! file_exists($cleanedPath)) {
                    Log::warning('mergePdfsWithFpdi: skipping corrupt PDF', [
                        'path'  => $pdfPath,
                        'error' => $e->getMessage(),
                    ]);
                    continue;
                }

                $cleanedTempFiles[] = $cleanedPath;

                try {
                    // Gunakan instance baru agar state parser bersih, lalu lanjutkan di instance utama
                    // dengan me-reload dari file yang sudah di-clean.
                    $probe = new Fpdi();
                    $probe->SetAutoPageBreak(false);
                    $pageCount = $probe->setSourceFile($cleanedPath);
                    unset($probe);

                    $pageCount = $fpdi->setSourceFile($cleanedPath);
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $tplIdx = $fpdi->importPage($i);
                        $size   = $fpdi->getTemplateSize($tplIdx);

                        $fpdi->AddPage(
                            $size['width'] > $size['height'] ? 'L' : 'P',
                            [$size['width'], $size['height']]
                        );
                        $fpdi->useTemplate($tplIdx);
                        $totalPages++;
                    }
                    Log::info('mergePdfsWithFpdi: cleaned PDF imported', [
                        'path'   => $pdfPath,
                        'clean'  => $cleanedPath,
                        'pages'  => $pageCount,
                    ]);
                } catch (\Exception $e2) {
                    Log::warning('mergePdfsWithFpdi: skipping corrupt PDF', [
                        'path'  => $pdfPath,
                        'error' => $e2->getMessage(),
                    ]);
                    continue;
                }
            }
        }

        foreach ($cleanedTempFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        if ($totalPages === 0) {
            throw new \Exception('Tidak ada halaman PDF yang berhasil di-import.');
        }

        $fpdi->Output($outputPath, 'F');
    }

    /**
     * Normalisasi PDF agar bisa dibaca parser gratis FPDI.
     * Menangani PDF 1.5+ dengan /ObjStm dan /XRef stream (output Adobe/Chrome/scanner modern)
     * dengan cara expand object streams dan rebuild xref klasik PDF-1.4.
     *
     * Urutan: coba external tools (qpdf/gs/mutool/python) jika tersedia,
     * fallback ke cleaner pure-PHP (tanpa dependensi baru).
     *
     * @return string|null Path file hasil clean, atau null jika tidak perlu / tidak bisa.
     */
    private function normalizePdfForFpdi(string $srcPath): ?string
    {
        if (! is_file($srcPath) || filesize($srcPath) < 10) {
            return null;
        }

        $raw = @file_get_contents($srcPath, false, null, 0, 512000);
        if ($raw === false || strpos($raw, '%PDF') === false) {
            return null;
        }
        $hasObjStm = strpos($raw, '/ObjStm') !== false;
        $hasXRefStream = (bool) preg_match('#/Type\s*/XRef#', $raw);
        unset($raw);

        if (! $hasObjStm && ! $hasXRefStream) {
            return null; // bukan kasus kompresi object-stream, cleaning tidak membantu
        }

        $dstPath = $srcPath . '.fpdi-clean.pdf';

        // 1) External tools jika tersedia di server (lebih robust untuk kasus kompleks)
        if ($this->cleanPdfWithExternalTools($srcPath, $dstPath)) {
            Log::info('normalizePdfForFpdi: cleaned via external tool', ['src' => $srcPath]);
            return $dstPath;
        }

        // 2) Pure-PHP fallback
        try {
            if ($this->cleanPdfPurePhp($srcPath, $dstPath)) {
                Log::info('normalizePdfForFpdi: cleaned via pure-PHP', ['src' => $srcPath]);
                return $dstPath;
            }
        } catch (\Exception $e) {
            Log::warning('normalizePdfForFpdi: pure-PHP clean failed', [
                'src'   => $srcPath,
                'error' => $e->getMessage(),
            ]);
        }

        if (is_file($dstPath)) {
            @unlink($dstPath);
        }

        return null;
    }

    /**
     * Coba bersihkan PDF memakai binary yang umum tersedia.
     * Return true jika $dst terbentuk dan valid (%PDF).
     */
    private function cleanPdfWithExternalTools(string $src, string $dst): bool
    {
        @unlink($dst);
        $escSrc = escapeshellarg($src);
        $escDst = escapeshellarg($dst);

        $commands = [
            // qpdf: disable object streams (paling tepat untuk kasus ini)
            "qpdf --qdf --object-streams=disable {$escSrc} {$escDst} 2>/dev/null",
            // ghostscript: rewrite sebagai 1.4 tanpa object streams
            "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dBATCH -dQUIET -sOutputFile={$escDst} {$escSrc} 2>/dev/null",
            // mutool (mupdf)
            "mutool clean -d {$escSrc} {$escDst} 2>/dev/null",
        ];

        foreach ($commands as $cmd) {
            $bin = explode(' ', $cmd, 2)[0];
            $which = trim((string) @shell_exec('command -v ' . escapeshellarg($bin) . ' 2>/dev/null'));
            if ($which === '') {
                continue;
            }
            @shell_exec($cmd);
            if ($this->isValidPdf($dst)) {
                return true;
            }
            @unlink($dst);
        }

        // python fallback (pypdf / pymupdf) jika tersedia
        $hasPython = trim((string) @shell_exec('command -v python3 2>/dev/null')) !== '';
        if ($hasPython) {
            $py = 'import sys;'
                . 'src=sys.argv[1];dst=sys.argv[2];'
                . 'ok=False;'
                . 'try:'
                . ' import fitz;'
                . ' d=fitz.open(src);'
                . ' d.save(dst,garbage=4,deflate=False,clean=True);'
                . ' ok=True;'
                . 'except Exception:'
                . ' try:'
                . '  from pypdf import PdfReader,PdfWriter;'
                . '  r=PdfReader(src);w=PdfWriter();'
                . '  [w.add_page(p) for p in r.pages];'
                . '  w.write(dst);ok=True;'
                . ' except Exception:'
                . '  pass;';
            @shell_exec('python3 -c ' . escapeshellarg($py) . ' ' . $escSrc . ' ' . $escDst . ' 2>/dev/null');
            if ($this->isValidPdf($dst)) {
                return true;
            }
            @unlink($dst);
        }

        return false;
    }

    private function isValidPdf(string $path): bool
    {
        if (! is_file($path) || filesize($path) < 10) {
            return false;
        }
        $head = @file_get_contents($path, false, null, 0, 8);
        return $head !== false && strpos($head, '%PDF') === 0;
    }

    private function decodeFlateStream(string $data): ?string
    {
        $d = @gzuncompress($data);
        if ($d !== false) {
            return $d;
        }
        $d = @gzinflate($data);
        if ($d !== false) {
            return $d;
        }
        if (strlen($data) > 6) {
            $d = @gzinflate(substr($data, 2, -4));
            if ($d !== false) {
                return $d;
            }
        }

        return null;
    }

    /**
     * Pure-PHP: expand /ObjStm, drop /XRef stream + /Linearized, rebuild xref klasik PDF-1.4.
     * Cukup untuk file seperti Adobe Acrobat Image Conversion (N kecil, FlateDecode).
     */
    private function cleanPdfPurePhp(string $src, string $dst): bool
    {
        $raw = @file_get_contents($src);
        if ($raw === false || strlen($raw) < 10 || strpos($raw, '%PDF') === false) {
            return false;
        }

        preg_match_all('/(\d+)\s+(\d+)\s+obj\b/', $raw, $m, PREG_OFFSET_CAPTURE);
        if (empty($m[0])) {
            return false;
        }

        $count = count($m[0]);
        $objs = [];
        for ($i = 0; $i < $count; $i++) {
            $num = (int) $m[1][$i][0];
            $gen = (int) $m[2][$i][0];
            $start = $m[0][$i][1];
            $end = ($i + 1 < $count) ? $m[0][$i + 1][1] : strlen($raw);
            $chunk = substr($raw, $start, $end - $start);
            $endPos = strpos($chunk, 'endobj');
            if ($endPos === false) {
                continue;
            }
            $rawObj = substr($chunk, 0, $endPos + 6);
            $objKwPos = strpos($rawObj, 'obj');
            $streamPos = strpos($rawObj, 'stream');
            if ($streamPos !== false && $streamPos > $objKwPos) {
                $dict = substr($rawObj, $objKwPos + 3, $streamPos - ($objKwPos + 3));
            } else {
                $dict = substr($rawObj, $objKwPos + 3, $endPos - ($objKwPos + 3));
            }
            // Simpan kemunculan terakhir (incremental update)
            $objs[$num] = ['gen' => $gen, 'raw' => $rawObj, 'dict' => $dict];
        }

        if (empty($objs)) {
            return false;
        }

        $rootNum = null;
        $rootGen = 0;
        $infoNum = null;
        $infoGen = 0;
        if (preg_match('/\/Root\s+(\d+)\s+(\d+)\s+R/', $raw, $rm)) {
            $rootNum = (int) $rm[1];
            $rootGen = (int) $rm[2];
        }
        if (preg_match('/\/Info\s+(\d+)\s+(\d+)\s+R/', $raw, $im)) {
            $infoNum = (int) $im[1];
            $infoGen = (int) $im[2];
        }
        if ($rootNum === null) {
            foreach ($objs as $num => $o) {
                if (strpos($o['dict'], '/Catalog') !== false) {
                    $rootNum = $num;
                    $rootGen = $o['gen'];
                    break;
                }
            }
        }
        if ($rootNum === null) {
            return false;
        }

        $plain = [];
        $objStmRaws = [];
        foreach ($objs as $num => $o) {
            $dict = $o['dict'];
            if ((bool) preg_match('#/Type\s*/XRef#', $dict) || strpos($dict, '/Linearized') !== false) {
                continue;
            }
            if (strpos($dict, '/ObjStm') !== false) {
                $objStmRaws[] = $o + ['num' => $num];
                continue;
            }
            $plain[$num] = $o['raw'];
        }

        $expanded = 0;
        foreach ($objStmRaws as $o) {
            $rawObj = $o['raw'];
            $dict = $o['dict'];
            if (! preg_match('/\/N\s+(\d+)/', $dict, $nm)) {
                continue;
            }
            if (! preg_match('/\/First\s+(\d+)/', $dict, $fm)) {
                continue;
            }
            $n = (int) $nm[1];
            $first = (int) $fm[1];
            if ($n <= 0 || $n > 500) {
                continue;
            }
            $streamPos = strpos($rawObj, 'stream');
            $endStreamPos = strpos($rawObj, 'endstream');
            if ($streamPos === false || $endStreamPos === false || $endStreamPos <= $streamPos) {
                continue;
            }
            $s = $streamPos + 6;
            while ($s < strlen($rawObj) && ($rawObj[$s] === "\r" || $rawObj[$s] === "\n")) {
                $s++;
            }
            $streamData = substr($rawObj, $s, $endStreamPos - $s);
            if (strpos($dict, 'FlateDecode') !== false) {
                $dec = $this->decodeFlateStream($streamData);
                if ($dec === null) {
                    $dec = $this->decodeFlateStream(rtrim($streamData, "\r\n"));
                }
                if ($dec === null) {
                    continue;
                }
            } else {
                $dec = $streamData;
            }
            if (strlen($dec) < $first) {
                continue;
            }
            $nums = preg_split('/\s+/', trim(substr($dec, 0, $first)));
            if (! is_array($nums) || count($nums) < 2 * $n) {
                continue;
            }
            for ($j = 0; $j < $n; $j++) {
                $objNum = (int) $nums[2 * $j];
                $off = (int) $nums[2 * $j + 1];
                $nextOff = ($j + 1 < $n) ? (int) $nums[2 * ($j + 1) + 1] : (strlen($dec) - $first);
                $len = $nextOff - $off;
                if ($objNum <= 0 || $off < 0 || $len <= 0) {
                    continue;
                }
                $body = substr($dec, $first + $off, $len);
                if ($body === false || trim($body) === '') {
                    continue;
                }
                $plain[$objNum] = $objNum . " 0 obj\n" . trim($body) . "\nendobj";
                $expanded++;
            }
        }

        if ($expanded === 0 && empty($objStmRaws)) {
            return false;
        }
        if (empty($plain) || ! isset($plain[$rootNum])) {
            return false;
        }

        ksort($plain, SORT_NUMERIC);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($plain as $num => $rawObj) {
            $offsets[$num] = strlen($out);
            $t = rtrim($rawObj);
            if (substr($t, -6) !== 'endobj') {
                $t .= "\nendobj";
            }
            $out .= $t . "\n";
        }
        $maxObj = max(array_keys($plain));
        $xrefPos = strlen($out);
        $out .= 'xref' . "\n" . '0 ' . ($maxObj + 1) . "\n";
        for ($i = 0; $i <= $maxObj; $i++) {
            $out .= isset($offsets[$i])
                ? sprintf('%010d 00000 n ' . "\n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $out .= 'trailer' . "\n" . '<< /Size ' . ($maxObj + 1) . ' /Root ' . $rootNum . ' ' . $rootGen . ' R';
        if ($infoNum !== null && isset($plain[$infoNum])) {
            $out .= ' /Info ' . $infoNum . ' ' . $infoGen . ' R';
        }
        $out .= " >>\nstartxref\n{$xrefPos}\n%%EOF";

        return @file_put_contents($dst, $out) !== false;
    }
}
