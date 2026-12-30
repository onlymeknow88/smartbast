<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Draft input reviewer manual (DeptHead 2 / DivHead 2) oleh role demo,
 * disimpan sebelum chain di-snapshot. Dipakai juga untuk prefill form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_app_manual_reviewers', function ($table) {
            $table->id();
            $table->unsignedBigInteger('ba_app_id');
            $table->string('level_code', 30);
            $table->string('approver_email', 150);
            $table->string('approver_name', 255)->nullable();
            $table->string('AssignedBy', 45);
            $table->dateTime('AssignedAt')->nullable();
            $table->timestamps();

            $table->foreign('ba_app_id')->references('id')->on('ba_apps')->cascadeOnDelete();
            $table->unique(['ba_app_id', 'level_code'], 'bamr_ba_level_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_app_manual_reviewers');
    }
};
