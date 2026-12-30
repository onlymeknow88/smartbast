<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Menu::updateOrCreate(
            ['name' => 'demo.office365'],
            [
                'title'       => 'Office 365 Setting',
                'url'         => '/demo/office365',
                'icon'        => 'IconSettings',
                'parent_id'   => null,
                'order'       => 15,
                'type'        => 'system-admin',
                'group_label' => 'Settings',
                'is_active'   => 1,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Menu::where('name', 'demo.office365')->delete();
    }
};
