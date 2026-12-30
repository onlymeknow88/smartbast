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
 * DummyBastSeeder
 *
 * Membuat data dummy BAST untuk testing skenario:
 *
 * PROJECT 1: BAST Normal (WithGuarantee = false)
 *   - Ada BAPP-1 yang sudah Approved (progress 50%)
 *   - BAST Draft siap disubmit (progress 100%)
 *
 * PROJECT 2: BAST dengan Jaminan Pelaksanaan (WithGuarantee = true)
 *   - Ada BAPP-1 + BAPP-2 Approved
 *   - BAST Draft: progress 100% dengan Selesai Dikerjakan
 *
 * PROJECT 3: BAST dengan Deviasi
 *   - Progress tidak 100% tapi ada keterangan deviasi
 *   - WithDeviasi = true, KetDeviasi terisi
 *
 * PROJECT 4: BAST Submitted (Edit Locked)
 *   - BAST sudah disubmit, tombol Edit harus disabled
 *
 * PROJECT 5: BAST Rejected (Edit Aktif)
 *   - BAST ditolak reviewer, tombol Edit aktif
 *   - Ada komentar penolakan
 *
 * PROJECT 6: BAST Approved + Masa Pemeliharaan
 *   - BAST I sudah Approved
 *   - BAST II (Selesai Masa Pemeliharaan) Draft siap disubmit
 *
 * VendorNo: 3100001665
 * CreatedBy: Fadjri Wivindi
 *
 * Jalankan dengan: php artisan db:seed --class=DummyBastSeeder
 * Reset dengan:
 *   php artisan tinker --execute="DB::table('projects')->where('CreatedBy','Fadjri Wivindi')->where('Abbreviation','like','BAST%')->delete(); echo 'done';"
 */
class DummyBastSeeder extends Seeder
{
    private const VENDOR_NO   = '3100001665';
    private const SEEDER_USER = 'Fadjri Wivindi';
    private const DEPT_ID     = 'OHS';
    private const COMPANY     = 'MC';

    public function run(): void
    {
        $this->command->info('=== DummyBastSeeder ===');
        $this->command->info('VendorNo: ' . self::VENDOR_NO);

        DB::transaction(function () {
            $vendor = $this->ensureVendor();

            $this->seedBast1Normal($vendor);
            $this->seedBast2WithGuarantee($vendor);
            $this->seedBast3Deviasi($vendor);
            $this->seedBast4Submitted($vendor);
            $this->seedBast5Rejected($vendor);
            $this->seedBast6Pemeliharaan($vendor);
        });

        $this->command->info('');
        $this->command->info('=== Seeder selesai! ===');
        $this->command->info('Login sebagai vendor: ' . self::VENDOR_NO);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VENDOR
    // ─────────────────────────────────────────────────────────────────────────

    private function ensureVendor(): Vendor
    {
        $vendor = Vendor::where('VendorNo', self::VENDOR_NO)->first();
        if (!$vendor) {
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
            $this->command->info('Vendor baru dibuat: ' . self::VENDOR_NO);
        } else {
            $this->command->info('Vendor sudah ada: ' . $vendor->VendorName);
        }
        return $vendor;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helper: buat project
    // ─────────────────────────────────────────────────────────────────────────

    private function makeProject(array $overrides): Project
    {
        $defaults = [
            'PRNum'                        => 'PR-BAST-000',
            'ProjectName'                  => '[DUMMY-BAST] Project',
            'Abbreviation'                 => 'BAST-000',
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
            'ExecutionTimeStart'           => Carbon::now()->subMonths(6)->toDateString(),
            'ExecutionTimeEnd'             => Carbon::now()->addMonths(6)->toDateString(),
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
    // Helper: buat berita acara
    // ─────────────────────────────────────────────────────────────────────────

    private function makeBA(Project $project, string $baType, int $seq, array $overrides): BeritaAcara
    {
        $abbr   = $project->Abbreviation;
        $month  = now()->format('m/y');
        $docNum = self::COMPANY . "/{$baType}-{$seq}/DUMMY/{$abbr}/{$month}";

        $defaults = [
            'project_id'            => $project->id,
            'BAType'                => $baType,
            'DocNum'                => $docNum,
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
    // Helper: buat BaApp
    // ─────────────────────────────────────────────────────────────────────────

    private function makeBaApp(Project $project, BeritaAcara $ba, string $status): BaApp
    {
        return BaApp::create([
            'project_id'        => $project->id,
            'berita_acara_id'   => $ba->id,
            'DocNum'            => $ba->DocNum,
            'ApprovalName'      => 'Reviewer PTMC',
            'ApprovalStatus'    => $status,
            'Approvers'         => 'reviewer@example.com',
            'is_fully_approved' => $status === 'Approved' ? 1 : 0,
            'final_approved_at' => $status === 'Approved' ? Carbon::now()->subDays(rand(3, 10)) : null,
            'CreatedBy'         => self::SEEDER_USER,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 1: BAST Normal — tanpa jaminan pelaksanaan
    // ─────────────────────────────────────────────────────────────────────────
    //  - BAPP-1 Approved (progress 50%)
    //  - BAST-1 Draft siap submit (progress 100%, Selesai Dikerjakan)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast1Normal(Vendor $vendor): void
    {
        $this->command->info('[BAST-1] Normal BAST tanpa jaminan...');

        $project = $this->makeProject([
            'PRNum'             => 'PR-BAST-001',
            'ProjectName'       => '[DUMMY-BAST] Normal BAST Tanpa Jaminan - Testing',
            'Abbreviation'      => 'BAST-001',
            'ProjectValue'      => 800_000_000,
            'ContractValue'     => 800_000_000,
            'WithRetency'       => 1,
            'PercentRetency'    => 5.00,
            'WithPotongDiakhir' => 1,
            'PotongDiakhir'     => '5',
            'RealisasiSama'     => 'Y',
            'CustomMaxProgress' => 95.00,
            'DpValue'           => 80_000_000,
            'DpValidityPeriodStart' => Carbon::now()->subMonths(5)->toDateString(),
            'DpValidityPeriodEnd'   => Carbon::now()->addMonths(7)->toDateString(),
            'PICName'           => 'Arief Budiman',
            'PICPosition'       => 'Project Manager',
            'PICAddress'        => 'Jakarta Selatan',
        ]);

        $po = ProjectPO::create([
            'project_id'  => $project->id,
            'AgreementNum'=> 'AGR-BAST-001',
            'PONum'       => 'PO-BAST-001',
            'TotalValue'  => 800_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(6),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $boqItems = [
            ['Pekerjaan Sipil',        'M3',   3_000_000, 100.0],
            ['Pekerjaan Mekanikal',    'Unit',50_000_000,   5.0],
            ['Pekerjaan Elektrikal',   'LS',  200_000_000,  1.0],
            ['Testing & Commissioning','LS',  100_000_000,  1.0],
        ];

        $worksheets = [];
        foreach ($boqItems as [$desc, $unit, $price, $target]) {
            $worksheets[] = WorksheetProject::create([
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

        // BAPP-1 Approved (50% progress)
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 380_000_000,
            'WorkProgressPercent' => 47.50,
            'NilaiTagihan'        => 380_000_000,
            'PotonganUangMuka'    => 10,
            'PotonganRetensi'     => 5,
        ]);
        $baApp1 = $this->makeBaApp($project, $bapp1, 'Approved');
        foreach ($worksheets as $i => $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.475,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.475,
                'is_adjusment'         => 0,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAST-1 Draft (100% selesai dikerjakan, siap submit)
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Draft',
            'ProgressValue'         => 420_000_000,
            'WorkProgressPercent'   => 100.00,
            'NilaiTagihan'          => 420_000_000,
            'PotonganUangMuka'      => 10,
            'PotonganRetensi'       => 5,
            'is_progress_pekerjaan' => 1,   // Selesai Dikerjakan
        ]);
        $this->makeBaApp($project, $bast1, 'Draft');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bast1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.525,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.525,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp1->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | BAPP-1 Approved | BAST-1 Draft siap submit");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 2: BAST dengan Jaminan Pelaksanaan (WithGuarantee = true)
    // ─────────────────────────────────────────────────────────────────────────
    //  - 2 BAPP Approved (total ~90%)
    //  - BAST-1 Draft siap submit (sisa ~10%)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast2WithGuarantee(Vendor $vendor): void
    {
        $this->command->info('[BAST-2] BAST dengan Jaminan Pelaksanaan...');

        $project = $this->makeProject([
            'PRNum'                        => 'PR-BAST-002',
            'ProjectName'                  => '[DUMMY-BAST] Dengan Jaminan Pelaksanaan - Testing',
            'Abbreviation'                 => 'BAST-002',
            'ProjectValue'                 => 1_500_000_000,
            'ContractValue'                => 1_500_000_000,
            'WithRetency'                  => 1,
            'PercentRetency'               => 5.00,
            'WithGuarantee'                => 1,
            'WithPotongDiakhir'            => 1,
            'PotongDiakhir'                => '5',
            'RealisasiSama'                => 'Y',
            'CustomMaxProgress'            => 95.00,
            'DpValue'                      => 150_000_000,
            'DpValidityPeriodStart'        => Carbon::now()->subMonths(8)->toDateString(),
            'DpValidityPeriodEnd'          => Carbon::now()->addMonths(4)->toDateString(),
            'ValidityPeriodGuaranteeStart' => Carbon::now()->subMonths(8)->toDateString(),
            'ValidityPeriodGuaranteeEnd'   => Carbon::now()->addMonths(4)->toDateString(), // belum expired
            'PICName'                      => 'Rudi Hermawan',
            'PICPosition'                  => 'Site Manager',
            'PICAddress'                   => 'Demo City',
        ]);

        $po = ProjectPO::create([
            'project_id'  => $project->id,
            'AgreementNum'=> 'AGR-BAST-002',
            'PONum'       => 'PO-BAST-002',
            'TotalValue'  => 1_500_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(8),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $boqItems = [
            ['Mobilisasi',               'LS',   50_000_000,  1.0],
            ['Pekerjaan Fondasi',        'M3',    5_000_000, 80.0],
            ['Pekerjaan Struktur Baja',  'TON',  30_000_000, 20.0],
            ['Pekerjaan Mekanikal Piping','M',    2_000_000,200.0],
            ['Pekerjaan Elektrikal Panel','Unit', 80_000_000,  3.0],
            ['Pekerjaan Finishing',       'M2',    1_500_000,200.0],
            ['Testing & Commissioning',   'LS',  100_000_000,  1.0],
        ];

        $worksheets = [];
        foreach ($boqItems as [$desc, $unit, $price, $target]) {
            $worksheets[] = WorksheetProject::create([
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

        // BAPP-1 Approved (45%)
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 630_000_000,
            'WorkProgressPercent' => 42.00,
            'NilaiTagihan'        => 630_000_000,
            'PotonganUangMuka'    => 10,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp1, 'Approved');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.42,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.42,
                'is_adjusment'         => 0,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAPP-2 Approved (48%)
        $bapp2 = $this->makeBA($project, 'BAPP', 2, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 720_000_000,
            'WorkProgressPercent' => 48.00,
            'NilaiTagihan'        => 720_000_000,
            'PotonganUangMuka'    => 10,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp2, 'Approved');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp2->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.48,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.48,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp1->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAST-1 Draft (sisa 10%, total 100%)
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Draft',
            'ProgressValue'         => 150_000_000,
            'WorkProgressPercent'   => 100.00,
            'NilaiTagihan'          => 150_000_000,
            'PotonganUangMuka'      => 10,
            'PotonganRetensi'       => 5,
            'is_progress_pekerjaan' => 1,
        ]);
        $this->makeBaApp($project, $bast1, 'Draft');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bast1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.10,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.10,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp2->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | BAPP-1+2 Approved | BAST-1 Draft | WithGuarantee aktif");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 3: BAST dengan Deviasi Progress
    // ─────────────────────────────────────────────────────────────────────────
    //  - Progress aktual 85% (bukan 100%), tapi disetujui dengan deviasi
    //  - WithDeviasi = true, KetDeviasi terisi
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast3Deviasi(Vendor $vendor): void
    {
        $this->command->info('[BAST-3] BAST dengan Deviasi Progress...');

        $project = $this->makeProject([
            'PRNum'         => 'PR-BAST-003',
            'ProjectName'   => '[DUMMY-BAST] Deviasi Progress - Testing',
            'Abbreviation'  => 'BAST-003',
            'ProjectValue'  => 600_000_000,
            'ContractValue' => 600_000_000,
            'WithRetency'   => 1,
            'PercentRetency'=> 5.00,
            'RealisasiSama' => 'Y',
            'PICName'       => 'Siti Maryam',
            'PICPosition'   => 'Contract Engineer',
            'PICAddress'    => 'Samarinda',
        ]);

        $po = ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-BAST-003',
            'TotalValue'  => 600_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(10),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $boqItems = [
            ['Desain Engineering',       'LS', 100_000_000, 1.0],
            ['Pengadaan Material Utama', 'LS', 300_000_000, 1.0],
            ['Instalasi & Erection',     'LS', 150_000_000, 1.0],
            ['Commissioning',            'LS',  50_000_000, 1.0],
        ];

        $worksheets = [];
        foreach ($boqItems as [$desc, $unit, $price, $target]) {
            $worksheets[] = WorksheetProject::create([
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

        // BAPP-1 Approved (65%)
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 390_000_000,
            'WorkProgressPercent' => 65.00,
            'NilaiTagihan'        => 390_000_000,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp1, 'Approved');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.65,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.65,
                'is_adjusment'         => 0,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAST-1 Draft — deviasi 85% (bukan 100%)
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Draft',
            'ProgressValue'         => 120_000_000,
            'WorkProgressPercent'   => 85.00,          // ← bukan 100%
            'NilaiTagihan'          => 120_000_000,
            'PotonganRetensi'       => 5,
            'WithDeviasi'           => 1,               // ← aktifkan deviasi
            'KetDeviasi'            => 'Pekerjaan commissioning ditunda karena vendor utility belum siap. '
                                      . 'Akan diselesaikan pada periode pemeliharaan.',
            'is_progress_pekerjaan' => 1,
        ]);
        $this->makeBaApp($project, $bast1, 'Draft');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bast1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.20,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.20,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp1->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | BAST-1 Draft | WithDeviasi = true | Progress 85%");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 4: BAST Submitted — tombol Edit harus disabled
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast4Submitted(Vendor $vendor): void
    {
        $this->command->info('[BAST-4] BAST Submitted (Edit Locked)...');

        $project = $this->makeProject([
            'PRNum'         => 'PR-BAST-004',
            'ProjectName'   => '[DUMMY-BAST] Submitted Edit Locked - Testing',
            'Abbreviation'  => 'BAST-004',
            'ProjectValue'  => 500_000_000,
            'ContractValue' => 500_000_000,
            'WithRetency'   => 1,
            'PercentRetency'=> 5.00,
            'RealisasiSama' => 'Y',
            'PICName'       => 'Hendra Kusuma',
            'PICPosition'   => 'Supervisor',
            'PICAddress'    => 'Bontang',
        ]);

        $po = ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-BAST-004',
            'TotalValue'  => 500_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(7),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $wp = WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Jasa Konstruksi Gedung Kantor',
            'Unit'          => 'M2',
            'UnitPriceRP'   => 5_000_000,
            'Target'        => 100.0,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        // BAPP-1 Approved
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 250_000_000,
            'WorkProgressPercent' => 50.00,
            'NilaiTagihan'        => 250_000_000,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp1, 'Approved');
        WorksheetBa::create([
            'berita_acara_id'      => $bapp1->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => $po->PONum,
            'Realisation'          => 50.0,
            'Invoice'              => 250_000_000,
            'is_adjusment'         => 0,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        // BAST-1 Submitted — tombol Edit disabled
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Submit',
            'ProgressValue'         => 250_000_000,
            'WorkProgressPercent'   => 100.00,
            'NilaiTagihan'          => 250_000_000,
            'PotonganRetensi'       => 5,
            'is_progress_pekerjaan' => 1,
        ]);
        $this->makeBaApp($project, $bast1, 'Submitted');
        WorksheetBa::create([
            'berita_acara_id'      => $bast1->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => $po->PONum,
            'Realisation'          => 50.0,
            'Invoice'              => 250_000_000,
            'is_adjusment'         => 0,
            'source_ba_id'         => $bapp1->id,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        $this->command->info("  ✓ ID: {$project->id} | BAST-1 Status: Submitted → Edit disabled");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 5: BAST Rejected — tombol Edit aktif
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast5Rejected(Vendor $vendor): void
    {
        $this->command->info('[BAST-5] BAST Rejected (Edit Aktif)...');

        $project = $this->makeProject([
            'PRNum'         => 'PR-BAST-005',
            'ProjectName'   => '[DUMMY-BAST] Rejected Edit Aktif - Testing',
            'Abbreviation'  => 'BAST-005',
            'ProjectValue'  => 400_000_000,
            'ContractValue' => 400_000_000,
            'WithRetency'   => 0,
            'PICName'       => 'Dewi Puspita',
            'PICPosition'   => 'Procurement Staff',
            'PICAddress'    => 'Kutai Kartanegara',
        ]);

        $po = ProjectPO::create([
            'project_id'  => $project->id,
            'PONum'       => 'PO-BAST-005',
            'TotalValue'  => 400_000_000,
            'OrderStatus' => 'Active',
            'DateOrdered' => Carbon::now()->subMonths(5),
            'CreatedBy'   => self::SEEDER_USER,
        ]);

        $wp = WorksheetProject::create([
            'project_id'    => $project->id,
            'CostComponent' => 'Pengadaan dan Pemasangan Peralatan Proses',
            'Unit'          => 'LS',
            'UnitPriceRP'   => 400_000_000,
            'Target'        => 1.0,
            'Realisation'   => 0,
            'Invoice'       => 0,
            'CreatedBy'     => self::SEEDER_USER,
        ]);

        // BAPP-1 Approved
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 240_000_000,
            'WorkProgressPercent' => 60.00,
            'NilaiTagihan'        => 240_000_000,
        ]);
        $this->makeBaApp($project, $bapp1, 'Approved');
        WorksheetBa::create([
            'berita_acara_id'      => $bapp1->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => $po->PONum,
            'Realisation'          => 0.60,
            'Invoice'              => 240_000_000,
            'is_adjusment'         => 0,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        // BAST-1 Rejected
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Rejected',
            'ProgressValue'         => 160_000_000,
            'WorkProgressPercent'   => 100.00,
            'NilaiTagihan'          => 160_000_000,
            'is_progress_pekerjaan' => 1,
        ]);
        $baApp = $this->makeBaApp($project, $bast1, 'Rejected');

        // Workflow reject
        BaAppWf::create([
            'ba_app_id'    => $baApp->id,
            'ApprovalLevel'=> 'Checker',
            'ApprovalType' => 'Checker',
            'Approver'     => 'reviewer@example.com',
            'ApproverName' => 'Reviewer PTMC',
            'Action'       => 'REJ',
            'ActionDate'   => Carbon::now()->subDays(3),
            'Comment'      => 'Dokumentasi progress tidak lengkap. Mohon lampirkan foto kondisi aktual pekerjaan dan berita acara pemeriksaan lapangan.',
            'CreatedBy'    => self::SEEDER_USER,
        ]);

        WorksheetBa::create([
            'berita_acara_id'      => $bast1->id,
            'worksheet_project_id' => $wp->id,
            'PONum'                => $po->PONum,
            'Realisation'          => 0.40,
            'Invoice'              => 160_000_000,
            'is_adjusment'         => 0,
            'source_ba_id'         => $bapp1->id,
            'CreatedBy'            => self::SEEDER_USER,
        ]);

        $this->command->info("  ✓ ID: {$project->id} | BAST-1 Status: Rejected → Edit aktif | Ada komentar penolakan");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROJECT 6: BAST I Approved + BAST II Masa Pemeliharaan Draft
    // ─────────────────────────────────────────────────────────────────────────
    //  - BAPP-1 + BAPP-2 Approved
    //  - BAST I Approved (Selesai Dikerjakan)
    //  - BAST II Draft siap submit (Selesai Masa Pemeliharaan)
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBast6Pemeliharaan(Vendor $vendor): void
    {
        $this->command->info('[BAST-6] BAST I Approved + BAST II Pemeliharaan Draft...');

        $project = $this->makeProject([
            'PRNum'                        => 'PR-BAST-006',
            'ProjectName'                  => '[DUMMY-BAST] Selesai Masa Pemeliharaan - Testing',
            'Abbreviation'                 => 'BAST-006',
            'ProjectValue'                 => 2_000_000_000,
            'ContractValue'                => 2_000_000_000,
            'WithRetency'                  => 1,
            'PercentRetency'               => 5.00,
            'WithGuarantee'                => 1,
            'WithPotongDiakhir'            => 1,
            'PotongDiakhir'                => '5',
            'RealisasiSama'                => 'Y',
            'CustomMaxProgress'            => 95.00,
            'DpValue'                      => 200_000_000,
            'DpValidityPeriodStart'        => Carbon::now()->subYears(1)->toDateString(),
            'DpValidityPeriodEnd'          => Carbon::now()->addMonths(2)->toDateString(),
            'ValidityPeriodGuaranteeStart' => Carbon::now()->subYears(1)->toDateString(),
            'ValidityPeriodGuaranteeEnd'   => Carbon::now()->addMonths(2)->toDateString(),
            'ExecutionTimeStart'           => Carbon::now()->subYears(1)->toDateString(),
            'ExecutionTimeEnd'             => Carbon::now()->subMonths(3)->toDateString(),
            'PICName'                      => 'Bambang Nugroho',
            'PICPosition'                  => 'Project Director',
            'PICAddress'                   => 'Sangatta',
        ]);

        $po = ProjectPO::create([
            'project_id'   => $project->id,
            'AgreementNum' => 'AGR-BAST-006',
            'PONum'        => 'PO-BAST-006',
            'TotalValue'   => 2_000_000_000,
            'OrderStatus'  => 'Active',
            'DateOrdered'  => Carbon::now()->subYears(1),
            'CreatedBy'    => self::SEEDER_USER,
        ]);

        $boqItems = [
            ['Engineering & Design',    'LS',   200_000_000, 1.0],
            ['Civil Works',             'M3',     4_000_000,100.0],
            ['Structural Steel',        'TON',   40_000_000, 15.0],
            ['Mechanical Equipment',    'Set',  500_000_000,  1.0],
            ['Electrical & Instrument', 'LS',   300_000_000,  1.0],
            ['Painting & Insulation',   'M2',     1_000_000,200.0],
            ['Testing & Commissioning', 'LS',   100_000_000,  1.0],
        ];

        $worksheets = [];
        foreach ($boqItems as [$desc, $unit, $price, $target]) {
            $worksheets[] = WorksheetProject::create([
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

        // BAPP-1 Approved (50%)
        $bapp1 = $this->makeBA($project, 'BAPP', 1, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 900_000_000,
            'WorkProgressPercent' => 45.00,
            'NilaiTagihan'        => 900_000_000,
            'PotonganUangMuka'    => 10,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp1, 'Approved');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.45,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.45,
                'is_adjusment'         => 0,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAPP-2 Approved (50%)
        $bapp2 = $this->makeBA($project, 'BAPP', 2, [
            'DocStatus'           => 'Completed',
            'ProgressValue'       => 900_000_000,
            'WorkProgressPercent' => 45.00,
            'NilaiTagihan'        => 900_000_000,
            'PotonganUangMuka'    => 10,
            'PotonganRetensi'     => 5,
        ]);
        $this->makeBaApp($project, $bapp2, 'Approved');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bapp2->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.50,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.50,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp1->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAST-I Approved (Selesai Dikerjakan) — retensi 5% ditahan
        $bast1 = $this->makeBA($project, 'BAST', 1, [
            'DocStatus'             => 'Completed',
            'ProgressValue'         => 200_000_000,
            'WorkProgressPercent'   => 100.00,
            'NilaiTagihan'          => 200_000_000,
            'PotonganUangMuka'      => 10,
            'PotonganRetensi'       => 5,
            'is_progress_pekerjaan' => 1,   // Selesai Dikerjakan
        ]);
        $baApp1 = $this->makeBaApp($project, $bast1, 'Approved');
        $baApp1->update(['final_approved_at' => Carbon::now()->subMonths(3)]);
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bast1->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => $wp->Target * 0.05,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.05,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bapp2->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        // BAST-II Draft (Selesai Masa Pemeliharaan) — pencairan retensi
        $bast2 = $this->makeBA($project, 'BAST', 2, [
            'DocStatus'             => 'Draft',
            'ProgressValue'         => 0,
            'WorkProgressPercent'   => 0,
            'NilaiTagihan'          => 100_000_000, // pencairan retensi 5%
            'PotonganUangMuka'      => 0,
            'PotonganRetensi'       => 0,
            'is_progress_pekerjaan' => 0,   // Selesai Masa Pemeliharaan
        ]);
        $this->makeBaApp($project, $bast2, 'Draft');
        foreach ($worksheets as $wp) {
            WorksheetBa::create([
                'berita_acara_id'      => $bast2->id,
                'worksheet_project_id' => $wp->id,
                'PONum'                => $po->PONum,
                'Realisation'          => 0,
                'Invoice'              => $wp->UnitPriceRP * $wp->Target * 0.05,
                'is_adjusment'         => 0,
                'source_ba_id'         => $bast1->id,
                'CreatedBy'            => self::SEEDER_USER,
            ]);
        }

        $this->command->info("  ✓ ID: {$project->id} | BAPP-1+2 Approved | BAST-I Approved | BAST-II Draft (Pemeliharaan)");
    }
}
