<?php

declare(strict_types=1);

use App\Filament\Pages\AiUsageReport;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Http\Controllers\ImpersonationController;
use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/** A fictional admin, signed in to the panel. */
function signedInAdmin(): User
{
    $admin = User::factory()->create(['name' => 'Mara Admin', 'email' => 'mara.admin@example.com']);
    $admin->forceFill(['is_admin' => true])->save();
    test()->actingAs($admin);
    Filament::setCurrentPanel('admin');

    return $admin;
}

function aiRequest(User $user, string $provider, string $model, float $cost, string $at = 'now'): void
{
    AiUsage::query()->create(['user_id' => $user->id, 'feature' => 'test', 'provider' => $provider, 'model' => $model, 'input_tokens' => 100, 'output_tokens' => 50, 'cost' => $cost])
        ->forceFill(['created_at' => now()->parse($at)])->save();
}

describe('The admin panel', function (): void {
    it('is for admins only, signed in to CareerCraft', function (): void {
        $this->get('/admin')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        signedInAdmin();
        $this->get('/admin')->assertOk()->assertSee('CareerCraft');
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/ai-usage')->assertOk();
    });

    it('is linked from the app for admins, and not for others', function (): void {
        $this->actingAs(candidate())->get(route('dashboard'))->assertDontSee('Admin panel');

        signedInAdmin();
        $this->get(route('dashboard'))->assertSee('Admin panel');
    });
});

describe('Users', function (): void {
    it('lists people with their plan and this month\'s AI credits, and finds them by name or email', function (): void {
        signedInAdmin();
        $lena = candidate();
        $lena->forceFill(['plan' => 'lifetime'])->save();
        aiRequest($lena, 'ollama', 'qwen3.5:9b', 0, 'now');
        aiRequest($lena, 'ollama', 'qwen3.5:9b', 0, '-2 months');
        $other = User::factory()->create(['name' => 'Tom Fischer']);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$lena, $other])
            ->assertTableColumnStateSet('plan', 'Lifetime', $lena)
            ->assertTableColumnStateSet('ai_credits', 1, $lena)
            ->searchTable('Fischer')
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$lena]);
    });

    it('filters by plan the way the Plan column counts it, with Stripe subscribers under Pro', function (): void {
        signedInAdmin();
        $free = candidate();
        $lifetime = candidate();
        $lifetime->forceFill(['plan' => 'lifetime'])->save();
        $subscriber = candidate();
        $subscriber->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_test', 'stripe_status' => 'active', 'stripe_price' => 'price_pro']);
        $cancelled = candidate();
        $cancelled->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_old', 'stripe_status' => 'canceled', 'stripe_price' => 'price_pro', 'ends_at' => now()->subDay()]);

        Livewire::test(ListUsers::class)
            ->filterTable('plan', 'pro')
            ->assertCanSeeTableRecords([$subscriber])
            ->assertCanNotSeeTableRecords([$free, $lifetime, $cancelled])
            ->filterTable('plan', 'free')
            ->assertCanSeeTableRecords([$free, $cancelled])
            ->assertCanNotSeeTableRecords([$subscriber, $lifetime])
            ->filterTable('plan', 'lifetime')
            ->assertCanSeeTableRecords([$lifetime])
            ->assertCanNotSeeTableRecords([$free, $subscriber]);
    });

    it('changes a plan and admin rights, and logs each change', function (): void {
        $admin = signedInAdmin();
        $user = candidate();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['plan' => 'pro', 'is_admin' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($user->refresh()->only('plan', 'is_admin'))->toBe(['plan' => 'pro', 'is_admin' => true])
            ->and(AuditLog::query()->orderBy('id')->get()->map->only('actor_id', 'action', 'subject_id', 'details')->all())->toBe([
                ['actor_id' => $admin->id, 'action' => AuditLog::PLAN_CHANGED, 'subject_id' => $user->id, 'details' => ['from' => 'free', 'to' => 'pro']],
                ['actor_id' => $admin->id, 'action' => AuditLog::ADMIN_GRANTED, 'subject_id' => $user->id, 'details' => []],
            ]);
    });

    it('doesn\'t let an admin take away their own admin rights', function (): void {
        $admin = signedInAdmin();

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldIsDisabled('is_admin')
            ->set('data.is_admin', false)
            ->call('save');

        expect($admin->refresh()->is_admin)->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

describe('AI usage', function (): void {
    it('adds up requests, tokens and cost per person, provider and model, by period', function (): void {
        $this->travelTo('2026-12-15 12:00');
        signedInAdmin();
        $lena = candidate();
        aiRequest($lena, 'anthropic', 'claude-sonnet-5-5', 0.012);
        aiRequest($lena, 'anthropic', 'claude-sonnet-5-5', 0.008);
        aiRequest($lena, 'ollama', 'qwen3.5:9b', 0);
        aiRequest($lena, 'anthropic', 'claude-sonnet-5-5', 0.5, '2026-11-20');
        // Exactly when this month began: this month, not last month.
        aiRequest($lena, 'ollama', 'qwen3.5:9b', 0, '2026-12-01 00:00:00');

        $page = Livewire::test(AiUsageReport::class);
        $rows = $page->instance()->getTableRecords();
        $claude = $rows->firstWhere('provider', 'anthropic');
        expect($rows)->toHaveCount(2)
            ->and($rows->firstWhere('provider', 'ollama')->requests)->toEqual(2)
            ->and($claude->only('requests', 'input_total', 'output_total'))->toEqual(['requests' => 2, 'input_total' => 200, 'output_total' => 100])
            ->and((float) $claude->cost_total)->toBe(0.02)
            ->and($claude->user->is($lena))->toBeTrue();

        $page->filterTable('period', 'last_month');
        expect($page->instance()->getTableRecords()->sole()->only('provider', 'requests'))->toEqual(['provider' => 'anthropic', 'requests' => 1]);
    });
});

describe('Signing in as someone', function (): void {
    it('needs a signed link from the panel and a confirmed password', function (): void {
        signedInAdmin();
        $user = candidate();

        $this->get(route('impersonation.start', $user))->assertForbidden();
        $this->get(UserResource::impersonationUrl($user))->assertRedirect(route('password.confirm'));
        expect(auth()->id())->not->toBe($user->id);
    });

    it('signs in as the person with a banner and the way back, and logs both steps', function (): void {
        $admin = signedInAdmin();
        $user = candidate();
        $this->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(UserResource::impersonationUrl($user))->assertRedirect(route('dashboard'));
        expect(auth()->id())->toBe($user->id)
            ->and(session(ImpersonationController::SESSION_KEY))->toBe($admin->id)
            // The admin's password confirmation doesn't carry over to the person's account.
            ->and(session()->has('auth.password_confirmed_at'))->toBeFalse();
        $this->get(route('dashboard'))->assertSee("You are signed in as {$user->name} ({$user->email}) to help them.")->assertSee('Back to my account');

        $this->post(route('impersonation.stop'))->assertRedirect(UserResource::getUrl('index'));
        expect(auth()->id())->toBe($admin->id)
            ->and(session()->has(ImpersonationController::SESSION_KEY))->toBeFalse()
            ->and(AuditLog::query()->orderBy('id')->get()->map->only('actor_id', 'action', 'subject_id')->all())->toBe([
                ['actor_id' => $admin->id, 'action' => AuditLog::IMPERSONATION_STARTED, 'subject_id' => $user->id],
                ['actor_id' => $admin->id, 'action' => AuditLog::IMPERSONATION_STOPPED, 'subject_id' => $user->id],
            ]);
    });

    it('never signs in as another admin or as oneself, and isn\'t offered for them', function (): void {
        $admin = signedInAdmin();
        $other = User::factory()->create();
        $other->forceFill(['is_admin' => true])->save();
        $this->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(UserResource::impersonationUrl($other))->assertForbidden();
        $this->get(UserResource::impersonationUrl($admin))->assertForbidden();
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('impersonate', $other)
            ->assertTableActionHidden('impersonate', $admin)
            ->assertTableActionVisible('impersonate', candidate());
        expect(AuditLog::query()->count())->toBe(0);
    });

    it("shows the way back on the email confirmation page, for someone who hasn't confirmed theirs", function (): void {
        $admin = signedInAdmin();
        $user = User::factory()->unverified()->create();
        $this->withSession(['auth.password_confirmed_at' => time()]);

        $this->get(UserResource::impersonationUrl($user))->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('Back to my account');

        $this->post(route('impersonation.stop'))->assertRedirect(UserResource::getUrl('index'));
        expect(auth()->id())->toBe($admin->id);
    });

    it('only goes back for someone who was signed in as by an admin', function (): void {
        $this->actingAs(candidate())->post(route('impersonation.stop'))->assertForbidden();
    });
});
