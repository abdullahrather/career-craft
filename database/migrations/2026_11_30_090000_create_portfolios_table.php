<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A person's public portfolio page, made from their career profile. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // The page's address: /p/{slug}.
            $table->string('slug', 40)->unique();
            $table->boolean('published')->default(false);
            // The sections left off the page.
            $table->json('hidden_sections');
            // The saved CV version visitors can download.
            $table->foreignId('resume_version_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};
