<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Codes people redeem for the Lifetime plan or a discount, made in batches, such as one for
 * a deal on a software marketplace. Each code can be used a set number of times, and a
 * batch can expire.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // lifetime, or discount: a percentage off the next payment.
            $table->string('kind', 10);
            $table->unsignedTinyInteger('percent_off')->nullable();
            $table->unsignedInteger('uses_per_code')->default(1);
            $table->timestamp('expires_at')->nullable();
            // The Stripe coupon a discount batch's checkouts use, made on its first checkout.
            $table->string('stripe_coupon')->nullable();
            $table->timestamps();
        });

        Schema::create('codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('code_batch_id')->constrained()->cascadeOnDelete();
            // Upper case, without the dashes it is shown with.
            $table->string('code', 32)->unique();
            $table->unsignedInteger('redemptions')->default(0);
            $table->timestamps();
        });

        Schema::create('code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // For a discount: when the payment it was used for went through.
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->unique(['code_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_redemptions');
        Schema::dropIfExists('codes');
        Schema::dropIfExists('code_batches');
    }
};
