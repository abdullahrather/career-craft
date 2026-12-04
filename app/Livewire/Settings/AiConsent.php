<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Ai\AiSettings;
use App\Http\Controllers\ImpersonationController;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Whether the person's text may go to the outside AI provider the admin chose. Nothing goes
 * there until they allow it, and only they can: coaches are kept out of settings, and an
 * admin signed in as someone is refused.
 */
final class AiConsent extends Component
{
    public function allow(): void
    {
        $destination = AiSettings::current()->destination();
        if ($destination !== null) {
            $this->decider()->forceFill(['ai_consent_to' => $destination, 'ai_consent_at' => now()])->save();
        }
    }

    public function withdraw(): void
    {
        $this->decider()->forceFill(['ai_consent_to' => null, 'ai_consent_at' => null])->save();
    }

    public function render(): View
    {
        $settings = AiSettings::current();
        $user = $this->user();

        return view('livewire.settings.ai-consent', [
            'outside' => $settings->destination() !== null,
            'provider' => $settings->destinationName(),
            'allowedAt' => $settings->destination() !== null && $user->ai_consent_to === $settings->destination() ? $user->ai_consent_at : null,
            // An admin signed in as someone sees where things stand, but can't decide for them.
            'canDecide' => ! self::impersonating(),
        ]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** Only the person themselves decides. */
    private function decider(): User
    {
        abort_if(self::impersonating(), 403);

        return $this->user();
    }

    private static function impersonating(): bool
    {
        return session()->has(ImpersonationController::SESSION_KEY);
    }
}
