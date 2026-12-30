<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaAppCustomFlow extends Model
{
    public const STATUS_PENDING_SETUP = 'PendingSetup';

    public const STATUS_IN_PROGRESS = 'InProgress';

    public const STATUS_APPROVED = 'Approved';

    public const STATUS_REJECTED = 'Rejected';

    public const STATUS_CANCELLED = 'Cancelled';

    protected $table = 'ba_app_custom_flows';

    protected $guarded = [];

    protected $casts = [
        'SetupAt' => 'datetime',
        'first_notified_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function steps()
    {
        return $this->hasMany(BaAppCustomStep::class, 'custom_flow_id')->orderBy('sequence');
    }

    public function baApp()
    {
        return $this->belongsTo(BaApp::class, 'ba_app_id');
    }

    public function beritaAcara()
    {
        return $this->belongsTo(BeritaAcara::class, 'berita_acara_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function flow()
    {
        return $this->belongsTo(MasterApprovalFlow::class, 'flow_id');
    }

    public function manualReviewers()
    {
        return $this->hasMany(BaAppManualReviewer::class, 'ba_app_id', 'ba_app_id');
    }

    /**
     * Step yang sedang aktif (token di-issue, belum direspon).
     */
    public function activeStep(): ?BaAppCustomStep
    {
        if ($this->current_sequence < 1) {
            return null;
        }

        return $this->steps()->where('sequence', $this->current_sequence)->first();
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED], true);
    }

    /**
     * Step yang akan aktif setelah step sekarang di-approve.
     */
    public function nextStep(): ?BaAppCustomStep
    {
        return $this->steps()
            ->where('is_skipped', false)
            ->where('sequence', '>', $this->current_sequence)
            ->orderBy('sequence')
            ->first();
    }

    /**
     * Mapping status internal -> status yang sudah dipahami vendor dashboard.
     */
    /**
     * Nilai ApprovalStatus pada ba_apps — harus memakai kosakata LEGACY
     * (Draft / Submit / OnProgress / Approved / Reject) supaya chip status
     * di tabel vendor & dashboard tetap terbaca. Jangan pakai nilai internal
     * flow (InProgress) karena tidak dikenal UI.
     */
    public static function baAppStatusFor(string $flowStatus): string
    {
        return match ($flowStatus) {
            self::STATUS_PENDING_SETUP => 'PendingSetup',
            self::STATUS_IN_PROGRESS => 'OnProgress',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Reject',
            self::STATUS_CANCELLED => 'Draft',
            default => 'Submit',
        };
    }

    /**
     * Nilai DocStatus pada berita_acaras — legacy hanya memakai
     * Draft / Submit / Completed / NotCompleted. Selama flow berjalan dokumen
     * tetap 'Submit' (bukan 'OnProgress', yang membuat chip status kosong).
     */
    public static function docStatusFor(string $flowStatus): string
    {
        return match ($flowStatus) {
            self::STATUS_PENDING_SETUP => 'Submit',
            self::STATUS_IN_PROGRESS => 'Submit',
            self::STATUS_APPROVED => 'Completed',
            self::STATUS_REJECTED => 'NotCompleted',
            self::STATUS_CANCELLED => 'Draft',
            default => 'Submit',
        };
    }
}
