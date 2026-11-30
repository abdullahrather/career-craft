<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What admins did, such as signing in as someone to help them or changing a plan: who,
 * what, to whom, and from where. Entries are only ever added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Kept when the admin is deleted, so the log stays complete.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            // Such as "impersonation.started" or "user.plan_changed".
            $table->string('action', 50);
            $table->nullableMorphs('subject');
            $table->json('details');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at');

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
