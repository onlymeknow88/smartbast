<?php

namespace Modules\ProjectVendor\Services;

use App\Models\BaApp;
use App\Models\BeritaAcara;
use App\Models\BeritaAcaraSummary;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\WorksheetBa;
use App\Models\WorksheetProject;
use App\Services\ApprovalTrackingService;
use App\Traits\ModelLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BeritaAcaraService
{
    use ModelLog;

    protected ApprovalTrackingService $approvalTracker;

    public function __construct(ApprovalTrackingService $approvalTracker)
    {
        $this->approvalTracker = $approvalTracker;
    }

    /**
     * Buat BeritaAcara baru (store) dalam DB::transaction.
     */
    public function create(Request $request): array
    {
        return DB::transaction(function () use ($request) {
            $project = Project::findOrFail($request->idProject);

            $this->updateProjectPIC($project, $request);

            $docNum              = $this->generateDocNum($project, $request->BAType);
            $workProgressPercent = $this->resolveWorkProgressPercent($request, $project->id);
            $progressValue       = $this->resolveProgressValue($request, $project->id);
            $withDeviasi         = $request->WithDeviasi ? 1 : 0;
            $userName            = auth('api')->user()->name;

            $beritaAcara = BeritaAcara::create([
                'project_id'           => $project->id,
                'po_id'                => null,
                'WithDeviasi'          => $withDeviasi,
                'KetDeviasi'           => $request->KetDeviasi,
                'BAType'               => $request->BAType,
                'DocNum'               => $docNum,
                'DocStatus'            => $request->type,
                'ProgressValue'        => $progressValue,
                'WorkProgressPercent'  => $workProgressPercent,
                'is_progress_pekerjaan'=> $request->has('is_progress_pekerjaan') ? (int) $request->is_progress_pekerjaan : null,
                'NilaiTagihan'         => $request->NilaiTagihan ?? 0,
                'PotonganUangMuka'     => $request->PotonganUangMuka ?? 0,
                'PotonganRetensi'      => $request->PotonganRetensi ?? 0,
                'isAdjusmentActive'    => filter_var($request->isAdjusmentActive, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'adjusment'            => $request->adjusment ?? 0,
                'adjusmentMode'        => $request->adjusmentMode ?? 'plus',
                'CreatedBy'            => $userName,
            ]);

            if ($request->BAType === 'BAST' && $request->filled('berita_acara_summary')) {
                $this->saveBeritaAcaraSummary($beritaAcara, $request->berita_acara_summary);
            }

            $this->createBeritaAcaraApp($beritaAcara, $project, $docNum, $userName);

            $worksheetBA = $this->saveWorksheetBA($beritaAcara, $request->worksheet_projects, $userName);

            if ($request->type === 'Draft') {
                $beritaAcara->beritaAcaraApp()->update(['ApprovalStatus' => 'Draft']);
                $this->LogActivity(null, 'Created Draft - ' . strtoupper($docNum), $userName, '');

                return compact('project', 'beritaAcara', 'worksheetBA');
            }

            // Submit
            $baApp = $beritaAcara->beritaAcaraApp;
            $baApp->update(['ApprovalStatus' => 'Submit']);
            $approvalTracking = $this->trackApprovalSubmission($baApp, $beritaAcara);
            $this->LogActivity(null, 'Created & Submitted - ' . strtoupper($docNum), $userName, '');

            return compact('project', 'beritaAcara', 'worksheetBA', 'approvalTracking');
        });
    }

    /**
     * Update BeritaAcara (update) dalam DB::transaction.
     */
    public function update(BeritaAcara $beritaAcara, Request $request): array
    {
        return DB::transaction(function () use ($beritaAcara, $request) {
            $project  = Project::findOrFail($request->idProject ?? $beritaAcara->project_id);
            $userName = auth('api')->user()->name;

            $this->updateProjectPIC($project, $request);

            $workProgressPercent = $this->resolveWorkProgressPercent($request, $project->id);
            $progressValue       = $this->resolveProgressValue($request, $project->id);
            $withDeviasi         = $request->WithDeviasi ? 1 : 0;

            $beritaAcara->update([
                'WithDeviasi'          => $withDeviasi,
                'KetDeviasi'           => $request->KetDeviasi,
                'BAType'               => $request->BAType ?? $beritaAcara->BAType,
                'ProgressValue'        => $progressValue,
                'WorkProgressPercent'  => $workProgressPercent,
                'is_progress_pekerjaan'=> $request->has('is_progress_pekerjaan') ? (int) $request->is_progress_pekerjaan : $beritaAcara->is_progress_pekerjaan,
                'NilaiTagihan'         => $request->NilaiTagihan ?? $beritaAcara->NilaiTagihan,
                'PotonganUangMuka'     => $request->PotonganUangMuka ?? $beritaAcara->PotonganUangMuka,
                'PotonganRetensi'      => $request->PotonganRetensi ?? $beritaAcara->PotonganRetensi,
                'isAdjusmentActive'    => filter_var($request->isAdjusmentActive, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'adjusment'            => $request->adjusment ?? $beritaAcara->adjusment,
                'adjusmentMode'        => $request->adjusmentMode ?? $beritaAcara->adjusmentMode,
                'UpdatedBy'            => $userName,
            ]);

            // Update summary jika BAST
            if ($beritaAcara->BAType === 'BAST' && $request->filled('berita_acara_summary')) {
                $this->upsertBeritaAcaraSummary($beritaAcara, $request->berita_acara_summary);
            }

            // Update worksheet BA
            $worksheetBA = $this->updateWorksheetBA($beritaAcara, $request->worksheet_projects, $userName);

            $this->applyDocumentStatus($beritaAcara, $request->type, $userName);

            return compact('project', 'beritaAcara', 'worksheetBA');
        });
    }

    /**
     * Hapus BeritaAcara beserta semua relasinya dalam DB::transaction.
     */
    public function delete(BeritaAcara $beritaAcara): void
    {
        DB::transaction(function () use ($beritaAcara) {
            $userName = auth('api')->user()->name;

            // Reset PIC info di project
            $beritaAcara->project()->update([
                'PICName'    => null,
                'PICAddress' => null,
                'PICPosition' => null,
                'UpdatedBy'  => $userName,
            ]);

            // Reset invoice dan realisasi worksheet projects
            foreach ($beritaAcara->worksheetBa as $item) {
                WorksheetProject::where('id', $item->worksheet_project_id)->update([
                    'Invoice'     => 0,
                    'Realisation' => 0,
                    'UpdatedBy'   => $userName,
                ]);
            }

            // Hapus semua relasi
            Attachment::where('berita_acara_id', $beritaAcara->id)->delete();
            BeritaAcaraSummary::where('berita_acara_id', $beritaAcara->id)->delete();
            BaApp::where('berita_acara_id', $beritaAcara->id)->delete();
            WorksheetBa::where('berita_acara_id', $beritaAcara->id)->delete();

            $this->LogActivity(null, 'Deleted - ' . strtoupper($beritaAcara->DocNum), $userName, '');

            $beritaAcara->delete();
        });
    }

    /**
     * Hapus semua WorksheetBa berdasarkan project_id.
     * Fix bug lama: query builder selalu truthy, perlu cek isEmpty().
     */
    public function deleteWorksheetBaByProjectId(int $projectId): int
    {
        $worksheetBas = WorksheetBa::where('project_id', $projectId)->get();

        if ($worksheetBas->isEmpty()) {
            return 0;
        }

        foreach ($worksheetBas as $item) {
            WorksheetProject::where('id', $item->worksheet_project_id)->update([
                'Invoice'     => 0,
                'Realisation' => 0,
            ]);
        }

        return WorksheetBa::where('project_id', $projectId)->delete();
    }

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    public function updateProjectPIC(Project $project, Request $request): void
    {
        $project->update([
            'PICName'     => $request->PICName,
            'PICPosition' => $request->PICPosition,
            'PICAddress'  => $request->PICAddress,
        ]);
    }

    public function generateDocNum(Project $project, string $baType): string
    {
        $projectAbbr = collect(explode(' ', $project->ProjectName))
            ->map(fn ($word) => substr($word, 0, 1))
            ->implode('');

        $lastDoc = BeritaAcara::where('project_id', $project->id)
            ->where('BAType', $baType)
            ->orderByDesc('id')
            ->first();

        $autoNumber = 1;
        if ($lastDoc) {
            preg_match('/' . preg_quote($baType, '/') . '-(\d+)/', $lastDoc->DocNum, $matches);
            $autoNumber = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        }

        return sprintf(
            '%s/%s-%d/%s/%s/%s/%s',
            $project->Company,
            $baType,
            $autoNumber,
            $project->Abbreviation,
            $projectAbbr,
            date('m'),
            date('y')
        );
    }

    public function resolveWorkProgressPercent(Request $request, int $projectId): float|int
    {
        if (! empty($request->WorkProgressPercent)) {
            return $request->WorkProgressPercent;
        }

        $total = BeritaAcara::where('project_id', $projectId)
            ->where('BAType', 'BAPP')
            ->whereHas('beritaAcaraApp', fn ($q) => $q->where('ApprovalStatus', 'Approved'))
            ->sum('WorkProgressPercent');

        return $total > 0 ? round($total, 2) : 0;
    }

    public function resolveProgressValue(Request $request, int $projectId): float|int
    {
        if (! empty($request->ProgressValue)) {
            return $request->ProgressValue;
        }

        $total = BeritaAcara::where('project_id', $projectId)
            ->where('BAType', 'BAPP')
            ->whereHas('beritaAcaraApp', fn ($q) => $q->where('ApprovalStatus', 'Approved'))
            ->sum('ProgressValue');

        return $total > 0 ? round($total, 2) : 0;
    }

    protected function saveBeritaAcaraSummary(BeritaAcara $beritaAcara, array $summary): void
    {
        $beritaAcara->summary()->create([
            'nilai_retensi'         => $summary['nilai_retensi'] ?? 0,
            'total_nilai'           => $summary['potongan_retensi'] ?? $summary['total_nilai'] ?? 0,
            'total_nilai_pekerjaan' => $summary['nilai_bast'] ?? $summary['total_nilai_pekerjaan'] ?? 0,
        ]);
    }

    protected function upsertBeritaAcaraSummary(BeritaAcara $beritaAcara, array $summary): void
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

    protected function createBeritaAcaraApp(BeritaAcara $beritaAcara, Project $project, string $docNum, string $userName): void
    {
        $beritaAcara->beritaAcaraApp()->create([
            'project_id'      => $project->id,
            'ApprovalName'    => '-',
            'CreatedBy'       => $userName,
            'DocNum'          => $docNum,
            'ApprovalStatus'  => '-',
            'Approvers'       => '-',
            'berita_acara_id' => $beritaAcara->id,
        ]);
    }

    protected function saveWorksheetBA(BeritaAcara $beritaAcara, ?array $worksheetProjects, string $userName): array
    {
        $result = [];

        if (empty($worksheetProjects) || ! is_array($worksheetProjects)) {
            return $result;
        }

        foreach ($worksheetProjects as $worksheetProject) {
            $result[] = WorksheetBa::create([
                'berita_acara_id'      => $beritaAcara->id,
                'PONum'                => $worksheetProject['PONum'] ?? null,
                'worksheet_project_id' => $worksheetProject['id'],
                'Invoice'              => $worksheetProject['Invoice'] ?? 0,
                'Realisation'          => $worksheetProject['Realisation'] ?? 0,
                'CreatedBy'            => $userName,
            ]);
        }

        return $result;
    }

    protected function updateWorksheetBA(BeritaAcara $beritaAcara, ?array $worksheetProjects, string $userName): array
    {
        if (empty($worksheetProjects) || ! is_array($worksheetProjects)) {
            return [];
        }

        $result = [];
        foreach ($worksheetProjects as $worksheetProject) {
            $result[] = WorksheetBa::updateOrCreate(
                [
                    'berita_acara_id'      => $beritaAcara->id,
                    'worksheet_project_id' => $worksheetProject['id'],
                ],
                [
                    'PONum'       => $worksheetProject['PONum'] ?? null,
                    'Invoice'     => $worksheetProject['Invoice'] ?? 0,
                    'Realisation' => $worksheetProject['Realisation'] ?? 0,
                    'UpdatedBy'   => $userName,
                ]
            );
        }

        return $result;
    }

    protected function applyDocumentStatus(BeritaAcara $beritaAcara, ?string $type, string $userName): void
    {
        if ($type === 'Draft') {
            $beritaAcara->update(['DocStatus' => 'Draft']);
            $this->LogActivity(null, 'Updated Draft - ' . strtoupper($beritaAcara->DocNum), $userName, '');
            return;
        }

        if ($type === 'Submit') {
            $beritaAcara->update(['DocStatus' => 'Submit']);
            $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();

            if ($baApp) {
                try {
                    $this->approvalTracker->trackSubmission($baApp);
                } catch (\Exception $e) {
                    Log::error('BeritaAcaraService: Failed to track approval submission on update', [
                        'berita_acara_id' => $beritaAcara->id,
                        'ba_app_id'       => $baApp->id,
                        'error'           => $e->getMessage(),
                    ]);
                }
            }

            $this->LogActivity(null, 'Submitted - ' . strtoupper($beritaAcara->DocNum), $userName, '');
        }
    }

    protected function trackApprovalSubmission(BaApp $baApp, BeritaAcara $beritaAcara): array
    {
        try {
            $metrics = $this->approvalTracker->trackSubmission($baApp);

            Log::info('BeritaAcara submitted with approval tracking', [
                'berita_acara_id'    => $beritaAcara->id,
                'ba_app_id'          => $baApp->id,
                'doc_num'            => $beritaAcara->DocNum,
                'is_resubmission'    => $baApp->needsResubmission(),
                'resubmission_count' => $metrics['resubmission_count'] ?? 0,
            ]);

            return [
                'first_submitted_at' => $baApp->first_submitted_at,
                'total_approval_days'=> $baApp->total_approval_days ?? 0,
                'resubmission_count' => $metrics['resubmission_count'] ?? 0,
                'is_fully_approved'  => $baApp->is_fully_approved ?? false,
            ];
        } catch (\Exception $e) {
            Log::error('BeritaAcaraService: Failed to track approval submission', [
                'berita_acara_id' => $beritaAcara->id,
                'error'           => $e->getMessage(),
            ]);

            return [];
        }
    }
}
