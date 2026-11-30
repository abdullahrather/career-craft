<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\HelpArticles\Pages\CreateHelpArticle;
use App\Filament\Resources\ProductUpdates\Pages\CreateProductUpdate;
use App\Livewire\Support\FeedbackForm;
use App\Models\Feedback;
use App\Models\HelpArticle;
use App\Models\ProductUpdate;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function article(array $values = []): HelpArticle
{
    return HelpArticle::query()->create([
        'locale' => 'en',
        'title' => 'Tailor a CV to a job',
        'slug' => 'tailor-a-cv',
        'body' => "Paste the job post.\n\n- Check the match\n- Download the PDF",
        'published' => true,
        ...$values,
    ]);
}

function productUpdate(array $values = []): ProductUpdate
{
    return ProductUpdate::query()->create([
        'locale' => 'en',
        'title' => 'Support tickets',
        'body' => 'Ask the team from **Support** in the sidebar.',
        'published_on' => today()->subDay(),
        ...$values,
    ]);
}

/** Someone with a role made of these permissions, signed in to the admin panel. */
function contentTeam(string ...$permissions): User
{
    $role = Role::create(['name' => 'role-'.implode('-', $permissions), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);
    $member = User::factory()->create();
    $member->assignRole($role);
    test()->actingAs($member);
    Filament::setCurrentPanel('admin');

    return $member;
}

describe('The help center', function (): void {
    it('shows published articles to everyone, in their language or else in English', function (): void {
        article();
        article(['title' => 'A draft', 'slug' => 'a-draft', 'published' => false]);

        $this->get(route('help'))->assertOk()->assertSee('Tailor a CV to a job')->assertSee('Paste the job post.')->assertDontSee('A draft');
        $this->withSession(['locale' => 'de'])->get(route('help'))->assertSee('Tailor a CV to a job');

        article(['locale' => 'de', 'title' => 'Einen Lebenslauf anpassen', 'slug' => 'lebenslauf-anpassen']);
        $this->withSession(['locale' => 'de'])->get(route('help'))->assertSee('Einen Lebenslauf anpassen')->assertDontSee('Tailor a CV to a job');
        $this->withSession(['locale' => 'en'])->get(route('help'))->assertSee('Tailor a CV to a job')->assertDontSee('Einen Lebenslauf anpassen');
    });

    it('sums each article up on its card as plain text, escaped once', function (): void {
        article(['body' => "Click **\"Save\"** & continue.\n\n<b>Bold?</b>"]);

        $this->get(route('help'))
            ->assertSee('Click "Save" & continue.')
            ->assertSee('<b>Bold?</b>')
            ->assertDontSee('&amp;quot;', false)
            ->assertDontSee('&amp;amp;', false);
    });

    it('shows an article as formatted text, keeping any HTML or script links in it harmless', function (): void {
        article(['body' => "## Steps\n\n<script>alert(1)</script>\n\n[Open](javascript:alert(1)) and [the guide](https://example.com/guide)"]);

        $this->get(route('help.show', ['slug' => 'tailor-a-cv']))->assertOk()
            ->assertSee('<h2>Steps</h2>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('javascript:alert', false)
            ->assertSee('href="https://example.com/guide"', false)
            ->assertSee(route('login'));
    });

    it('opens a shared link in the visitor\'s language when the article has it there, and keeps drafts out', function (): void {
        article(['body' => 'English text']);
        article(['locale' => 'de', 'title' => 'Deutsch', 'body' => 'Deutscher Text']);
        article(['slug' => 'secret', 'published' => false]);

        $this->withSession(['locale' => 'de'])->get(route('help.show', ['slug' => 'tailor-a-cv']))->assertSee('Deutscher Text');
        $this->withSession(['locale' => 'en'])->get(route('help.show', ['slug' => 'tailor-a-cv']))->assertSee('English text');
        $this->get(route('help.show', ['slug' => 'secret']))->assertNotFound();
        $this->get(route('help.show', ['slug' => 'nothing-here']))->assertNotFound();
    });

    it('points signed-in people to Support when the articles don\'t answer it', function (): void {
        article();

        $this->actingAs(candidate())->get(route('help.show', ['slug' => 'tailor-a-cv']))->assertSee(route('support'));
    });
});

describe('The updates page', function (): void {
    it('shows published updates newest first, never drafts or ones dated later', function (): void {
        productUpdate(['title' => 'Older one', 'published_on' => today()->subWeek()]);
        productUpdate(['title' => 'Newer one', 'published_on' => today()]);
        productUpdate(['title' => 'Not yet', 'published_on' => today()->addDay()]);
        productUpdate(['title' => 'A draft', 'published_on' => null]);

        $this->get(route('updates'))->assertOk()
            ->assertSeeInOrder(['Newer one', 'Older one'])
            ->assertSee('<strong>Support</strong>', false)
            ->assertDontSee('Not yet')
            ->assertDontSee('A draft');
    });

    it('shows twenty at a time, with a link to older ones', function (): void {
        foreach (range(1, 21) as $day) {
            productUpdate(['title' => "Update number {$day}", 'published_on' => today()->subDays($day)]);
        }

        $this->get(route('updates'))->assertSee('Update number 20')->assertDontSee('Update number 21')->assertSee('Older');
        $this->get(route('updates', ['page' => 2]))->assertSee('Update number 21')->assertSee('Newer');
    });

    it('shows German updates to German visitors once there are any', function (): void {
        productUpdate(['title' => 'In English']);
        $this->withSession(['locale' => 'de'])->get(route('updates'))->assertSee('In English');

        productUpdate(['locale' => 'de', 'title' => 'Auf Deutsch']);
        $this->withSession(['locale' => 'de'])->get(route('updates'))->assertSee('Auf Deutsch')->assertDontSee('In English');
    });
});

describe('Links', function (): void {
    it('puts the help center and updates in the landing page menu and in the app', function (): void {
        $this->get(route('home'))->assertSee(route('help'))->assertSee(route('updates'));
        $this->actingAs(candidate())->get(route('dashboard'))->assertSee(route('help'))->assertSee(route('updates'));
        $this->get(route('support'))->assertSee(route('help'));
    });
});

describe('Feedback', function (): void {
    it('saves what a person tells the team, and thanks them', function (): void {
        $user = candidate();

        Livewire::actingAs($user)->test(FeedbackForm::class)
            ->set('kind', 'problem')
            ->set('message', '  The board is slow with 200 cards. ')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Thank you!')
            ->assertSet('message', '');

        $feedback = Feedback::query()->sole();
        expect($feedback->user_id)->toBe($user->id)
            ->and($feedback->kind)->toBe('problem')
            ->and($feedback->message)->toBe('The board is slow with 200 cards.');
    });

    it('needs a message and a known kind', function (): void {
        Livewire::actingAs(candidate())->test(FeedbackForm::class)
            ->set('kind', 'rant')
            ->set('message', ' ')
            ->call('send')
            ->assertHasErrors(['kind' => 'in', 'message' => 'required']);

        expect(Feedback::query()->count())->toBe(0);
    });

    it('takes at most five an hour from one person', function (): void {
        $form = Livewire::actingAs(candidate())->test(FeedbackForm::class);
        foreach (range(1, Feedback::PER_HOUR) as $i) {
            $form->set('message', "Idea {$i}")->call('send')->assertHasNoErrors();
        }

        $form->set('message', 'One too many')->call('send')->assertHasErrors('message');
        expect(Feedback::query()->count())->toBe(Feedback::PER_HOUR);
    });

    it('is read in the admin panel by those who handle support, and can be deleted there', function (): void {
        $feedback = new Feedback(['kind' => 'idea', 'message' => 'A dark mode for the PDF']);
        $feedback->user()->associate(candidate())->save();

        contentTeam(Access::CONTENT);
        $this->get(route('filament.admin.resources.feedback.index'))->assertForbidden();

        contentTeam(Access::TICKETS);
        Livewire::test(ListFeedback::class)
            ->assertCanSeeTableRecords([$feedback])
            ->assertSee('An idea')
            ->callTableAction('delete', $feedback);
        expect(Feedback::query()->count())->toBe(0);
    });
});

describe('Writing articles and updates in the admin panel', function (): void {
    it('is only for those with the permission', function (): void {
        contentTeam(Access::TICKETS);
        $this->get(route('filament.admin.resources.help-articles.index'))->assertForbidden();
        $this->get(route('filament.admin.resources.product-updates.index'))->assertForbidden();

        contentTeam(Access::CONTENT);
        $this->get(route('filament.admin.resources.help-articles.index'))->assertOk();
        $this->get(route('filament.admin.resources.product-updates.index'))->assertOk();
    });

    it('writes an article whose address follows its title, unique within its language', function (): void {
        contentTeam(Access::CONTENT);
        article(['slug' => 'connect-gmail']);

        Livewire::test(CreateHelpArticle::class)
            ->fillForm(['title' => 'Connect Gmail', 'locale' => 'en', 'body' => 'Open the settings.', 'published' => true])
            ->assertSchemaStateSet(['slug' => 'connect-gmail'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        Livewire::test(CreateHelpArticle::class)
            ->fillForm(['title' => 'Gmail verbinden', 'slug' => 'connect-gmail', 'locale' => 'de', 'body' => 'Öffne die Einstellungen.', 'published' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreateHelpArticle::class)
            ->fillForm(['title' => 'Bad address', 'slug' => 'Bad Address!', 'locale' => 'en', 'body' => 'Text'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'regex']);

        $this->withSession(['locale' => 'de'])->get(route('help.show', ['slug' => 'connect-gmail']))->assertSee('Öffne die Einstellungen.');
    });

    it('publishes an update from its date on', function (): void {
        contentTeam(Access::CONTENT);

        Livewire::test(CreateProductUpdate::class)
            ->fillForm(['title' => 'Help center', 'locale' => 'en', 'body' => 'Articles for every step.', 'published_on' => today()->toDateString()])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get(route('updates'))->assertSee('Help center')->assertSee('Articles for every step.');
    });
});
