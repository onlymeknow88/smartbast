<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaAppCustomStep extends Model
{
    public const ACTION_APP = 'APP';

    public const ACTION_REJ = 'REJ';

    public const ACTION_ONP = 'ONP';

    protected $table = 'ba_app_custom_steps';

    protected $guarded = [];

    protected $casts = [
        'is_final' => 'boolean',
        'is_skipped' => 'boolean',
        'action_at' => 'datetime',
        'token_expires_at' => 'datetime',
        'notified_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function flow()
    {
        return $this->belongsTo(BaAppCustomFlow::class, 'custom_flow_id');
    }

    public function baApp()
    {
        return $this->belongsTo(BaApp::class, 'ba_app_id');
    }

    public function isPending(): bool
    {
        return $this->action === null;
    }

    public function isApproved(): bool
    {
        return $this->action === self::ACTION_APP;
    }

    /**
     * Token ada, belum direspon, dan belum kedaluwarsa.
     * Periksa urutan tahap dicek oleh TokenService::checkUsable().
     */
    public function hasUsableToken(): bool
    {
        return $this->token !== null
            && $this->responded_at === null
            && ($this->token_expires_at === null || $this->token_expires_at->isFuture());
    }

    public function approvalUrl(): string
    {
        return rtrim(config('app.url'), '/').'/custom-approval/'.$this->token;
    }
}
