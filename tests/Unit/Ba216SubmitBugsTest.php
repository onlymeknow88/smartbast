<?php

use App\Models\BaApp;
use App\Models\BeritaAcara;
use App\Models\Project;
use App\Models\User;
use App\Services\ApprovalTrackingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\ProjectVendor\Http\Controllers\API\ProjectVendorController;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');

    Schema::dropIfExists('ba_app_wfs');
    Schema::dropIfExists('ba_apps');
    Schema::dropIfExists('berita_acaras');
    Schema::dropIfExists('projects');

    Schema::create('projects', function (Blueprint $table) {
        $table->id();
        $table->string('ProjectName')->nullable();
        $table->string('key_protect')->nullable();
        $table->decimal('ProjectValue', 18, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('berita_acaras', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('project_id');
        $table->string('DocNum')->nullable();
        $table->string('DocStatus')->nullable();
        $table->timestamps();
    });

    Schema::create('ba_apps', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('project_id');
        $table->unsignedBigInteger('berita_acara_id');
        $table->string('DocNum')->nullable();
        $table->string('ApprovalName')->nullable();
        $table->string('ApprovalStatus')->nullable();
        $table->text('Approvers')->nullable();
        $table->timestamp('first_submitted_at')->nullable();
        $table->timestamp('final_approved_at')->nullable();
        $table->integer('total_approval_days')->nullable();
        $table->integer('resubmission_count')->default(0);
        $table->boolean('is_fully_approved')->default(false);
        $table->string('CreatedBy')->nullable();
        $table->timestamps();
    });

    Schema::create('ba_app_wfs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('ba_app_id');
        $table->string('Approver')->nullable();
        $table->string('ApprovalLevel')->nullable();
        $table->string('Action')->nullable();
        $table->timestamp('ActionDate')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
});

test('updateOrCreateBaApp preserves Waiting metadata when submit follows sendFileSubmitMerge', function () {
    $project = Project::create([
        'ProjectName' => 'Jasa Pengadaan Laporan',
        'key_protect' => 'key-123',
        'ProjectValue' => 5510871000,
    ]);
    $ba = BeritaAcara::create([
        'project_id' => $project->id,
        'DocNum' => 'MC/BAPP-1/ETI/JPL/12/26',
        'DocStatus' => 'Submit',
    ]);
    $baApp = BaApp::create([
        'project_id' => $project->id,
        'berita_acara_id' => $ba->id,
        'DocNum' => $ba->DocNum,
        'ApprovalStatus' => 'Waiting',
        'ApprovalName' => 'BAST',
        'Approvers' => 'demo.user18@example.com; demo.user19@example.com',
        'CreatedBy' => 'PT Demo Vendor',
    ]);

    $user = new User(['name' => 'PT Demo Vendor']);
    auth('api')->setUser($user);

    $ctrl = app(ProjectVendorController::class);
    $method = new ReflectionMethod($ctrl, 'updateOrCreateBaApp');
    $method->setAccessible(true);
    $method->invoke($ctrl, $ba, $project, $ba->DocNum, 'Submit');

    $baApp->refresh();
    expect($baApp->ApprovalStatus)->toBe('Waiting');
    expect($baApp->ApprovalName)->toBe('BAST');
    expect($baApp->Approvers)->toBe('demo.user18@example.com; demo.user19@example.com');
});

test('trackSubmission preserves Waiting status while recording first_submitted_at', function () {
    $baApp = BaApp::create([
        'project_id' => 149,
        'berita_acara_id' => 216,
        'DocNum' => 'MC/BAPP-1/ETI/JPL/12/26',
        'ApprovalStatus' => 'Waiting',
        'ApprovalName' => 'BAST',
        'Approvers' => 'demo.user18@example.com',
    ]);

    $tracker = app(ApprovalTrackingService::class);
    $tracker->trackSubmission($baApp);

    $baApp->refresh();
    expect($baApp->first_submitted_at)->not->toBeNull();
    expect($baApp->ApprovalStatus)->toBe('Waiting');
});

test('trackSubmission sets PENDING when ApprovalStatus is not yet Waiting', function () {
    $baApp = BaApp::create([
        'project_id' => 149,
        'berita_acara_id' => 217,
        'DocNum' => 'MC/BAPP-2/ETI/JPL/12/26',
        'ApprovalStatus' => 'OnProgress',
        'ApprovalName' => '-',
        'Approvers' => '-',
    ]);

    $tracker = app(ApprovalTrackingService::class);
    $tracker->trackSubmission($baApp);

    $baApp->refresh();
    expect($baApp->first_submitted_at)->not->toBeNull();
    expect($baApp->ApprovalStatus)->toBe('PENDING');
});

test('ProjectController eager-loads customFlow for main and related project berita acara', function () {
    $source = file_get_contents(app_path('Http/Controllers/API/ProjectController.php'));
    expect(substr_count($source, 'beritaAcaraApp.customFlow'))->toBeGreaterThanOrEqual(2);
});

test('ProjectDetailModal reads PONum fallback and shows Submitted For Approval for PendingSetup custom flow', function () {
    $source = file_get_contents(resource_path('js/Pages/Project/detail/ProjectDetailModal.jsx'));
    expect($source)->toContain('ba.ConcatenatedPONums || ba.PONum');
    expect($source)->toContain("custom_flow?.status === 'PendingSetup'");
    expect($source)->toContain('Submitted For Approval');
    expect($source)->toContain('approver.ApprovalLevel');
});

test('BaApp ensureApproversLoaded populates preview approvers for CUSTOM flow before setup', function () {
    Schema::dropIfExists('ba_app_custom_steps');
    Schema::create('ba_app_custom_steps', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('ba_app_id');
        $table->integer('sequence')->default(1);
    });

    Schema::table('ba_apps', function (Blueprint $table) {
        $table->string('approval_mode')->nullable();
    });
    Schema::table('projects', function (Blueprint $table) {
        $table->json('custom_manual')->nullable();
    });

    $project = Project::create([
        'ProjectName' => 'EPATSC',
        'ProjectValue' => 3900000,
        'custom_manual' => [
            'checker2' => ['name' => 'Febby Irtiprihandiny', 'email' => 'demo.user20@example.com'],
        ],
    ]);
    $baApp = BaApp::create([
        'project_id' => $project->id,
        'berita_acara_id' => 214,
        'DocNum' => 'MC/BAPP-1/DADI/EPATSC/12/26',
        'ApprovalStatus' => 'PENDING',
        'approval_mode' => 'CUSTOM',
    ]);
    $baApp->setRelation('project', $project);
    $baApp->setRelation('baAppWfs', collect());
    $baApp->setRelation('customSteps', collect());

    $mockBuilder = Mockery::mock(\App\Services\CustomApproval\ChainBuilder::class);
    $mockBuilder->shouldReceive('preview')->once()->andReturn([
        [
            'sequence' => 1,
            'level_code' => 'Checker',
            'level_label' => 'Reviewer',
            'approver' => ['email' => 'demo.user21@example.com', 'name' => null],
            'is_skipped' => false,
        ],
        [
            'sequence' => 2,
            'level_code' => 'Depthead2',
            'level_label' => 'Department Head 2',
            'approver' => null,
            'is_skipped' => true,
        ],
        [
            'sequence' => 3,
            'level_code' => 'Checker2',
            'level_label' => 'Reviewer 2',
            'approver' => ['email' => 'demo.user20@example.com', 'name' => 'Febby Irtiprihandiny'],
            'is_skipped' => false,
        ],
    ]);
    $this->app->instance(\App\Services\CustomApproval\ChainBuilder::class, $mockBuilder);

    $baApp->ensureApproversLoaded();

    expect($baApp->baAppWfs)->toHaveCount(2);
    expect($baApp->total_approvers)->toBe(2);
    expect($baApp->baAppWfs[0]['Approver'])->toBe('demo.user21@example.com');
    expect($baApp->baAppWfs[0]['ApprovalLevel'])->toBe('Reviewer');
    expect($baApp->baAppWfs[0]['individual_approver_status'])->toBe('Pending');
    expect($baApp->baAppWfs[1]['ApproverName'])->toBe('Febby Irtiprihandiny');
});

test('ProjectVendorController index loads custom approvers via ensureApproversLoaded', function () {
    $source = file_get_contents(base_path('Modules/ProjectVendor/app/Http/Controllers/API/ProjectVendorController.php'));
    expect(substr_count($source, 'beritaAcaraApp.customSteps'))->toBeGreaterThanOrEqual(2);
    expect(substr_count($source, 'beritaAcaraApp.customFlow'))->toBeGreaterThanOrEqual(2);
    expect(substr_count($source, 'ensureApproversLoaded()'))->toBeGreaterThanOrEqual(2);
});

test('ProjectVendor detail renders Approver email fallback and ApprovalLevel default label', function () {
    $source = file_get_contents(base_path('Modules/ProjectVendor/resources/js/Pages/ProjectVendor/detail/detail.jsx'));
    expect($source)->toContain('item.ApproverName || item.Approver');
    expect($source)->toContain('default:');
    expect($source)->toContain('return item.ApprovalLevel');
});
