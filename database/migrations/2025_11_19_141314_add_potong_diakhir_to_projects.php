<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('WithPotongDiakhir')->default(false)->after('ContractName');
            $table->string('PotongDiakhir')->nullable()->after('WithPotongDiakhir');
            $table->boolean('WithPotongProposional')->default(false)->after('PotongDiakhir');
            $table->string('PotongProposional')->nullable()->after('WithPotongProposional');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('WithPotongDiakhir');
            $table->dropColumn('PotongDiakhir');
            $table->dropColumn('WithPotongProposional');
            $table->dropColumn('PotongProposional');
        });
    }
};
