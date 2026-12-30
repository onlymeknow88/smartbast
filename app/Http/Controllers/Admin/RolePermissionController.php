<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Models\Role;
use App\Models\Menu;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class RolePermissionController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/RolePermission/Index', [
            'page_settings' => [
                'title'    => 'Role Permissions',
                'subtitle' => 'Manage role-based access control',
            ],
        ]);
    }
}
