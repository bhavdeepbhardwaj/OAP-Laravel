<?php

namespace App\Services;

use RuntimeException;

class CaptchaService
{
    private const SESSION_HASH = 'login_captcha_hash';
    private const SESSION_EXPIRY = 'login_captcha_expiry';

    private const CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Generate CAPTCHA image and store its hash in session.
     */
    public function generate(): string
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
            self::SESSION_HASH => hash('sha256', $code),
            self::SESSION_EXPIRY => time() + 300,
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

        // Background noise lines.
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

        // CAPTCHA characters.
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

    /**
     * Verify CAPTCHA and invalidate it after one attempt.
     */
    public function verify(string $answer): bool
    {
        $storedHash = session()->pull(self::SESSION_HASH);
        $expiry = session()->pull(self::SESSION_EXPIRY);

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
