<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Private links to a saved CV version, one for each person it's sent to, counting how often each was opened. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_version_id')->constrained()->cascadeOnDelete();
            // The secret part of the address: /cv/{token}.
            $table->string('token', 32)->unique();
            // Who the link is for, such as "Recruiter at Nordwind".
            $table->string('label', 100);
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_links');
    }
};
