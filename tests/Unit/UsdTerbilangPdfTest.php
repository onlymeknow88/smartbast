<?php

use App\Http\Controllers\API\ExportDocumentController;
use App\Models\BaApp;
use App\Models\BeritaAcara;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Models\ProjectPO;
use App\Models\WorksheetBa;
use App\Services\PdfGeneratorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('convertUSDToWords formats compound millions and cents in English', function () {
    expect(convertUSDToWords(0))->toBe('Zero Dollar');
    expect(convertUSDToWords(90000))->toBe('Ninety Thousand Dollars');
    expect(convertUSDToWords(900000))->toBe('Nine Hundred Thousand Dollars');
    expect(convertUSDToWords(3900000))->toBe('Three Million Nine Hundred Thousand Dollars');
    expect($convert = convertUSDToWords(1234567.89))->toBe(
        'One Million Two Hundred and Thirty Four Thousand Five Hundred and Sixty Seven Dollars and Eighty Nine Cents'
    );
});

test('PdfGeneratorService uses English USD terbilang for USD projects with matched PO', function () {
    Storage::fake('public');

    $nextVendorId = ((int) Vendor::max('Id')) + 1;
    $vendorNo = (string) (910000 + $nextVendorId);

    Vendor::create([
        'Id' => $nextVendorId,
        'VendorNo' => $vendorNo,
        'VendorName' => 'Test USD Vendor',
        'Abbreviation' => 'TUV',
        'UserName' => 'usdvendor_' . $nextVendorId,
        'Password' => Hash::make('demo-password'),
        'Email' => 'usd@example.com',
        'EmailPIC' => 'pic@example.com',
    ]);

    $project = Project::create([
        'PRNum' => 'PR-USD-' . $nextVendorId,
        'ProjectName' => 'Test USD Project',
        'VendorId' => $vendorNo,
        'Abbreviation' => 'TUV',
        'ProjectValue' => 5000000,
        'Company' => 'DEMO',
        'ProjectType' => 'Project',
        'DeptId' => 'PM',
        'Currency' => 'USD',
        'ContractSign' => 1,
        'ContractName' => 'CTR-001',
        'ContractDateSign' => '2026-01-01',
        'stsDraft' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    ProjectPO::create([
        'project_id' => $project->id,
        'PONum' => 'PO-USD-001',
        'TotalValue' => 3900000,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $beritaAcara = BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/USD/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'ONP',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => 900000,
        'PotonganUangMuka' => 10,
        'PotonganRetensi' => 10,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    WorksheetBa::create([
        'berita_acara_id' => $beritaAcara->id,
        'PONum' => 'PO-USD-001',
        'Realisation' => 900000,
        'Invoice' => 900000,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    BaApp::create([
        'project_id' => $project->id,
        'berita_acara_id' => $beritaAcara->id,
        'ApprovalName' => 'Test Approver',
        'Approvers' => 'approver@example.com',
        'ApprovalStatus' => 'APP',
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $service = app(PdfGeneratorService::class);
    $result = $service->generateBeritaAcaraPdf($beritaAcara, $project);

    expect($result['filePath'])->not->toBeEmpty();
    expect($project->terbilangNilaPekerjaan)->toBe('Three Million Nine Hundred Thousand Dollars');
    expect($beritaAcara->terbilangNilaiTagihan)->toBe('Nine Hundred Thousand Dollars');
    expect($beritaAcara->terbilangNilaiTagihan1)->toBe('Nine Hundred Thousand Dollars');
    expect($beritaAcara->terbilangTotalPotonganUangMuka)->toBe('Ninety Thousand Dollars');
});

test('ExportDocumentController exportPDF uses English USD terbilang for USD projects', function () {
    $nextVendorId = ((int) Vendor::max('Id')) + 1;
    $vendorNo = (string) (920000 + $nextVendorId);

    Vendor::create([
        'Id' => $nextVendorId,
        'VendorNo' => $vendorNo,
        'VendorName' => 'Test USD Vendor 2',
        'Abbreviation' => 'TUV2',
        'UserName' => 'usdvendor2_' . $nextVendorId,
        'Password' => Hash::make('demo-password'),
        'Email' => 'usd2@example.com',
        'EmailPIC' => 'pic2@example.com',
    ]);

    $project = Project::create([
        'PRNum' => 'PR-USD2-' . $nextVendorId,
        'ProjectName' => 'Test USD Project 2',
        'VendorId' => $vendorNo,
        'Abbreviation' => 'TUV2',
        'ProjectValue' => 3900000,
        'Company' => 'DEMO',
        'ProjectType' => 'Project',
        'DeptId' => 'PM',
        'Currency' => 'USD',
        'ContractSign' => 1,
        'ContractName' => 'CTR-002',
        'ContractDateSign' => '2026-01-01',
        'stsDraft' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $beritaAcara = BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/USD2/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'ONP',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => 900000,
        'PotonganUangMuka' => 10,
        'PotonganRetensi' => 10,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $response = app(ExportDocumentController::class)->tesPDF($beritaAcara->id);

    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect($project->fresh())->not->toBeNull();
    // Ensure rendered HTML (via view) or PDF generation does not use Rupiah terbilang
    $html = view('pdf.withcontract.bapp_en', [
        'project' => $project,
        'beritaAcara' => $beritaAcara,
        'percentageKumulatif' => 23.08,
        'baApps' => null,
        'baAppWfs' => collect(),
        'poNumsString' => '-',
    ])->render();
    expect($html)->not->toContain('Rupiah');
    expect($html)->toContain('Three Million Nine Hundred Thousand Dollars');
});

test('calculateCumulativeInvoicePosition subtracts total cumulative invoices from PO value', function () {
    $nextVendorId = ((int) Vendor::max('Id')) + 1;
    $vendorNo = (string) (930000 + $nextVendorId);

    Vendor::create([
        'Id' => $nextVendorId,
        'VendorNo' => $vendorNo,
        'VendorName' => 'Test PO Vendor',
        'Abbreviation' => 'TPV',
        'UserName' => 'povendor_' . $nextVendorId,
        'Password' => Hash::make('demo-password'),
        'Email' => 'po@example.com',
        'EmailPIC' => 'popic@example.com',
    ]);

    $project = Project::create([
        'PRNum' => 'PR-PO-' . $nextVendorId,
        'ProjectName' => 'Test PO Remaining Project',
        'VendorId' => $vendorNo,
        'Abbreviation' => 'TPV',
        'ProjectValue' => 3900000,
        'Company' => 'DEMO',
        'ProjectType' => 'Project',
        'DeptId' => 'PM',
        'Currency' => 'USD',
        'ContractSign' => 1,
        'ContractName' => 'CTR-PO-001',
        'ContractDateSign' => '2026-01-01',
        'stsDraft' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    // Prior approved BA (500,000) and rejected BA (200,000 - should be excluded)
    BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/PO/PREV/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'APP',
        'WorkProgressPercent' => 12.82,
        'ProgressValue' => 500000,
        'NilaiTagihan' => 500000,
        'PotonganUangMuka' => 0,
        'PotonganRetensi' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/PO/REJ/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'REJ',
        'WorkProgressPercent' => 5.00,
        'ProgressValue' => 200000,
        'NilaiTagihan' => 200000,
        'PotonganUangMuka' => 0,
        'PotonganRetensi' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $currentBa = BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/PO/CURR/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'ONP',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => 900000,
        'PotonganUangMuka' => 0,
        'PotonganRetensi' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $position = calculateCumulativeInvoicePosition($currentBa, 3900000, 900000);

    expect($position['poValue'])->toBe(3900000.0);
    expect($position['previousInvoices'])->toBe(500000.0);
    expect($position['currentInvoice'])->toBe(900000.0);
    expect($position['totalCumulativeInvoices'])->toBe(1400000.0);
    expect($position['remainingPoValue'])->toBe(2500000.0);
});

test('English BAPP view renders Cumulative Invoice Position with Remaining PO Value = PO Value - total invoices', function () {
    $nextVendorId = ((int) Vendor::max('Id')) + 1;
    $vendorNo = (string) (940000 + $nextVendorId);

    Vendor::create([
        'Id' => $nextVendorId,
        'VendorNo' => $vendorNo,
        'VendorName' => 'Test View PO Vendor',
        'Abbreviation' => 'TVPV',
        'UserName' => 'viewpovendor_' . $nextVendorId,
        'Password' => Hash::make('demo-password'),
        'Email' => 'viewpo@example.com',
        'EmailPIC' => 'viewpopic@example.com',
    ]);

    $project = Project::create([
        'PRNum' => 'PR-VPO-' . $nextVendorId,
        'ProjectName' => 'Test View PO Project',
        'VendorId' => $vendorNo,
        'Abbreviation' => 'TVPV',
        'ProjectValue' => 3900000,
        'Company' => 'DEMO',
        'ProjectType' => 'Project',
        'DeptId' => 'PM',
        'Currency' => 'USD',
        'ContractSign' => 1,
        'ContractName' => 'CTR-VPO-001',
        'ContractDateSign' => '2026-01-01',
        'stsDraft' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $beritaAcara = BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'BA/VPO/' . $nextVendorId,
        'BAType' => 'BAPP',
        'DocStatus' => 'ONP',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => 900000,
        'PotonganUangMuka' => 0,
        'PotonganRetensi' => 0,
        'CreatedBy' => 'test',
        'UpdatedBy' => 'test',
    ]);

    $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, 3900000, 900000);
    $project['nilaiPekerjaan'] = '3.900.000';
    $project['terbilangNilaPekerjaan'] = convertUSDToWords(3900000);
    $beritaAcara['nilaiTagihan'] = '900.000';
    $beritaAcara['terbilangNilaiTagihan'] = convertUSDToWords(900000);
    $beritaAcara['NilaiTagihan'] = '900.000';
    $beritaAcara['terbilangNilaiTagihan1'] = convertUSDToWords(900000);

    $html = view('pdf.withcontract.bapp_en', [
        'project' => $project,
        'beritaAcara' => $beritaAcara,
        'percentageKumulatif' => 23.08,
        'baApps' => null,
        'baAppWfs' => collect(),
        'poNumsString' => 'PO-001',
        'invoicePosition' => $invoicePosition,
    ])->render();

    expect($html)->toContain('Cumulative Invoice Position');
    expect($html)->toContain('Amount (USD)');
    expect($html)->not->toContain('USDIDR');
    expect($html)->toContain('Remaining PO Value');
    expect($html)->toContain('3.000.000');
});

test('isEnglishProject detects USD-based currencies consistently', function () {
    expect(isEnglishProject((object) ['Currency' => 'IDR']))->toBeFalse();
    expect(isEnglishProject((object) ['Currency' => 'IDRUSD']))->toBeFalse();
    expect(isEnglishProject((object) ['Currency' => '']))->toBeFalse();
    expect(isEnglishProject((object) []))->toBeFalse();
    expect(isEnglishProject((object) ['Currency' => 'USD']))->toBeTrue();
    expect(isEnglishProject((object) ['Currency' => 'USDIDR']))->toBeTrue();
});

test('PdfDataBuilder includes invoicePosition with remainingPoValue', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('berita_acaras')) {
        \Illuminate\Support\Facades\Schema::create('berita_acaras', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->integer('project_id');
            $table->string('DocStatus')->nullable();
            $table->decimal('ProgressValue', 18, 2)->default(0);
            $table->decimal('NilaiTagihan', 18, 2)->default(0);
        });
    }

    $project = new Project([
        'ProjectName' => 'Test Custom Flow Project',
        'ProjectValue' => 5510871000,
        'Currency' => 'IDRUSD',
        'ContractSign' => 1,
    ]);
    $project->id = -999;
    $project->setRelation('projectPos', collect());
    $project->setRelation('vendor', null);

    $beritaAcara = new BeritaAcara([
        'project_id' => -999,
        'DocNum' => 'BA/TCF/999',
        'BAType' => 'BAPP',
        'DocStatus' => 'ONP',
        'WorkProgressPercent' => 100,
        'ProgressValue' => 5510871000,
        'NilaiTagihan' => 5510871000,
        'PotonganUangMuka' => 20,
        'PotonganRetensi' => 0,
    ]);
    $beritaAcara->id = 1;
    $beritaAcara->setRelation('worksheetBa', collect());

    $baApp = new BaApp([
        'project_id' => -999,
        'berita_acara_id' => 1,
        'ApprovalStatus' => 'APP',
    ]);

    $flow = new \App\Models\BaAppCustomFlow();
    $flow->setRelation('beritaAcara', $beritaAcara);
    $flow->setRelation('project', $project);
    $flow->setRelation('baApp', $baApp);

    $builder = Mockery::mock(\App\Services\CustomApproval\PdfDataBuilder::class)->makePartial();
    $builder->shouldReceive('approverRows')->once()->andReturn(collect());

    $data = $builder->build($flow);

    expect($data)->toHaveKey('invoicePosition');
    expect($data['invoicePosition']['poValue'])->toBe(5510871000.0);
    expect($data['invoicePosition']['currentInvoice'])->toBe(5510871000.0);
    expect($data['invoicePosition']['remainingPoValue'])->toBe(0.0);
    expect($data['invoicePosition']['currency'])->toBe('IDR');
});
