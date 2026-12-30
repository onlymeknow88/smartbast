<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EInvoice\Vendor;
use App\Models\MasterLookupValue;
use App\Http\Resources\VendorResource;

class DashboardController extends Controller
{
    public function index()
    {
        return Inertia('ProjectVendor/Dashboard/index',[
            'page_settings' => [
                'title' => 'Dasboard',
                // 'subtitle' => 'Displays all project data'
            ],
            'companies' => MasterLookupValue::select('Text','Value')->where('Group','Company')->get()
        ]);
    }

    public function indexAmi()
    {
        return Inertia('Project/Dashboard/index',[
            'page_settings' => [
                'title' => 'Dasboard',
                // 'subtitle' => 'Displays all project data'
            ],
            'vendors' => VendorResource::collection(Vendor::all()),
        ]);
    }
}
