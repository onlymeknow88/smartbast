<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $table = 'attachments';

    protected $guarded = [];

    /**
     * Get the berita acara that owns the attachment.
     */
    public function beritaAcara()
    {
        return $this->belongsTo(BeritaAcara::class, 'berita_acara_id', 'id');
    }
}
