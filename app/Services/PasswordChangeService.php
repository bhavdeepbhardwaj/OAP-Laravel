<?php

namespace App\Services;

use App\Models\User;
use App\Models\UsersPasswordHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PasswordChangeService
{
    public function __construct(
        private PasswordHashService $passwordHashService
    ) {}

    public function changePassword(User $user, array $data): void
    {
        $currentPassword = $data['current_password'];
        $newPassword = $data['new_password'];

        // 1. Verify current password
        if (! $this->passwordHashService->verify(
            $currentPassword,
            $user->password
        )) {
            throw ValidationException::withMessages([
                'current_password' => 'Current password is incorrect.',
            ]);
        }

        // 2. Verify password confirmation
        if ($newPassword !== $data['new_password_confirmation']) {
            throw ValidationException::withMessages([
                'new_password_confirmation' => 'Password confirmation does not match.',
            ]);
        }

        // 3. Enforce legacy password policy
        $passwordPolicy = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,16}$/';

        if (! preg_match($passwordPolicy, $newPassword)) {
            throw ValidationException::withMessages([
                'new_password' => 'Password must be 8-16 characters and contain uppercase, lowercase, number and special character.',
            ]);
        }

        // 4. Fetch last 3 password history records
        $history = UsersPasswordHistory::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        // 5. Prevent password reuse
        if ($this->passwordHashService->matchesHistory(
            $newPassword,
            $history
        )) {
            throw ValidationException::withMessages([
                'new_password' => 'You cannot reuse any of your last 3 passwords.',
            ]);
        }

        // 6. Update password and history atomically
        DB::transaction(function () use ($user, $newPassword) {

            $newHash = $this->passwordHashService->hash($newPassword);

            $user->forceFill([
                'password' => $newHash,
                'password_status' => 'Changed',
                // 'force_password_change' => true,
                'force_password_change' => false,
            ])->save();

            UsersPasswordHistory::create([
                'user_id' => $user->id,
                'password' => $newHash,
            ]);
        });
    }
}
