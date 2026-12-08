<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class PasswordHashService
{
    /**
     * Verify a password against legacy SHA-1 or modern Laravel hashes.
     */
    public function verify(string $plainPassword, ?string $storedHash): bool
    {
        if (empty($storedHash)) {
            return false;
        }

        // Legacy CakePHP SHA-1 hash (40 hexadecimal characters).
        if (preg_match('/^[a-f0-9]{40}$/i', $storedHash)) {
            $salt = config('legacy_auth.security_salt');

            if (! is_string($salt) || $salt === '') {
                throw new InvalidArgumentException(
                    'Legacy password salt is not configured.'
                );
            }

            $legacyHash = sha1($salt . md5($plainPassword));

            return hash_equals(strtolower($storedHash), $legacyHash);
        }

        // Modern Laravel hashes, including Argon2id.
        return Hash::check($plainPassword, $storedHash);
    }

    /**
     * Generate a new modern password hash.
     */
    public function hash(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    /**
     * Check whether a password matches any stored history hash.
     */
    public function matchesHistory(
        string $plainPassword,
        iterable $history
    ): bool {
        foreach ($history as $record) {
            if ($this->verify($plainPassword, $record->password)) {
                return true;
            }
        }

        return false;
    }
}
