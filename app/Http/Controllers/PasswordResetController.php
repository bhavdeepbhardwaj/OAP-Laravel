<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UsersPasswordHistory;
use App\Services\PasswordHashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;


class PasswordResetController extends Controller
{
    /**
     * Display forgot password form.
     */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Send password reset link.
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            Password::sendResetLink([
                'email' => $request->input('email'),
            ]);
        } catch (Throwable $e) {
            Log::error('Password reset email delivery failed.', [
                'exception' => get_class($e),
            ]);
        }

        // Same response whether email exists or not.
        return back()->with(
            'status',
            'If an account exists with this email address, a password reset link will be sent.'
        );
    }

    /**
     * Display reset password form.
     */
    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Reset account password.
     */
    // public function resetPassword(
    //     Request $request,
    //     PasswordHashService $passwordHashService
    // ) {
    //     $request->validate([
    //         'token' => ['required', 'string'],
    //         'email' => ['required', 'email', 'max:255'],
    //         'password' => [
    //             'required',
    //             'string',
    //             'confirmed',
    //             'min:8',
    //             'max:16',
    //             'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,16}$/',
    //         ],
    //     ]);

    //     $status = Password::reset(
    //         $request->only('email', 'password', 'password_confirmation', 'token'),
    //         function (User $user, string $password) use ($passwordHashService) {

    //             DB::transaction(function () use (
    //                 $user,
    //                 $password,
    //                 $passwordHashService
    //             ) {
    //                 // Lock user to prevent concurrent password resets.
    //                 $lockedUser = User::whereKey($user->id)
    //                     ->lockForUpdate()
    //                     ->firstOrFail();

    //                 // Check last 3 password hashes.
    //                 $history = UsersPasswordHistory::where(
    //                     'user_id',
    //                     $lockedUser->id
    //                 )
    //                     ->orderByDesc('id')
    //                     ->limit(3)
    //                     ->get();

    //                 if ($passwordHashService->matchesHistory(
    //                     $password,
    //                     $history
    //                 )) {
    //                     throw ValidationException::withMessages([
    //                         'password' => 'You cannot reuse any of your last 3 passwords.',
    //                     ]);
    //                 }

    //                 $newHash = $passwordHashService->hash($password);

    //                 $lockedUser->forceFill([
    //                     'password' => $newHash,
    //                     'password_status' => 'Changed',
    //                     'force_password_change' => false,
    //                     'password_reset_on' => now(),
    //                     'remember_token' => Str::random(60),
    //                 ])->save();

    //                 // Revoke all existing authenticated sessions for this user.
    //                 DB::table('sessions')
    //                     ->where('user_id', $lockedUser->id)
    //                     ->delete();

    //                 UsersPasswordHistory::create([
    //                     'user_id' => $lockedUser->id,
    //                     'password' => $newHash,
    //                 ]);
    //             });
    //         }
    //     );

    //     if ($status === Password::PASSWORD_RESET) {
    //         return redirect()
    //             ->route('login')
    //             ->with('success', 'Your password has been reset successfully. Please login with your new password.');
    //     }

    //     return back()
    //         ->withInput($request->only('email'))
    //         ->withErrors([
    //             'email' => __($status),
    //         ]);
    // }


    public function resetPassword(
        Request $request,
        PasswordHashService $passwordHashService
    ) {

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                'max:16',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,16}$/',
            ],
        ]);

        $broker = Password::broker('users');
        $tokenRepository = $broker->getRepository();

        $connection = $tokenRepository->getConnection();

        $tokenTable = config('auth.passwords.users.table');

        $status = $connection->transaction(function () use (
            $request,
            $broker,
            $tokenRepository,
            $connection,
            $tokenTable,
            $passwordHashService
        ) {
            // Retrieve the account using Laravel's configured user provider.
            $user = $broker->getUser([
                'email' => $request->input('email'),
            ]);

            if (!$user instanceof User) {
                return Password::INVALID_USER;
            }

            // Lock the reset-token row first.
            // A concurrent request using the same token must wait here.
            $tokenRecord = $connection->table($tokenTable)
                ->where('email', $user->getEmailForPasswordReset())
                ->lockForUpdate()
                ->first();

            if (!$tokenRecord || !$tokenRepository->exists(
                $user,
                $request->input('token')
            )) {
                return Password::INVALID_TOKEN;
            }

            // Lock the user record after acquiring the token lock.
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedUser) {
                return Password::INVALID_USER;
            }

            // Check the last 3 password hashes.
            $history = UsersPasswordHistory::where(
                'user_id',
                $lockedUser->id
            )
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            if ($passwordHashService->matchesHistory(
                $request->input('password'),
                $history
            )) {
                throw ValidationException::withMessages([
                    'password' => 'You cannot reuse any of your last 3 passwords.',
                ]);
            }

            $newHash = $passwordHashService->hash(
                $request->input('password')
            );

            $lockedUser->forceFill([
                'password' => $newHash,
                'password_status' => 'Changed',
                'force_password_change' => false,
                'password_reset_on' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            // Revoke all existing authenticated sessions.
            $connection->table('sessions')
                ->where('user_id', $lockedUser->id)
                ->delete();

            // Save password history.
            UsersPasswordHistory::create([
                'user_id' => $lockedUser->id,
                'password' => $newHash,
            ]);

            // Delete the token INSIDE the same transaction.
            $tokenRepository->delete($lockedUser);

            return Password::PASSWORD_RESET;
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with(
                    'success',
                    'Your password has been reset successfully. Please login with your new password.'
                );
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => __($status),
            ]);
    }
}
