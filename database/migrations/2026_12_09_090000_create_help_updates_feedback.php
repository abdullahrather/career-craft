<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * The help center's articles and the updates page, each written in one language, and the
 * feedback people send from the app. The permission to write articles and updates comes too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5);
            $table->string('title', 150);
            $table->string('slug', 160);
            $table->text('body');
            $table->boolean('published')->default(false);
            $table->timestamps();

            $table->unique(['locale', 'slug']);
        });

        Schema::create('product_updates', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5);
            $table->string('title', 150);
            $table->text('body');
            // Shown from this day on; none keeps it a draft.
            $table->date('published_on')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // idea, problem or praise.
            $table->string('kind', 10);
            $table->text('message');
            $table->timestamp('created_at');
        });

        $now = now();
        DB::table('permissions')->insert(['name' => 'content.manage', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'content.manage')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('product_updates');
        Schema::dropIfExists('help_articles');
    }
};
