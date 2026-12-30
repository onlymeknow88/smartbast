<?php

namespace App\Services\CustomApproval;

use App\Models\BaApp;
use App\Models\BaAppCustomFlow;
use App\Models\BaAppCustomStep;
use App\Models\BaAppManualReviewer;
use App\Models\MasterApprovalFlow;
use App\Models\MasterApprovalFlowLevel;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Membangun chain 5 level dari template flow + orchart + input manual.
 *
 * Aturan penting:
 *  - Slot orchart yang kosong dan boleh dilewati -> is_skipped = 1.
 *  - Slot orchart yang kosong dan TIDAK boleh dilewati (Director) -> exception.
 *  - is_final pindah ke step terakhir yang tidak skipped.
 */
class ChainBuilder
{
    public function __construct(private OrchartResolver $orchart) {}

    /**
     * Buat header flow (status PendingSetup). Chain belum di-snapshot.
     */
    public function createFlow(BaApp $baApp, Project $project, int $flowId): BaAppCustomFlow
    {
        return BaAppCustomFlow::create([
            'ba_app_id' => $baApp->id,
            'berita_acara_id' => $baApp->berita_acara_id,
            'project_id' => $project->id,
            'flow_id' => $flowId,
            'status' => BaAppCustomFlow::STATUS_PENDING_SETUP,
            'current_sequence' => 0,
            'total_sequences' => 0,
            'CreatedBy' => $this->currentActor(),
        ]);
    }

    /**
     * Nama aktornya: user yang login di guard mana pun, fallback SYS.
     * Aman dipanggil tanpa session (mis. artisan/test).
     */
    private function currentActor(): string
    {
        foreach (['web', 'api', 'api_vendor'] as $guard) {
            try {
                $user = auth($guard)->user();
                if ($user?->name) {
                    return (string) $user->name;
                }
            } catch (\Throwable) {
                // guard belum dikonfigurasi / tidak ada user
            }
        }

        return 'SYS';
    }

    /**
     * Flow id yang berlaku untuk project (custom bila project_filter cocok).
     */
    public static function flowIdForProject(Project $project): int
    {
        if ($project->approval_flow_id) {
            return (int) $project->approval_flow_id;
        }

        $flow = MasterApprovalFlow::customTrigger();

        if (! $flow) {
            throw new RuntimeException('Template alur CUSTOM_OTHER belum terdaftar. Jalankan migration.');
        }

        return (int) $flow->id;
    }

    /**
     * Preview chain untuk ditampilkan di modal Setup (belum disimpan).
     *
     * @return array<int, array<string, mixed>>
     */
    public function preview(Project $project, array $manual = []): array
    {
        $levels = MasterApprovalFlowLevel::query()
            ->where('flow_id', self::flowIdForProject($project))
            ->orderBy('sequence')
            ->get();

        $roles = $this->orchart->resolve($project);
        $rows = [];

        foreach ($levels as $level) {
            $approver = null;
            $skipped = false;
            $warning = null;

            if ($level->approver_source === 'orchart') {
                // Slot checker mengembang: satu step per email reviewer.
                if ($level->orchart_role === OrchartResolver::ROLE_CHECKER) {
                    $checkers = $this->orchart->resolveCheckers($project);

                    if (empty($checkers)) {
                        if ($level->is_skippable) {
                            $rows[] = $this->skippedRow($level, 'Reviewer belum terdefinisi di Org Chart (tahap ini dilewati).');
                        } else {
                            $rows[] = $this->pendingRow($level, 'Reviewer belum terdefinisi di Org Chart (wajib ada).');
                        }

                        continue;
                    }

                    foreach ($checkers as $checker) {
                        $rows[] = [
                            'sequence' => $level->sequence,
                            'level_code' => $level->level_code,
                            'level_label' => $level->level_label,
                            'approver_source' => $level->approver_source,
                            'orchart_role' => $level->orchart_role,
                            'is_skippable' => (bool) $level->is_skippable,
                            'is_final' => false,
                            'approver' => $checker,
                            'is_skipped' => false,
                            'warning' => null,
                        ];
                    }

                    continue;
                }

                $data = $roles[$level->orchart_role] ?? null;

                if ($data && $data['defined']) {
                    $approver = ['email' => $data['email'], 'name' => $data['name']];
                } elseif ($level->is_skippable) {
                    $skipped = true;
                    $warning = "{$level->level_label} belum terdefinisi di Org Chart (tahap ini dilewati).";
                } else {
                    $warning = "{$level->level_label} belum terdefinisi di Org Chart (wajib ada).";
                }

                $rows[] = [
                    'sequence' => $level->sequence,
                    'level_code' => $level->level_code,
                    'level_label' => $level->level_label,
                    'approver_source' => $level->approver_source,
                    'orchart_role' => $level->orchart_role,
                    'is_skippable' => (bool) $level->is_skippable,
                    'is_final' => (bool) $level->is_final,
                    'approver' => $approver,
                    'is_skipped' => $skipped,
                    'warning' => $warning,
                ];
            } else {
                $key = strtolower($level->level_code);
                $slotData = $manual[$key] ?? [];
                $items = $this->extractManualItems($slotData);

                if (empty($items)) {
                    $rows[] = [
                        'sequence' => $level->sequence,
                        'level_code' => $level->level_code,
                        'level_label' => $level->level_label,
                        'approver_source' => $level->approver_source,
                        'orchart_role' => $level->orchart_role,
                        'is_skippable' => (bool) $level->is_skippable,
                        'is_final' => false,
                        'approver' => null,
                        'is_skipped' => (bool) $level->is_skippable,
                        'warning' => $level->is_skippable
                            ? "{$level->level_label} opsional (dapat dikosongkan)."
                            : "{$level->level_label} wajib diisi manual.",
                    ];
                } else {
                    $baseLabel = preg_replace('/\s+\d+$/', '', $level->level_label);
                    foreach ($items as $idx => $item) {
                        $code = $idx === 0 ? $level->level_code : "{$level->level_code}_" . ($idx + 1);
                        $label = $idx === 0 ? $level->level_label : "{$baseLabel} " . ($idx + 2);

                        $rows[] = [
                            'sequence' => $level->sequence,
                            'level_code' => $code,
                            'level_label' => $label,
                            'approver_source' => $level->approver_source,
                            'orchart_role' => $level->orchart_role,
                            'is_skippable' => (bool) $level->is_skippable,
                            'is_final' => false,
                            'approver' => $item,
                            'is_skipped' => false,
                            'warning' => null,
                        ];
                    }
                }

                continue;
            }
        }

        // Nomor ulang sequence 1..N setelah ekspansi checker, supaya token,
        // current_sequence, dan nextStep() selalu konsisten.
        $seq = 0;
        foreach ($rows as &$row) {
            $row['sequence'] = ++$seq;
        }
        unset($row);

        // is_final selalu di step terakhir yang tidak di-skip.
        $lastLive = null;
        foreach ($rows as &$row) {
            $row['is_final'] = false;
            if (! $row['is_skipped'] && ! empty($row['approver']['email'])) {
                $lastLive = &$row;
            }
        }
        unset($row);
        if ($lastLive !== null) {
            $lastLive['is_final'] = true;
        }

        return array_values($rows);
    }

    private function skippedRow($level, string $warning): array
    {
        return [
            'sequence' => $level->sequence,
            'level_code' => $level->level_code,
            'level_label' => $level->level_label,
            'approver_source' => $level->approver_source,
            'orchart_role' => $level->orchart_role,
            'is_skippable' => (bool) $level->is_skippable,
            'is_final' => false,
            'approver' => null,
            'is_skipped' => true,
            'warning' => $warning,
        ];
    }

    private function pendingRow($level, string $warning): array
    {
        $row = $this->skippedRow($level, $warning);
        $row['is_skipped'] = false;

        return $row;
    }

    /**
     * Simpan chain ke ba_app_custom_steps. Idempoten: bila step sudah ada, return.
     *
     * @throws RuntimeException
     */
    public function snapshot(BaAppCustomFlow $flow, Project $project, array $manual, string $actor): BaAppCustomFlow
    {
        $this->orchart->assertDeptExists($project);
        $this->orchart->assertDirectorExists($project);

        return DB::transaction(function () use ($flow, $project, $manual, $actor) {
            // Lock baris flow supaya double-click tidak menghasilkan dua chain.
            $locked = BaAppCustomFlow::lockForUpdate()->find($flow->id);

            if ($locked->status !== BaAppCustomFlow::STATUS_PENDING_SETUP) {
                throw new RuntimeException('Dokumen ini sudah disetup sebelumnya.');
            }

            if ($locked->steps()->exists()) {
                throw new RuntimeException('Chain sudah pernah dibuat untuk dokumen ini.');
            }

            $rows = $this->preview($project, $manual);

            $created = [];

            foreach ($rows as $row) {
                if ($row['is_skipped']) {
                    $created[] = [
                        'custom_flow_id' => $locked->id,
                        'ba_app_id' => $locked->ba_app_id,
                        'sequence' => $row['sequence'],
                        'level_code' => $row['level_code'],
                        'level_label' => $row['level_label'],
                        'approver_source' => $row['approver_source'],
                        'orchart_role' => $row['orchart_role'],
                        'approver_email' => '-',
                        'approver_name' => null,
                        'is_skipped' => true,
                        'is_final' => false,
                        'CreatedBy' => $actor,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    continue;
                }

                if (empty($row['approver']['email'])) {
                    if ($row['approver_source'] === 'manual' && $row['is_skippable']) {
                        $created[] = [
                            'custom_flow_id' => $locked->id,
                            'ba_app_id' => $locked->ba_app_id,
                            'sequence' => $row['sequence'],
                            'level_code' => $row['level_code'],
                            'level_label' => $row['level_label'],
                            'approver_source' => $row['approver_source'],
                            'orchart_role' => $row['orchart_role'],
                            'approver_email' => '-',
                            'approver_name' => null,
                            'is_skipped' => true,
                            'is_final' => false,
                            'CreatedBy' => $actor,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        continue;
                    }

                    throw new RuntimeException($row['warning'] ?? 'Slot approver belum lengkap.');
                }

                $email = strtolower(trim($row['approver']['email']));

                // Orang yang sama BOLEH mengisi beberapa slot (mis. Reviewer 2
                // merangkap Department Head 2) — tiap sequence tetap butuh
                // approval terpisah.

                $created[] = [
                    'custom_flow_id' => $locked->id,
                    'ba_app_id' => $locked->ba_app_id,
                    'sequence' => $row['sequence'],
                    'level_code' => $row['level_code'],
                    'level_label' => $row['level_label'],
                    'approver_source' => $row['approver_source'],
                    'orchart_role' => $row['orchart_role'],
                    'approver_email' => $email,
                    'approver_name' => $row['approver']['name'] ?? null,
                    'is_skipped' => false,
                    'is_final' => false,
                    'CreatedBy' => $actor,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            BaAppCustomStep::insert($created);

            // Persist input manual supaya bisa diaudit & diprefill ulang.
            foreach ($rows as $row) {
                if ($row['approver_source'] !== 'manual' || empty($row['approver']['email'])) {
                    continue;
                }
                BaAppManualReviewer::updateOrCreate(
                    ['ba_app_id' => $locked->ba_app_id, 'level_code' => $row['level_code']],
                    [
                        'approver_email' => $row['approver']['email'],
                        'approver_name' => $row['approver']['name'] ?? null,
                        'AssignedBy' => $actor,
                        'AssignedAt' => now(),
                    ]
                );
            }

            $liveSteps = $locked->steps()->get()->sortBy('sequence')->values();
            $finalStep = $liveSteps->filter(fn ($s) => ! $s->is_skipped)->last();

            if (! $finalStep) {
                throw new RuntimeException('Tidak ada approver yang valid dalam chain.');
            }

            $finalStep->is_final = true;
            $finalStep->save();

            $firstStep = $liveSteps->first(fn ($s) => ! $s->is_skipped);

            $locked->update([
                'status' => BaAppCustomFlow::STATUS_IN_PROGRESS,
                'current_sequence' => $firstStep?->sequence ?? 0,
                'total_sequences' => $liveSteps->count(),
                'SetupBy' => $actor,
                'SetupAt' => now(),
                'first_notified_at' => now(),
                'UpdatedBy' => $actor,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Ekstrak daftar approver manual dari slot (mendukung single object, list, atau objek dengan extras).
     *
     * @return array<int, array{email: string, name: string|null}>
     */
    private function extractManualItems($slotData): array
    {
        if (empty($slotData)) {
            return [];
        }

        $items = [];

        // Bentuk list: [ 0 => ['email' => ...], 1 => ['email' => ...] ]
        if (is_array($slotData) && isset($slotData[0])) {
            foreach ($slotData as $it) {
                if (! empty($it['email'])) {
                    $items[] = [
                        'email' => strtolower(trim((string) $it['email'])),
                        'name' => ! empty($it['name']) ? trim((string) $it['name']) : null,
                    ];
                }
            }

            return $items;
        }

        // Bentuk primary di top-level: ['email' => ...]
        if (! empty($slotData['email'])) {
            $items[] = [
                'email' => strtolower(trim((string) $slotData['email'])),
                'name' => ! empty($slotData['name']) ? trim((string) $slotData['name']) : null,
            ];
        }

        // Tambahan baris (extras): ['extras' => [ ['email' => ...], ... ]]
        if (! empty($slotData['extras']) && is_array($slotData['extras'])) {
            foreach ($slotData['extras'] as $ex) {
                if (! empty($ex['email'])) {
                    $items[] = [
                        'email' => strtolower(trim((string) $ex['email'])),
                        'name' => ! empty($ex['name']) ? trim((string) $ex['name']) : null,
                    ];
                }
            }
        }

        return $items;
    }
}
