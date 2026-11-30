<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * What the platform's figures need: the industry a person works in or wants to, the days
 * each person used the app (one row a day, nothing about what they did), and the
 * permission to see the figures.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('industry', 30)->nullable()->after('headline');
        });

        Schema::create('activity_days', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');

            $table->primary(['user_id', 'day']);
            $table->index('day');
        });

        $now = now();
        DB::table('permissions')->insert(['name' => 'metrics.view', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'metrics.view')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('activity_days');
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn('industry'));
    }
};
