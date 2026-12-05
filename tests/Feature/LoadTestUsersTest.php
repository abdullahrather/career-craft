<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('makes signed-in-ready load-test accounts, and deletes them with their sessions and figures', function (): void {
    $lena = User::factory()->create(['email' => 'lena@example.com']);

    $this->artisan('careercraft:load-test-users', ['count' => 3])->assertSuccessful();
    $this->artisan('careercraft:load-test-users', ['count' => 3])->assertSuccessful();

    $accounts = User::query()->where('email', 'like', 'load-%@careercraft.test')->orderBy('id')->get();
    expect($accounts->pluck('email')->all())->toBe(['load-1@careercraft.test', 'load-2@careercraft.test', 'load-3@careercraft.test'])
        ->and($accounts->every(fn (User $user): bool => $user->hasVerifiedEmail() && Hash::check('load-test-password', $user->password)))->toBeTrue();

    $first = $accounts->first();
    DB::table('sessions')->insert(['id' => 'load-session', 'user_id' => $first->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);
    DB::table('pulse_aggregates')->insert(['bucket' => 0, 'period' => 60, 'type' => 'user_request', 'key' => (string) $first->id, 'aggregate' => 'count', 'value' => 9, 'count' => null]);
    DB::table('pulse_aggregates')->insert(['bucket' => 0, 'period' => 60, 'type' => 'user_request', 'key' => (string) $lena->id, 'aggregate' => 'count', 'value' => 4, 'count' => null]);

    $this->artisan('careercraft:load-test-users', ['--remove' => true])->expectsOutput('Deleted 3 load-test accounts.')->assertSuccessful();

    expect(User::query()->pluck('email')->all())->toBe(['lena@example.com'])
        ->and(DB::table('sessions')->count())->toBe(0)
        ->and(DB::table('pulse_aggregates')->pluck('key')->all())->toBe([(string) $lena->id]);
});

it('refuses to make load-test accounts in production', function (): void {
    $this->app['env'] = 'production';

    $this->artisan('careercraft:load-test-users')->assertFailed();

    expect(User::query()->count())->toBe(0);
});
