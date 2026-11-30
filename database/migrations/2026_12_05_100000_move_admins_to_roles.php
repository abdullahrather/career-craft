<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles take the place of the admin switch: the permissions, an admin role (which has all
 * of them through Gate::before) and a support role, and every admin so far becomes Admin.
 */
return new class extends Migration
{
    private const array PERMISSIONS = ['users.view', 'users.manage', 'users.impersonate', 'ai.usage', 'settings.manage', 'audit.view', 'roles.manage'];

    private const array SUPPORT = ['users.view', 'users.impersonate', 'audit.view'];

    public function up(): void
    {
        $now = now();
        foreach (self::PERMISSIONS as $name) {
            DB::table('permissions')->insert(['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        }
        $admin = DB::table('roles')->insertGetId(['name' => 'admin', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        $support = DB::table('roles')->insertGetId(['name' => 'support', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        foreach (DB::table('permissions')->whereIn('name', self::SUPPORT)->pluck('id') as $permission) {
            DB::table('role_has_permissions')->insert(['permission_id' => $permission, 'role_id' => $support]);
        }
        foreach (DB::table('users')->where('is_admin', true)->pluck('id') as $user) {
            DB::table('model_has_roles')->insert(['role_id' => $admin, 'model_type' => 'App\Models\User', 'model_id' => $user]);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false));
        $admin = DB::table('roles')->where('name', 'admin')->value('id');
        DB::table('users')->whereIn('id', DB::table('model_has_roles')->where('role_id', $admin)->where('model_type', 'App\Models\User')->select('model_id'))->update(['is_admin' => true]);
        DB::table('model_has_roles')->delete();
        DB::table('role_has_permissions')->delete();
        DB::table('roles')->delete();
        DB::table('permissions')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
