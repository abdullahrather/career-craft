<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property string $locale
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $two_factor_confirmed_at
 * @property int $follow_up_days How many quiet days in Applied before a follow-up is suggested.
 * @property bool $reminder_emails
 * @property int|null $apply_resume_id The CV the apply queue tailors from.
 * @property string $apply_tone The tone of the apply queue's letters.
 * @property int|null $weekly_goal How many applications a week the person aims for.
 * @property string $plan free, pro or lifetime: see config/plans.php. A Pro subscription paid through Stripe is on top of this (see Plans::of).
 * @property string|null $ai_consent_to The outside AI provider the person allowed their text to go to (AiSettings::destination).
 * @property Carbon|null $ai_consent_at When they allowed it.
 *
 * Roles (Access::ADMIN, Access::SUPPORT and any made in the admin panel) are given with
 * `php artisan careercraft:admin` or in the panel, never by people themselves.
 */
#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
final class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasApiTokens, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /** The database default, so a new account has it before it is saved and reloaded. */
    protected $attributes = [
        'follow_up_days' => 7,
        'reminder_emails' => true,
        'apply_tone' => 'formal',
        'plan' => 'free',
    ];

    /** Whether the person is on the team: they have a role, which opens the admin panel. */
    public function isStaff(): bool
    {
        return $this->roles->isNotEmpty();
    }

    /** The team opens the admin panel; each part of it checks its own permission. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    /** @return HasMany<SupportTicket, $this> */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /** @return HasMany<AiUsage, $this> */
    public function aiUsages(): HasMany
    {
        return $this->hasMany(AiUsage::class);
    }

    /** @return HasMany<SocialAccount, $this> */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /** @return HasMany<Resume, $this> */
    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class)->latest('updated_at');
    }

    /** @return HasMany<CoverLetter, $this> Newest first. */
    public function coverLetters(): HasMany
    {
        return $this->hasMany(CoverLetter::class)->latest('id');
    }

    /** @return HasMany<JobPost, $this> */
    public function jobPosts(): HasMany
    {
        return $this->hasMany(JobPost::class)->latest('id');
    }

    /** @return HasMany<FollowedBoard, $this> */
    public function followedBoards(): HasMany
    {
        return $this->hasMany(FollowedBoard::class)->orderBy('name');
    }

    /** @return HasMany<DismissedListing, $this> */
    public function dismissedListings(): HasMany
    {
        return $this->hasMany(DismissedListing::class);
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return HasOne<Mailbox, $this> */
    public function mailbox(): HasOne
    {
        return $this->hasOne(Mailbox::class);
    }

    /** @return HasOne<MailAccount, $this> */
    public function mailAccount(): HasOne
    {
        return $this->hasOne(MailAccount::class);
    }

    /** @return HasMany<ApplyQueueItem, $this> Newest first. */
    public function applyQueueItems(): HasMany
    {
        return $this->hasMany(ApplyQueueItem::class)->latest('id');
    }

    /** @return HasMany<SavedSearch, $this> */
    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class)->latest('id');
    }

    /** @return HasOne<Profile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /** The career profile, created empty on first use with the account's email. */
    public function careerProfile(): Profile
    {
        return $this->profile()->firstOrCreate([], ['email' => $this->email]);
    }

    /** @return HasOne<Portfolio, $this> */
    public function portfolio(): HasOne
    {
        return $this->hasOne(Portfolio::class);
    }

    /** Emails and other notifications go out in the person's language. */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'follow_up_days' => 'integer',
            'weekly_goal' => 'integer',
            'reminder_emails' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'ai_consent_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
