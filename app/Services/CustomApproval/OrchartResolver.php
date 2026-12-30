<?php

namespace App\Services\CustomApproval;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Ambil approver dari org chart (vw_orchartapproval).
 *
 * Sengaja TIDAK memakai SP_GetApprovalByDeptLevel karena SP tersebut:
 *  - me-hardcode level (Depthead/Divhead/Director) via string Approval, dan
 *  - menggabungkan beberapa Checker menjadi satu string "a@b; c@d".
 *
 * Alur kustom butuh memilih kolom per slot, jadi query view langsung.
 */
class OrchartResolver
{
    public const ROLE_DEPTHEAD = 'depthead';

    public const ROLE_DIVHEAD = 'divhead';

    public const ROLE_DIRECTOR = 'director';

    public const ROLE_CHECKER = 'checker';

    /**
     * Kolom view per orchart_role.
     */
    private const COLUMNS = [
        self::ROLE_DEPTHEAD => ['email' => 'DeptheadEmail', 'name' => 'DeptheadName'],
        self::ROLE_DIVHEAD => ['email' => 'DivheadEmail',  'name' => 'DivheadName'],
        self::ROLE_DIRECTOR => ['email' => 'DirectorEmail', 'name' => 'DirectorName'],
    ];

    /** Nilai placeholder di orchart. */
    private const PLACEHOLDER = ['-', '', null];

    /**
     * Row view untuk dept project.
     */
    public function row(Project $project): ?object
    {
        if (empty($project->DeptId)) {
            return null;
        }

        return DB::table('vw_orchartapproval')
            ->where('DeptId', $project->DeptId)
            ->first();
    }

    /**
     * Semua role orchart untuk dept project sekaligus.
     *
     * @return array<string, array{email: string, name: string, defined: bool}>
     */
    public function resolve(Project $project): array
    {
        $row = $this->row($project);

        $out = [];
        foreach (self::COLUMNS as $role => $cols) {
            $email = $row->{$cols['email']} ?? null;
            $name = $row->{$cols['name']} ?? null;
            $defined = ! in_array($email, self::PLACEHOLDER, true);

            $out[$role] = [
                'email' => $defined ? trim((string) $email) : null,
                'name' => $defined ? trim((string) ($name ?: $email)) : null,
                'defined' => $defined,
            ];
        }

        return $out;
    }

    public function forRole(Project $project, string $role): ?array
    {
        return $this->resolve($project)[$role] ?? null;
    }

    /**
     * Daftar checker/reviewer untuk dept project.
     *
     * Sumber: CheckerDept dulu, fallback ke CheckerDiv bila kosong.
     * String "a@x; b@y" dipecah menjadi satu entri per email (trim + dedupe,
     * hanya email valid). Legacy menggabungkannya jadi satu baris ba_app_wfs
     * ("a@b; c@d") yang tidak bisa dikirimi email — di alur kustom setiap
     * orang mendapat step + link sendiri.
     *
     * @return array<int, array{email: string, name: string|null}>
     */
    public function resolveCheckers(Project $project): array
    {
        $row = $this->row($project);

        if (! $row) {
            return [];
        }

        $raw = $row->CheckerDept ?? null;

        if ($this->isPlaceholder($raw)) {
            $raw = $row->CheckerDiv ?? null;
        }

        if ($this->isPlaceholder($raw)) {
            return [];
        }

        $out = [];
        $seen = [];

        foreach (explode(';', (string) $raw) as $part) {
            $email = strtolower(trim($part));

            if ($email === '' || isset($seen[$email])) {
                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $seen[$email] = true;
            $out[] = ['email' => $email, 'name' => null];
        }

        return array_values($out);
    }

    private function isPlaceholder($value): bool
    {
        return in_array($value === null ? null : trim((string) $value), self::PLACEHOLDER, true);
    }

    /**
     * Pastikan dept punya orchart. Melempar exception yang bisa ditampilkan ke user.
     *
     * @throws RuntimeException
     */
    public function assertDeptExists(Project $project): void
    {
        if ($this->row($project) === null) {
            throw new RuntimeException(
                "DeptId '{$project->DeptId}' tidak terdaftar di org chart. "
                .'Tambahkan di menu Orchart Approval terlebih dahulu.'
            );
        }
    }

    /**
     * Director wajib ada: tidak boleh dilewati karena dia approval terakhir.
     *
     * @throws RuntimeException
     */
    public function assertDirectorExists(Project $project): void
    {
        $director = $this->forRole($project, self::ROLE_DIRECTOR);

        if (! $director || ! $director['defined']) {
            throw new RuntimeException(
                "Director belum terdefinisi untuk DeptId '{$project->DeptId}'. "
                .'Approval tidak dapat dilanjutkan.'
            );
        }
    }

    /**
     * Saran email untuk slot manual (dari tabel orchart, semua posisi).
     */
    public function suggestEmails(string $term = '', int $limit = 30): array
    {
        $query = DB::table('orchart_approvals')
            ->whereNotIn('Email', self::PLACEHOLDER)
            ->select('Name', 'Email', 'Position')
            ->orderBy('Position')
            ->orderBy('Name');

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('Name', 'like', "%{$term}%")
                    ->orWhere('Email', 'like', "%{$term}%");
            });
        }

        return $query->limit($limit)->get()->toArray();
    }
}
