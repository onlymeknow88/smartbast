<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\EInvoice\Vendor;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');

    app()->detectEnvironment(fn () => 'local');

    Schema::dropIfExists('login_logs');
    Schema::dropIfExists('role_user');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('vendors');

    Schema::create('vendors', function (Blueprint $table) {
        $table->integer('Id')->primary();
        $table->string('VendorNo')->nullable();
        $table->string('VendorName')->nullable();
        $table->string('UserName')->unique();
        $table->string('Password')->nullable();
        $table->string('Email')->nullable();
        $table->string('EmailPIC')->nullable();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('username')->nullable();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->boolean('is_active')->default(false);
        $table->boolean('is_login')->default(false);
        $table->boolean('mfa_enabled')->default(false);
        $table->integer('failed_login_count')->default(0);
        $table->timestamp('last_login_at')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('slug')->unique();
        $table->timestamps();
    });

    Schema::create('role_user', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('user_id');
    });

    Schema::create('login_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('username')->nullable();
        $table->string('user_type')->nullable();
        $table->string('login_method')->nullable();
        $table->string('status')->nullable();
        $table->string('ip_address')->nullable();
        $table->text('user_agent')->nullable();
        $table->text('failure_reason')->nullable();
        $table->timestamp('otp_requested_at')->nullable();
        $table->timestamp('otp_verified_at')->nullable();
        $table->timestamp('logged_in_at')->nullable();
        $table->timestamps();
    });

    \DB::table('roles')->insert(['name' => 'Vendor', 'slug' => 'vendor']);
});

test('vendor login accepts bcrypt hashed password and syncs user without double hashing', function () {
    Vendor::create([
        'Id' => 1,
        'VendorNo' => '3100007548',
        'VendorName' => 'Test Vendor',
        'UserName' => '3100007548',
        'Password' => Hash::make('demo-password'),
        'Email' => 'vendor@example.test',
        'EmailPIC' => 'vendor@example.test',
    ]);

    $response = (new AuthenticatedSessionController())->store(Request::create('/api/login', 'POST', [
        'username' => '3100007548',
        'password' => '3100007548',
    ]));

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true)['result']['type'])->toBe('vendor');

    $user = User::where('username', '3100007548')->first();
    expect($user)->not->toBeNull();
    expect(Hash::check('3100007548', $user->password))->toBeTrue();
});

test('vendor login still accepts legacy plain text password', function () {
    Vendor::create([
        'Id' => 2,
        'VendorNo' => '3100000001',
        'VendorName' => 'Legacy Vendor',
        'UserName' => '3100000001',
        'Password' => 'plain-secret',
        'Email' => 'legacy@example.test',
        'EmailPIC' => 'legacy@example.test',
    ]);

    $response = (new AuthenticatedSessionController())->store(Request::create('/api/login', 'POST', [
        'username' => '3100000001',
        'password' => 'plain-secret',
    ]));

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true)['result']['type'])->toBe('vendor');
});

test('vendor login rejects wrong password for hashed, plain text, and null passwords', function (?string $storedPassword, bool $hashIt, string $attempt) {
    Vendor::create([
        'Id' => 3,
        'VendorNo' => '3100000002',
        'VendorName' => 'Reject Vendor',
        'UserName' => '3100000002',
        'Password' => $hashIt ? Hash::make((string) $storedPassword) : $storedPassword,
        'Email' => 'reject@example.test',
        'EmailPIC' => 'reject@example.test',
    ]);

    $response = (new AuthenticatedSessionController())->store(Request::create('/api/login', 'POST', [
        'username' => '3100000002',
        'password' => $attempt,
    ]));

    expect($response->getStatusCode())->toBe(401);
})->with([
    'wrong hashed' => ['correct-pw', true, 'wrong-pw'],
    'wrong plain text' => ['correct-pw', false, 'wrong-pw'],
    'null stored' => [null, false, 'anything'],
]);
