<?php

declare(strict_types=1);

namespace App\Livewire\Applications;

use App\Ai\AiLimitReached;
use App\Ai\AiRunner;
use App\Jobs\WriteBrief;
use App\JobSearch\JobMatch;
use App\Models\Application;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A one-page brief to read before an interview: the next interview, the people recorded
 * for it, the skills the post requires that the profile shows or lacks, and what the AI
 * wrote about the company and the job from the post.
 */
final class Brief extends Component
{
    #[Locked]
    public int $applicationId;

    public function mount(int $id): void
    {
        $this->applicationId = $this->application($id)->id;
    }

    public function writeBrief(AiRunner $ai): void
    {
        $application = $this->application($this->applicationId);
        abort_unless($application->jobPost?->status === JobPost::READY && $application->brief_status !== 'writing', 404);
        if ($ai->remaining($application->user) === 0) {
            $this->addError('brief', (new AiLimitReached)->getMessage());

            return;
        }
        $application->update(['brief_status' => 'writing']);
        WriteBrief::dispatch($application);
    }

    public function render(): View
    {
        $application = $this->application($this->applicationId);
        $post = $application->jobPost;
        $analysed = $post?->status === JobPost::READY;

        return view('livewire.applications.brief', [
            'application' => $application,
            'analysed' => $analysed,
            'interview' => $application->interviews()->where('starts_at', '>=', now())->orderBy('starts_at')->first(),
            'contacts' => $application->contacts()->orderBy('id')->get(),
            'required' => $analysed ? JobMatch::of($post, $application->user->careerProfile())['required'] : [],
        ]);
    }

    private function application(int $id): Application
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user->applications()->findOrFail($id);
    }
}
