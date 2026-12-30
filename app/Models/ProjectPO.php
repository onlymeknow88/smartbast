<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectPO extends Model
{
    protected $table = 'project_pos';

    protected $guarded = [];

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);
        if ($value === null) {
            $lowerKey = strtolower($key);
            if ($lowerKey !== $key) {
                return parent::getAttribute($lowerKey);
            }
        }
        return $value;
    }
}
