<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambah menu Validasi Procurement ke sidebar (type demo)
     * + hak akses penuh untuk role demo & system-admin.
     * Hanya INSERT — tanpa mengubah/menghapus data existing.
     */
    public function up(): void
    {
        $menuId = DB::table('menus')->where('name', 'procurement.validation')->value('id');

        if (! $menuId) {
            $menuId = DB::table('menus')->insertGetId([
                'name' => 'procurement.validation',
                'title' => 'Validasi Procurement',
                'url' => '/procurement/validation',
                'icon' => 'IconClipboardCheck',
                'parent_id' => null,
                'order' => 3,
                'type' => 'demo',
                'group_label' => 'Demo Group',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleIds = DB::table('roles')
            ->whereIn('slug', ['demo', 'system-admin'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $roleId)
                ->where('menu_id', $menuId)
                ->exists();

            if (! $exists) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'menu_id' => $menuId,
                    'can_view' => true,
                    'can_create' => true,
                    'can_edit' => true,
                    'can_delete' => false,
                    'can_approval' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $menuId = DB::table('menus')->where('name', 'procurement.validation')->value('id');

        if ($menuId) {
            DB::table('role_permissions')->where('menu_id', $menuId)->delete();
            DB::table('menus')->where('id', $menuId)->delete();
        }
    }
};
