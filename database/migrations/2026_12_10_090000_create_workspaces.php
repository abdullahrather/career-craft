<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Workspaces for career coaches, agencies and career services: who runs each one, and the
 * candidates it looks after. A person runs at most one workspace and is a candidate in at
 * most one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('workspace_members', function (Blueprint $table) {
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // owner for now; coaches with seats come next.
            $table->string('role', 10);
            $table->timestamp('created_at');

            $table->primary(['workspace_id', 'user_id']);
        });

        Schema::create('workspace_candidates', function (Blueprint $table) {
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('created_at');

            $table->primary(['workspace_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_candidates');
        Schema::dropIfExists('workspace_members');
        Schema::dropIfExists('workspaces');
    }
};
