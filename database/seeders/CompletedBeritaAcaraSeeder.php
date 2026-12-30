<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Models\ProjectPO;
use App\Models\WorksheetProject;
use App\Models\BeritaAcara;
use App\Models\WorksheetBa;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\Attachment;

class CompletedBeritaAcaraSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Find or create Vendor 3200000000 (do not overwrite if exists)
        $vendor = Vendor::where('VendorNo', '3200000000')->first();
        if (!$vendor) {
            $vendor = Vendor::create([
                'VendorNo' => '3200000000',
                'VendorName' => 'PT Test Vendor 3200',
                'Abbreviation' => 'TV3200',
                'Email' => 'vendor3200@example.com',
                'UserName' => '3200000000',
                'Password' => 'password', // Plain text password for comparison in Login
                'EmailPIC' => 'pic3200@example.com',
            ]);
        }

        // Synchronize with users table
        \App\Models\User::updateOrCreate(
            ['username' => '3200000000'],
            [
                'name' => 'PT Test Vendor 3200',
                'email' => 'pic3200@example.com',
                'password' => bcrypt('demo-password'),
                'is_active' => true,
            ]
        );

        // Assign 'vendor' role
        \App\Models\Role::updateOrCreate(
            ['user' => '3200000000'],
            [
                'name' => 'vendor',
                'CreatedBy' => '3200000000',
            ]
        );

        // 2. Create/find Project for Vendor
        $project = Project::updateOrCreate(
            ['ProjectName' => 'Project Test 3200 Completed'],
            [
                'PRNum' => 'PR-3200000000',
                'Abbreviation' => 'TV3200',
                'ProjectValue' => 150000000,
                'VendorId' => $vendor->VendorNo,
                'ProjectType' => 'Project',
                'PICName' => 'Fadjri Wivindi',
                'PICPosition' => 'Project Manager',
                'PICAddress' => 'Jakarta Office',
                'CreatedBy' => 'SYS',
                'Company' => 'PT DEMO',
                'DeptId' => '1',
                'Currency' => 'IDR',
                'key_protect' => 'key3200',
            ]
        );

        // 3. Define 4 different POs and worksheet items
        $poData = [
            'PO-3200000001' => 50000000,
            'PO-3200000002' => 40000000,
            'PO-3200000003' => 35000000,
            'PO-3200000004' => 25000000,
        ];

        // Create Project PO entries
        foreach ($poData as $poNum => $totalValue) {
            ProjectPO::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'PONum' => $poNum
                ],
                [
                    'TotalValue' => $totalValue,
                    'CreatedBy' => 'SYS',
                ]
            );
        }

        // 4. Create 4 Worksheet Project items
        $items = [
            [
                'CostComponent' => 'Civil Works',
                'Group' => 'Engineering',
                'Unit' => 'LOT',
                'UnitPriceRP' => 50000000,
                'Target' => 1.0,
                'Realisation' => 1.0,
                'Invoice' => 50000000,
                'PONum' => 'PO-3200000001',
            ],
            [
                'CostComponent' => 'Mechanical Works',
                'Group' => 'Engineering',
                'Unit' => 'LOT',
                'UnitPriceRP' => 40000000,
                'Target' => 1.0,
                'Realisation' => 1.0,
                'Invoice' => 40000000,
                'PONum' => 'PO-3200000002',
            ],
            [
                'CostComponent' => 'Electrical Works',
                'Group' => 'Engineering',
                'Unit' => 'LOT',
                'UnitPriceRP' => 35000000,
                'Target' => 1.0,
                'Realisation' => 1.0,
                'Invoice' => 35000000,
                'PONum' => 'PO-3200000003',
            ],
            [
                'CostComponent' => 'Instrumentation Works',
                'Group' => 'Engineering',
                'Unit' => 'LOT',
                'UnitPriceRP' => 25000000,
                'Target' => 1.0,
                'Realisation' => 1.0,
                'Invoice' => 25000000,
                'PONum' => 'PO-3200000004',
            ],
        ];

        $worksheetProjects = [];
        foreach ($items as $item) {
            $wp = WorksheetProject::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'CostComponent' => $item['CostComponent'],
                ],
                [
                    'Group' => $item['Group'],
                    'Unit' => $item['Unit'],
                    'UnitPriceRP' => $item['UnitPriceRP'],
                    'Target' => $item['Target'],
                    'Realisation' => $item['Realisation'],
                    'Invoice' => $item['Invoice'],
                    'CreatedBy' => 'SYS',
                ]
            );
            $worksheetProjects[] = [
                'model' => $wp,
                'PONum' => $item['PONum'],
                'Invoice' => $item['Invoice'],
            ];
        }

        // 5. Create Berita Acara (Completed)
        $docNum = 'DEMO/BAPP-3200/TV3200/PM/06/26';
        $beritaAcara = BeritaAcara::updateOrCreate(
            ['DocNum' => $docNum],
            [
                'project_id' => $project->id,
                'po_id' => null,
                'BAType' => 'BAPP',
                'WorkProgressPercent' => 100.00,
                'ProgressValue' => 150000000,
                'DocStatus' => 'Completed',
                'CreatedBy' => $vendor->UserName,
                'NilaiTagihan' => 150000000,
                'PotonganUangMuka' => 0,
                'PotonganRetensi' => 0,
                'adjusment' => 0,
                'adjusmentMode' => 'plus',
                'isAdjusmentActive' => false,
            ]
        );

        // 6. Create 4 Worksheet BA items with different PO Numbers
        foreach ($worksheetProjects as $wpInfo) {
            WorksheetBa::updateOrCreate(
                [
                    'berita_acara_id' => $beritaAcara->id,
                    'worksheet_project_id' => (string) $wpInfo['model']->id,
                ],
                [
                    'PONum' => $wpInfo['PONum'],
                    'Realisation' => 1.0,
                    'Invoice' => $wpInfo['Invoice'],
                    'CreatedBy' => 'SYS',
                ]
            );
        }

        // 7. Create Dummy Attachments
        Attachment::updateOrCreate(
            [
                'berita_acara_id' => $beritaAcara->id,
                'NameType' => 'appSCurvedFile',
            ],
            [
                'AttchName' => 'S-Curve_Test_3200.pdf',
                'UrlPath' => '/attachments/S-Curve_Test_3200.pdf',
                'SizeKB' => 1024,
                'CreatedBy' => 'SYS',
            ]
        );

        Attachment::updateOrCreate(
            [
                'berita_acara_id' => $beritaAcara->id,
                'NameType' => 'dokumentasiProgress',
            ],
            [
                'AttchName' => 'Progress_Documentation_3200.pdf',
                'UrlPath' => '/attachments/Progress_Documentation_3200.pdf',
                'SizeKB' => 2048,
                'CreatedBy' => 'SYS',
            ]
        );

        Attachment::updateOrCreate(
            [
                'berita_acara_id' => $beritaAcara->id,
                'NameType' => 'rincianProgress',
            ],
            [
                'AttchName' => 'WBS_Details_3200.pdf',
                'UrlPath' => '/attachments/WBS_Details_3200.pdf',
                'SizeKB' => 512,
                'CreatedBy' => 'SYS',
            ]
        );

        // 8. Create associated BaApp with ApprovalStatus 'Approved'
        $baApp = BaApp::updateOrCreate(
            ['berita_acara_id' => $beritaAcara->id],
            [
                'project_id' => $project->id,
                'DocNum' => $docNum,
                'ApprovalName' => 'BAPP Approval',
                'Approvers' => 'Reviewer;Manager;Director',
                'ApprovalStatus' => 'Approved',
                'CreatedBy' => 'SYS',
                'first_submitted_at' => now()->subDays(5),
                'final_approved_at' => now(),
                'is_fully_approved' => true,
                'total_approval_days' => 5,
                'resubmission_count' => 0,
            ]
        );

        // 9. Create some workflow steps just to represent a completed workflow
        BaAppWf::updateOrCreate(
            [
                'ba_app_id' => $baApp->id,
                'ApprovalLevel' => 'Checker',
            ],
            [
                'Approver' => 'checker@example.com',
                'ApproverName' => 'Checker User',
                'ApprovalType' => 'CHECK',
                'Action' => 'APP',
                'ActionDate' => now()->subDays(4),
                'DateSend' => now()->subDays(5),
                'CreatedBy' => 'SYS',
            ]
        );

        BaAppWf::updateOrCreate(
            [
                'ba_app_id' => $baApp->id,
                'ApprovalLevel' => 'Depthead',
            ],
            [
                'Approver' => 'depthead@example.com',
                'ApproverName' => 'Department Head',
                'ApprovalType' => 'APPROVE',
                'Action' => 'APP',
                'ActionDate' => now(),
                'DateSend' => now()->subDays(4),
                'CreatedBy' => 'SYS',
            ]
        );
    }
}
