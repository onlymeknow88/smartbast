<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeritaAcaraSummary extends Model
{
    protected $table = 'berita_acara_summaries';

     protected $guarded = [];

     public function beritaAcara()
     {
         return $this->belongsTo(BeritaAcara::class, 'berita_acara_id');
     }
}
