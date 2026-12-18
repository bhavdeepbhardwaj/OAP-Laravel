<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordChangeRequest;
use App\Services\PasswordChangeService;
use App\Services\RsaEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

        $keyId = (string) Str::uuid();

        $passwordChangeKeys = session()->get(
            'password_change_private_keys',
            []
        );

        // Remove expired entries.
        $passwordChangeKeys = array_filter(
            $passwordChangeKeys,
            function ($item) {
                return is_array($item)
                    && isset($item['expires_at'])
                    && $item['expires_at'] >= time();
            }
        );

        // Keep maximum 4 active keys.
        if (count($passwordChangeKeys) >= 4) {
            $passwordChangeKeys = array_slice(
                $passwordChangeKeys,
                -3,
                null,
                true
            );
        }

        $passwordChangeKeys[$keyId] = [
            'private_key' => $keys['private_key'],
            'expires_at' => time() + 300,
        ];

        session()->put(
            'password_change_private_keys',
            $passwordChangeKeys
        );

        return view('auth.change-password', [
            'publicKey' => $keys['public_key'],
            'keyId' => $keyId,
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

        $keyId = $request->input('key_id');

        $passwordChangeKeys = $request->session()->get(
            'password_change_private_keys',
            []
        );

        $keyData = $passwordChangeKeys[$keyId] ?? null;

        // Consume only this tab's key.
        unset($passwordChangeKeys[$keyId]);

        $request->session()->put(
            'password_change_private_keys',
            $passwordChangeKeys
        );

        if (
            ! is_array($keyData)
            || ! isset($keyData['private_key'], $keyData['expires_at'])
            || ! is_string($keyData['private_key'])
            || ! is_numeric($keyData['expires_at'])
            || time() >= (int) $keyData['expires_at']
        ) {
            throw ValidationException::withMessages([
                'current_password' =>
                    'Password change session expired. Please refresh and try again.',
            ]);
        }

        $privateKey = $keyData['private_key'];

        try {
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
                'current_password' =>
                    'Unable to decrypt password. Please refresh and try again.',
            ]);
        }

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
            ->with(
                'status',
                'Password changed successfully. Please login again.'
            );
    }
}
