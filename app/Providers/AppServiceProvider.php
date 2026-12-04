<?php

declare(strict_types=1);

namespace App\Providers;

use App\Admin\Access;
use App\Admin\Flags;
use App\Inbox\MailReader;
use App\Inbox\ProviderReader;
use App\Mail\GmailTransport;
use App\Mail\OutlookTransport;
use App\Models\MailAccount;
use App\Models\User;
use App\Support\EncryptedFilesystem;
use App\Workspaces\Coaching;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;
use Laravel\Pennant\Feature;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use League\Flysystem\Filesystem;
use Livewire\Component;

use function Livewire\on;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Employers' replies are read from the candidate's mailbox, over IMAP or through Gmail.
        $this->app->bind(MailReader::class, ProviderReader::class);

        // The webhook route is the app's own (routes/web.php), so it can refuse unsigned requests.
        Cashier::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The documents disk: Laravel's local disk, with every file encrypted on the way in.
        Storage::extend('encrypted-local', function (Application $app, array $config): LocalFilesystemAdapter {
            $local = Storage::createLocalDriver($config);
            $adapter = new EncryptedFilesystem($local->getAdapter(), $app->make('encrypter'));

            return new LocalFilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
        // Uploads are read straight from disk while they're checked, so they wait unencrypted.
        config(['livewire.temporary_file_upload.disk' => 'plain']);

        // A broad limit on every page and Livewire request, per person (or address before
        // signing in), and a tight one on the forms that check passwords or send emails.
        RateLimiter::for('web', fn (Request $request): Limit => Limit::perMinute(300)->by($request->user() instanceof User ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));
        RateLimiter::for('account-forms', fn (Request $request): Limit => Limit::perMinute(10)->by($request->path().'|'.$request->ip()));

        // Admins may do everything, including what later permissions allow (see App\Admin\Access).
        // Accounts become admins with `php artisan careercraft:admin`, or in the admin panel.
        Gate::before(fn (User $user): ?bool => $user->hasRole(Access::ADMIN) ? true : null);
        // Pulse's own rule lets anyone in while APP_ENV is local.
        Gate::define('viewPulse', fn (User $user): bool => $user->can(Access::OPERATIONS));

        // Parts of the app the team can switch off (see App\Admin\Flags). A part that is off answers "not found".
        foreach (array_keys(Flags::features()) as $feature) {
            Feature::define($feature, fn (?User $user): bool => Flags::allows($feature, $user));
        }
        EnsureFeaturesAreActive::whenInactive(fn (): never => abort(404));

        // A coach in a candidate's account can't use its settings components, however they are sent.
        on('mount', fn (Component $component) => Coaching::guard($component));
        on('hydrate', fn (Component $component) => Coaching::guard($component));

        // Applications sent through a candidate's Gmail or Outlook, with their permission.
        Mail::extend('gmail', fn (array $config): GmailTransport => new GmailTransport(self::account($config)));
        Mail::extend('outlook', fn (array $config): OutlookTransport => new OutlookTransport(self::account($config)));

        // Stripe works out VAT on each payment, and asks businesses for their VAT number.
        Cashier::calculateTaxes();
    }

    /** @param  array<array-key, mixed>  $config */
    private static function account(array $config): MailAccount
    {
        $account = $config['account'] ?? null;
        abort_unless($account instanceof MailAccount, 500);

        return $account;
    }
}
