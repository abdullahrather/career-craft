<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A scanned or photographed CV, kept (encrypted) only until the AI has read it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_imports', function (Blueprint $table) {
            $table->longText('file')->nullable()->after('text');
            $table->string('file_type', 100)->nullable()->after('file');
        });
    }

    public function down(): void
    {
        Schema::table('profile_imports', fn (Blueprint $table) => $table->dropColumn(['file', 'file_type']));
    }
};
