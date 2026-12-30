<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function setValue($key, $value)
    {
        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    public static function isProcurementValidationEnabled(): bool
    {
        if (app()->runningUnitTests()) {
            $configVal = config('custom_approval.procurement_validation_enabled');
            if ($configVal !== null) {
                return (bool) $configVal;
            }
        }

        try {
            $val = self::where('key', 'procurement_validation_enabled')
                ->orWhere('key', 'PROCUREMENT_VALIDATION_ENABLED')
                ->value('value');

            if ($val !== null && $val !== '') {
                return filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable $e) {
            // Abaikan jika koneksi/tabel belum siap
        }

        return (bool) config('custom_approval.procurement_validation_enabled', false);
    }

    public static function isCustomApprovalEnabled(): bool
    {
        if (app()->runningUnitTests()) {
            $configVal = config('custom_approval.enabled');
            if ($configVal !== null) {
                return (bool) $configVal;
            }
        }

        try {
            $val = self::where('key', 'custom_approval_flow_enabled')
                ->orWhere('key', 'CUSTOM_APPROVAL_FLOW_ENABLED')
                ->value('value');

            if ($val !== null && $val !== '') {
                return filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable $e) {
            // Abaikan jika koneksi/tabel belum siap
        }

        return (bool) config('custom_approval.enabled', false);
    }


}
