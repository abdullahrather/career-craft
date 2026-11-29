<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each person's plan, and a record of every CV tailored to a job, so a month's count
 * stays right when a tailored CV is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('plan', 20)->default('free');
        });

        Schema::create('tailored_cvs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tailored_cvs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('plan'));
    }
};
