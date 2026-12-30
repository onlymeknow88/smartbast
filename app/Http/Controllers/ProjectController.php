<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseFormatter;
use App\Http\Resources\VendorResource;
use App\Models\AppSetting;
use App\Models\BeritaAcara;
use App\Models\Currency;
use App\Models\EInvoice\Vendor;
use App\Models\MasterApprovalFlow;
use App\Models\MasterLookupValue;
use App\Models\Project;

class ProjectController extends Controller
{
    public function Index()
    {
        $auth = auth('api')->user() ?? auth()->user();

        $deptQuery = MasterLookupValue::select('Text', 'Value')->where('Group', 'DeptGroup');

        if ($auth && $auth->id !== 1 && strtolower(trim($auth->username ?? '')) !== 'admin' && strtoupper(trim($auth->DeptId ?? '')) !== 'PM' && strtoupper(trim($auth->DeptId ?? '')) !== 'ADMIN') {
            $deptQuery->where('Value', $auth->DeptId);
        }

        return inertia('Project/Index', [
            'page_settings' => [
                'title' => 'Transaction',
                'subtitle' => 'Displays all project data',
            ],
            'dept_groups' => $deptQuery->get(),
            'vendors' => VendorResource::collection(Vendor::select('VendorNo', 'VendorName', 'Abbreviation', 'EmailPIC')->get()),
            'project_types' => MasterLookupValue::select('Text', 'Value')->where('Group', 'ProjectType')->get(),
            'units' => MasterLookupValue::select('Text', 'Value')->where('Group', 'Unit')->get(),
            'currency' => Currency::select('Currency', 'CursExchange', 'Value')->get(),
            'companies' => MasterLookupValue::select('Text', 'Value')->where('Group', 'Company')->get(),
            // Req 3: opsi alur approval dikirim dari server supaya frontend
            // tidak perlu hardcode id flow (berubah bila migration diulang).
            'approval_flows' => MasterApprovalFlow::select('id', 'flow_code', 'flow_name', 'is_custom')
                ->where('is_active', true)
                ->orderBy('id')
                ->get(),
            'custom_approval_enabled' => (bool) config('custom_approval.enabled'),
            'procurement_validation_enabled' => AppSetting::isProcurementValidationEnabled(),
        ]);
    }

    public function checkReminder()
    {
        // Calculate date range for 2-3 months ahead
        $twoMonthsAhead = now()->addMonths(2);
        $threeMonthsAhead = now()->addMonths(3);

        // dd($twoMonthsAhead);

        // Get all Project with masa_berlaku between 2-3 months ahead
        // (cukup salah satu dari tiga tanggal yang jatuh di window 2-3 bulan)
        $projects = Project::with([
            'beritaAcara' => function ($query) {
                $query->select('id', 'project_id', 'DocNum'); // Select only necessary fields from beritaAcara
            },
            'beritaAcara.beritaAcaraApp' => function ($query) {
                $query->select('id', 'berita_acara_id', 'ApprovalStatus'); // Select only necessary fields from beritaAcaraApp
            },
        ])
            ->where(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
                $query->whereBetween('ExecutionTimeEnd', [$twoMonthsAhead, $threeMonthsAhead])
                    ->orWhereBetween('DpValidityPeriodEnd', [$twoMonthsAhead, $threeMonthsAhead])
                    ->orWhereBetween('ValidityPeriodGuaranteeEnd', [$twoMonthsAhead, $threeMonthsAhead]);
            })
            ->get();

        // Transform the projects collection using map()
        $transformedProjects = $projects->map(function ($project) {
            // Transform beritaAcara using map()
            $transformedBeritaAcara = $project->beritaAcara ? collect($project->beritaAcara)->map(function ($beritaAcara) {
                return [
                    'id' => $beritaAcara->id,
                    'DocNum' => str_replace('/', '', $beritaAcara->DocNum), // Modify DocNum
                    'ApprovalStatus' => $beritaAcara->beritaAcaraApp ? $beritaAcara->beritaAcaraApp->ApprovalStatus : null,
                ];
            })->first() : null; // Use first() if it's a hasOne relationship

            // Return transformed data for the project
            return [
                'id' => $project->id,
                'ProjectName' => $project->ProjectName,
                'DpValidityPeriodEnd' => $project->DpValidityPeriodEnd,
                'ExecutionTimeEnd' => $project->ExecutionTimeEnd,
                'ValidityPeriodGuaranteeEnd' => $project->ValidityPeriodGuaranteeEnd,
                'BeritaAcara' => $transformedBeritaAcara, // Include transformed beritaAcara
            ];
        });

        // Return the transformed data as a JSON response
        return ResponseFormatter::success($transformedProjects, 'Projects fetched successfully.');
    }
}
