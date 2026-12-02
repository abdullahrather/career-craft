<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Account\AccountDeletion;
use App\Account\DataExport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A copy of all of an account's data, and deleting the account (GDPR articles 15, 17 and 20).
 * Only the person themselves: coaches are kept out of settings paths already, and an admin
 * signed in as someone is refused here.
 */
final class AccountController
{
    public function export(Request $request): BinaryFileResponse
    {
        $user = $this->owner($request);

        return response()->download(DataExport::zip($user), 'careercraft-data-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->owner($request);
        $request->validateWithBag('deleteAccount', [
            'confirm_email' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                if (! is_string($value) || mb_strtolower(trim($value)) !== mb_strtolower($user->email)) {
                    $fail(__('Type your email address exactly as it is shown.'));
                }
            }],
        ]);

        try {
            AccountDeletion::delete($user);
        } catch (ApiErrorException) {
            return back()->with('error', __('Payments could not be reached, so nothing was deleted. Please try again in a moment.'));
        }

        // Not logout(): it saves a new "remember me" token on the user, which would put the
        // deleted row back. The account's other sessions went with it.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('Your account and all its data have been deleted.'));
    }

    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($request->session()->has(ImpersonationController::SESSION_KEY), 403);

        return $user;
    }
}
