<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The company brief the AI wrote from an application's job post, to read before an interview. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table): void {
            // writing, ready or failed; empty until a brief is first asked for.
            $table->string('brief_status', 10)->nullable();
            // What the company does, the role, what they look for and questions to ask them.
            $table->json('brief')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn(['brief_status', 'brief']));
    }
};
