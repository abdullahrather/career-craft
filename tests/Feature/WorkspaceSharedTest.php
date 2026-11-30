<?php

declare(strict_types=1);

use App\Livewire\Coaching\CvTemplates;
use App\Livewire\Workspace\Shared;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceQuestion;
use App\Workspaces\Coaching;
use Livewire\Livewire;

/**
 * A coach with a workspace and one candidate who signs in herself too.
 *
 * @return array{User, User, Workspace}
 */
function sharedSetup(): array
{
    $coach = User::factory()->create(['name' => 'Nora Coach']);
    $workspace = Workspace::start($coach, 'Kompass Karriereberatung');
    $lena = $workspace->addCandidate('Lena Fischer', 'lena.fischer@example.com', 'en');
    $lena->forceFill(['email_verified_at' => now()])->save();

    return [$coach, $lena, $workspace];
}

describe('The question bank', function (): void {
    it('lets coaches add and remove questions on the workspace page', function (): void {
        [$coach, , $workspace] = sharedSetup();
        $this->actingAs($coach);

        $this->get(route('workspace'))->assertSee('Question bank');
        $panel = Livewire::test(Shared::class)
            ->set('question', '  Tell me about a project you are proud of. ')
            ->call('addQuestion')
            ->assertHasNoErrors()
            ->assertSee('Tell me about a project you are proud of.')
            ->set('question', '')
            ->call('addQuestion')
            ->assertHasErrors(['question' => 'required']);

        $panel->call('removeQuestion', $workspace->questions()->sole()->id);
        expect($workspace->questions()->count())->toBe(0);
    });

    it('holds at most a hundred questions', function (): void {
        [$coach, , $workspace] = sharedSetup();
        foreach (range(1, WorkspaceQuestion::LIMIT) as $i) {
            $workspace->questions()->create(['question' => "Question {$i}"]);
        }

        Livewire::actingAs($coach)->test(Shared::class)->set('question', 'One more')->call('addQuestion')->assertHasErrors('question');
        expect($workspace->questions()->count())->toBe(WorkspaceQuestion::LIMIT);
    });

    it('shows the questions on the candidates\' practice pages only', function (): void {
        [, $lena, $workspace] = sharedSetup();
        $workspace->questions()->create(['question' => 'Why do you want to work in logistics?']);
        $mine = recordedApplication($lena);
        $outsider = candidate();
        $theirs = recordedApplication($outsider);

        $this->actingAs($lena)->get(route('applications.practice', ['id' => $mine->id]))->assertOk()
            ->assertSee('From your coaches')->assertSee('Why do you want to work in logistics?');
        $this->actingAs($outsider)->get(route('applications.practice', ['id' => $theirs->id]))->assertOk()
            ->assertDontSee('From your coaches')->assertDontSee('logistics');
    });
});

describe('CV templates', function (): void {
    it('saves a CV\'s look from one candidate and gives it to another\'s CV, content untouched', function (): void {
        [$coach, $lena, $workspace] = sharedSetup();
        $tom = $workspace->addCandidate('Tom Berg', 'tom.berg@example.com', 'en');
        $lenasCv = resumeFor($lena, 'developer', settings: ['accent' => '#166534', 'pages' => 1, 'hidden' => ['projects']]);
        $tomsCv = resumeFor($tom, 'classic');
        $tomsCv->update(['name' => 'Tom\'s CV']);

        $this->actingAs($lena)->withSession([Coaching::SESSION_KEY => $coach->id]);
        // The card's own field, rendered as an input, not left as a component tag.
        $this->get(route('resumes.edit', ['id' => $lenasCv->id]))->assertSee('Workspace templates')->assertSee('wire:model="name"', false)->assertDontSee('<x-wire', false);
        Livewire::test(CvTemplates::class, ['resumeId' => $lenasCv->id])->set('name', 'Developer, one page')->call('save')->assertHasNoErrors();

        $template = $workspace->templates()->sole();
        expect($template->template)->toBe('developer')
            ->and($template->settings['accent'])->toBe('#166534')
            ->and($template->settings['hidden'])->toBe(['projects'])
            ->and($template->created_by)->toBe($coach->id);

        $this->actingAs($tom)->withSession([Coaching::SESSION_KEY => $coach->id]);
        Livewire::test(CvTemplates::class, ['resumeId' => $tomsCv->id])->set('templateId', (string) $template->id)->call('apply')
            ->assertRedirect(route('resumes.edit', ['id' => $tomsCv->id]));

        $tomsCv->refresh();
        expect($tomsCv->template)->toBe('developer')
            ->and($tomsCv->look()['accent'])->toBe('#166534')
            ->and($tomsCv->look()['pages'])->toBe(1)
            ->and($tomsCv->look()['hidden'])->toBe(['projects'])
            ->and($tomsCv->name)->toBe('Tom\'s CV');
    });

    it('uses only the coach\'s own workspace\'s templates', function (): void {
        [$coach, $lena] = sharedSetup();
        $other = User::factory()->create();
        $elsewhere = Workspace::start($other, 'Elsewhere');
        $foreign = $elsewhere->templates()->create(['name' => 'Theirs', 'template' => 'executive', 'settings' => []]);
        $cv = resumeFor($lena);

        $this->actingAs($lena)->withSession([Coaching::SESSION_KEY => $coach->id]);
        Livewire::test(CvTemplates::class, ['resumeId' => $cv->id])->assertDontSee('Theirs')->set('templateId', (string) $foreign->id)->call('apply')->assertHasErrors('templateId');
        expect($cv->fresh()?->template)->toBe('classic');
    });

    it('is only there while a coach works in the account', function (): void {
        [, $lena] = sharedSetup();
        $cv = resumeFor($lena);

        $this->actingAs($lena)->get(route('resumes.edit', ['id' => $cv->id]))->assertOk()->assertDontSee('Workspace templates');
        Livewire::test(CvTemplates::class, ['resumeId' => $cv->id])->assertForbidden();
    });

    it('lists the templates on the workspace page, where coaches remove them', function (): void {
        [$coach, , $workspace] = sharedSetup();
        $template = $workspace->templates()->create(['name' => 'Developer, one page', 'template' => 'developer', 'settings' => []]);

        Livewire::actingAs($coach)->test(Shared::class)->assertSee('Developer, one page')->assertSee('Developer')->call('removeTemplate', $template->id);
        expect($workspace->templates()->count())->toBe(0);
    });
});
