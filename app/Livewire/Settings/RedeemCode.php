<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Billing\CodeRefused;
use App\Billing\Codes;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Redeems a code for the Lifetime plan or a discount, typed in or brought by a /redeem link,
 * and shows a discount that is waiting for the next payment. Tries are limited, so codes
 * can't be guessed.
 */
final class RedeemCode extends Component
{
    /** Tries per person per hour. */
    public const int TRIES = 10;

    public string $code = '';

    public function mount(): void
    {
        $code = request()->query('code');
        $this->code = is_string($code) ? mb_substr($code, 0, 40) : '';
    }

    public function redeem(): void
    {
        $user = $this->user();
        $this->resetErrorBag();
        $this->validate(['code' => ['required', 'string', 'max:40']], attributes: ['code' => __('Code')]);

        $key = "redeem-code:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, self::TRIES)) {
            $this->addError('code', __('Too many tries. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        try {
            $message = Codes::redeem($user, $this->code);
        } catch (CodeRefused $refused) {
            $this->addError('code', $refused->getMessage());

            return;
        }

        // The page reloads, so the plan card shows the new plan or the waiting discount. Without
        // "#plan": on a page already at #plan, the browser would only jump there, not reload.
        session()->flash('status', $message);
        $this->redirect(route('settings'));
    }

    public function render(): View
    {
        return view('livewire.settings.redeem-code', ['discount' => Codes::openDiscount($this->user())]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
