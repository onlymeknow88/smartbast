<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BaAppWf extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    protected $appends = ['HasNameApp', 'individual_approver_status'];
    protected $dates = ['deleted_at'];

    public function getIndividualApproverStatusAttribute()
    {
        if (isset($this->attributes['individual_approver_status'])) {
            return $this->attributes['individual_approver_status'];
        }

        if ($this->Action === 'ONP') {
            return 'Waiting';
        }

        if ($this->ActionDate && $this->DateSend) {
            $days = \Carbon\Carbon::parse($this->DateSend)->diffInDays(\Carbon\Carbon::parse($this->ActionDate));
            return $days <= 14 ? 'OnTime' : 'Delayed';
        }

        if ($this->ActionDate) {
            return 'OnTime';
        }

        if ($this->DateSend) {
            $days = \Carbon\Carbon::parse($this->DateSend)->diffInDays(now());
            return $days <= 14 ? 'Pending' : 'Overdue';
        }

        return $this->Action ? 'OnTime' : 'Waiting';
    }

    public function getHasNameAppAttribute()
    {
        // Ensure baApp and Approver are not null
        if (!$this->baApp || !$this->Approver) {
            return '';
        }

        // Safely retrieve project_id from baApp
        $projectId = $this->baApp->project_id ?? null;

        // Call the GetName helper function (or replace with a service)
        $nameApp = $projectId ? GetName($this->Approver) : null;

        // Return the Name property if available, otherwise return an empty string
        return $nameApp?->Name ?? '';
    }

    public function baApp()
    {
        return $this->belongsTo(BaApp::class);
    }
}
