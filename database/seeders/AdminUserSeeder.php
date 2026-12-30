<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Update or create admin user
        $user = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'       => 'System Admin',
                'email'      => 'admin@example.com',
                'password'   => Hash::make(env('DEMO_ADMIN_PASSWORD', 'demo-password-change-me')),
                'is_active'  => 1,
                'DeptId'     => 'ADMIN',
            ]
        );

        // Assign System Admin role
        $role = Role::where('slug', 'system-admin')->firstOrFail();
        $user->roles()->sync([$role->id]);

        // Grant all permissions on all menus for System Admin role
        $menus = Menu::all();
        foreach ($menus as $menu) {
            RolePermission::updateOrCreate(
                ['role_id' => $role->id, 'menu_id' => $menu->id],
                [
                    'can_view'     => true,
                    'can_create'   => true,
                    'can_edit'     => true,
                    'can_delete'   => true,
                    'can_approval' => true,
                ]
            );
        }

        $this->command->info("Demo admin seeded - username: admin (password from DEMO_ADMIN_PASSWORD, default: demo-password-change-me)");
        $this->command->info("System Admin role assigned with full permissions on {$menus->count()} menus.");
    }
}
