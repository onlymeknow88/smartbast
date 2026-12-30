<?php

use App\Http\Controllers\API\SendApprovalController;
use App\Http\Controllers\API\UpdateWfsController;
use App\Models\BaApp;
use App\Models\BaAppCustomFlow;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Services\CustomApproval\PdfDataBuilder;
use App\Services\NotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');

    Schema::dropIfExists('berita_acaras');
    Schema::dropIfExists('ba_app_wfs');

    Schema::create('berita_acaras', function (Blueprint $table) {
        $table->id();
        $table->integer('project_id');
        $table->string('DocStatus')->nullable();
        $table->decimal('ProgressValue', 18, 2)->default(0);
        $table->decimal('NilaiTagihan', 18, 2)->default(0);
    });

    Schema::create('ba_app_wfs', function (Blueprint $table) {
        $table->id();
        $table->integer('ba_app_id');
        $table->string('Approver')->nullable();
        $table->string('ApproverName')->nullable();
        $table->string('ApprovalLevel')->nullable();
        $table->string('Action')->nullable();
        $table->timestamp('ActionDate')->nullable();
        $table->string('Comment')->nullable();
        $table->softDeletes();
    });
});

function makeUsdDadiFixture(): array
{
    $vendor = new Vendor();
    $vendor->setRawAttributes([
        'Id' => 1210,
        'VendorNo' => '3100007548',
        'VendorName' => 'DADI ENGINEERING DEVELOPMENT',
        'Email' => 'demo.user25@example.com',
    ]);

    $project = new Project([
        'ProjectName' => 'ENGINEERING, PROCUREMENT AND TECHNICAL SERVICES CONTRACT',
        'Currency' => 'USDIDR',
        'ProjectValue' => 3900000,
        'ContractSign' => 1,
        'WithPotongProposional' => 1,
        'PICName' => 'Shao Ming',
        'PICPosition' => 'Director',
        'key_protect' => 'test-key',
    ]);
    $project->id = 152;
    $project->setRelation('vendor', $vendor);
    $project->setRelation('projectPos', collect());

    $ba = new BeritaAcara([
        'project_id' => 152,
        'BAType' => 'BAPP',
        'DocStatus' => 'Draft',
        'DocNum' => 'MC/BAPP-1/DADI/EPATSC/12/26',
        'WorkProgressPercent' => 23.08,
        'ProgressValue' => 900000,
        'NilaiTagihan' => 900000,
        'PotonganUangMuka' => 10,
        'PotonganRetensi' => 10,
        'isAdjusmentActive' => 0,
    ]);
    $ba->id = 214;
    $ba->setRelation('worksheetBa', collect());

    $baApp = new BaApp(['project_id' => 152, 'berita_acara_id' => 214]);
    $baApp->id = 218;

    $wf = new BaAppWf([
        'ba_app_id' => 218,
        'ApprovalLevel' => 'Checker',
        'Approver' => 'demo.user26@example.com',
        'Action' => null,
        'ActionDate' => null,
    ]);
    $wf->id = 1;

    return compact('project', 'ba', 'baApp', 'wf');
}

test('PdfDataBuilder formats USD terbilang and calculates retention numerically', function () {
    $fx = makeUsdDadiFixture();

    $flow = new BaAppCustomFlow();
    $flow->setRelation('beritaAcara', $fx['ba']);
    $flow->setRelation('project', $fx['project']);
    $flow->setRelation('baApp', $fx['baApp']);
    $flow->setRelation('steps', collect());

    $builder = Mockery::mock(PdfDataBuilder::class)->makePartial();
    $builder->shouldReceive('approverRows')->once()->andReturn(collect());
    $data = $builder->build($flow);

    expect($data['project']->terbilangNilaPekerjaan)->toBe('Three Million Nine Hundred Thousand Dollars');
    expect($data['beritaAcara']->terbilangNilaiTagihan)->toBe('Nine Hundred Thousand Dollars');
    expect($data['beritaAcara']->terbilangTotalPotonganUangMuka)->toBe('Ninety Thousand Dollars');
    expect($data['beritaAcara']->terbilangTotalPotonganRetensi)->toBe('Ninety Thousand Dollars');
    expect($data['beritaAcara']->NilaiTagihan)->toBe('720.000');
    expect($data['beritaAcara']->terbilangNilaiTagihan1)->toBe('Seven Hundred and Twenty Thousand Dollars');
});

test('SendApprovalController message bodies use USD currency and English terbilang for USDIDR', function () {
    $fx = makeUsdDadiFixture();
    $ctrl = new SendApprovalController();
    $wfs = collect([$fx['wf']]);

    $m1 = new ReflectionMethod($ctrl, 'messageBody');
    $m1->setAccessible(true);
    $m2 = new ReflectionMethod($ctrl, 'messageBodyEmail');
    $m2->setAccessible(true);

    $body = $m1->invoke($ctrl, $fx['baApp'], $wfs, $fx['project'], $fx['ba']);
    $email = $m2->invoke($ctrl, $fx['baApp'], $wfs, $fx['project'], $fx['ba']);

    foreach ([$body, $email] as $output) {
        expect($output)->toContain('Three Million Nine Hundred Thousand Dollars');
        expect($output)->toContain('Nine Hundred Thousand Dollars');
        expect($output)->not->toContain('Rupiah');
        expect($output)->not->toContain('Rp ');
        expect($output)->toContain('$');
    }
});

test('UpdateWfsController approval messages use USD currency and English terbilang for USDIDR', function () {
    $fx = makeUsdDadiFixture();
    $ctrl = new UpdateWfsController();

    $m1 = new ReflectionMethod($ctrl, 'constructApprovalMessage');
    $m1->setAccessible(true);
    $m2 = new ReflectionMethod($ctrl, 'constructApprovalMessageHtml');
    $m2->setAccessible(true);

    $msg = $m1->invoke($ctrl, $fx['wf'], $fx['ba'], $fx['project'], $fx['wf']);
    $email = $m2->invoke($ctrl, $fx['wf'], $fx['ba'], $fx['project'], $fx['wf']);

    foreach ([$msg, $email] as $output) {
        expect($output)->toContain('Three Million Nine Hundred Thousand Dollars');
        expect($output)->toContain('Nine Hundred Thousand Dollars');
        expect($output)->not->toContain('Rupiah');
        expect($output)->not->toContain('Rp ');
        expect($output)->toContain('$');
    }
});

test('NotificationService approval messages use USD currency and English terbilang for USDIDR', function () {
    $fx = makeUsdDadiFixture();
    $svc = app(NotificationService::class);

    $msg = $svc->constructApprovalMessage($fx['wf'], $fx['ba'], $fx['project']);
    $email = $svc->constructApprovalMessageHtml($fx['wf'], $fx['ba'], $fx['project']);

    foreach ([$msg, $email] as $output) {
        expect($output)->toContain('Three Million Nine Hundred Thousand Dollars');
        expect($output)->toContain('Nine Hundred Thousand Dollars');
        expect($output)->not->toContain('Rupiah');
        expect($output)->not->toContain('Rp ');
        expect($output)->toContain('$');
    }
});
