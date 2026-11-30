<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Support tickets: a question from someone, the messages back and forth, who on the team
 * has it and whether it waits for the team, for the person, or is closed. The permission
 * to handle them comes too, and Support has it from the start.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 150);
            // open (waits for the team), answered (waits for the person) or closed.
            $table->string('status', 10)->index();
            $table->timestamp('last_message_at');
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('from_team');
            $table->text('body');
            $table->timestamp('created_at');
        });

        $now = now();
        $permission = DB::table('permissions')->insertGetId(['name' => 'tickets.manage', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        $support = DB::table('roles')->where('name', 'support')->value('id');
        if ($support !== null) {
            DB::table('role_has_permissions')->insert(['permission_id' => $permission, 'role_id' => $support]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'tickets.manage')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
