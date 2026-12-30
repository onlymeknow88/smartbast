<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateCollationsForOrchartApprovalsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orchart_approvals', function (Blueprint $table) {
            $table->string('CompanyId', 3)->collation('utf8mb4_unicode_ci')->nullable()->change();
            $table->string('DeptId', 3)->collation('utf8mb4_unicode_ci')->nullable()->change();
            $table->string('Name', 100)->collation('utf8mb4_unicode_ci')->change();
            $table->string('Email', 100)->collation('utf8mb4_unicode_ci')->change();
            $table->string('Position', 150)->collation('utf8mb4_unicode_ci')->change();
            $table->string('Checker', 200)->collation('utf8mb4_unicode_ci')->nullable()->change();
            $table->integer('ReportTo')->nullable()->change();
            $table->string('CreatedBy', 45)->collation('utf8mb4_unicode_ci')->change();
            $table->string('UpdatedBy', 45)->collation('utf8mb4_unicode_ci')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orchart_approvals', function (Blueprint $table) {
            // Revert the collations to the previous ones if needed
            $table->string('CompanyId', 3)->collation('utf8mb4_0900_ai_ci')->nullable()->change();
            $table->string('DeptId', 3)->collation('utf8mb4_0900_ai_ci')->nullable()->change();
            $table->string('Name', 100)->collation('utf8mb4_0900_ai_ci')->change();
            $table->string('Email', 100)->collation('utf8mb4_0900_ai_ci')->change();
            $table->string('Position', 150)->collation('utf8mb4_0900_ai_ci')->change();
            $table->string('Checker', 200)->collation('utf8mb4_0900_ai_ci')->nullable()->change();
            $table->integer('ReportTo')->nullable()->change();
            $table->string('CreatedBy', 45)->collation('utf8mb4_0900_ai_ci')->change();
            $table->string('UpdatedBy', 45)->collation('utf8mb4_0900_ai_ci')->nullable()->change();
        });
    }
}
