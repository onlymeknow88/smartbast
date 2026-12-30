<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterMatrixApproval extends Model
{
    protected $guarded = [];

    /**
     * Ambil matrix approval berdasarkan progress value dan nama project.
     *
     * Logic: cek dulu matrix spesifik (project_filter tidak null dan projectName mengandung filter).
     * Jika tidak ada, fallback ke matrix default (project_filter IS NULL).
     *
     * @param  float       $progressValue
     * @param  string|null $projectName
     * @return \Illuminate\Support\Collection
     */
    public static function getByProgressValue($progressValue, $projectName = null)
    {
        $baseQuery = self::where('MaType', 'BAPP')
            ->where('MinValue', '<=', $progressValue)
            ->where('UptoValue', '>=', $progressValue);

        // Coba matrix spesifik dulu jika ada projectName
        if ($projectName) {
            $specific = (clone $baseQuery)
                ->whereNotNull('project_filter')
                ->get()
                ->filter(function ($matrix) use ($projectName) {
                    return str_contains(
                        strtolower($projectName),
                        strtolower($matrix->project_filter)
                    );
                });

            if ($specific->isNotEmpty()) {
                return $specific;
            }
        }

        // Fallback ke matrix default (project_filter IS NULL)
        return (clone $baseQuery)->whereNull('project_filter')->get();
    }
}
