<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Menu::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // ── Demo menus ──────────────────────────────────────────────
        $dashboardDemo = Menu::create([
            'name'        => 'demo.dashboard',
            'title'       => 'Dashboard',
            'url'         => '/demo/dashboard',
            'icon'        => 'IconDashboard',
            'parent_id'   => null,
            'order'       => 1,
            'type'        => 'demo',
            'group_label' => 'Dashboard',
            'is_active'   => true,
        ]);

        $transactionDemo = Menu::create([
            'name'        => 'demo.transaction',
            'title'       => 'Transaction',
            'url'         => '/demo/transaction',
            'icon'        => 'IconBook2',
            'parent_id'   => null,
            'order'       => 2,
            'type'        => 'demo',
            'group_label' => 'Demo Group',
            'is_active'   => true,
        ]);

        $currency = Menu::create([
            'name'        => 'demo.currency',
            'title'       => 'Currency',
            'url'         => '/demo/currency',
            'icon'        => 'IconCurrency',
            'parent_id'   => null,
            'order'       => 3,
            'type'        => 'demo',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $vendorAccount = Menu::create([
            'name'        => 'demo.einvoice',
            'title'       => 'Vendor Account',
            'url'         => '/demo/einvoice',
            'icon'        => 'User',
            'parent_id'   => null,
            'order'       => 4,
            'type'        => 'demo',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $orchartApproval = Menu::create([
            'name'        => 'demo.orchart-approval',
            'title'       => 'Orchart Approval',
            'url'         => '/admin/orchart-approval',
            'icon'        => 'IconUsersGroup',
            'parent_id'   => null,
            'order'       => 5,
            'type'        => 'demo',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $userManagement = Menu::create([
            'name'        => 'demo.user-management',
            'title'       => 'User Management',
            'url'         => '/demo/user-management',
            'icon'        => 'User',
            'parent_id'   => null,
            'order'       => 6,
            'type'        => 'demo',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $loginLogs = Menu::create([
            'name'        => 'demo.login-logs',
            'title'       => 'Login Logs',
            'url'         => '/demo/login-logs',
            'icon'        => 'IconBook2',
            'parent_id'   => null,
            'order'       => 6,
            'type'        => 'system-admin',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $roles = Menu::create([
            'name'        => 'demo.roles',
            'title'       => 'Roles',
            'url'         => '/demo/roles',
            'icon'        => 'IconShield',
            'parent_id'   => null,
            'order'       => 7,
            'type'        => 'system-admin',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $menus = Menu::create([
            'name'        => 'demo.menus',
            'title'       => 'Menus',
            'url'         => '/demo/menus',
            'icon'        => 'IconMenu2',
            'parent_id'   => null,
            'order'       => 8,
            'type'        => 'system-admin',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        $rolePermissions = Menu::create([
            'name'        => 'demo.role-permissions',
            'title'       => 'Role Permissions',
            'url'         => '/demo/role-permissions',
            'icon'        => 'IconKey',
            'parent_id'   => null,
            'order'       => 9,
            'type'        => 'system-admin',
            'group_label' => 'Master Data',
            'is_active'   => true,
        ]);

        // ── Vendor menus ───────────────────────────────────────────────
        Menu::create([
            'name'        => 'vendor.dashboard',
            'title'       => 'Dashboard',
            'url'         => '/vendor/dashboard',
            'icon'        => 'IconDashboard',
            'parent_id'   => null,
            'order'       => 1,
            'type'        => 'vendor',
            'group_label' => 'Dashboard',
            'is_active'   => true,
        ]);

        Menu::create([
            'name'        => 'vendor.transaction',
            'title'       => 'Transaction',
            'url'         => '/vendor/transaction-vendor',
            'icon'        => 'IconBook2',
            'parent_id'   => null,
            'order'       => 2,
            'type'        => 'vendor',
            'group_label' => 'Demo Group',
            'is_active'   => true,
        ]);
    }
}
