<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Who gets each part of the app that can be switched off: everyone, only the team, or
 * nobody. A part with no row is on for everyone. The permission to switch them comes too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->string('name', 40)->primary();
            // everyone, team or nobody.
            $table->string('state', 10);
            $table->timestamps();
        });

        $now = now();
        DB::table('permissions')->insert(['name' => 'flags.manage', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'flags.manage')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('feature_flags');
    }
};
