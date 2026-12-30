<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterApprovalFlow extends Model
{
    protected $table = 'master_approval_flows';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
    ];

    public function levels()
    {
        return $this->hasMany(MasterApprovalFlowLevel::class, 'flow_id')->orderBy('sequence');
    }

    public function customFlows()
    {
        return $this->hasMany(BaAppCustomFlow::class, 'flow_id');
    }

    /**
     * Flow kustom yang dipicu oleh projects.project_filter.
     */
    public static function customTrigger(): ?self
    {
        return self::where('flow_code', 'CUSTOM_OTHER')->first();
    }
}
