<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Models\Role;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Role/Index', [
            'page_settings' => [
                'title'    => 'Roles',
                'subtitle' => 'Manage application roles',
            ],
        ]);
    }
}
