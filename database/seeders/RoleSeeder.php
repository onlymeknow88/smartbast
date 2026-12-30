<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('role_user')->truncate();
        DB::table('role_permissions')->truncate();
        Role::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $roles = [
            ['name' => 'System Admin', 'slug' => 'system-admin'],
            ['name' => 'Demo',      'slug' => 'demo'],
            ['name' => 'Vendor',       'slug' => 'vendor'],
        ];

        $auth = 'system';
        foreach ($roles as $role) {
            Role::create([
                'name'      => $role['name'],
                'slug'      => $role['slug'],
                'CreatedBy' => $auth,
            ]);
        }
    }
}
