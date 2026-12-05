<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Livewire;
use Livewire\Livewire as LivewireTest;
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

it('shows every card again from the cache, which keeps values serialized as Redis does', function (): void {
    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
    $admin = User::factory()->create();
    $admin->assignRole(Access::ADMIN);
    $now = now()->getTimestamp();
    $bucket = $now - $now % 60;
    foreach (['user_request' => $admin->id, 'queued' => 'redis:default', 'processed' => 'redis:default', 'exception' => json_encode(['RuntimeException', 'app/Jobs/ReadCv.php:40']), 'slow_query' => json_encode(['select 1', 'app/Models/User.php:10']), 'slow_request' => json_encode(['GET', '/dashboard', 'Closure']), 'slow_job' => 'App\\Jobs\\ReadCv', 'slow_outgoing_request' => json_encode(['GET', 'https://api.example.com']), 'cache_hit' => 'key', 'cache_miss' => 'key'] as $type => $key) {
        DB::table('pulse_aggregates')->insert(['bucket' => $bucket, 'period' => 60, 'type' => $type, 'key' => (string) $key, 'aggregate' => 'count', 'value' => 3, 'count' => null]);
        DB::table('pulse_aggregates')->insert(['bucket' => $bucket, 'period' => 60, 'type' => $type, 'key' => (string) $key, 'aggregate' => 'max', 'value' => 1500, 'count' => null]);
        // What the recorders write alongside the totals.
        DB::table('pulse_entries')->insert(['timestamp' => $now, 'type' => $type, 'key' => (string) $key, 'value' => 1500]);
    }
    DB::table('pulse_values')->insert(['timestamp' => $now, 'type' => 'system', 'key' => 'web-1', 'value' => json_encode(['name' => 'web-1', 'cpu' => 12, 'memory_used' => 2048, 'memory_total' => 8192, 'storage' => [['directory' => '/', 'total' => 100000, 'used' => 40000]]])]);

    foreach ([Livewire\Servers::class, Livewire\Usage::class, Livewire\Queues::class, Livewire\Cache::class, Livewire\SlowQueries::class, Livewire\Exceptions::class, Livewire\SlowRequests::class, Livewire\SlowJobs::class, Livewire\SlowOutgoingRequests::class] as $card) {
        // The second time comes from the cache.
        LivewireTest::withoutLazyLoading()->actingAs($admin)->test($card)->assertOk();
        LivewireTest::withoutLazyLoading()->actingAs($admin)->test($card)->assertOk();
    }
});
