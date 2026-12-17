<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\State;
use App\Models\Nationality;
use App\Services\CaptchaService;
use Illuminate\View\View;
use Illuminate\Http\Response;
use App\Http\Requests\RegistrationRequest;
use App\Mail\RegistrationSetupMail;
use App\Models\InformationUser;
use App\Models\RegistrationSetupToken;
use App\Models\User;
use App\Models\UserGroup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use App\Models\UsersPasswordHistory;
use App\Services\PasswordHashService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Services\AroService;

class RegistrationController extends Controller
{
    /**
     * Display applicant registration form.
     */
    public function create(): View
    {
        $organizations = Organization::orderBy('organization_name')->get();

        $states = State::orderBy('state_name')->get();

        $nationalities = Nationality::orderBy('nationality_name')->get();

        return view('auth.register', compact(
            'organizations',
            'states',
            'nationalities'
        ));
    }

    /**
     * Generate registration CAPTCHA image.
     */
    public function captcha(CaptchaService $captcha): Response
    {
        $image = $captcha->generateRegistration();

        return response($image, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Store applicant registration.
     */
    public function store(
        RegistrationRequest $request,
        CaptchaService $captcha,
        AroService $aroService
    ) {
        // Verify CAPTCHA (one-time verification).
        if (! $captcha->verifyRegistration($request->input('captcha'))) {
            return back()
                ->withInput($request->except('captcha'))
                ->withErrors([
                    'captcha' => 'Invalid or expired CAPTCHA. Please try again.',
                ]);
        }

        $data = $request->validated();

        // Get Member group dynamically (highest group level).
        $memberGroupId = UserGroup::orderByDesc('level')
            ->orderBy('id')
            ->value('id');

        if (! $memberGroupId) {
            return back()
                ->withInput($request->except('captcha'))
                ->withErrors([
                    'registration' => 'Member group is not configured. Please contact administrator.',
                ]);
        }

        // Generate a secure one-time password setup token.
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $tokenExpiry = now()->addMinutes(30);

        // Create user and information records atomically.
        $user = DB::transaction(function () use (
            $data,
            $memberGroupId,
            $tokenHash,
            $tokenExpiry,
            $aroService
        ) {
            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],

                // Temporary random password; applicant sets own password
                // through the emailed setup link.
                'password' => Str::random(64),

                'u_name_title' => $data['u_name_title'],
                'f_name' => $data['f_name'],
                'm_name' => $data['m_name'] ?? null,
                'l_name' => $data['l_name'],
                'mobile_number' => $data['mobile_number'],

                'organization_id' => $data['organization_id'],
                'group_id' => $memberGroupId,

                'status' => 'Active',
                'password_status' => 'Unchanged',
                'force_password_change' => true,
            ]);

            // CakePHP registration default profile picture.
            $user->profilepic = 'default.png';
            $user->save();

            // Create CakePHP-compatible ACL ARO for the new user.
            $aroService->createUserAro($user);

            InformationUser::create([
                'user_id' => $user->id,

                'uf_f_name' => $data['uf_f_name'],
                'uf_m_name' => $data['uf_m_name'] ?? null,
                'uf_l_name' => $data['uf_l_name'],

                'um_f_name' => $data['um_f_name'],
                'um_m_name' => $data['um_m_name'] ?? null,
                'um_l_name' => $data['um_l_name'],

                'gender' => $data['gender'],
                'community' => $data['community'] ?? null,

                'd_o_b' => Carbon::createFromFormat(
                    'd-m-Y',
                    $data['d_o_b']
                )->format('Y-m-d'),

                's_o_b' => $data['s_o_b'],
                'p_o_b' => $data['p_o_b'],
                'nationality_id' => $data['nationality_id'],
                // 'other_orgn_name' => $data['other_orgn_name'] ?? null,
                'other_orgn_name' => Organization::where(
                    'id',
                    $data['organization_id']
                )->where('organization_name', 'Others')->exists()
                    ? ($data['other_orgn_name'] ?? null)
                    : null,

                'current_status' => 'registered',
            ]);

            RegistrationSetupToken::create([
                'user_id' => $user->id,
                'token' => $tokenHash,
                'expires_at' => $tokenExpiry,
            ]);

            return $user;
        });

        // Send password setup email after database transaction commits.
        try {
            $setupUrl = route('registration.password.setup', [
                'token' => $plainToken,
            ]);

            Mail::to($user->email)->send(
                new RegistrationSetupMail(
                    trim($user->f_name . ' ' . $user->l_name),
                    $setupUrl
                )
            );

            return redirect()
                ->route('login')
                ->with(
                    'success',
                    'Registration completed successfully. Please check your email for the password setup link. The link is valid for 30 minutes.'
                );
        } catch (Throwable $e) {
            Log::error('Registration setup email failed.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('login')
                ->with(
                    'warning',
                    'Your registration has been saved, but the password setup email could not be sent. Please contact the administrator.'
                );
        }
    }


    /**
     * Display password setup page after validating registration token.
     */
    public function showPasswordSetup(string $token)
    {
        $tokenRecord = RegistrationSetupToken::where(
            'token',
            hash('sha256', $token)
        )
            ->where('expires_at', '>', now())
            ->first();

        if (! $tokenRecord) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'registration' => 'This password setup link is invalid, expired or already used.',
                ]);
        }

        return view('auth.registration-password-setup', [
            'token' => $token,
        ]);
    }

    /**
     * Set applicant password and complete registration.
     */
    public function storePassword(
        Request $request,
        string $token,
        PasswordHashService $passwordHashService
    ) {
        $data = $request->validate([
            'new_password' => [
                'required',
                'string',
                'min:8',
                'max:16',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,16}$/',
                'confirmed',
            ],
        ], [
            'new_password.regex' => 'Password must contain uppercase, lowercase, number and special character.',
            'new_password.confirmed' => 'Password confirmation does not match.',
        ]);

        $result = DB::transaction(function () use (
            $token,
            $data,
            $passwordHashService
        ) {
            $tokenRecord = RegistrationSetupToken::where(
                'token',
                hash('sha256', $token)
            )
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $tokenRecord) {
                throw ValidationException::withMessages([
                    'new_password' => 'This password setup link is invalid, expired or already used.',
                ]);
            }

            $user = User::where('id', $tokenRecord->user_id)
                ->lockForUpdate()
                ->first();

            if (! $user) {
                throw ValidationException::withMessages([
                    'new_password' => 'Registration account was not found.',
                ]);
            }

            // Check last 3 passwords.
            $history = UsersPasswordHistory::where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            if ($passwordHashService->matchesHistory(
                $data['new_password'],
                $history
            )) {
                throw ValidationException::withMessages([
                    'new_password' => 'You cannot reuse any of your last 3 passwords.',
                ]);
            }

            // Generate secure password hash.
            $newHash = $passwordHashService->hash(
                $data['new_password']
            );

            // Update password and complete registration.
            $user->forceFill([
                'password' => $newHash,
                'password_status' => 'Changed',
                'force_password_change' => false,
            ])->save();

            // Save password history.
            UsersPasswordHistory::create([
                'user_id' => $user->id,
                'password' => $newHash,
                'created_on' => now(),
            ]);

            // Invalidate one-time setup token.
            $tokenRecord->delete();

            return true;
        });

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Password set successfully. You can now login to your account.'
            );
    }
}
