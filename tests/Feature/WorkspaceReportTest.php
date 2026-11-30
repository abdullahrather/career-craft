<?php

declare(strict_types=1);

use App\Livewire\Workspace\Branding;
use App\Models\ReviewNote;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Workspaces\Coaching;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * An owner with a workspace and one candidate who signs in herself too.
 *
 * @return array{User, User, Workspace}
 */
function reportSetup(): array
{
    $owner = User::factory()->create(['name' => 'Nora Owner']);
    $workspace = Workspace::start($owner, 'Kompass Karriereberatung');
    $lena = $workspace->addCandidate('Lena Fischer', 'lena.fischer@example.com', 'en');
    $lena->forceFill(['email_verified_at' => now()])->save();

    return [$owner, $lena, $workspace];
}

describe('The progress report', function (): void {
    it('shows each candidate\'s profile, CVs, applications by stage, open notes and last day active', function (): void {
        [$owner, $lena, $workspace] = reportSetup();
        $lena->careerProfile()->update(['headline' => 'Backend developer']);
        resumeFor($lena);
        foreach (['applied', 'applied', 'interviewing', 'offer', 'saved'] as $status) {
            recordedApplication($lena)->forceFill(['status' => $status])->save();
        }
        resumeFor($lena)->reviewNotes()->create(['user_id' => $lena->id, 'author_id' => $owner->id, 'kind' => ReviewNote::COMMENT, 'body' => 'Hi', 'status' => ReviewNote::OPEN]);
        DB::table('activity_days')->insert([['user_id' => $lena->id, 'day' => '2026-11-20'], ['user_id' => $lena->id, 'day' => '2026-11-28']]);
        $workspace->addCandidate('Tom Berg', 'tom.berg@example.com', 'en');
        $elsewhere = Workspace::start(User::factory()->create(), 'Elsewhere');
        $elsewhere->addCandidate('Not Mine', 'not.mine@example.com', 'en');

        $this->actingAs($owner)->get(route('workspace'))->assertSee(route('workspace.report'));
        $response = $this->get(route('workspace.report'))->assertOk()
            ->assertSeeInOrder(['Lena Fischer', 'Backend developer', '2', '2', '1', '1', '1', '28 Nov 2026', 'Tom Berg', '0%', 'Not yet'])
            ->assertDontSee('Not Mine');
        expect(substr_count((string) $response->getContent(), '<tr>'))->toBe(3);
    });

    it('is only for the workspace\'s coaches, also not from inside a candidate\'s account', function (): void {
        [$owner, $lena] = reportSetup();

        $this->actingAs(candidate())->get(route('workspace.report'))->assertForbidden();
        $this->actingAs($lena)->withSession([Coaching::SESSION_KEY => $owner->id])->get(route('workspace.report'))->assertForbidden();
    });
});

describe('The workspace\'s own logo', function (): void {
    it('is drawn again as a PNG that fits the logo box, and replaces CareerCraft\'s for coaches and candidates', function (): void {
        Storage::fake('local');
        [$owner, $lena, $workspace] = reportSetup();
        $coach = User::factory()->create(['email' => 'ida@example.com']);
        $invitation = WorkspaceInvitation::query()->forceCreate([
            'workspace_id' => $workspace->id, 'email' => 'ida@example.com', 'role' => Workspace::COACH,
            'token_hash' => hash('sha256', 'x'), 'expires_at' => now()->addDay(), 'created_at' => now(),
        ]);
        Workspace::accept($invitation, $coach);
        $this->actingAs($owner);

        Livewire::test(Branding::class)->set('logo', UploadedFile::fake()->image('logo.png', 800, 400))->call('save')->assertHasNoErrors();

        $path = $workspace->fresh()?->logo_path;
        expect($path)->toStartWith('workspace-logos/')->toEndWith('.png');
        [$width, $height, $type] = getimagesizefromstring((string) Storage::disk('local')->get((string) $path)) ?: [0, 0, 0];
        expect([$width, $height, $type])->toBe([320, 160, IMAGETYPE_PNG]);

        foreach ([$owner, $coach, $lena] as $person) {
            $this->actingAs($person)->get(route('dashboard'))->assertSee(route('workspace.logo'), false)->assertSee('alt="Kompass Karriereberatung"', false)->assertDontSee('Career<span', false);
            $this->get(route('workspace.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        $this->actingAs(candidate())->get(route('dashboard'))->assertSee('Career<span', false);
        $this->get(route('workspace.logo'))->assertNotFound();
    });

    it('is set and removed by the owner only, from pictures that open', function (): void {
        Storage::fake('local');
        [$owner, , $workspace] = reportSetup();
        $coach = User::factory()->create();
        $workspace->members()->attach($coach->id, ['role' => Workspace::COACH, 'created_at' => now()]);

        Livewire::actingAs($coach)->test(Branding::class)->assertDontSee('Your brand')->set('logo', UploadedFile::fake()->image('logo.png'))->call('save')->assertForbidden();
        Livewire::actingAs($owner)->test(Branding::class)->set('logo', UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'))->call('save')->assertHasErrors('logo');
        expect($workspace->fresh()?->logo_path)->toBeNull();

        $panel = Livewire::actingAs($owner)->test(Branding::class)->set('logo', UploadedFile::fake()->image('logo.jpg', 300, 100))->call('save');
        $path = (string) $workspace->fresh()?->logo_path;
        Storage::disk('local')->assertExists($path);
        $panel->call('remove');
        expect($workspace->fresh()?->logo_path)->toBeNull();
        Storage::disk('local')->assertMissing($path);
    });
});
