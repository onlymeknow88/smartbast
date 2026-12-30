<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot chain approval kustom: 1 row per slot.
 *
 * Token hanya di-issue ke step yang SEDANG AKTIF (current_sequence), sehingga
 * permukaan serangan link publik diminimalkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_app_custom_steps', function ($table) {
            $table->id();
            $table->unsignedBigInteger('custom_flow_id');
            $table->unsignedBigInteger('ba_app_id');

            $table->smallInteger('sequence');
            $table->string('level_code', 30);
            $table->string('level_label', 60);
            $table->string('approver_source', 20);
            $table->string('orchart_role', 30)->nullable();

            $table->string('approver_email', 150);
            $table->string('approver_name', 255)->nullable();

            $table->boolean('is_final')->default(false);
            $table->boolean('is_skipped')->default(false);

            $table->string('action', 10)->nullable();
            $table->dateTime('action_at')->nullable();
            $table->string('action_by', 150)->nullable();
            $table->text('comment')->nullable();

            $table->string('token', 64)->nullable()->unique('bacs_token_unique');
            $table->dateTime('token_expires_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->smallInteger('reminder_count')->default(0);
            $table->dateTime('responded_at')->nullable();

            $table->string('CreatedBy', 45)->default('SYS');
            $table->string('UpdatedBy', 45)->nullable();
            $table->timestamps();

            $table->foreign('custom_flow_id')->references('id')->on('ba_app_custom_flows')->cascadeOnDelete();
            $table->unique(['custom_flow_id', 'sequence'], 'bacs_flow_sequence_unique');
            $table->index(['custom_flow_id', 'action'], 'bacs_flow_action_idx');
            $table->index('ba_app_id', 'bacs_ba_app_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_app_custom_steps');
    }
};
