<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visits to a portfolio page, without cookies: one row per visitor per day, where the
 * visitor is a hash that can't be linked to the same person on another day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            // A hash of the day's random salt, the address and the browser; the salt is thrown away after the day.
            $table->char('visitor', 16);
            // The site the visitor came from on their first view that day, such as linkedin.com.
            $table->string('referrer')->nullable();
            $table->unsignedInteger('views')->default(1);
            $table->timestamps();

            $table->unique(['portfolio_id', 'day', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_visits');
    }
};
