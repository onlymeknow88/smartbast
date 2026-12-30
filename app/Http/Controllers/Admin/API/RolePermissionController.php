<?php

namespace App\Http\Controllers\Admin\API;

use App\Models\Menu;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;

class RolePermissionController extends Controller
{
    /**
     * Get all permissions for a given role, keyed by menu_id.
     */
    public function index($roleId)
    {
        $role = Role::findOrFail($roleId);

        $permissions = RolePermission::where('role_id', $roleId)
            ->with('menu')
            ->get()
            ->keyBy('menu_id');

        $menus = Menu::orderBy('order')->get();

        return ResponseFormatter::success([
            'role'        => $role,
            'menus'       => $menus,
            'permissions' => $permissions,
        ], 'Permissions retrieved successfully');
    }

    /**
     * Get all roles and menus (for the matrix page).
     */
    public function matrix()
    {
        $roles = Role::orderBy('name')->get();
        $menus = Menu::orderBy('type')->orderBy('order')->get();

        // All permissions indexed as role_id:menu_id
        $permissions = RolePermission::all()->keyBy(function ($p) {
            return "{$p->role_id}:{$p->menu_id}";
        });

        return ResponseFormatter::success([
            'roles'       => $roles,
            'menus'       => $menus,
            'permissions' => $permissions,
        ], 'Matrix retrieved successfully');
    }

    /**
     * Bulk-update permissions for a role.
     * Expects: { permissions: [ { menu_id, can_view, can_create, can_edit, can_delete, can_approval } ] }
     */
    public function bulkUpdate(Request $request, $roleId)
    {
        $role = Role::findOrFail($roleId);

        $request->validate([
            'permissions'              => 'required|array',
            'permissions.*.menu_id'    => 'required|exists:menus,id',
            'permissions.*.can_view'   => 'boolean',
            'permissions.*.can_create' => 'boolean',
            'permissions.*.can_edit'   => 'boolean',
            'permissions.*.can_delete' => 'boolean',
            'permissions.*.can_approval' => 'boolean',
        ]);

        foreach ($request->permissions as $perm) {
            RolePermission::updateOrCreate(
                ['role_id' => $roleId, 'menu_id' => $perm['menu_id']],
                [
                    'can_view'     => $perm['can_view']     ?? false,
                    'can_create'   => $perm['can_create']   ?? false,
                    'can_edit'     => $perm['can_edit']     ?? false,
                    'can_delete'   => $perm['can_delete']   ?? false,
                    'can_approval' => $perm['can_approval'] ?? false,
                ]
            );
        }

        return ResponseFormatter::success(null, 'Permissions updated successfully');
    }

    /**
     * Toggle a single permission cell.
     */
    public function toggle(Request $request, $roleId)
    {
        $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'field'   => 'required|in:can_view,can_create,can_edit,can_delete,can_approval',
        ]);

        $perm = RolePermission::firstOrCreate(
            ['role_id' => $roleId, 'menu_id' => $request->menu_id],
            [
                'can_view'     => false,
                'can_create'   => false,
                'can_edit'     => false,
                'can_delete'   => false,
                'can_approval' => false,
            ]
        );

        $field = $request->field;
        $perm->update([$field => !$perm->$field]);

        return ResponseFormatter::success($perm, 'Permission toggled successfully');
    }
}
