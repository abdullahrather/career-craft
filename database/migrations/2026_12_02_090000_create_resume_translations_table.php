<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Translations of a CV's content into its language, suggested by the AI and accepted or
 * rejected one by one. They belong to the CV: the profile keeps its own wording.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resume_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            // The language translated into: a translation only shows while the CV is in it.
            $table->string('language', 2);
            // Where the text is on the CV, such as "Work experience · Backend developer", for the review.
            $table->string('label', 300);
            $table->unsignedSmallInteger('position');
            // The text as the CV showed it, matched exactly; a changed profile text needs translating again.
            $table->text('original');
            $table->text('suggestion')->nullable();
            // What the fact guard found, whether it could run, and whether the candidate confirmed it.
            $table->json('flags');
            $table->boolean('checked')->default(false);
            $table->boolean('confirmed')->default(false);
            // waiting, ready, unchanged, failed, accepted or rejected.
            $table->string('status', 10);
            $table->string('error', 10)->nullable();
            $table->timestamps();

            $table->index(['resume_id', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_translations');
    }
};
