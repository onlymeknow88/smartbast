<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('master_approval_flows')
            ->where('flow_code', 'STANDARD_PA')
            ->update(['flow_name' => 'Routing Standar']);

        DB::table('master_approval_flows')
            ->where('flow_code', 'CUSTOM_OTHER')
            ->update(['flow_name' => 'Routing Approval Custom']);
    }

    public function down(): void
    {
        DB::table('master_approval_flows')
            ->where('flow_code', 'STANDARD_PA')
            ->update(['flow_name' => 'Alur Standar (Power Automate)']);

        DB::table('master_approval_flows')
            ->where('flow_code', 'CUSTOM_OTHER')
            ->update(['flow_name' => 'Other - Alur Kustom (Approval Page)']);
    }
};
