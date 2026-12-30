<?php

namespace App\Services\CustomApproval;

use App\Models\MasterApprovalFlow;
use App\Models\Project;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Aplicasi konfigurasi alur approval dari form Project create/edit.
 *
 * Aturan:
 *  - Dropdown "Other - Alur Kustom" -> approval_flow_id = CUSTOM_OTHER dan
 *    projects.project_filter = 'Other' (penanda pemicu).
 *  - Slot orchart (DeptHead 1, DivHead 1, Director) TIDAK boleh di-override:
 *    nilai dari request diabaikan, selalu diambil dari orchart.
 *  - Dua slot manual wajib diisi.
 */
class ProjectFlowConfigurator
{
    public function __construct(private OrchartResolver $orchart) {}

    /**
     * @return array{approval_flow_id: int|null, project_filter: string|null, manual: array, custom: bool}
     */
    public function resolve(Request $request, ?Project $project = null): array
    {
        $trigger = (string) config('custom_approval.trigger_project_filter', 'Other');
        $flowId = $request->input('approval_flow_id');
        $flow = $flowId ? MasterApprovalFlow::find($flowId) : null;
        $isCustom = (bool) ($flow?->is_custom);

        // Standar: bersihkan semua penanda custom.
        if (! $isCustom) {
            return [
                'approval_flow_id' => null,
                'project_filter' => null,
                'manual' => [],
                'custom' => false,
            ];
        }

        if (! \App\Models\AppSetting::isCustomApprovalEnabled()) {
            throw new RuntimeException(
                'Alur approval kustom sedang dinonaktifkan di server. '
                .'Pilih "Routing Standar" atau hubungi administrator.'
            );
        }

        $this->orchart->assertDeptExists($project ?? new Project(['DeptId' => $request->input('DeptId')]));
        $this->orchart->assertDirectorExists($project ?? new Project(['DeptId' => $request->input('DeptId')]));

        $manual = $this->validateManual($request);

        return [
            'approval_flow_id' => (int) $flow->id,
            'project_filter' => $flow->project_filter_value ?: $trigger,
            'manual' => $manual,
            'custom' => true,
        ];
    }

    /**
     * Baca slot manual dari request.
     *
     * MENERIMA DUA bentuk payload (shape frontend berubah sejak awal implementasi):
     *   nested : custom_manual.depthead2.email  {depthead2:{email,name}, divhead2:{email,name}}
     *   flat   : custom_manual.depthead2_email   {depthead2_email, divhead2_email, ...}
     *
     * Tanpa normalisasi ini, form selalu terkirim 422 karena bentuknya beda.
     *
     * @throws RuntimeException
     */
    private function validateManual(Request $request): array
    {
        $nested = (array) $request->input('custom_manual', []);

        $get = function (string $slot, string $field) use ($request, $nested) {
            // nested dulu (bentuk yang dikirim ApprovalFlowPanel.jsx)
            $value = data_get($nested, $slot.'.'.$field);
            if (filled($value)) {
                return $value;
            }

            // flat (bentuk alternatif)
            return $request->input('custom_manual.'.$slot.'_'.$field);
        };

        $chk = strtolower(trim((string) $get('checker2', 'email')));
        $dept = strtolower(trim((string) $get('depthead2', 'email')));
        $div = strtolower(trim((string) $get('divhead2', 'email')));

        $errors = [];

        if ($chk !== '' && ! filter_var($chk, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email Reviewer 2 tidak valid.';
        }

        if ($dept !== '' && ! filter_var($dept, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email Department Head 2 tidak valid.';
        }

        if ($div !== '' && ! filter_var($div, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email Division Head 2 tidak valid.';
        }

        if ($errors) {
            throw new RuntimeException(implode(' ', $errors));
        }

        // Orang yang sama BOLEH mengisi beberapa slot manual (mis. Reviewer 2
        // merangkap Department Head 2) — tidak ada keharusan beda orang.

        $nameField = function ($slot) use ($get) {
            $name = trim((string) $get($slot, 'name'));

            return $name === '' ? null : $name;
        };

        $extractExtras = function (string $slot, string $slotLabel) use ($nested) {
            $rawExtras = data_get($nested, $slot.'.extras', []);
            if (! is_array($rawExtras)) {
                return [];
            }
            $clean = [];
            foreach ($rawExtras as $idx => $item) {
                $email = strtolower(trim((string) ($item['email'] ?? '')));
                $name = trim((string) ($item['name'] ?? ''));
                if ($email !== '') {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException("Format email {$slotLabel} tambahan ke-" . ($idx + 1) . " tidak valid: {$email}");
                    }
                    $clean[] = [
                        'email' => $email,
                        'name' => $name !== '' ? $name : null,
                    ];
                }
            }
            return $clean;
        };

        return [
            'checker2' => [
                'email' => $chk !== '' ? $chk : null,
                'name' => $chk !== '' ? $nameField('checker2') : null,
                'extras' => $extractExtras('checker2', 'Reviewer'),
            ],
            'depthead2' => [
                'email' => $dept !== '' ? $dept : null,
                'name' => $dept !== '' ? $nameField('depthead2') : null,
                'extras' => $extractExtras('depthead2', 'Department Head'),
            ],
            'divhead2' => [
                'email' => $div !== '' ? $div : null,
                'name' => $div !== '' ? $nameField('divhead2') : null,
                'extras' => $extractExtras('divhead2', 'Division Head'),
            ],
        ];
    }

    /**
     * Resolve +susun payload kolom project, lalu sisipkan ke $data.
     *
     * @throws RuntimeException
     */
    public function apply(Request $request, array &$data): array
    {
        $resolved = $this->resolve($request);

        $data['approval_flow_id'] = $resolved['approval_flow_id'];
        $data['project_filter'] = $resolved['project_filter'];
        // Persist approver manual per project supaya tidak diisi ulang
        // setiap pengajuan (null bila kembali ke Standard).
        $data['custom_manual'] = $resolved['custom'] ? $resolved['manual'] : null;

        return $resolved;
    }

    /**
     * Preview chain untuk form Project (read-only orchart + manual input).
     */
    public function previewForProject(Request $request, Project $project): array
    {
        return app(ChainBuilder::class)->preview($project, (array) $request->input('custom_manual', []));
    }
}
