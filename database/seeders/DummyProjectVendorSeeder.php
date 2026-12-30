<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Models\ProjectPO;
use App\Models\WorksheetProject;
use App\Models\BeritaAcara;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\WorksheetBa;

/**
 * DummyProjectVendorSeeder
 *
 * Membuat data dummy untuk testing semua skenario implementasi feedback:
 *
 * PROJECT 1: Skenario Normal Multi-PO (Item 2)
 *   - 2 PO dengan beberapa line item BoQ
 *   - Status Draft (belum disubmit)
 *
 * PROJECT 2: Skenario Jaminan Pelaksanaan Expired (Item 3)
 *   - WithGuarantee = true, ValidityPeriodGuaranteeEnd = kemarin
 *   - Submit tombol harus terblok
 *
 * PROJECT 3: Skenario Submit → Terblok Edit (Item 5)
 *   - Ada BAPP dengan ApprovalStatus = 'Submitted'
 *   - Tombol Edit harus disabled
 *
 * PROJECT 4: Skenario Rejected → Edit Aktif (Item 5)
 *   - Ada BAPP dengan ApprovalStatus = 'Rejected'
 *   - Tombol Edit harus aktif
 *
 * PROJECT 5: Skenario ContractValue (Item 7)
 *   - ContractValue lebih kecil dari total PO → warning
 *
 * PROJECT 6: Skenario PO Available insufficient (Item 8)
 *   - RemainingValue kecil dari ProgressValue baru
 *
 * PROJECT 7: Skenario 2nd CHPP (Item 6)
 *   - ProjectName mengandung "2nd CHPP"
 *   - Akan menggunakan matrix approval khusus
 *
 * VendorNo: 3100001665
 *
 * Jalankan dengan: php artisan db:seed --class=DummyProjectVendorSeeder
 */
class DummyProjectVendorSeeder extends Seeder
{
    private const VENDOR_NO    = '3100001665';
    private const SEEDER_USER  = 'Fadjri Wivindi';
    private const DEPT_ID      = 'OHS';
    private const COMPANY      = 'MC';

    public function run(): void
    {
        $this->command->info('=== DummyProjectVendorSeeder ===');
        $this->command->info('VendorNo: ' . self::VENDOR_NO);

        DB::transaction(function () {
            $vendor = $this->ensureVendor();

            $this->seedProject1MultiPO($vendor);
            $this->seedProject2GuaranteeExpired($vendor);
            $this->seedProject3SubmittedLocked($vendor);
            $this->seedProject4RejectedEditable($vendor);
            $this->seedProject5ContractValueExceeded($vendor);
            $this->seedProject6POAvailableInsufficient($vendor);
            $this->seedProject7SecondCHPP($vendor);
        });

        $this->command->info('');
        $this->command->info('=== Seeder selesai! ===');
        $this->command->info('Login sebagai vendor dengan username: ' . self::VENDOR_NO);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VENDOR
    // ─────────────────────────────────────────────────────────────────────────

    private function ensureVendor(): Vendor
    {
        $vendor = Vendor::where('VendorNo', self::VENDOR_NO)->first();

        if (!$vendor) {
            $this->command->info('Membuat vendor baru: ' . self::VENDOR_NO);
            $nextId = DB::table('vendors')->max('Id') + 1;
            $vendor = Vendor::create([
                'Id'           => $nextId,
                'VendorNo'     => self::VENDOR_NO,
                'VendorName'   => 'PT DUMMY VENDOR TESTING',
                'Abbreviation' => 'DUMMY',
                'UserName'     => self::VENDOR_NO,
                'Password'     => bcrypt(self::VENDOR_NO),
                'Email'        => 'demo.user16@example.com',
                'EmailPIC'     => 'demo.user17@example.com',
                'Active'       => 1,
            ]);
        } else {
            $this->command->info('Vendor sudah ada: ' . $vendor->VendorName);
        }

        return $vendor;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helper: buat project dengan field yang benar
    // ─────────────────────────────────────────────────────────────────────────

    private function makeProject(array $overrides): Project
    {
        $defaults = [
            'PRNum'                        => 'PR-DUMMY-000',
            'ProjectName'                  => '[DUMMY] Project',
            'Abbreviation'                 => 'DUMMY',
            'Currency'                     => 'IDR',
            'ProjectValue'                 => 1_000_000_000,
            'ContractValue'                => 1_000_000_000,
            'VendorId'                     => self::VENDOR_NO,
            'ProjectType'                  => 'Project',
            'DeptId'                       => self::DEPT_ID,
            'Company'                      => self::COMPANY,
            'WithRetency'                  => 0,
            'PercentRetency'               => 0,
            'WithGuarantee'                => 0,
            'WithPotongDiakhir'            => 0,
            'PotongDiakhir'                => null,
            'WithPotongProposional'        => 0,
            'PotongProposional'            => null,
            'RealisasiSama'                => 'N',
            'RealisasiTidakSama'           => 'N',
            'CustomMaxProgress'            => null,
            'DpValue'                      => null,
            'DpValidityPeriodStart'        => null,
            'DpValidityPeriodEnd'          => null,
            'ExecutionTimeStart'           => null,
            'ExecutionTimeEnd'             => null,
            'ValidityPeriodGuaranteeStart' => null,
            'ValidityPeriodGuaranteeEnd'   => null,
            'stsDraft'                     => 0,
            'PICName'                      => 'PIC Dummy',
            'PICPosition'                  => 'Engineer',
            'PICAddress'                   => 'Jakarta',
            'key_protect'                  => Str::random(32),
            'ContractSign'                 => 0,
            'ContractName'                 => null,
            'ContractDateSign'             => null,
            'CreatedBy'                    => self::SEEDER_USER,
            'UpdatedBy'                    => self::SEEDER_USER,
        ];

        return Project::create(array_merge($defaults, $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helper: buat berita_acara
    // ─────────────────────────────────────────────────────────────────────────

    private function makeBeritaAcara(Project $project, array $overrides): BeritaAcara
    {
        $defaults = [
            'project_id'            => $project->id,
            'BAType'                => 'BAPP',
            'DocNum'                => self::COMPANY . '/BAPP-1/DUMMY/' . $project->Abbreviation . '/' . now()->format('m/y'),
            'DocStatus'             => 'Draft',
            'ProgressValue'         => 0,
            'WorkProgressPercent'   => 0,
            'NilaiTagihan'          => 0,
            'PotonganUangMuka'      => 0,
            'PotonganRetensi'       => 0,
            'WithDeviasi'           => 0,
            'KetDeviasi'            => null,
            'is_progress_pekerjaan' => 1,
            'isAdjusmentActive'     => 0,
            'adjusment'             => 0,
            'adjusmentMode'         => 'plus',
            'CreatedBy'             => self::SEEDER_USER,
        ];

        return BeritaAcara::create(array_merge($defaults, $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helper: buat ba_app
    // ─────────────────────────────────────────────────────────────────────────

    private function makeBaApp(Project $project, BeritaAcara $ba, string $status): BaApp
    {
        return BaApp::create([
            'project_id'      => $project->id,
            'berita_acara_id' => $ba->id,
            'DocNum'          => $ba->DocNum,
            'ApprovalName'    => 'Reviewer PTMC',
            'ApprovalStatus'  => $status,
            'Approvers'       => 'reviewer@example.com',
            'is_fully_approved' => $status === 'Approved' ? 1 : 0,
            'CreatedBy'       => self::SEEDER_USER,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 1: Normal Multi-PO (Item 2 — dropdown PO per BoQ)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject1MultiPO(Vendor $vendor): void
    {
        $this->command->info('[Project 1] Normal Multi-PO...');

        $project = $this->makeProject([
            'PRNum'             => 'PR-DUMMY-001',
            'ProjectName'       => '[DUMMY] Pekerjaan Multi PO - Testing',
            'Abbreviation'      => 'MULTIPO',
            'ProjectValue'      => 2_000_000_000,
            'ContractValue'     => 2_000_000_000,
            'ProjectType'       => 'Project',
            'WithRetency'       => 1,
            'PercentRetency'    => 5.00,
            'WithPotongDiakhir' => 1,
            'PotongDiakhir'     => '5',
            'RealisasiSama'     => 'Y',
            'CustomMaxProgress' => 95.00,
            'DpValue'           => 200_000_000,
            'DpValidityPeriodStart' => Carbon::now()->subMonths(6)->toDateString(),
            'DpValidityPeriodEnd'   => Carbon::now()->addMonths(6)->toDateString(),
            'ExecutionTimeStart'    => Carbon::now()->subMonths(3)->toDateString(),
            'ExecutionTimeEnd'      => Carbon::now()->addMonths(9)->toDateString(),
            'PICName'           => 'Budi Santoso',
            'PICPosition'       => 'Project Manager',
            'PICAddress'        => 'Jakarta Selatan',
        ]);

        $po1 = ProjectPO::create([
            'project_id'   => $project->id,
            'AgreementNum' => 'AGR-DUMMY-001',
            'PONum'        => 'PO-DUMMY-001A',
            'OrderStatus'  => 'Active',
            'DateOrdered'  => Carbon::now()->subMonths(3),
            'TotalValue'   => 1_200_000_000,
            'CreatedBy'    => self::SEEDER_USER,
        ]);

        $po2 = ProjectPO::create([
            'project_id'   => $project->id,
            'AgreementNum' => 'AGR-DUMMY-001',
            'PONum'        => 'PO-DUMMY-001B',
            'OrderStatus'  => 'Active',
            'DateOrdered'  => Carbon::now()->subMonths(2),
            'TotalValue'   => 800_000_000,
            'CreatedBy'    => self::SEEDER_USER,
        ]);

        // 6 BoQ items — 3 di PO-A, 3 di PO-B
        $items = [
            ['Mobilisasi & Demobilisasi',       'LS',   50_000_000,  1.00],
            ['Pekerjaan Persiapan Lapangan',    'LS',   75_000_000,  1.00],
            ['Pekerjaan Sipil - Fondasi',       'M3',   2_500_000,   100.0],
            ['Pekerjaan Mekanikal - Piping',    'M',    1_800_000,   200.0],
            ['Pekerjaan Elektrikal - Panel',    'Unit', 45_000_000,  5.0],
            ['Testing & Commissioning',         'LS',   100_000_000, 1.00],
        ];

        foreach ($items as [$desc, $unit, $price, $target]) {
            WorksheetProject::create([
                'project_id'    => $project->id,
                'CostComponent' => $desc,
                'Unit'          => $unit,
                'UnitPriceRP'   => $price,
                'Target'        => $target,
                'Realisation'   => 0,
                'Invoice'       => 0,
                'CreatedBy'     => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | 2 PO (001A: 1.2M, 001B: 800jt) | 6 BoQ items");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 2: Jaminan Pelaksanaan Expired (Item 3)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject2GuaranteeExpired(Vendor $vendor): void
    {
        $this->command->info('[Project 2] Jaminan Pelaksanaan Expired...');

        $project = $this->makeProject([
            'PRNum'                        => 'PR-DUMMY-002',
            'ProjectName'                  => '[DUMMY] Jaminan Pelaksanaan Expired - Testing',
            'Abbreviation'                 => 'JPEXP',
            'ProjectValue'                 => 500_000_000,
            'ContractValue'                => 500_000_000,
            'ProjectType'                  => 'Non Project',
            'WithGuarantee'                => 1,
            'ValidityPeriodGuaranteeStart' => Carbon::now()->subYear()->toDateString(),
            'ValidityPeriodGuaranteeEnd'   => Carbon::yesterday()->toDateString(), // ← EXPIRED
            'ExecutionTimeStart'           => Carbon::now()->subYear()->toDateString(),
            'ExecutionTimeEnd'             => Carbon::now()->subMonths(1)->toDateString(),
            'PICName'                      => 'Siti Rahayu',
            'PICPosition'                  => 'Site Engineer',
            'PICAddress'                   => 'Demo City',
        ]);

        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-002',
            'TotalValue'  => 500_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subYear(),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Jasa Konsultansi Teknis',
            'Unit'          => 'LS',
            'UnitPriceRP'   => 500_000_000,
            'Target'        => 1.00,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        $this->command->info("  ✓ ID: {$project->id} | GuaranteeEnd: " . Carbon::yesterday()->toDateString() . " (EXPIRED) → submit harus terblok");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 3: BAPP Submitted — tombol Edit harus disabled (Item 5)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject3SubmittedLocked(Vendor $vendor): void
    {
        $this->command->info('[Project 3] BAPP Submitted (Edit locked)...');

        $project = $this->makeProject([
            'PRNum'             => 'PR-DUMMY-003',
            'ProjectName'       => '[DUMMY] BAPP Submitted - Edit Locked Testing',
            'Abbreviation'      => 'SUBLCK',
            'ProjectValue'      => 800_000_000,
            'ContractValue'     => 800_000_000,
            'ProjectType'       => 'Project',
            'WithRetency'       => 1,
            'PercentRetency'    => 5.00,
            'WithPotongDiakhir' => 1,
            'PotongDiakhir'     => '5',
            'RealisasiSama'     => 'Y',
            'CustomMaxProgress' => 95.00,
            'PICName'           => 'Ahmad Fauzi',
            'PICPosition'       => 'Supervisor',
            'PICAddress'        => 'Samarinda',
        ]);

        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-003',
            'TotalValue'  => 800_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(4),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $wp = WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Pekerjaan Konstruksi Gedung',
            'Unit'          => 'M2',
            'UnitPriceRP'   => 4_000_000,
            'Target'        => 200.00,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        $ba = $this->makeBeritaAcara($project, [
            'DocStatus'           => 'Submit',
            'ProgressValue'       => 380_000_000,
            'WorkProgressPercent' => 47.50,
            'NilaiTagihan'        => 380_000_000,
            'PotonganRetensi'     => 5,
        ]);

        $this->makeBaApp($project, $ba, 'Submitted');

        WorksheetBa::create([
            'berita_acara_id'      => $ba->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => 'PO-DUMMY-003',
            'Realisation'          => 95.00,
            'Invoice'              => 380_000_000,
            'is_adjusment'         => 0,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        $this->command->info("  ✓ ID: {$project->id} | BAPP: {$ba->DocNum} | Status: Submitted → Edit disabled");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 4: BAPP Rejected — tombol Edit harus aktif (Item 5)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject4RejectedEditable(Vendor $vendor): void
    {
        $this->command->info('[Project 4] BAPP Rejected (Edit aktif)...');

        $project = $this->makeProject([
            'PRNum'        => 'PR-DUMMY-004',
            'ProjectName'  => '[DUMMY] BAPP Rejected - Edit Aktif Testing',
            'Abbreviation' => 'REJEDI',
            'ProjectValue' => 600_000_000,
            'ContractValue'=> 600_000_000,
            'ProjectType'  => 'Non Project',
            'PICName'      => 'Dewi Kusuma',
            'PICPosition'  => 'Procurement Officer',
            'PICAddress'   => 'Bontang',
        ]);

        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-004',
            'TotalValue'  => 600_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(2),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $wp = WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Jasa Pemeliharaan Rutin',
            'Unit'          => 'Bulan',
            'UnitPriceRP'   => 60_000_000,
            'Target'        => 10.00,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        $ba = $this->makeBeritaAcara($project, [
            'DocStatus'           => 'Rejected',
            'ProgressValue'       => 120_000_000,
            'WorkProgressPercent' => 20.00,
            'NilaiTagihan'        => 120_000_000,
        ]);

        $baApp = $this->makeBaApp($project, $ba, 'Rejected');

        // Workflow reject record
        BaAppWf::create([
            'ba_app_id'     => $baApp->id,
            'ApprovalLevel' => 'Checker',
            'Approver'      => 'reviewer@example.com',
            'ApproverName'  => 'Reviewer PTMC',
            'ApprovalType'  => 'Checker',
            'Action'        => 'REJ',
            'ActionDate'    => Carbon::now()->subDays(2),
            'Comment'       => 'Data realisasi tidak sesuai. Mohon diperbaiki dan disubmit ulang.',
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        WorksheetBa::create([
            'berita_acara_id'      => $ba->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => 'PO-DUMMY-004',
            'Realisation'          => 2.00,
            'Invoice'              => 120_000_000,
            'is_adjusment'         => 0,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        $this->command->info("  ✓ ID: {$project->id} | BAPP: {$ba->DocNum} | Status: Rejected → Edit aktif");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 5: ContractValue exceeded (Item 7)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject5ContractValueExceeded(Vendor $vendor): void
    {
        $this->command->info('[Project 5] ContractValue lebih kecil dari total PO...');

        $project = $this->makeProject([
            'PRNum'               => 'PR-DUMMY-005',
            'ProjectName'         => '[DUMMY] Contract Value Exceeded - Testing',
            'Abbreviation'        => 'CVEXCD',
            'ProjectValue'        => 1_500_000_000,
            'ContractValue'       => 1_000_000_000, // ← lebih kecil dari total PO (1.5M)
            'ProjectType'         => 'Project',
            'WithRetency'         => 1,
            'PercentRetency'      => 5.00,
            'WithPotongProposional'=> 1,
            'PotongProposional'   => '5',
            'RealisasiTidakSama'  => 'Y',
            'PICName'             => 'Hendra Wijaya',
            'PICPosition'         => 'Contract Manager',
            'PICAddress'          => 'Kutai Kartanegara',
        ]);

        // Total 2 PO = 1.5M > ContractValue 1M → warning harus muncul
        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-005A',
            'TotalValue'  => 900_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(5),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-005B',
            'TotalValue'  => 600_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(4),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        foreach ([
            ['Pekerjaan Sipil Tambang', 'M3', 1_500_000, 300.0],
            ['Pekerjaan Road Access',   'KM', 350_000_000, 1.0],
            ['Pekerjaan Drainage',      'M',  800_000, 500.0],
        ] as [$desc, $unit, $price, $target]) {
            WorksheetProject::create([
                'project_id'    => $project->id,
                'CostComponent' => $desc,
                'Unit'          => $unit,
                'UnitPriceRP'   => $price,
                'Target'        => $target,
                'Realisation'   => 0,
                'Invoice'       => 0,
                'CreatedBy'     => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | ContractValue: 1M | Total PO: 1.5M → warning contract exceeded");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 6: PO Available Insufficient — lump sum (Item 8)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject6POAvailableInsufficient(Vendor $vendor): void
    {
        $this->command->info('[Project 6] PO Available tidak cukup (lump sum)...');

        $project = $this->makeProject([
            'PRNum'        => 'PR-DUMMY-006',
            'ProjectName'  => '[DUMMY] PO Available Insufficient - Lump Sum Testing',
            'Abbreviation' => 'POAVLS',
            'ProjectValue' => 1_000_000_000,
            'ContractValue'=> 1_000_000_000,
            'ProjectType'  => 'Non Project',
            'PICName'      => 'Rini Astuti',
            'PICPosition'  => 'Contract Administrator',
            'PICAddress'   => 'Penajam',
        ]);

        ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-DUMMY-006',
            'TotalValue'  => 1_000_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(8),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        // Lump sum: UnitPrice = ContractValue
        $wp = WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Jasa Pengelolaan Fasilitas (Lump Sum)',
            'Unit'          => 'LS',
            'UnitPriceRP'   => 1_000_000_000,
            'Target'        => 1.00,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        // BAPP-1 sudah Approved: realisasi 900M → sisa PO hanya 100M
        $ba1 = $this->makeBeritaAcara($project, [
            'DocNum'              => self::COMPANY . '/BAPP-1/DUMMY/POAVLS/' . now()->format('m/y'),
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 900_000_000,
            'WorkProgressPercent' => 90.00,
            'NilaiTagihan'        => 900_000_000,
        ]);

        $baApp1 = $this->makeBaApp($project, $ba1, 'Approved');
        $baApp1->update([
            'is_fully_approved' => 1,
            'final_approved_at' => Carbon::now()->subDays(10),
        ]);

        WorksheetBa::create([
            'berita_acara_id'      => $ba1->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => 'PO-DUMMY-006',
            'Realisation'          => 0.90,
            'Invoice'              => 900_000_000,
            'is_adjusment'         => 0,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        // BAPP-2 Draft: vendor coba submit 200M tapi sisa PO hanya 100M → harus diblok
        $ba2 = $this->makeBeritaAcara($project, [
            'DocNum'              => self::COMPANY . '/BAPP-2/DUMMY/POAVLS/' . now()->format('m/y'),
            'DocStatus'           => 'Draft',
            'ProgressValue'       => 200_000_000,  // ← 200M > sisa 100M
            'WorkProgressPercent' => 20.00,
            'NilaiTagihan'        => 200_000_000,
        ]);

        $this->makeBaApp($project, $ba2, 'Draft');

        $this->command->info("  ✓ ID: {$project->id} | PO: 1M | BAPP-1 approved: 900M | Sisa: 100M | BAPP-2 draft: 200M → insufficient");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 7: 2nd CHPP — matrix approval khusus (Item 6)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedProject7SecondCHPP(Vendor $vendor): void
    {
        $this->command->info('[Project 7] 2nd CHPP - Matrix Approval Khusus...');

        $project = $this->makeProject([
            'PRNum'                        => 'PR-DUMMY-007',
            'ProjectName'                  => '[DUMMY] 2nd CHPP Construction Project - Testing',
            'Abbreviation'                 => '2NCHPP',
            'ProjectValue'                 => 5_000_000_000,
            'ContractValue'                => 5_000_000_000,
            'ProjectType'                  => 'Project',
            'WithRetency'                  => 1,
            'PercentRetency'               => 5.00,
            'WithGuarantee'                => 1,
            'WithPotongDiakhir'            => 1,
            'PotongDiakhir'                => '5',
            'RealisasiSama'                => 'Y',
            'CustomMaxProgress'            => 95.00,
            'DpValue'                      => 500_000_000,
            'DpValidityPeriodStart'        => Carbon::now()->subMonths(6)->toDateString(),
            'DpValidityPeriodEnd'          => Carbon::now()->addYear()->toDateString(),
            'ExecutionTimeStart'           => Carbon::now()->subMonths(3)->toDateString(),
            'ExecutionTimeEnd'             => Carbon::now()->addYears(2)->toDateString(),
            'ValidityPeriodGuaranteeStart' => Carbon::now()->subMonths(3)->toDateString(),
            'ValidityPeriodGuaranteeEnd'   => Carbon::now()->addYears(2)->toDateString(),
            'PICName'                      => 'Bambang Setiawan',
            'PICPosition'                  => 'Project Director',
            'PICAddress'                   => 'Sangatta',
        ]);

        ProjectPO::create([
            'project_id'   => $project->id,
            'AgreementNum' => 'AGR-DUMMY-007',
            'PONum'        => 'PO-DUMMY-007',
            'TotalValue'   => 5_000_000_000,
            'OrderStatus'  => 'Active',
            'DateOrdered'  => Carbon::now()->subMonths(3),
            'CreatedBy'    => self::SEEDER_USER,
        ]);

        foreach ([
            ['Engineering & Design',          'LS',  500_000_000,  1.0],
            ['Civil Works - Foundation CHPP', 'M3',  3_500_000,  500.0],
            ['Structural Steel - Building',   'TON', 35_000_000,  50.0],
            ['Mechanical - Conveyor System',  'Set', 800_000_000,  2.0],
            ['Electrical - HV/LV System',     'LS',  600_000_000,  1.0],
            ['Testing & Commissioning CHPP',  'LS',  200_000_000,  1.0],
        ] as [$desc, $unit, $price, $target]) {
            WorksheetProject::create([
                'project_id'    => $project->id,
                'CostComponent' => $desc,
                'Unit'          => $unit,
                'UnitPriceRP'   => $price,
                'Target'        => $target,
                'Realisation'   => 0,
                'Invoice'       => 0,
                'CreatedBy'     => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | ProjectName mengandung '2nd CHPP'");
    }
}
