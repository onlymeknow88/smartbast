<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Models\ProjectPO;
use App\Models\WorksheetProject;

class ExcelContractImportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = base_path('agent/extracted_contracts.json');
        if (!file_exists($jsonPath)) {
            $this->command->error("Extracted contracts JSON file not found at: {$jsonPath}");
            return;
        }

        $jsonData = json_decode(file_get_contents($jsonPath), true);
        if (!$jsonData) {
            $this->command->error("Invalid or empty JSON data.");
            return;
        }

        DB::transaction(function () use ($jsonData) {
            foreach ($jsonData as $item) {
                $vendorNo = $item['vendor_code'];
                $vendorName = $item['vendor_name'];
                $vendorEmail = $item['vendor_email'] ?? 'vendor@example.com';
                $serviceName = $item['service_name'];
                $contractValue = $item['contract_value'];
                
                // 1. Ensure Vendor exists
                $vendor = Vendor::where('VendorNo', $vendorNo)->first();
                if (!$vendor) {
                    $this->command->info("Creating new vendor: {$vendorName} ({$vendorNo})");
                    $nextId = DB::table('vendors')->max('Id') + 1;
                    $vendor = Vendor::create([
                        'Id' => $nextId,
                        'VendorNo' => $vendorNo,
                        'VendorName' => $vendorName,
                        'Abbreviation' => strtoupper(substr($vendorName, 0, 5)),
                        'UserName' => $vendorNo,
                        'Password' => bcrypt($vendorNo),
                        'Email' => $vendorEmail,
                        'Active' => 1
                    ]);
                } else {
                    $this->command->info("Vendor exists: {$vendor->VendorName}");
                    if (empty($vendor->EmailPIC) && !empty($item['vendor_email'])) {
                        $vendor->update(['EmailPIC' => $item['vendor_email']]);
                    }
                }

                // 2. Create Project
                // Parse PR Number
                $prNumRaw = !empty($item['prs']) ? $item['prs'][0] : 'PR10000';
                $prNum = trim(explode(':', $prNumRaw)[0]);

                $projectType = (strpos(strtolower($item['is_project']), 'non project') !== false) ? 'Non Project' : 'Project';

                $this->command->info("Creating project: {$serviceName}");
                $project = Project::create([
                    'PRNum' => $prNum,
                    'ProjectName' => $serviceName,
                    'Abbreviation' => strtoupper(substr($serviceName, 0, 8)),
                    'Currency' => 'IDR',
                    'ProjectValue' => $contractValue,
                    'ContractValue' => $contractValue,
                    'VendorId' => $vendor->VendorNo,
                    'ProjectType' => $projectType,
                    'DeptId' => 'OHS', // Default/placeholder PIC dept
                    'Company' => 'MC', // Default
                    'WithRetency' => $item['with_retency'] ? 1 : 0,
                    'PercentRetency' => $item['percent_retency'] ?? 0.0,
                    'WithGuarantee' => $item['with_guarantee'] ? 1 : 0,
                    'DpValue' => $item['dp_value'] ?? 0.0,
                    'stsDraft' => 1, // Draft mode
                    'CreatedBy' => 'ExcelImporter',
                    'UpdatedBy' => 'ExcelImporter'
                ]);

                // 3. Create POs
                foreach ($item['pos'] as $poRaw) {
                    $poNum = trim(explode(':', $poRaw)[0]);
                    
                    $this->command->info("  Adding PO: {$poNum}");
                    ProjectPO::create([
                        'project_id' => $project->id,
                        'PONum' => $poNum,
                        'TotalValue' => $contractValue, // default
                        'CreatedBy' => 'ExcelImporter',
                        'UpdatedBy' => 'ExcelImporter'
                    ]);
                }

                // 4. Create BoQ / Worksheet projects
                foreach ($item['rates'] as $rate) {
                    WorksheetProject::create([
                        'project_id' => $project->id,
                        'CostComponent' => $rate['description'],
                        'Unit' => $rate['uom'],
                        'UnitPriceRP' => $rate['price'],
                        'Target' => 1.0,
                        'Realisation' => 0.0,
                        'Invoice' => 0.0,
                        'CreatedBy' => 'ExcelImporter',
                        'UpdatedBy' => 'ExcelImporter'
                    ]);
                }
            }
        });

        $this->command->info("Excel contract data import completed successfully.");
    }
}
