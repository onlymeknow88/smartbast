<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Add slug column (nullable first so existing rows don't fail)
        Schema::table('roles', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
        });

        // Step 2: Populate slug from name for existing rows
        DB::table('roles')->get()->each(function ($role) {
            $slug = \Illuminate\Support\Str::slug($role->name ?? 'role-' . $role->id);
            // Ensure unique slug
            $base = $slug;
            $i = 1;
            while (DB::table('roles')->where('slug', $slug)->where('id', '!=', $role->id)->exists()) {
                $slug = $base . '-' . $i++;
            }
            DB::table('roles')->where('id', $role->id)->update(['slug' => $slug]);
        });

        // Step 3: Make slug not nullable and unique, drop user column
        Schema::table('roles', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->unique()->change();
            $table->string('name')->nullable(false)->change();
            $table->dropColumn('user');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('user')->nullable();
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
            $table->string('name')->nullable()->change();
        });
    }
};
