<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Filament\Pages\AiUsageReport;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Http\Controllers\ImpersonationController;
use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/** A fictional admin, signed in to the panel. */
function signedInAdmin(): User
{
    $admin = User::factory()->create(['name' => 'Mara Admin', 'email' => 'mara.admin@example.com']);
    $admin->assignRole(Access::ADMIN);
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

    it('changes a plan and roles, and logs each change', function (): void {
        $admin = signedInAdmin();
        $user = candidate();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['plan' => 'pro', 'roles' => [Access::ADMIN, Access::SUPPORT]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($user->refresh()->plan)->toBe('pro')
            ->and($user->getRoleNames()->sort()->values()->all())->toBe([Access::ADMIN, Access::SUPPORT])
            ->and(AuditLog::query()->orderBy('id')->get()->map->only('actor_id', 'action', 'subject_id', 'details')->all())->toBe([
                ['actor_id' => $admin->id, 'action' => AuditLog::PLAN_CHANGED, 'subject_id' => $user->id, 'details' => ['from' => 'free', 'to' => 'pro']],
                ['actor_id' => $admin->id, 'action' => AuditLog::ROLES_CHANGED, 'subject_id' => $user->id, 'details' => ['from' => [], 'to' => [Access::ADMIN, Access::SUPPORT]]],
            ]);
    });

    it("doesn't let anyone change their own roles", function (): void {
        $admin = signedInAdmin();

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldIsDisabled('roles')
            ->set('data.roles', [])
            ->call('save');

        expect($admin->refresh()->hasRole(Access::ADMIN))->toBeTrue()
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

    it("never signs in as anyone on the team or as oneself, and isn't offered for them", function (): void {
        $admin = signedInAdmin();
        $other = User::factory()->create();
        $other->assignRole(Access::SUPPORT);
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

/** A team member with the given role, signed in to the panel. */
function signedInAs(string $role): User
{
    $member = User::factory()->create();
    $member->assignRole($role);
    test()->actingAs($member);
    Filament::setCurrentPanel('admin');

    return $member;
}

describe('Roles and permissions', function (): void {
    it('lets support see people, sign in as them and read the audit log, and nothing else', function (): void {
        signedInAs(Access::SUPPORT);
        $user = candidate();

        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/audit-logs')->assertOk();
        $this->get("/admin/users/{$user->id}/edit")->assertForbidden();
        $this->get('/admin/ai-usage')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/roles/create')->assertForbidden();
        Livewire::test(CreateRole::class)->assertForbidden();
        $this->get(route('admin.ai'))->assertForbidden();
        $this->get(route('dashboard'))->assertSee('Admin panel')->assertDontSee('AI settings');
        $this->get('/admin')->assertDontSee('AI settings')->assertSee('Audit log');
        Livewire::test(ListUsers::class)->assertTableActionVisible('impersonate', $user)->assertTableActionHidden('edit', $user);
    });

    it('keeps out a role without the permission, and people without a role', function (): void {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $role->givePermissionTo(Access::VIEW_USERS);
        signedInAs('viewer');
        $user = candidate();

        Livewire::test(ListUsers::class)->assertTableActionHidden('impersonate', $user);
        $this->withSession(['auth.password_confirmed_at' => time()])->get(UserResource::impersonationUrl($user))->assertForbidden();
        $this->get('/admin/audit-logs')->assertForbidden();

        $this->actingAs(candidate())->get('/admin')->assertForbidden();
    });

    it('lets only admins hand out or take away Admin', function (): void {
        $role = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $role->givePermissionTo([Access::VIEW_USERS, Access::MANAGE_USERS, Access::IMPERSONATE, Access::AUDIT]);
        signedInAs('manager');
        $user = candidate();
        $admin = User::factory()->create();
        $admin->assignRole(Access::ADMIN);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => [Access::ADMIN, Access::SUPPORT]])
            ->call('save')
            ->assertHasErrors();
        expect($user->refresh()->getRoleNames()->all())->toBe([]);
        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => [Access::SUPPORT]])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['roles' => []])
            ->call('save');

        expect($user->refresh()->getRoleNames()->all())->toBe([Access::SUPPORT])
            ->and($admin->refresh()->getRoleNames()->all())->toBe([Access::ADMIN]);
    });

    it('lets no one hand on a role with more rights than they have, to a person or in a role', function (): void {
        $manager = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $manager->givePermissionTo([Access::VIEW_USERS, Access::MANAGE_USERS, Access::ROLES]);
        $ops = Role::create(['name' => 'ops', 'guard_name' => 'web']);
        $ops->givePermissionTo([Access::VIEW_USERS, Access::SETTINGS]);
        $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo(Access::VIEW_USERS);
        signedInAs('manager');
        $user = candidate();
        $user->assignRole('ops');

        // Ops may change the AI settings, which the manager may not: it is neither given nor taken away.
        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['roles' => ['viewer']])
            ->call('save');
        expect($user->refresh()->getRoleNames()->sort()->values()->all())->toBe(['ops', 'viewer']);

        // The manager can't add the AI settings to their own role either.
        Livewire::test(EditRole::class, ['record' => $manager->getRouteKey()])
            ->fillForm(['permissions' => [Access::VIEW_USERS, Access::MANAGE_USERS, Access::ROLES, Access::SETTINGS]])
            ->call('save');
        expect($manager->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe([Access::ROLES, Access::MANAGE_USERS, Access::VIEW_USERS])
            ->and($ops->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe([Access::SETTINGS, Access::VIEW_USERS]);
    });

    it('makes, changes and deletes roles, keeps Admin as it is, and logs each step', function (): void {
        $admin = signedInAdmin();

        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'coach', 'permissions' => [Access::VIEW_USERS, Access::AI_USAGE]])
            ->call('create')
            ->assertHasNoFormErrors();
        $coach = Role::findByName('coach');
        expect($coach->permissions->pluck('name')->sort()->values()->all())->toBe([Access::AI_USAGE, Access::VIEW_USERS]);

        Livewire::test(EditRole::class, ['record' => $coach->getRouteKey()])
            ->fillForm(['permissions' => [Access::VIEW_USERS]])
            ->call('save');
        expect($coach->fresh()->permissions->pluck('name')->all())->toBe([Access::VIEW_USERS]);

        Livewire::test(CreateRole::class)->fillForm(['name' => 'admin'])->call('create')->assertHasFormErrors(['name']);
        Livewire::test(CreateRole::class)->fillForm(['name' => 'coach'])->call('create')->assertHasFormErrors(['name']);
        $this->get('/admin/roles/'.Role::findByName(Access::ADMIN)->id.'/edit')->assertForbidden();
        Livewire::test(ListRoles::class)
            ->assertTableActionHidden('delete', Role::findByName(Access::ADMIN))
            ->assertTableActionHidden('edit', Role::findByName(Access::ADMIN))
            ->assertTableActionVisible('delete', $coach);
        expect(Role::query()->where('name', Access::ADMIN)->exists())->toBeTrue();

        Livewire::test(ListRoles::class)->callTableAction('delete', $coach);
        expect(Role::query()->where('name', 'coach')->exists())->toBeFalse()
            ->and(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe([AuditLog::ROLE_SAVED, AuditLog::ROLE_SAVED, AuditLog::ROLE_DELETED])
            ->and(AuditLog::query()->pluck('actor_id')->unique()->all())->toBe([$admin->id]);
    });

    it('turns the old admin switch into the Admin role, with the admin command', function (): void {
        $user = candidate();

        $this->artisan('careercraft:admin', ['email' => $user->email])->assertSuccessful();
        expect($user->fresh()->hasRole(Access::ADMIN))->toBeTrue()
            ->and($user->fresh()->can(Access::ROLES))->toBeTrue()
            ->and(Schema::hasColumn('users', 'is_admin'))->toBeFalse();
    });
});

describe('The audit log', function (): void {
    it('shows what the team did, newest first, in words', function (): void {
        $admin = signedInAdmin();
        $user = candidate();
        AuditLog::record(AuditLog::PLAN_CHANGED, $user, ['from' => 'free', 'to' => 'lifetime']);
        $this->travel(1)->minutes();
        AuditLog::record(AuditLog::ROLES_CHANGED, $user, ['from' => [], 'to' => [Access::SUPPORT]]);
        [$plan, $roles] = AuditLog::query()->orderBy('id')->get()->all();

        Livewire::test(ListAuditLogs::class)
            ->assertCanSeeTableRecords([$roles, $plan], inOrder: true)
            ->assertTableColumnStateSet('action', AuditLog::PLAN_CHANGED, $plan)
            ->assertSee('Changed a plan')
            ->assertSee('Free → Lifetime')
            ->assertSee('– → Support')
            ->assertSee("{$user->name} ({$user->email})")
            ->assertSee($admin->email)
            ->filterTable('action', AuditLog::ROLES_CHANGED)
            ->assertCanSeeTableRecords([$roles])
            ->assertCanNotSeeTableRecords([$plan]);
    });

    it('can only be read', function (): void {
        signedInAdmin();
        AuditLog::record(AuditLog::PLAN_CHANGED, candidate(), ['from' => 'free', 'to' => 'pro']);

        expect(AuditLogResource::canCreate())->toBeFalse()
            ->and(AuditLogResource::canEdit(AuditLog::query()->sole()))->toBeFalse()
            ->and(AuditLogResource::canDelete(AuditLog::query()->sole()))->toBeFalse()
            ->and(array_keys(AuditLogResource::getPages()))->toBe(['index']);
    });
});
