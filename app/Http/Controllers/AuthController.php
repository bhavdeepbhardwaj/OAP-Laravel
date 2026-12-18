<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\CaptchaService;
use App\Services\RsaEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AuthController extends Controller
{
    // public function showLogin(RsaEncryptionService $rsa)
    // {
    //     $keys = $rsa->generateKeyPair();

    //     session([
    //         'login_private_key' => $keys['private_key'],
    //     ]);

    //     return view('auth.login', [
    //         'publicKey' => $keys['public_key'],
    //     ]);
    // }

    public function showLogin(RsaEncryptionService $rsa)
    {
        $keys = $rsa->generateKeyPair();

        $keyId = (string) Str::uuid();

        $loginKeys = session()->get('login_private_keys', []);

        // Remove expired keys (5-minute validity).
        $loginKeys = array_filter($loginKeys, function ($item) {
            return isset($item['expires_at'])
                && $item['expires_at'] >= time();
        });

        // Keep only the latest 4 active login keys.
        if (count($loginKeys) >= 4) {
            $loginKeys = array_slice($loginKeys, -3, null, true);
        }

        $loginKeys[$keyId] = [
            'private_key' => $keys['private_key'],
            'expires_at' => time() + 300,
        ];

        session()->put('login_private_keys', $loginKeys);

        return view('auth.login', [
            'publicKey' => $keys['public_key'],
            'keyId' => $keyId,
        ]);
    }

    // public function captcha(CaptchaService $captcha)
    // {
    //     $image = $captcha->generate();

    //     return response($image, 200, [
    //         'Content-Type' => 'image/png',
    //         'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
    //         'Pragma' => 'no-cache',
    //     ]);
    // }

    public function captcha(Request $request, CaptchaService $captcha)
    {
        $keyId = $request->query('key_id');

        // Validate tab-specific login session.
        if (! is_string($keyId) || ! Str::isUuid($keyId)) {
            abort(404);
        }

        $loginKeys = $request->session()->get('login_private_keys', []);

        // Log::debug('CAPTCHA SESSION DEBUG', [
        //     'session_id' => $request->session()->getId(),
        //     'requested_key_id' => $keyId,
        //     'available_key_ids' => array_keys($loginKeys),
        //     'key_found' => isset($loginKeys[$keyId]),
        // ]);

        $keyData = $loginKeys[$keyId] ?? null;

        if (
            ! is_array($keyData) ||
            ! isset($keyData['private_key'], $keyData['expires_at']) ||
            $keyData['expires_at'] < time()
        ) {
            abort(404);
        }

        $image = $captcha->generate($keyId);

        // Log::debug('CAPTCHA IMAGE GENERATED', [
        //     'key_id' => $keyId,
        //     'image_size' => strlen($image),
        // ]);

        return response($image, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function authenticate(
        LoginRequest $request,
        CaptchaService $captcha,
        RsaEncryptionService $rsa
    ): RedirectResponse {

        $username = trim($request->input('username'));

        // Rate limit: maximum 5 failed attempts per minute
        // for a username and IP combination.
        $rateLimitKey = 'login:' . hash(
            'sha256',
            Str::lower($username) . '|' . $request->ip()
        );

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Too many login attempts. Please try again after '
                    . RateLimiter::availableIn($rateLimitKey)
                    . ' seconds.',
            ]);
        }

        // // Step 1: Verify CAPTCHA
        // if (! $captcha->verify($request->input('captcha'))) {

        // Step 1: Consume RSA private key before CAPTCHA verification.
        // $privateKey = $request->session()->pull('login_private_key');

        $loginKeys = $request->session()->get('login_private_keys', []);

        $keyData = $loginKeys[$request->input('key_id')] ?? null;

        // Consume this tab's key immediately.
        unset($loginKeys[$request->input('key_id')]);

        $request->session()->put('login_private_keys', $loginKeys);

        $privateKey = null;

        if (
            is_array($keyData)
            && isset($keyData['private_key'], $keyData['expires_at'])
            && $keyData['expires_at'] >= time()
        ) {
            $privateKey = $keyData['private_key'];
        }

        // Step 2: Verify CAPTCHA.
        if (! $captcha->verify($request->input('captcha'), $request->input('key_id'))) {

            $this->writeLoginLog(
                $request,
                $username,
                null,
                'Failed-Wrong Captcha'
            );

            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'captcha' => 'Invalid or expired CAPTCHA. Please try again.',
            ]);
        }

        // Step 2: Retrieve and consume RSA private key
        // $privateKey = $request->session()->pull('login_private_key');

        if (! is_string($privateKey) || $privateKey === '') {

            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'password' => 'Login session expired. Please refresh the page.',
            ]);
        }

        // Step 3: Decrypt password
        try {
            $plainPassword = $rsa->decrypt(
                $request->input('password'),
                $privateKey
            );
        } catch (RuntimeException $exception) {

            $this->writeLoginLog(
                $request,
                $username,
                null,
                'Failed-Wrong Credentials'
            );

            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Invalid username or password.',
            ]);
        }

        // Step 4: Check account existence and active status
        $user = User::where('username', $username)->first();

        if (! $user || $user->status !== 'Active') {

            $this->writeLoginLog(
                $request,
                $username,
                $user?->id,
                'Failed-Wrong Credentials'
            );

            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Invalid username or password.',
            ]);
        }

        // Step 5: Authenticate using the custom legacy provider.
        // Successful legacy SHA1 authentication is rehashed to Argon2id
        // by LegacyEloquentUserProvider.
        if (! Auth::attempt([
            'username' => $username,
            'password' => $plainPassword,
        ])) {

            $this->writeLoginLog(
                $request,
                $username,
                $user->id,
                'Failed-Wrong Credentials'
            );

            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Invalid username or password.',
            ]);
        }

        // Step 6: Clear failed attempts and regenerate session.
        RateLimiter::clear($rateLimitKey);

        $request->session()->regenerate();

        // Step 7: Record successful login.
        $loginLog = $this->writeLoginLog(
            $request,
            $username,
            $user->id,
            'Successful',
            true
        );

        $request->session()->put('auth_login_log_id', $loginLog->id);

        // Step 8: Force password change when required.
        // if (
        //     ! $user->force_password_change ||
        //     $user->password_status === 'Unchanged'
        // ) {
        //     return redirect()
        //         ->route('password.change')
        //         ->with('status', 'Please change your password to continue.');
        // }

        // Step 8: Force password change when required.
        if (
            $user->force_password_change ||
            $user->password_status === 'Unchanged'
        ) {
            return redirect()
                ->route('password.change')
                ->with('status', 'Please change your password to continue.');
        }

        // Dashboard route will be added in the next phase.
        return redirect()->intended(route('dashboard'));
    }

    private function writeLoginLog(
        LoginRequest $request,
        string $username,
        ?int $userId,
        string $status,
        bool $successful = false
    ): LoginLog {

        return LoginLog::create([
            'user_id' => $userId,
            'username' => $username,
            'ip_address' => $request->ip(),
            'process_id' => getmypid(),
            'user_agent' => substr(
                (string) $request->userAgent(),
                0,
                255
            ),
            'attempt_on' => now(),
            'login_at' => $successful ? now() : null,
            'status' => $status,
        ]);
    }

    // public function logout(Request $request)
    // {
    //     Auth::guard('web')->logout();

    //     $request->session()->invalidate();
    //     $request->session()->regenerateToken();

    //     return redirect()
    //         ->route('login')
    //         ->with('success', 'You have been logged out successfully.');
    // }


    public function logout(Request $request)
    {
        // Get authenticated user ID before logout.
        $userId = Auth::guard('web')->id();

        // Get current login log ID from session.
        $loginLogId = $request->session()->get('auth_login_log_id');

        // Update login audit log.
        if ($loginLogId && $userId) {
            LoginLog::where('id', $loginLogId)
                ->where('user_id', $userId)
                ->where('status', 'Successful')
                ->update([
                    'status' => 'Logged Out',
                    'logout_at' => now(),
                ]);
        }

        // Logout authenticated user.
        Auth::guard('web')->logout();

        // Invalidate session and regenerate CSRF token.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'You have been logged out successfully.');
    }
}
