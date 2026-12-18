<?php

namespace App\Services;

use RuntimeException;

class CaptchaService
{
    private const CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const LOGIN_HASH = 'login_captcha_hash';
    private const LOGIN_EXPIRY = 'login_captcha_expiry';

    private const REGISTRATION_HASH = 'registration_captcha_hash';
    private const REGISTRATION_EXPIRY = 'registration_captcha_expiry';

    // public function generate(): string
    // {
    //     return $this->generateFor(
    //         self::LOGIN_HASH,
    //         self::LOGIN_EXPIRY
    //     );
    // }

    // public function verify(string $answer): bool
    // {
    //     return $this->verifyFor(
    //         $answer,
    //         self::LOGIN_HASH,
    //         self::LOGIN_EXPIRY
    //     );
    // }

    public function generate(string $keyId): string
    {
        return $this->generateLoginFor($keyId);
    }

    public function verify(string $answer, string $keyId): bool
    {
        return $this->verifyLoginFor($answer, $keyId);
    }

    public function generateRegistration(): string
    {
        return $this->generateFor(
            self::REGISTRATION_HASH,
            self::REGISTRATION_EXPIRY
        );
    }

    public function verifyRegistration(string $answer): bool
    {
        return $this->verifyFor(
            $answer,
            self::REGISTRATION_HASH,
            self::REGISTRATION_EXPIRY
        );
    }

    private function generateLoginFor(string $keyId): string
    {
        $captchas = session()->get('login_captchas', []);

        // Remove expired CAPTCHA entries.
        $captchas = array_filter($captchas, function ($item) {
            return isset($item['expires_at'])
                && $item['expires_at'] >= time();
        });

        // Keep maximum 4 active CAPTCHA entries.
        if (count($captchas) >= 4) {
            $captchas = array_slice($captchas, -3, null, true);
        }

        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is not available.');
        }

        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= self::CHARACTERS[random_int(
                0,
                strlen(self::CHARACTERS) - 1
            )];
        }

        $captchas[$keyId] = [
            'hash' => hash('sha256', $code),
            'expires_at' => time() + 300,
        ];

        session()->put('login_captchas', $captchas);

        return $this->renderImage($code);
    }

    private function verifyLoginFor(string $answer, string $keyId): bool
    {
        $captchas = session()->get('login_captchas', []);

        $captcha = $captchas[$keyId] ?? null;

        // Consume this tab's CAPTCHA immediately.
        unset($captchas[$keyId]);

        session()->put('login_captchas', $captchas);

        if (
            ! is_array($captcha) ||
            ! isset($captcha['hash'], $captcha['expires_at']) ||
            ! is_string($captcha['hash']) ||
            ! is_numeric($captcha['expires_at']) ||
            time() >= (int) $captcha['expires_at']
            // time() > (int) $captcha['expires_at']
        ) {
            return false;
        }

        return hash_equals(
            $captcha['hash'],
            hash('sha256', strtoupper(trim($answer)))
        );
    }

    private function renderImage(string $code): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is not available.');
        }

        $width = 180;
        $height = 55;

        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new RuntimeException('CAPTCHA image creation failed.');
        }

        $background = imagecolorallocate($image, 245, 247, 250);
        $textColor = imagecolorallocate($image, 30, 41, 59);
        $noiseColor = imagecolorallocate($image, 170, 180, 195);

        imagefill($image, 0, 0, $background);

        for ($i = 0; $i < 7; $i++) {
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $noiseColor
            );
        }

        for ($i = 0; $i < 6; $i++) {
            imagestring(
                $image,
                5,
                18 + ($i * 25),
                random_int(17, 25),
                $code[$i],
                $textColor
            );
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();

        imagedestroy($image);

        if (! is_string($imageData)) {
            throw new RuntimeException('CAPTCHA image output failed.');
        }

        return $imageData;
    }

    private function generateFor(string $hashKey, string $expiryKey): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is not available.');
        }

        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= self::CHARACTERS[random_int(
                0,
                strlen(self::CHARACTERS) - 1
            )];
        }

        session([
            $hashKey => hash('sha256', $code),
            $expiryKey => time() + 300,
        ]);

        $width = 180;
        $height = 55;

        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new RuntimeException('CAPTCHA image creation failed.');
        }

        $background = imagecolorallocate($image, 245, 247, 250);
        $textColor = imagecolorallocate($image, 30, 41, 59);
        $noiseColor = imagecolorallocate($image, 170, 180, 195);

        imagefill($image, 0, 0, $background);

        for ($i = 0; $i < 7; $i++) {
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $noiseColor
            );
        }

        for ($i = 0; $i < 6; $i++) {
            imagestring(
                $image,
                5,
                18 + ($i * 25),
                random_int(17, 25),
                $code[$i],
                $textColor
            );
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();

        imagedestroy($image);

        if (! is_string($imageData)) {
            throw new RuntimeException('CAPTCHA image output failed.');
        }

        return $imageData;
    }

    private function verifyFor(
        string $answer,
        string $hashKey,
        string $expiryKey
    ): bool {
        $storedHash = session()->pull($hashKey);
        $expiry = session()->pull($expiryKey);

        if (
            ! is_string($storedHash) ||
            ! is_numeric($expiry) ||
            time() > (int) $expiry
        ) {
            return false;
        }

        return hash_equals(
            $storedHash,
            hash('sha256', strtoupper(trim($answer)))
        );
    }
}
