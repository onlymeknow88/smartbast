<?php

namespace App\Http\Controllers;

use App\Models\MasterLookupValue;
use App\Models\User;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        $companies = MasterLookupValue::where('Group', 'Company')
            ->select('Text as label', 'Value as value')
            ->get();

        $checkers = User::select('email as value', 'name as label')
            ->whereNotNull('email')
            ->get();

        return inertia('Department/Index', [
            'page_settings' => [
                'title' => 'Master Department',
                'subtitle' => 'Kelola data master department dari lookup values'
            ],
            'companies' => $companies,
            'checkers' => $checkers,
        ]);
    }
}
