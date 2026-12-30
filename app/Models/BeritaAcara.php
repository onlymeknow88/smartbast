<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeritaAcara extends Model
{
    protected $guarded = [];

    protected $appends = ['ConcatenatedPONums'];

    protected $casts = [
        'is_progress_pekerjaan' => 'integer',
        'WithDeviasi' => 'integer',
        'ProgressValue' => 'decimal:2',
        'WorkProgressPercent' => 'decimal:2',
        'isAdjusmentActive' => 'boolean',
        'adjusment' => 'decimal:2',
    ];


    public function summary()
    {
        return $this->hasOne(BeritaAcaraSummary::class, 'berita_acara_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function beritaAcaraApp()
    {
        return $this->hasOne(BaApp::class, 'berita_acara_id');
    }

    public function getConcatenatedPONumsAttribute()
    {
        return $this->worksheetBa->pluck('PONum')->unique()->implode(', ');
    }

    public function worksheetBa()
    {
        return $this->hasMany(WorksheetBa::class)->where('is_adjusment', 0);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function projectPos()
    {
        return $this->hasMany(ProjectPo::class, 'project_id', 'project_id');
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
