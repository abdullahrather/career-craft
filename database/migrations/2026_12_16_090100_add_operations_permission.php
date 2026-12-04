<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/** The permission to open Pulse, which shows how the app is running. */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insert(['name' => 'operations.view', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'operations.view')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
