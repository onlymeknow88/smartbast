<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Role + menu khusus procurement (req 4).
 *
 * Konteks: tabel roles/menus pernah di-truncate di tengah jalan, sehingga
 * row dari migration lama (2026_10_02_000002) hilang walau migration tercatat
 * sudah jalan. Migration ini idempoten: aman dijalankan kapan pun.
 *
 * - role `procurement`
 * - menu `procurement.projects` bertipe `procurement` (hanya tampil di
 *   sidebar user bertipe procurement)
 * - hak: view + approval, tanpa create/edit/delete
 */
return new class extends Migration
{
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

        $menuId = DB::table('menus')->where('name', 'procurement.projects')->value('id');
        if (! $menuId) {
            $menuId = DB::table('menus')->insertGetId([
                'name' => 'procurement.projects',
                'title' => 'Validasi Project',
                'url' => '/demo/procurement/project-monitoring',
                'icon' => 'IconClipboardCheck',
                'parent_id' => null,
                'order' => 1,
                'type' => 'procurement',
                'group_label' => 'Procurement',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([$roleId => ['can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_approval' => true]] as $rId => $perms) {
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

        // System-admin ikut bisa melihat (read-only monitoring).
        $adminId = DB::table('roles')->where('slug', 'system-admin')->value('id');
        if ($adminId) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $adminId)
                ->where('menu_id', $menuId)
                ->exists();

            if (! $exists) {
                DB::table('role_permissions')->insert([
                    'role_id' => $adminId,
                    'menu_id' => $menuId,
                    'can_view' => true,
                    'can_create' => false,
                    'can_edit' => false,
                    'can_delete' => false,
                    'can_approval' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $menuId = DB::table('menus')->where('name', 'procurement.projects')->value('id');
        if ($menuId) {
            DB::table('role_permissions')->where('menu_id', $menuId)->delete();
            DB::table('menus')->where('id', $menuId)->delete();
        }

        $roleId = DB::table('roles')->where('slug', 'procurement')->value('id');
        if ($roleId) {
            DB::table('role_permissions')->where('role_id', $roleId)->delete();
            DB::table('role_user')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
