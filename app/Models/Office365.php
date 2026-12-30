<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Office365 extends Model
{
    /**
     * Dua aplikasi Azure AD berbeda yang kredensialnya disimpan di tabel ini.
     */
    public const PURPOSE_GRAPH = 'graph'; // email / sharepoint migration (admin)
    public const PURPOSE_LOGIN = 'login'; // SSO login/logout internal staff

    protected $table = 'office365s';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function scopePurpose($query, string $purpose)
    {
        return $query->where('purpose', $purpose);
    }

    /**
     * Baris aktif untuk suatu purpose: baris terbaru yang punya purpose tsb.
     * NULL bila belum pernah dikonfigurasi — caller wajib menangani null.
     */
    public static function for(string $purpose): ?self
    {
        return self::purpose($purpose)->orderByDesc('id')->first();
    }
}
