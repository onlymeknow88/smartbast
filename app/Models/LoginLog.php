<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    protected $fillable = [
        'user_id',
        'username',
        'user_type',
        'login_method',
        'status',
        'ip_address',
        'user_agent',
        'failure_reason',
        'otp_requested_at',
        'otp_verified_at',
        'logged_in_at',
    ];

    protected $casts = [
        'otp_requested_at' => 'datetime',
        'otp_verified_at' => 'datetime',
        'logged_in_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
