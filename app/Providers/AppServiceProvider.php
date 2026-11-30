<?php

declare(strict_types=1);

namespace App\Providers;

use App\Admin\Access;
use App\Inbox\MailReader;
use App\Inbox\ProviderReader;
use App\Mail\GmailTransport;
use App\Mail\OutlookTransport;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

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
        // Admins may do everything, including what later permissions allow (see App\Admin\Access).
        // Accounts become admins with `php artisan careercraft:admin`, or in the admin panel.
        Gate::before(fn (User $user): ?bool => $user->hasRole(Access::ADMIN) ? true : null);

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
