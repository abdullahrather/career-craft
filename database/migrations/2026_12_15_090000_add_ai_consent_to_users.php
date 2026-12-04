<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The outside AI provider a person has allowed their text to go to, and when. Tied to the
 * provider (and an OpenAI-compatible API's address), so a change of provider asks again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ai_consent_to')->nullable();
            $table->timestamp('ai_consent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['ai_consent_to', 'ai_consent_at']));
    }
};
