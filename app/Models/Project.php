<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = [];

    protected $casts = [
        'DpValidityPeriodStart' => 'date',
        'DpValidityPeriodEnd' => 'date',
        'ExecutionTimeStart' => 'date',
        'ExecutionTimeEnd' => 'date',
        'ValidityPeriodGuaranteeStart' => 'date',
        'ValidityPeriodGuaranteeEnd' => 'date',
        'ContractDateSign' => 'date',
        // Approver manual alur kustom per project (checker2/depthead2/divhead2).
        'custom_manual' => 'array',
        // Req 4: harus datetime agar blade bisa ->format(). Tanpa cast,
        // nilainya string mentah dan pemanggilan ->format() melempar error.
        'procurement_at' => 'datetime',
    ];

    protected $appends = ['SumWorkProgressPercent', 'ConcatenatedPONums'];

    public function bastFirst()
    {
        return $this->hasOne(BeritaAcara::class, 'project_id')
            ->where('BAType', 'BAST')
            ->orderBy('id', 'asc');
    }

    public function worksheetProjects()
    {
        return $this->hasMany(WorksheetProject::class);
    }

    public function projectPos()
    {
        return $this->hasMany(ProjectPO::class);
    }

    public function approvalFlow()
    {
        return $this->belongsTo(MasterApprovalFlow::class, 'approval_flow_id');
    }

    /**
     * Alur approval kustom hanya aktif bila flag menyala DAN project_filter
     * bernilai 'Other'. Dua syarat wajib, agar rollback cukup pakai flag.
     */
    public function usesCustomApprovalFlow(): bool
    {
        return (bool) config('custom_approval.enabled')
            && $this->project_filter === config('custom_approval.trigger_project_filter');
    }

    public function vendor()
    {
        return $this->belongsTo('App\Models\EInvoice\Vendor', 'VendorId', 'VendorNo');
    }

    public function getConcatenatedPONumsAttribute()
    {
        return $this->projectPOs->pluck('PONum')->implode(', ');
    }

    public function getConcatenatedPONums()
    {
        return $this->projectPOs->pluck('PONum')->implode(', ');
    }

    public function beritaAcara()
    {
        return $this->hasMany(BeritaAcara::class);
    }

    public function getSumWorkProgressPercentAttribute()
    {
        return $this->beritaAcara()->sum('WorkProgressPercent');
    }

    public function worksheetBa()
    {
        // Jika Project punya banyak BeritaAcara, dan WorksheetBa relasi ke BeritaAcara
        return $this->hasManyThrough(
            \App\Models\WorksheetBa::class,
            \App\Models\BeritaAcara::class,
            'project_id',           // Foreign key di BeritaAcara
            'berita_acara_id',      // Foreign key di WorksheetBa
            'id',                   // Local key di Project
            'id'                    // Local key di BeritaAcara
        )->where('worksheet_bas.is_adjusment', 0);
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
