<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterApprovalFlowLevel extends Model
{
    protected $table = 'master_approval_flow_levels';

    protected $guarded = [];

    protected $casts = [
        'is_skippable' => 'boolean',
        'is_final' => 'boolean',
    ];

    public function flow()
    {
        return $this->belongsTo(MasterApprovalFlow::class, 'flow_id');
    }
}
