<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordChangeRequest;
use App\Services\PasswordChangeService;
use App\Services\RsaEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PasswordController extends Controller
{
    /**
     * Display the password change form.
     */
    public function showChangePassword(RsaEncryptionService $rsa)
    {
        $keys = $rsa->generateKeyPair();

        // Store private key in the authenticated session.
        session([
            'password_change_private_key' => $keys['private_key'],
        ]);

        return view('auth.change-password', [
            'publicKey' => $keys['public_key'],
        ]);
    }

    /**
     * Decrypt and update the user's password.
     */
    public function update(
        PasswordChangeRequest $request,
        RsaEncryptionService $rsa,
        PasswordChangeService $passwordChangeService
    ): RedirectResponse {

        // Consume the private key only once.
        $privateKey = $request->session()->pull(
            'password_change_private_key'
        );

        if (! is_string($privateKey) || $privateKey === '') {
            throw ValidationException::withMessages([
                'current_password' => 'Password change session expired. Please try again.',
            ]);
        }

        try {
            // Decrypt all three password fields.
            $currentPassword = $rsa->decrypt(
                $request->input('current_password'),
                $privateKey
            );

            $newPassword = $rsa->decrypt(
                $request->input('new_password'),
                $privateKey
            );

            $confirmPassword = $rsa->decrypt(
                $request->input('new_password_confirmation'),
                $privateKey
            );

        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'current_password' => 'Unable to decrypt password. Please refresh and try again.',
            ]);
        }

        // Pass decrypted plaintext passwords to the service.
        $passwordChangeService->changePassword(
            $request->user(),
            [
                'current_password' => $currentPassword,
                'new_password' => $newPassword,
                'new_password_confirmation' => $confirmPassword,
            ]
        );

        // Force logout after successful password change.
        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Password changed successfully. Please login again.');
    }
}
