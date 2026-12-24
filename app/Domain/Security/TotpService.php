<?php

namespace App\Domain\Security;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Pure-PHP RFC 6238 TOTP Multi-Factor Authentication Service (HMAC-SHA1, 6 digits, 30s period).
 * Zero external Composer dependencies required.
 */
class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIOD = 30;
    private const DIGITS = 6;

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, $max)];
        }

        return $secret;
    }

    public function provisioningUri(string $email, string $secret, string $issuer = 'Maxcare Clinics'): string
    {
        $label = rawurlencode($issuer . ':' . $email);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ]);

        return "otpauth://totp/{$label}?{$query}";
    }

    public function currentCode(string $secret, ?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $counter = (int) floor($ts / self::PERIOD);

        return $this->hotp($secret, $counter);
    }

    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalized = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $normalized)) {
            return false;
        }

        $ts = $timestamp ?? time();
        $counter = (int) floor($ts / self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals($this->hotp($secret, $counter + $offset), $normalized)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate 8 single-use human-readable recovery codes and their hashed storage array.
     *
     * @return array{plain: array<int, string>, hashed: array<int, string>}
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return ['plain' => $plain, 'hashed' => $hashed];
    }

    /**
     * Verify and consume a single-use recovery code. Returns updated hashed array or null if invalid.
     *
     * @param  array<int, string>  $hashedCodes
     * @return array<int, string>|null
     */
    public function consumeRecoveryCode(array $hashedCodes, string $candidate): ?array
    {
        $normalized = strtoupper(trim($candidate));
        foreach ($hashedCodes as $idx => $hashed) {
            if (Hash::check($normalized, $hashed)) {
                unset($hashedCodes[$idx]);

                return array_values($hashedCodes);
            }
        }

        return null;
    }

    private function hotp(string $base32Secret, int $counter): string
    {
        $key = $this->base32Decode($base32Secret);
        $binCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );
        $code = $truncated % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $input): string
    {
        $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $result = '';

        $len = strlen($input);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::ALPHABET, $input[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $result .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $result;
    }
}
