<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Header alur approval kustom per dokumen (1 flow : 1 ba_apps).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_app_custom_flows', function ($table) {
            $table->id();
            $table->unsignedBigInteger('ba_app_id');
            $table->unsignedBigInteger('berita_acara_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('flow_id');

            $table->string('status', 20)->default('PendingSetup');
            $table->smallInteger('current_sequence')->default(0);
            $table->smallInteger('total_sequences')->default(0);
            $table->text('rejection_reason')->nullable();

            $table->string('SetupBy', 45)->nullable();
            $table->dateTime('SetupAt')->nullable();
            $table->dateTime('first_notified_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->string('CreatedBy', 45)->default('SYS');
            $table->string('UpdatedBy', 45)->nullable();
            $table->timestamps();

            $table->foreign('ba_app_id')->references('id')->on('ba_apps')->cascadeOnDelete();
            $table->foreign('berita_acara_id')->references('id')->on('berita_acaras')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('flow_id')->references('id')->on('master_approval_flows')->restrictOnDelete();
            $table->unique('ba_app_id', 'bacf_ba_app_id_unique');
            $table->index(['status', 'created_at'], 'bacf_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_app_custom_flows');
    }
};
