<?php

declare(strict_types=1);

use App\Admin\Flags;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CoachingController;
use App\Http\Controllers\GmailConnectController;
use App\Http\Controllers\GmailMailboxController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OutlookConnectController;
use App\Http\Controllers\OutlookMailboxController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\SetPasswordController;
use App\Http\Controllers\ShareLinkController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\StripeWebhookController;
use App\Models\HelpArticle;
use App\Models\ProductUpdate;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Content;
use App\Workspaces\Coaching;
use App\Workspaces\ProgressReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Symfony\Component\HttpFoundation\StreamedResponse;

Route::view('/', 'home')->name('home');

Route::post('/locale', LocaleController::class)->name('locale');

// The help center and the updates page, open to everyone, in the visitor's language or else English.
Route::get('/help', function (): View {
    $locale = Content::locale(HelpArticle::visible());

    return view('help.index', ['articles' => HelpArticle::visible()->where('locale', $locale)->orderBy('title')->get()]);
})->name('help');
Route::get('/help/{slug}', function (string $slug): View {
    // A shared link opens in the visitor's language when the article has it there.
    $article = HelpArticle::visible()->where('slug', $slug)->orderByRaw('locale = ? desc', [app()->getLocale()])->firstOrFail();

    return view('help.show', ['article' => $article]);
})->where('slug', '[a-z0-9-]+')->name('help.show');
Route::get('/updates', function (): View {
    $locale = Content::locale(ProductUpdate::visible());

    return view('updates', ['updates' => ProductUpdate::visible()->where('locale', $locale)->orderByDesc('published_on')->orderByDesc('id')->simplePaginate(20)]);
})->name('updates');

// Sign in with Google or GitHub, or connect one from the settings page.
Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])->name('social.callback');

// Public portfolio pages, for anyone with the address, while portfolios are switched on.
Route::middleware(EnsureFeaturesAreActive::using(Flags::PORTFOLIO))->group(function (): void {
    Route::get('/p/{slug}', [PortfolioController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('portfolio.show');
    Route::get('/p/{slug}/photo', [PortfolioController::class, 'photo'])->where('slug', '[a-z0-9-]+')->name('portfolio.photo');
    Route::get('/p/{slug}/cv.pdf', [PortfolioController::class, 'cv'])->where('slug', '[a-z0-9-]+')->name('portfolio.cv');
});

// A CV shared through a private link; each open is counted for its owner.
Route::get('/cv/{token}', [ShareLinkController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->name('share-links.show');

// Stripe confirms payments and subscription changes here, signed with STRIPE_WEBHOOK_SECRET.
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');

// Back from signing in as someone. Outside "verified": an admin helping someone who hasn't
// confirmed their email yet would otherwise be stuck on the confirmation page.
Route::post('/impersonation/stop', [ImpersonationController::class, 'stop'])->middleware('auth')->name('impersonation.stop');
// Back from a candidate's account to the workspace.
Route::post('/workspace/back', [CoachingController::class, 'back'])->middleware('auth')->name('coaching.back');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/settings', 'settings')->name('settings');
    // A link with a code, such as from a marketplace deal: after signing up or in, the code waits in the plan card.
    Route::get('/redeem', fn (Request $request) => redirect(route('settings', array_filter(['code' => is_string($request->query('code')) ? mb_substr($request->query('code'), 0, 40) : null])).'#plan'))->name('redeem');
    // Paying for a plan through Stripe.
    Route::post('/billing/checkout/{plan}', [BillingController::class, 'checkout'])->whereIn('plan', ['pro', 'lifetime'])->name('billing.checkout');
    Route::get('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::get('/billing/done', [BillingController::class, 'done'])->name('billing.done');
    // Sending applications through the candidate's Gmail or Outlook, with their permission.
    Route::get('/settings/mail/gmail', [GmailConnectController::class, 'redirect'])->name('mail.gmail');
    Route::get('/settings/mail/gmail/callback', [GmailConnectController::class, 'callback'])->name('mail.gmail.callback');
    Route::get('/settings/mail/outlook', [OutlookConnectController::class, 'redirect'])->name('mail.outlook');
    Route::get('/settings/mail/outlook/callback', [OutlookConnectController::class, 'callback'])->name('mail.outlook.callback');
    // Reading the candidate's Gmail or Outlook for employers' replies, with read-only permission.
    Route::get('/settings/mailbox/gmail', [GmailMailboxController::class, 'redirect'])->name('mailbox.gmail');
    Route::get('/settings/mailbox/gmail/callback', [GmailMailboxController::class, 'callback'])->name('mailbox.gmail.callback');
    Route::get('/settings/mailbox/outlook', [OutlookMailboxController::class, 'redirect'])->name('mailbox.outlook');
    Route::get('/settings/mailbox/outlook/callback', [OutlookMailboxController::class, 'callback'])->name('mailbox.outlook.callback');
    Route::view('/profile', 'profile')->name('profile');
    Route::view('/profile/import', 'profile-import')->name('profile.import');
    Route::view('/portfolio', 'portfolio.edit')->middleware(EnsureFeaturesAreActive::using(Flags::PORTFOLIO))->name('portfolio');

    Route::view('/resumes', 'resumes.index')->name('resumes');
    Route::get('/resumes/{id}', [ResumeController::class, 'edit'])->whereNumber('id')->name('resumes.edit');
    Route::get('/resumes/{id}/preview', [ResumeController::class, 'preview'])->whereNumber('id')->name('resumes.preview');
    Route::view('/resumes/compare', 'resumes.compare')->name('resumes.compare');
    Route::get('/resume-versions/{id}/{format}', [ResumeController::class, 'download'])->whereNumber('id')->whereIn('format', ['pdf', 'docx'])->name('resume-versions.download');

    Route::view('/jobs', 'jobs.index')->name('jobs');
    Route::get('/jobs/{id}', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('jobs.show', ['post' => $user->jobPosts()->findOrFail($id)]);
    })->whereNumber('id')->name('jobs.show');

    Route::view('/discover', 'discover')->middleware(EnsureFeaturesAreActive::using(Flags::DISCOVER))->name('discover');

    Route::view('/apply-queue', 'apply-queue.index')->middleware(EnsureFeaturesAreActive::using(Flags::APPLY_QUEUE))->name('apply-queue');
    Route::get('/apply-queue/{id}', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('apply-queue.review', ['item' => $user->applyQueueItems()->findOrFail($id)]);
    })->whereNumber('id')->middleware(EnsureFeaturesAreActive::using(Flags::APPLY_QUEUE))->name('apply-queue.review');

    Route::view('/applications', 'applications.index')->name('applications');
    Route::view('/support', 'support.index')->name('support');
    Route::view('/workspace', 'workspace')->name('workspace');
    Route::get('/workspace/report', function (): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        $workspace = Coaching::workspaceOf($user);
        abort_if($workspace === null, 403);

        return view('workspace-report', ['workspace' => $workspace, 'rows' => ProgressReport::rows($workspace)]);
    })->name('workspace.report');
    // The logo of the signed-in person's own workspace, so no one asks for another's.
    Route::get('/workspace/logo', function (): StreamedResponse {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        $path = Workspace::brandFor($user)?->logo_path;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, max-age=31536000, immutable']);
    })->name('workspace.logo');
    Route::post('/workspace/candidates/{candidate}/open', [CoachingController::class, 'open'])->whereNumber('candidate')->name('coaching.open');
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('invitations.show');
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->where('token', '[A-Za-z0-9]{40}')->name('invitations.accept');
    Route::post('/invitations/{token}/decline', [InvitationController::class, 'decline'])->where('token', '[A-Za-z0-9]{40}')->name('invitations.decline');
    Route::get('/support/{id}', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('support.show', ['ticket' => $user->supportTickets()->findOrFail($id)]);
    })->whereNumber('id')->name('support.show');
    Route::get('/insights', InsightsController::class)->middleware(EnsureFeaturesAreActive::using(Flags::INSIGHTS))->name('insights');
    Route::get('/applications/{id}', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('applications.show', ['application' => $user->applications()->findOrFail($id)]);
    })->whereNumber('id')->name('applications.show');
    Route::get('/applications/{id}/practice', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('applications.practice', ['application' => $user->applications()->findOrFail($id)]);
    })->whereNumber('id')->middleware(EnsureFeaturesAreActive::using(Flags::INTERVIEW_PREP))->name('applications.practice');
    Route::get('/applications/{id}/mock-interview', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('applications.mock-interview', ['application' => $user->applications()->findOrFail($id)]);
    })->whereNumber('id')->middleware(EnsureFeaturesAreActive::using(Flags::INTERVIEW_PREP))->name('applications.mock-interview');
    Route::get('/applications/{id}/brief', function (int $id): View {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('applications.brief', ['application' => $user->applications()->findOrFail($id)]);
    })->whereNumber('id')->name('applications.brief');
    // The copies of the CV and letter sent; only their owner gets them.
    Route::get('/applications/{id}/{document}', function (int $id, string $document): StreamedResponse {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        $application = $user->applications()->findOrFail($id);
        $path = $document === 'cv' ? $application->cv_path : $application->letter_path;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);
        $name = $document === 'cv' ? $application->cv_name : $application->letter_name;

        return Storage::disk('local')->download($path, (Str::slug((string) $name) ?: $document).'.pdf');
    })->whereNumber('id')->whereIn('document', ['cv', 'letter'])->name('applications.download');
    Route::get('/applications/{id}/interviews/{interview}.ics', function (int $id, int $interview): Response {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        $found = $user->applications()->findOrFail($id)->interviews()->findOrFail($interview);

        return response($found->ics(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="interview-'.$found->starts_at->format('Y-m-d').'.ics"',
        ]);
    })->whereNumber(['id', 'interview'])->name('applications.interview');

    Route::get('/letters/{id}', [LetterController::class, 'edit'])->whereNumber('id')->name('letters.edit');
    Route::get('/letters/{id}/preview', [LetterController::class, 'preview'])->whereNumber('id')->name('letters.preview');
    Route::get('/letters/{id}/pdf/{with}', [LetterController::class, 'download'])->whereNumber('id')->whereIn('with', ['letter', 'cv'])->name('letters.download');

    Route::view('/admin/ai', 'admin.ai')->middleware('can:settings.manage')->name('admin.ai');

    // An admin signing in as someone to help them: a signed link from the admin panel, after confirming their password.
    Route::get('/admin/impersonate/{user}', [ImpersonationController::class, 'start'])->whereNumber('user')->middleware(['can:users.impersonate', 'signed', 'password.confirm'])->name('impersonation.start');

    // The CV photo is private: only its owner sees it.
    Route::get('/profile/photo', function (): StreamedResponse {
        $user = request()->user();
        abort_unless($user instanceof User, 403);
        $path = $user->careerProfile()->photo_path;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, max-age=31536000, immutable']);
    })->name('profile.photo');

    Route::post('/settings/password', SetPasswordController::class)->name('password.set');
    Route::get('/settings/export', [AccountController::class, 'export'])->middleware('throttle:3,1')->name('account.export');
    Route::delete('/settings/account', [AccountController::class, 'destroy'])->name('account.destroy');

    // Only while another way in remains: a password or another connected account.
    Route::delete('/settings/connections/{provider}', function (string $provider): RedirectResponse {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        if ($user->password === null && $user->socialAccounts()->where('provider', '!=', $provider)->doesntExist()) {
            return back()->with('error', __('Set a password first, so you can still sign in.'));
        }
        $user->socialAccounts()->where('provider', $provider)->delete();

        return back()->with('status', __('Disconnected.'));
    })->name('social.disconnect');
});
