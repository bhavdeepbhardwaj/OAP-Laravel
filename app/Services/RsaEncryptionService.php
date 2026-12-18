<?php

namespace App\Services;

use RuntimeException;

class RsaEncryptionService
{
    /**
     * Generate RSA 2048-bit key pair.
     */
    public function generateKeyPair(): array
    {
        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ]);

        if ($key === false) {
            throw new RuntimeException('RSA key generation failed.');
        }

        $privateKey = '';

        if (! openssl_pkey_export($key, $privateKey)) {
            throw new RuntimeException('RSA private key export failed.');
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false || empty($details['key'])) {
            throw new RuntimeException('RSA public key generation failed.');
        }

        return [
            'public_key' => $details['key'],
            'private_key' => $privateKey,
        ];
    }

    /**
     * Decrypt Base64 encoded RSA password.
     * Uses PKCS#1 v1.5 padding for Forge compatibility.
     */
    public function decrypt(string $encryptedPassword, string $privateKey): string
    {
        $cipherText = base64_decode($encryptedPassword, true);

        if ($cipherText === false) {
            throw new RuntimeException('Invalid encrypted password.');
        }

        $key = openssl_pkey_get_private($privateKey);

        if ($key === false) {
            throw new RuntimeException('Invalid RSA private key.');
        }

        $plainText = '';

        if (strlen($cipherText) !== 256) {
            throw new RuntimeException('Invalid encrypted password length.');
        }

        $result = openssl_private_decrypt(
            $cipherText,
            $plainText,
            $key,
            OPENSSL_PKCS1_PADDING
        );

        if (! $result) {
            throw new RuntimeException('RSA password decryption failed.');
        }

        return $plainText;
    }
}
