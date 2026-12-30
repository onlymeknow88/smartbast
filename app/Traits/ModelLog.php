<?php

namespace App\Traits;

use Carbon\Carbon;
use App\Models\Log;

trait ModelLog
{
    public static function LogActivity($userId,$activity,$vendorId,$approverEmail)
    {
        Log::insert([
            'user_id' => $userId,
            'vendor_id' => $vendorId,
            'activity' => $activity,
            'tanggal' => Carbon::now(),
            'approver_email' => $approverEmail
        ]);

    }
}
