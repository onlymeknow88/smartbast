<?php

namespace App\Http\Controllers\Admin\API;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $query = Role::withCount('users');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('slug', 'like', "%{$request->search}%");
            });
        }

        $perPage = $request->input('load', 10);
        $roles = $query->orderBy('name')->paginate($perPage);

        return ResponseFormatter::success($roles, 'Roles retrieved successfully');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name',
        ]);

        $auth = auth('api')->user();
        $slug = Str::slug($request->name);

        // Ensure unique slug
        $base = $slug;
        $i = 1;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $role = Role::create([
            'name'      => $request->name,
            'slug'      => $slug,
            'CreatedBy' => $auth->username ?? $auth->name,
        ]);

        return ResponseFormatter::success($role, 'Role created successfully');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'required|string|unique:roles,name,' . $id,
        ]);

        $auth = auth('api')->user();
        $slug = Str::slug($request->name);

        // Ensure unique slug
        $base = $slug;
        $i = 1;
        while (Role::where('slug', $slug)->where('id', '!=', $id)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $role->update([
            'name'      => $request->name,
            'slug'      => $slug,
            'UpdatedBy' => $auth->username ?? $auth->name,
        ]);

        return ResponseFormatter::success($role, 'Role updated successfully');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $role->delete();

        return ResponseFormatter::success(null, 'Role deleted successfully');
    }

    /**
     * Assign / sync roles to a user
     */
    public function assignUser(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'user_ids'   => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $role->users()->sync($request->user_ids);

        return ResponseFormatter::success(null, 'Users assigned to role successfully');
    }
}
