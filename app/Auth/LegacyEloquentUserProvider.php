<?php

namespace App\Auth;

use App\Services\PasswordHashService;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use SensitiveParameter;

class LegacyEloquentUserProvider extends EloquentUserProvider
{
    public function __construct($hasher, string $model)
    {
        parent::__construct($hasher, $model);
    }

    public function validateCredentials(
        UserContract $user,
        #[SensitiveParameter] array $credentials
    ): bool {
        $plainPassword = $credentials['password'] ?? null;

        if (! is_string($plainPassword)) {
            return false;
        }

        return app(PasswordHashService::class)->verify(
            $plainPassword,
            $user->getAuthPassword()
        );
    }

    public function rehashPasswordIfRequired(
        UserContract $user,
        #[SensitiveParameter] array $credentials,
        bool $force = false
    ) {
        $storedHash = $user->getAuthPassword();

        // Upgrade legacy SHA-1 hash after successful authentication.
        if (
            is_string($storedHash) &&
            preg_match('/^[a-f0-9]{40}$/i', $storedHash)
        ) {
            $user->forceFill([
                $user->getAuthPasswordName() => $this->hasher->make(
                    $credentials['password']
                ),
            ])->save();

            return;
        }

        parent::rehashPasswordIfRequired($user, $credentials, $force);
    }
}
