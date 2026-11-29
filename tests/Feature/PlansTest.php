<?php

declare(strict_types=1);

use App\Ai\Agents\CompanyBriefer;
use App\Ai\AiLimitReached;
use App\Ai\AiRunner;
use App\Billing\Plans;
use App\Livewire\Discover\Index as FindJobs;
use App\Livewire\Jobs\Index as Jobs;
use App\Livewire\Jobs\Show;
use App\Livewire\Resumes\Tailoring as TailoringPanel;
use App\Models\AiUsage;
use App\Models\JobListing;
use App\Models\JobPost;
use App\Models\TailoredChange;
use App\Models\User;
use App\Resumes\Tailoring;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/** AI requests the person made on the given day. */
function aiRequests(User $user, int $count, string $at = '2026-11-20 10:00'): void
{
    foreach (range(1, $count) as $index) {
        AiUsage::query()->forceCreate(['user_id' => $user->id, 'feature' => 'test', 'provider' => 'ollama', 'model' => 'qwen', 'input_tokens' => 10, 'output_tokens' => 10, 'cost' => 0, 'created_at' => $at, 'updated_at' => $at]);
    }
}

function readyPost(User $user): JobPost
{
    return $user->jobPosts()->create(['status' => JobPost::READY, 'text' => 'Backend Developer at Nordwind.', 'title' => 'Backend Developer', 'company' => 'Nordwind', 'required_skills' => ['PHP'], 'nice_skills' => []]);
}

beforeEach(function (): void {
    $this->travelTo('2026-11-29 12:00');
    Queue::fake();
});

describe('Without plan limits', function (): void {
    it('has none, whatever the plan, and says so in the settings', function (): void {
        $user = candidate();
        aiRequests($user, 500);

        expect(Plans::enabled())->toBeFalse()
            ->and(Plans::limits($user))->toBe(['ai_credits' => null, 'tailored_cvs' => null, 'apply_queue' => null])
            ->and(app(AiRunner::class)->limitReached($user))->toBeNull();
        $this->actingAs($user)->get(route('settings'))->assertOk()->assertSee('This installation has no plan limits.');
    });
});

describe('With plan limits', function (): void {
    beforeEach(fn () => config(['plans.limits' => true]));

    it('stops the AI once the month\'s credits are used, and counts this month only', function (): void {
        $user = candidate();
        aiRequests($user, 200, '2026-10-30 10:00');
        aiRequests($user, 149);
        expect(app(AiRunner::class)->limitReached($user))->toBeNull();

        aiRequests($user, 1);
        expect(app(AiRunner::class)->limitReached($user))->toBe('You have used the 150 AI credits in your plan this month. They start again on 1 December.');
        Livewire::actingAs($user)->test(Jobs::class)
            ->set('text', str_repeat('Backend Developer at Nordwind, with PHP and Laravel. ', 5))
            ->call('analyse')
            ->assertHasErrors('text')
            ->assertSee('You have used the 150 AI credits in your plan this month.');

        $user->forceFill(['plan' => 'pro'])->save();
        expect(app(AiRunner::class)->limitReached($user))->toBeNull();
    });

    it('stops a background AI request with the same message', function (): void {
        $user = candidate();
        aiRequests($user, 150);

        expect(fn () => app(AiRunner::class)->prompt(new CompanyBriefer(readyPost($user)), 'Hi', $user, 'test'))
            ->toThrow(AiLimitReached::class, 'You have used the 150 AI credits in your plan this month.');
    });

    it('tailors 3 CVs a month on the free plan, and deleting one doesn\'t give it back', function (): void {
        $user = candidate();
        $base = resumeFor($user);
        foreach (range(1, 3) as $index) {
            Tailoring::start($base, readyPost($user));
        }
        $user->resumes()->whereNotNull('job_post_id')->first()?->delete();
        $post = readyPost($user);

        Livewire::actingAs($user)->test(Show::class, ['id' => $post->id])
            ->call('tailor', $base->id)
            ->assertHasErrors('tailor')
            ->assertSee('Your plan includes 3 tailored CVs a month, and you have made them all. You can tailor more on 1 December.');
        expect($user->resumes()->whereNotNull('job_post_id')->count())->toBe(2);

        $this->travelTo('2026-12-01 08:00');
        Livewire::actingAs($user)->test(Show::class, ['id' => $post->id])->call('tailor', $base->id)->assertHasNoErrors()->assertRedirect();

        $user->forceFill(['plan' => 'lifetime'])->save();
        expect(Plans::tailoredCvsReached($user))->toBeNull();
    });

    it('holds 5 waiting jobs in the apply queue on the free plan', function (): void {
        config(['plans.plans.free.tailored_cvs' => null]);
        saveJobs(array_map(fn (int $i): array => ['title' => "Job {$i}"], range(1, 7)));
        $user = candidate();
        $user->forceFill(['apply_resume_id' => resumeFor($user)->id])->save();
        $listings = JobListing::query()->orderBy('id')->get();

        foreach ($listings->take(5) as $listing) {
            Livewire::actingAs($user)->test(FindJobs::class)->call('queue', $listing->id)->assertHasNoErrors();
        }
        Livewire::actingAs($user)->test(FindJobs::class)->call('queue', $listings[5]->id)
            ->assertSee('Your plan holds 5 jobs in the apply queue at a time. Approve or skip some first.');

        // A skipped job no longer waits.
        $user->applyQueueItems()->first()?->update(['skipped_at' => now()]);
        Livewire::actingAs($user)->test(FindJobs::class)->call('queue', $listings[5]->id)->assertHasNoErrors();
        expect(Plans::used($user)['apply_queue'])->toBe(5);
    });

    it('counts a queued job as a tailored CV', function (): void {
        saveJobs([['title' => 'Job 1']]);
        $user = candidate();
        $user->forceFill(['apply_resume_id' => resumeFor($user)->id])->save();
        foreach (range(1, 3) as $index) {
            Plans::recordTailoredCv($user);
        }

        Livewire::actingAs($user)->test(FindJobs::class)->call('queue', JobListing::query()->sole()->id)
            ->assertSee('Your plan includes 3 tailored CVs a month');
        expect($user->applyQueueItems()->count())->toBe(0);
    });

    it("counts queued jobs whose CV isn't made yet, so queueing fast can't pass the limit", function (): void {
        saveJobs(array_map(fn (int $i): array => ['title' => "Job {$i}"], range(1, 5)));
        $user = candidate();
        $user->forceFill(['apply_resume_id' => resumeFor($user)->id])->save();
        $listings = JobListing::query()->orderBy('id')->get();

        // Nothing is prepared: the background jobs are held back.
        foreach ($listings->take(3) as $listing) {
            Livewire::actingAs($user)->test(FindJobs::class)->call('queue', $listing->id)->assertHasNoErrors();
        }
        Livewire::actingAs($user)->test(FindJobs::class)->call('queue', $listings[3]->id)
            ->assertSee('Your plan includes 3 tailored CVs a month');
        expect($user->applyQueueItems()->count())->toBe(3)->and(Plans::used($user)['tailored_cvs'])->toBe(3);

        // Once a CV is made, it counts once, not twice.
        $item = $user->applyQueueItems()->firstOrFail();
        $item->update(['resume_id' => Tailoring::start(resumeFor($user), $item->jobPost)->id]);
        expect(Plans::used($user)['tailored_cvs'])->toBe(3);

        // A job whose post couldn't be read, or that was skipped, won't get a CV.
        $user->applyQueueItems()->whereNull('resume_id')->first()?->jobPost?->update(['status' => JobPost::FAILED]);
        $user->applyQueueItems()->whereNull('resume_id')->whereHas('jobPost', fn ($query) => $query->where('status', '!=', JobPost::FAILED))->first()?->update(['skipped_at' => now()]);
        expect(Plans::used($user)['tailored_cvs'])->toBe(1);
    });

    it('points to the settings when a background job stops at a limit', function (): void {
        $user = candidate();
        $resume = Tailoring::start(resumeFor($user), readyPost($user));
        $resume->changes()->update(['status' => TailoredChange::FAILED, 'error' => 'limit']);

        Livewire::actingAs($user)->test(TailoringPanel::class, ['resumeId' => $resume->id])
            ->assertSee('You have reached your AI limit. Settings shows when it starts again.');
    });

    it('shows the plan and what is used in the settings', function (): void {
        $user = candidate();
        aiRequests($user, 12);
        Plans::recordTailoredCv($user);

        $this->actingAs($user)->get(route('settings'))->assertOk()
            ->assertSeeInOrder(['Plan', 'Free', 'AI credits this month', '12 of 150', 'Tailored CVs this month', '1 of 3', 'Jobs in the apply queue', '0 of 5']);

        $user->forceFill(['plan' => 'pro'])->save();
        $this->get(route('settings'))->assertSeeInOrder(['Pro', '12 of 2000', 'Tailored CVs this month', '1, no limit']);
    });
});

it('puts an account on a plan from the command line', function (): void {
    $user = candidate();

    $this->artisan('careercraft:plan', ['email' => $user->email, 'plan' => 'lifetime'])->expectsOutput("{$user->email} is now on the lifetime plan.")->assertSuccessful();
    expect($user->refresh()->plan)->toBe('lifetime');

    $this->artisan('careercraft:plan', ['email' => $user->email, 'plan' => 'gold'])->assertFailed();
    $this->artisan('careercraft:plan', ['email' => 'nobody@example.com', 'plan' => 'pro'])->assertFailed();
    expect($user->refresh()->plan)->toBe('lifetime');
});
