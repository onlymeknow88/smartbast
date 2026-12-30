<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorksheetBa extends Model
{
    protected $guarded = [];

    protected $appends = ['SumRealisationByProjectId'];

    public function beritaAcara()
{
    return $this->belongsTo(BeritaAcara::class, 'berita_acara_id');
}

    public function worksheetProjects()
    {
        return $this->hasOne(WorksheetProject::class, 'id', 'worksheet_project_id');
    }

    public function getSumRealisationByProjectIdAttribute()
    {
        // Check if the current instance has a worksheet_project_id
        if ($this->worksheet_project_id) {
            // Ensure PONum is available for filtering
            $poNum = $this->PONum ?? null;

            // Build the query
            $query = self::where('worksheet_project_id', $this->worksheet_project_id);

            // Add PONum filter if it exists
            if ($poNum) {
                $query->where('PONum', $poNum);
            }

            // Return the sum of the 'Realisation' column
            return $query->sum('Realisation');
        }

        return 0; // Return 0 if no worksheet_project_id is set
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);
        if ($value === null) {
            $lowerKey = strtolower($key);
            if ($lowerKey !== $key) {
                return parent::getAttribute($lowerKey);
            }
        }
        return $value;
    }
}
