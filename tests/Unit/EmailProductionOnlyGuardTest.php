<?php

use App\Services\CustomApproval\Mailer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');

    Schema::dropIfExists('app_settings');
    Schema::create('app_settings', function (Blueprint $table) {
        $table->id();
        $table->string('key')->unique();
        $table->text('value')->nullable();
    });

    DB::table('app_settings')->insert([
        ['key' => 'power_automate_email', 'value' => 'https://example.test/webhook/email'],
        ['key' => 'power_automate_notification_key', 'value' => 'test-key'],
    ]);

    Http::fake();
});

test('Mailer skips outbound HTTP call outside production environment', function () {
    app()->detectEnvironment(fn () => 'local');

    $result = (new Mailer())->send([
        'SendTo' => 'user@example.com',
        'Title' => 'Test Subject',
        'MsgBody' => 'Test Body',
    ], 'unit_test', 1);

    Http::assertNothingSent();
    expect($result['ok'])->toBeTrue();
});

test('Mailer sends outbound HTTP call in production environment', function () {
    app()->detectEnvironment(fn () => 'production');

    $result = (new Mailer())->send([
        'SendTo' => 'user@example.com',
        'Title' => 'Test Subject',
        'MsgBody' => 'Test Body',
    ], 'unit_test', 1);

    Http::assertSentCount(1);
    expect($result['ok'])->toBeTrue();
});
