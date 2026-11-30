<?php

declare(strict_types=1);

namespace App\Billing;

use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\CodeRedemption;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Cashier;
use Stripe\Exception\ApiErrorException;

/**
 * Redeemable codes: a batch of them grants the Lifetime plan, or a percentage off the next
 * payment through Stripe. Each code can be used a set number of times, once per person,
 * until its batch expires.
 */
final class Codes
{
    /** Letters and digits that can't be mistaken for one another: no 0, O, 1, I or L. */
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** 12 characters from 31: about 59 bits, far beyond guessing within the redeem limit. */
    private const int LENGTH = 12;

    public static function makeBatch(string $name, string $kind, int $count, ?int $percentOff = null, int $usesPerCode = 1, ?Carbon $expiresAt = null): CodeBatch
    {
        return DB::transaction(function () use ($name, $kind, $count, $percentOff, $usesPerCode, $expiresAt): CodeBatch {
            $batch = CodeBatch::query()->create([
                'name' => $name,
                'kind' => $kind,
                'percent_off' => $kind === CodeBatch::DISCOUNT ? $percentOff : null,
                'uses_per_code' => $usesPerCode,
                'expires_at' => $expiresAt,
            ]);
            $made = 0;
            while ($made < $count) {
                $code = self::random();
                // A clash is as good as impossible, but it would break the unique index.
                if (! Code::query()->where('code', $code)->exists()) {
                    $batch->codes()->create(['code' => $code]);
                    $made++;
                }
            }

            return $batch;
        });
    }

    /** What people type, as codes are stored: upper case, without spaces or dashes. */
    public static function normalise(string $input): string
    {
        return mb_strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $input));
    }

    /**
     * Redeems a code for the person and says what it did.
     *
     * @throws CodeRefused when the code can't be used, with the reason.
     */
    public static function redeem(User $user, string $input): string
    {
        $code = Code::query()->with('batch')->where('code', self::normalise($input))->first();
        if ($code === null) {
            throw new CodeRefused(__('This code isn\'t valid. Check it and try again.'));
        }
        $batch = $code->batch;
        if ($batch->expired()) {
            throw new CodeRefused(__('This code has expired.'));
        }
        if (Plans::of($user) === 'lifetime') {
            throw new CodeRefused(__('You are on the Lifetime plan already, so the code wasn\'t used. You can pass it on.'));
        }
        if ($code->redeemed()->where('user_id', $user->id)->exists()) {
            throw new CodeRefused(__('You have used this code already.'));
        }
        if ($batch->kind === CodeBatch::DISCOUNT) {
            if (! Plans::billing()) {
                throw new CodeRefused(__('Discount codes can\'t be used here, as payments are turned off.'));
            }
            if (self::openDiscount($user) !== null) {
                throw new CodeRefused(__('You have a discount waiting for your next payment already. Use it first.'));
            }
        }

        DB::transaction(function () use ($code, $batch, $user): void {
            // Locked, so two people redeeming the last use at once can't both get it.
            $locked = Code::query()->whereKey($code->id)->lockForUpdate()->firstOrFail();
            if ($locked->redemptions >= $batch->uses_per_code) {
                throw new CodeRefused(__('This code has been used up.'));
            }
            $locked->increment('redemptions');
            $locked->redeemed()->create(['user_id' => $user->id, 'used_at' => $batch->kind === CodeBatch::LIFETIME ? now() : null]);
            if ($batch->kind === CodeBatch::LIFETIME) {
                $user->forceFill(['plan' => 'lifetime'])->save();
            }
        });

        if ($batch->kind === CodeBatch::DISCOUNT) {
            return __('Code redeemed: :percent% off your next payment.', ['percent' => $batch->percent_off]);
        }

        return __('Code redeemed: you are on the Lifetime plan now.').self::stopPro($user);
    }

    /** The discount the person redeemed and hasn't paid with yet. */
    public static function openDiscount(User $user): ?CodeRedemption
    {
        return CodeRedemption::query()
            ->with('code.batch')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->whereHas('code.batch', fn ($query) => $query->where('kind', CodeBatch::DISCOUNT))
            ->latest('id')
            ->first();
    }

    /**
     * The Stripe coupon for a discount's batch, made on its first checkout: a percentage off
     * once, so on Pro's first month or on Lifetime. Checkout shows its name to the customer,
     * so it isn't the batch's own name.
     *
     * @throws ApiErrorException
     */
    public static function coupon(CodeRedemption $redemption): string
    {
        $batch = $redemption->code->batch;
        if ($batch->stripe_coupon === null) {
            $coupon = Cashier::stripe()->coupons->create(['percent_off' => (float) $batch->percent_off, 'duration' => 'once', 'name' => 'Discount code']);
            $batch->forceFill(['stripe_coupon' => $coupon->id])->save();
        }

        return (string) $batch->stripe_coupon;
    }

    /** Marks a discount as used, once the payment it was used for has gone through. */
    public static function markUsed(User $user, int $redemptionId): void
    {
        CodeRedemption::query()->whereKey($redemptionId)->where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]);
    }

    /** A renewing Pro subscription would charge someone who has Lifetime now, so it ends with its month. */
    private static function stopPro(User $user): string
    {
        if (! Plans::renewing($user)) {
            return '';
        }
        try {
            $subscription = $user->subscription()?->cancel();

            return ' '.__('Your Pro subscription is cancelled and won\'t charge again.').($subscription?->ends_at !== null ? ' '.__('It ends on :date.', ['date' => $subscription->ends_at->translatedFormat('j F Y')]) : '');
        } catch (ApiErrorException $exception) {
            report($exception);

            return ' '.__('Your Pro subscription couldn\'t be cancelled: cancel it in billing, so it doesn\'t charge again.');
        }
    }

    private static function random(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }
}
