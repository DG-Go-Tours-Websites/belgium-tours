<?php

namespace App\Support;

/** Time-based one-time codes (RFC 6238: SHA-1, 6 digits, 30 seconds), the kind every authenticator app reads. */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD = 30;

    public static function secret(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function code(string $secret, ?int $time = null): string
    {
        return self::forStep($secret, intdiv($time ?? time(), self::PERIOD));
    }

    /**
     * The time step the code belongs to (one step of clock drift either way is accepted), or null if it is wrong.
     * Pass the last step used so that a code cannot be used twice.
     */
    public static function verify(string $secret, string $code, ?int $lastStep = null, ?int $time = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $now = intdiv($time ?? time(), self::PERIOD);
        foreach ([$now - 1, $now, $now + 1] as $step) {
            if (($lastStep === null || $step > $lastStep) && hash_equals(self::forStep($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($account).'?secret='.$secret.'&issuer='.rawurlencode($issuer);
    }

    public static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn ($chunk) => self::ALPHABET[bindec(str_pad($chunk, 5, '0'))], str_split($bits, 5)));
    }

    private static function forStep(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $c) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr(bindec($byte));
            }
        }
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 0xf;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
