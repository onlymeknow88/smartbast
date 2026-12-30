<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Models\Menu;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class MenuController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Menu/Index', [
            'page_settings' => [
                'title'    => 'Menus',
                'subtitle' => 'Manage sidebar menus',
            ],
        ]);
    }
}
