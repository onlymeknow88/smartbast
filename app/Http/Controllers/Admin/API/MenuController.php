<?php

namespace App\Http\Controllers\Admin\API;

use App\Models\Menu;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $query = Menu::query();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('name', 'like', "%{$request->search}%");
            });
        }

        $menus = $query->orderBy('type')->orderBy('order')->get();

        return ResponseFormatter::success($menus, 'Menus retrieved successfully');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|unique:menus,name',
            'title'       => 'required|string',
            'url'         => 'nullable|string',
            'icon'        => 'nullable|string',
            'parent_id'   => 'nullable|exists:menus,id',
            'order'       => 'nullable|integer',
            'type'        => 'required|in:demo,vendor,system-admin',
            'group_label' => 'nullable|string',
            'is_active'   => 'nullable|boolean',
        ]);

        $auth = auth('api')->user();

        $menu = Menu::create([
            'name'        => $request->name,
            'title'       => $request->title,
            'url'         => $request->url,
            'icon'        => $request->icon,
            'parent_id'   => $request->parent_id,
            'order'       => $request->order ?? 0,
            'type'        => $request->type,
            'group_label' => $request->group_label,
            'is_active'   => $request->is_active ?? true,
        ]);

        return ResponseFormatter::success($menu, 'Menu created successfully');
    }

    public function update(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $request->validate([
            'name'        => 'sometimes|string|unique:menus,name,' . $id,
            'title'       => 'sometimes|string',
            'url'         => 'nullable|string',
            'icon'        => 'nullable|string',
            'parent_id'   => 'nullable|exists:menus,id',
            'order'       => 'nullable|integer',
            'type'        => 'sometimes|in:demo,vendor,system-admin',
            'group_label' => 'nullable|string',
            'is_active'   => 'nullable|boolean',
        ]);

        $menu->update($request->only([
            'name', 'title', 'url', 'icon', 'parent_id',
            'order', 'type', 'group_label', 'is_active',
        ]));

        return ResponseFormatter::success($menu, 'Menu updated successfully');
    }

    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->delete();

        return ResponseFormatter::success(null, 'Menu deleted successfully');
    }
}
