<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backend procurement sendiri dengan role khusus:
     * - role `procurement`
     * - menu procurement.validation bertipe `procurement`
     * - hak akses untuk role procurement (view + approval, tanpa delete)
     *   plus system-admin (penuh kecuali delete).
     */
    public function up(): void
    {
        $now = now();

        $roleId = DB::table('roles')->where('slug', 'procurement')->value('id');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'Procurement',
                'slug' => 'procurement',
                'CreatedBy' => 'system',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $menuId = DB::table('menus')->where('name', 'procurement.validation')->value('id');
        if ($menuId) {
            DB::table('menus')->where('id', $menuId)->update([
                'title' => 'Monitoring Procurement',
                'type' => 'procurement',
                'group_label' => 'Procurement Group',
                'updated_at' => $now,
            ]);
        }

        if ($menuId) {
            $grants = [
                $roleId => [
                    'can_view' => true, 'can_create' => false, 'can_edit' => false,
                    'can_delete' => false, 'can_approval' => true,
                ],
            ];

            $adminId = DB::table('roles')->where('slug', 'system-admin')->value('id');
            if ($adminId) {
                $grants[$adminId] = [
                    'can_view' => true, 'can_create' => true, 'can_edit' => true,
                    'can_delete' => false, 'can_approval' => true,
                ];
            }

            foreach ($grants as $rId => $perms) {
                $exists = DB::table('role_permissions')
                    ->where('role_id', $rId)
                    ->where('menu_id', $menuId)
                    ->exists();
                if (! $exists) {
                    DB::table('role_permissions')->insert(array_merge([
                        'role_id' => $rId,
                        'menu_id' => $menuId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $perms));
                }
            }
        }
    }

    public function down(): void
    {
        $menuId = DB::table('menus')->where('name', 'procurement.validation')->value('id');
        if ($menuId) {
            $roleId = DB::table('roles')->where('slug', 'procurement')->value('id');
            if ($roleId) {
                DB::table('role_permissions')
                    ->where('menu_id', $menuId)
                    ->where('role_id', $roleId)
                    ->delete();
            }
            DB::table('menus')->where('id', $menuId)->update([
                'title' => 'Validasi Procurement',
                'type' => 'demo',
                'group_label' => 'Demo Group',
            ]);
        }
        DB::table('roles')->where('slug', 'procurement')->delete();
    }
};
