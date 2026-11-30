<?php

declare(strict_types=1);

use App\Admin\Access;
use App\Admin\Presence;
use App\Filament\Widgets\OnlineNow;
use App\Http\Controllers\ImpersonationController;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Broadcasting to a Reverb server, as .env sets it up for "Online now". */
function useReverb(): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
        'broadcasting.connections.reverb.options.host' => 'reverb',
        'broadcasting.connections.reverb.options.port' => 8080,
        'broadcasting.connections.reverb.options.scheme' => 'http',
    ]);
    // The app booted with the null broadcaster, so the channel goes onto Reverb's again.
    require base_path('routes/channels.php');
}

function staffWith(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

describe('Joining "Online now"', function (): void {
    it('happens for signed-in people once Reverb is set up, but not while an admin is signed in as someone', function (): void {
        expect(Presence::joins())->toBeFalse();
        useReverb();
        expect(Presence::joins())->toBeFalse();

        $this->actingAs(candidate());
        expect(Presence::joins())->toBeTrue();

        session()->put(ImpersonationController::SESSION_KEY, 1);
        expect(Presence::joins())->toBeFalse();
    });

    it('lets a signed-in person into the presence channel with only their account number', function (): void {
        useReverb();
        $user = candidate();

        $response = $this->actingAs($user)->post('/broadcasting/auth', ['channel_name' => 'presence-online', 'socket_id' => '1234.5678'])->assertOk();

        $channelData = json_decode((string) $response->json('channel_data'), true);
        expect($channelData)->toBe(['user_id' => (string) $user->id, 'user_info' => ['id' => $user->id]])
            ->and($response->json('auth'))->toStartWith('test-key:');
    });

    it('lets the admin panel listen to its own notifications, and nobody else\'s', function (): void {
        useReverb();
        $user = candidate();
        $this->actingAs($user);

        $this->post('/broadcasting/auth', ['channel_name' => 'private-App.Models.User.'.$user->id, 'socket_id' => '1234.5678'])->assertOk();
        $this->post('/broadcasting/auth', ['channel_name' => 'private-App.Models.User.'.($user->id + 1), 'socket_id' => '1234.5678'])->assertForbidden();
    });

    it('keeps visitors out of the channel', function (): void {
        useReverb();

        $this->post('/broadcasting/auth', ['channel_name' => 'presence-online', 'socket_id' => '1234.5678'])->assertForbidden();
    });
});

describe('The "Online now" widget', function (): void {
    it('says when live presence is off', function (): void {
        $this->actingAs(staffWith(Access::ADMIN));
        Filament::setCurrentPanel('admin');

        Livewire::test(OnlineNow::class)->assertSee('Live presence is off.');
    });

    it('names the people online for those who may see the figures', function (): void {
        useReverb();
        $this->actingAs(staffWith(Access::ADMIN));
        Filament::setCurrentPanel('admin');
        $zoe = User::factory()->create(['name' => 'Zoe Weber', 'email' => 'zoe@example.com']);
        $anna = User::factory()->create(['name' => 'Anna Brandt', 'email' => 'anna@example.com']);

        Livewire::test(OnlineNow::class)
            ->assertSee('Connecting to the live server…')
            ->call('names', [$zoe->id, $anna->id, 'not a number'])
            ->assertReturned([
                ['id' => $anna->id, 'name' => 'Anna Brandt', 'email' => 'anna@example.com'],
                ['id' => $zoe->id, 'name' => 'Zoe Weber', 'email' => 'zoe@example.com'],
            ]);
    });

    it('lists at most fifty by name', function (): void {
        useReverb();
        $this->actingAs(staffWith(Access::ADMIN));
        Filament::setCurrentPanel('admin');
        $ids = User::factory()->count(OnlineNow::MAX_NAMES + 5)->create()->modelKeys();

        $names = Livewire::test(OnlineNow::class)->call('names', $ids)->effects['returns'][0] ?? [];

        expect($names)->toHaveCount(OnlineNow::MAX_NAMES);
    });

    it('gives no names to anyone else', function (): void {
        $this->actingAs(staffWith(Access::SUPPORT));
        Filament::setCurrentPanel('admin');

        expect(OnlineNow::canView())->toBeFalse();
        expect(fn () => (new OnlineNow)->names([1]))->toThrow(HttpException::class);
    });
});
