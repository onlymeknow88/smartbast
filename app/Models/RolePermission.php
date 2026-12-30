<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $fillable = [
        'role_id',
        'menu_id',
        'can_view',
        'can_create',
        'can_edit',
        'can_delete',
        'can_approval',
    ];

    protected $casts = [
        'can_view'     => 'boolean',
        'can_create'   => 'boolean',
        'can_edit'     => 'boolean',
        'can_delete'   => 'boolean',
        'can_approval' => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
