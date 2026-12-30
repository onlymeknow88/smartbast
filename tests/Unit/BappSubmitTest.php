<?php

use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\Currency;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Safety guard: refuse to run if test DB is not SQLite in-memory.
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');

    Schema::dropIfExists('master_lookup_values');
    Schema::dropIfExists('orchart_approvals');

    Schema::create('master_lookup_values', function (Blueprint $table) {
        $table->id();
        $table->string('Group')->nullable();
        $table->string('Value')->nullable();
        $table->string('Text')->nullable();
    });

    Schema::create('orchart_approvals', function (Blueprint $table) {
        $table->id();
        $table->string('CompanyId')->nullable();
        $table->string('DeptId')->nullable();
        $table->string('Name')->nullable();
        $table->string('Email')->nullable();
        $table->string('Position')->nullable();
        $table->string('Checker')->nullable();
        $table->unsignedBigInteger('ReportTo')->nullable();
    });

    DB::table('master_lookup_values')->insert([
        'Group' => 'Company',
        'Value' => 'MC',
        'Text' => 'Demo Site Coal',
    ]);
});

function makeSubmitFixture(string $currency, string $projectType, string $position = 'DivHead'): array
{
    $directorId = DB::table('orchart_approvals')->insertGetId([
        'Name' => 'Totok Azhariyanto',
        'Email' => 'demo.user22@example.com',
        'Position' => 'Director',
    ]);
    $divId = DB::table('orchart_approvals')->insertGetId([
        'Name' => 'Eterhart S Metar',
        'Email' => 'demo.user23@example.com',
        'Position' => 'DivHead',
        'ReportTo' => $directorId,
    ]);
    $deptId = DB::table('orchart_approvals')->insertGetId([
        'Name' => 'Budi Dept',
        'Email' => 'demo.user24@example.com',
        'Position' => 'DeptHead',
        'ReportTo' => $divId,
    ]);
    DB::table('orchart_approvals')->insert([
        'CompanyId' => 'MC',
        'DeptId' => 'PRJ',
        'Name' => '-',
        'Email' => '-',
        'Position' => '-',
        'ReportTo' => $position === 'Director' ? $directorId : $deptId,
    ]);

    $vendor = new Vendor();
    $vendor->setRawAttributes([
        'id' => 1,
        'vendorno' => '3100007548',
        'vendorname' => 'PT Test Vendor',
    ]);

    $project = new Project([
        'ProjectName' => 'Test Project',
        'Company' => 'MC',
        'DeptId' => 'PRJ',
        'ProjectType' => $projectType,
        'Currency' => $currency,
        'ContractSign' => 1,
        'ProjectValue' => 3900000,
        'PICName' => 'Shao Ming',
        'PICPosition' => 'Director',
        'PICAddress' => 'Jakarta',
        'DpValue' => 100000,
        'WithRetency' => 1,
    ]);
    $project->setRelation('vendor', $vendor);
    $project['nilaiPekerjaan'] = '3.900.000';
    $project['terbilangNilaPekerjaan'] = convertCurrencyToWords(3900000, $currency);

    $ba = new BeritaAcara([
        'BAType' => 'BAPP',
        'DocStatus' => 'Submit',
        'DocDate' => '2026-12-28',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => '900.000',
        'PotonganUangMuka' => 10,
        'PotonganRetensi' => 10,
    ]);
    $ba['nilaiTagihan'] = '900.000';
    $ba['terbilangNilaiTagihan'] = convertCurrencyToWords(900000, $currency);
    $ba['terbilangNilaiTagihan1'] = convertCurrencyToWords(900000, $currency);
    $ba['persentaseNilaiPeriodik'] = '23.08';
    $ba['TotalPotonganUangMuka'] = '90.000';
    $ba['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords(90000, $currency);
    $ba['TotalPotonganRetensi'] = '90.000';
    $ba['terbilangTotalPotonganRetensi'] = convertCurrencyToWords(90000, $currency);

    $baApp = new BaApp();
    $baApp->updated_at = now();

    $wfs = collect([
        new BaAppWf(['ApprovalLevel' => 'Checker', 'ApproverName' => 'Reviewer One', 'ActionDate' => '2026-12-28', 'Action' => 'APP']),
        new BaAppWf(['ApprovalLevel' => 'Depthead', 'ApproverName' => 'Dept One', 'ActionDate' => '2026-12-29', 'Action' => 'ONP']),
        new BaAppWf(['ApprovalLevel' => 'Divhead', 'ApproverName' => 'Div One', 'ActionDate' => null, 'Action' => null]),
        new BaAppWf(['ApprovalLevel' => 'Director', 'ApproverName' => 'Dir One', 'ActionDate' => null, 'Action' => null]),
    ]);

    $invoicePosition = [
        'currency' => str_starts_with($currency, 'USD') ? 'USD' : 'IDR',
        'poValue' => 3900000.0,
        'previousInvoices' => 0.0,
        'currentInvoice' => 900000.0,
        'totalCumulativeInvoices' => 900000.0,
        'remainingPoValue' => 3000000.0,
    ];

    return [
        'project' => $project,
        'beritaAcara' => $ba,
        'percentageKumulatif' => 23.08,
        'baApps' => $baApp,
        'baAppWfs' => $wfs,
        'poNumsString' => '1030015821',
        'invoicePosition' => $invoicePosition,
    ];
}

test('Currency model resolves PascalCase attributes from lowercase DB columns', function () {
    $currency = new Currency();
    $currency->setRawAttributes([
        'id' => 1,
        'currency' => 'USD',
        'value' => '15000.00',
        'cursexchange' => 'IDRUSD',
    ]);

    expect($currency->Value)->toBe('15000.00');
    expect($currency->CursExchange)->toBe('IDRUSD');
    expect(5510871000 / (float) $currency->Value)->toBe(367391.4);
});

test('Submit BAPP Indonesian renders approval table, vendor, cumulative position, and hides wet signature', function () {
    $data = makeSubmitFixture('IDRUSD', 'Project');
    $html = view('pdf.withcontract.bapp', $data)->render();

    expect(isEnglishProject($data['project']))->toBeFalse();
    expect($html)->toContain('PT Test Vendor');
    expect($html)->toContain('Posisi Kumulatif Tagihan');
    expect($html)->toContain('Nilai (IDR)');
    expect($html)->toContain('3.000.000');
    expect($html)->toContain('Reviewer One');
    expect($html)->toContain('Department Head');
    expect($html)->toContain('Division Head');
    expect($html)->toContain('Director');
    expect($html)->toContain('Approved');
    expect($html)->toContain('OnProgress');
    expect($html)->toContain('Waiting');
    expect($html)->not->toContain('E-Approval Melalui System WEB');
});

test('Submit BAPP Indonesian renders cleanly when baApps is null', function () {
    $data = makeSubmitFixture('IDRUSD', 'Non Project');
    $data['baApps'] = null;
    $html = view('pdf.withcontract.bapp', $data)->render();

    expect($html)->toContain('Budi Dept');
    expect($html)->toContain('Department Head');
    expect($html)->toContain('PT Test Vendor');
});

test('Submit BAPP Indonesian hides wet signature and Draft shows it', function () {
    $data = makeSubmitFixture('IDRUSD', 'Project');
    $data['beritaAcara']->DocStatus = 'Draft';
    $draftHtml = view('pdf.withcontract.bapp', $data)->render();

    expect($draftHtml)->toContain('E-Approval Melalui System WEB');
    expect($draftHtml)->not->toContain('Approver Level');

    $data['beritaAcara']->DocStatus = 'Submit';
    $submitHtml = view('pdf.withcontract.bapp', $data)->render();

    expect($submitHtml)->not->toContain('E-Approval Melalui System WEB');
    expect($submitHtml)->toContain('Approver Level');
});

test('Submit BAPP English hides wet signature and Draft shows it', function () {
    $data = makeSubmitFixture('USDIDR', 'Project');
    $data['beritaAcara']->DocStatus = 'Draft';
    $draftHtml = view('pdf.withcontract.bapp_en', $data)->render();

    expect($draftHtml)->toContain('E-Approval via Web System');
    expect($draftHtml)->not->toContain('Approver Level');

    $data['beritaAcara']->DocStatus = 'Submit';
    $submitHtml = view('pdf.withcontract.bapp_en', $data)->render();

    expect($submitHtml)->not->toContain('E-Approval via Web System');
    expect($submitHtml)->toContain('Approver Level');
});

test('Submit BAPP English withoutcontract renders vendor, cumulative position, and approval table', function () {
    $data = makeSubmitFixture('USDIDR', 'Project');
    $data['project']->ContractSign = 0;
    $html = view('pdf.withoutcontract.bapp_en', $data)->render();

    expect($html)->toContain('PT Test Vendor');
    expect($html)->toContain('Cumulative Invoice Position');
    expect($html)->toContain('Amount (USD)');
    expect($html)->toContain('3.000.000');
    expect($html)->toContain('Reviewer One');
    expect($html)->toContain('Approved');
    expect($html)->toContain('On Progress');
    expect($html)->toContain('Waiting');
});

test('Submit BAPP English renders approval table, vendor, cumulative position, and hides wet signature', function () {
    $data = makeSubmitFixture('USDIDR', 'Project');
    $html = view('pdf.withcontract.bapp_en', $data)->render();

    expect(isEnglishProject($data['project']))->toBeTrue();
    expect($html)->toContain('PT Test Vendor');
    expect($html)->toContain('Cumulative Invoice Position');
    expect($html)->toContain('Amount (USD)');
    expect($html)->toContain('3.000.000');
    expect($html)->toContain('capacity as');
    expect($html)->not->toContain('capacity as DivHead');
    expect($html)->toContain('Reviewer One');
    expect($html)->toContain('Department Head');
    expect($html)->toContain('Division Head');
    expect($html)->toContain('Director');
    expect($html)->toContain('Approved');
    expect($html)->toContain('On Progress');
    expect($html)->toContain('Waiting');
    expect($html)->not->toContain('E-Approval via Web System');
});
