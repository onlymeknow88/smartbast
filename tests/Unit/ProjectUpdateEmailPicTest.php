<?php

use App\Models\EInvoice\Vendor;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

uses(TestCase::class, DatabaseTransactions::class);

test('updating project transaction persists EmailPIC on the vendor', function () {
    $user = User::factory()->create([
        'username' => 'testpm_' . uniqid(),
        'DeptId' => 'PM',
    ]);

    $nextVendorId = ((int) Vendor::max('Id')) + 1;
    $vendorNo = (string) (900000 + $nextVendorId);

    $vendor = Vendor::create([
        'Id' => $nextVendorId,
        'VendorNo' => $vendorNo,
        'VendorName' => 'Test Vendor PT',
        'Abbreviation' => 'TVPT',
        'UserName' => 'testvendor_' . $nextVendorId,
        'Password' => Hash::make('demo-password'),
        'Email' => 'vendor@example.com',
        'EmailPIC' => 'old.pic@example.com',
    ]);

    $project = Project::create([
        'PRNum' => 'PR-TEST-' . $nextVendorId,
        'ProjectName' => 'Test Project EmailPIC',
        'VendorId' => $vendorNo,
        'Abbreviation' => 'TVPT',
        'ProjectValue' => 1000000,
        'Company' => 'DEMO',
        'ProjectType' => 'Jasa',
        'DeptId' => 'PM',
        'Currency' => 'IDR',
        'stsDraft' => 0,
        'CreatedBy' => $user->name,
        'UpdatedBy' => $user->name,
    ]);

    $token = JWTAuth::fromUser($user);

    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/demo/transaction/' . $project->id, [
            'PRNum' => $project->PRNum,
            'ProjectName' => $project->ProjectName,
            'VendorId' => $vendorNo,
            'ProjectValue' => 1000000,
            'Company' => 'DEMO',
            'ProjectType' => 'Jasa',
            'DeptId' => 'PM',
            'Currency' => 'IDR',
            'EmailPIC' => 'new.pic@example.com',
            'project_pos' => [
                [
                    'PONum' => 'PO-TEST-001',
                    'TotalValue' => 1000000,
                ],
            ],
        ]);

    $response->assertOk();
    $response->assertJsonPath('meta.code', 200);

    $updatedVendor = Vendor::where('VendorNo', $vendorNo)->first();
    expect($updatedVendor)->not->toBeNull();
    expect($updatedVendor->EmailPIC)->toBe('new.pic@example.com');

    $indexResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/demo/transaction?id=' . $project->id);

    $indexResponse->assertOk();
    expect(data_get($indexResponse->json(), 'result.data.0.EmailPIC')
        ?? data_get($indexResponse->json(), 'result.EmailPIC'))->toBe('new.pic@example.com');
});
