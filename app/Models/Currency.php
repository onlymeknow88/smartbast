<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $table = 'curs_idrs';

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
