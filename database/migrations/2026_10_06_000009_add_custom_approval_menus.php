<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu untuk Setup + Monitoring alur approval kustom.
 *
 * Insert-only & idempotent. Tidak menghapus row menu yang sudah ada.
 */
return new class extends Migration
{
    private array $menus = [
        [
            'name' => 'demo.custom-approval-setup',
            'title' => 'Setup Approval Custom',
            'url' => '/custom-approval/setup',
            'icon' => 'IconClipboardList',
            'order' => 6,
            'group_label' => 'Demo Group',
        ],
        [
            'name' => 'demo.custom-approval-monitoring',
            'title' => 'Monitoring Approval Custom',
            'url' => '/custom-approval/monitoring',
            'icon' => 'IconListCheck',
            'order' => 7,
            'group_label' => 'Demo Group',
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->menus as $menu) {
            $menuId = DB::table('menus')->where('name', $menu['name'])->value('id');

            if (! $menuId) {
                $menuId = DB::table('menus')->insertGetId([
                    'name' => $menu['name'],
                    'title' => $menu['title'],
                    'url' => $menu['url'],
                    'icon' => $menu['icon'],
                    'parent_id' => null,
                    'order' => $menu['order'],
                    'type' => 'demo',
                    'group_label' => $menu['group_label'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (['demo', 'system-admin'] as $slug) {
                $roleId = DB::table('roles')->where('slug', $slug)->value('id');
                if (! $roleId) {
                    continue;
                }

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
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->menus as $menu) {
            $menuId = DB::table('menus')->where('name', $menu['name'])->value('id');
            if (! $menuId) {
                continue;
            }
            DB::table('role_permissions')->where('menu_id', $menuId)->delete();
            DB::table('menus')->where('id', $menuId)->delete();
        }
    }
};
