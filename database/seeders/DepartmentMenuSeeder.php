<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class DepartmentMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existing = Menu::where('name', 'demo.department')->first();
        if (!$existing) {
            Menu::create([
                'name' => 'demo.department',
                'title' => 'Department',
                'url' => '/demo/department',
                'icon' => 'IconBuilding',
                'parent_id' => null,
                'order' => 4,
                'type' => 'demo',
                'group_label' => 'Master Data',
                'is_active' => true,
            ]);
        }
    }
}
