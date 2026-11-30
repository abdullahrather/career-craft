<?php

declare(strict_types=1);

namespace App\Livewire\Support;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Telling the team an idea, a problem or what someone likes, without expecting an answer. */
final class FeedbackForm extends Component
{
    public string $kind = 'idea';

    public string $message = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->message = trim($this->message);
        $this->validate([
            'kind' => ['required', Rule::in(array_keys(Feedback::kinds()))],
            'message' => ['required', 'string', 'max:'.Feedback::MESSAGE_MAX],
        ], attributes: ['kind' => __('Kind'), 'message' => __('Your feedback')]);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        $key = "feedback:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, Feedback::PER_HOUR)) {
            $this->addError('message', __('You sent many messages in a short time. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        $feedback = new Feedback(['kind' => $this->kind, 'message' => $this->message]);
        $feedback->user()->associate($user)->save();
        $this->reset('message');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.support.feedback-form', ['kinds' => Feedback::kinds()]);
    }
}
