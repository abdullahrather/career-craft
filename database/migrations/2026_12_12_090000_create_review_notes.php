<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A coach's notes on a candidate's CV or cover letter: comments, and suggested wording for
 * one of its texts, which the candidate accepts or rejects. A note on a text remembers where
 * the text lives (the profile's headline, a bullet point, a letter) and how it read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reviewable');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            // comment or suggestion.
            $table->string('kind', 10);
            $table->nullableMorphs('target');
            $table->string('field', 30)->nullable();
            $table->string('label', 300)->nullable();
            $table->text('original')->nullable();
            $table->text('body');
            // open, accepted, rejected or done.
            $table->string('status', 10);
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_notes');
    }
};
