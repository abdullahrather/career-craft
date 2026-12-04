<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Models\User;
use Spatie\Permission\Models\Role;

it('opens Pulse only to those allowed to see how the app is running, on a local machine too', function (): void {
    // Pulse on its own lets anyone in while APP_ENV is local, which is how the app runs here.
    $this->app['env'] = 'local';

    $this->get('/pulse')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/pulse')->assertForbidden();

    $support = User::factory()->create();
    $support->assignRole(Access::SUPPORT);
    $this->actingAs($support)->get('/pulse')->assertForbidden();

    $operator = User::factory()->create();
    $operator->assignRole(Role::create(['name' => 'operator', 'guard_name' => 'web'])->givePermissionTo(Access::OPERATIONS));
    $this->actingAs($operator)->get('/pulse')->assertOk()->assertSee('Laravel Pulse</title>', false);

    $admin = User::factory()->create();
    $admin->assignRole(Access::ADMIN);
    $this->actingAs($admin)->get('/pulse')->assertOk();
});

it('links to Pulse from the admin panel for those allowed', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(Access::ADMIN);
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('How the app is running')->assertSee(route('pulse'));

    $support = User::factory()->create();
    $support->assignRole(Access::SUPPORT);
    $this->actingAs($support)->get('/admin')->assertOk()->assertDontSee('How the app is running');
});
