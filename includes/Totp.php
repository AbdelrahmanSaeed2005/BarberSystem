<?php
/**
 * RFC 6238 TOTP (compatible with Google Authenticator).
 */
class Totp {
    public static function base32Decode(string $secret): string {
        $secret = strtoupper($secret);
        $map = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';
        $buffer = 0;
        $bitsLeft = 0;
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $v = strpos($map, $secret[$i]);
            if ($v === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $v;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $binary .= chr(($buffer >> $bitsLeft) & 255);
            }
        }
        return $binary;
    }

    public static function generateSecret(int $bytes = 20): string {
        $raw = random_bytes($bytes);
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        $len = strlen($raw);
        for ($i = 0; $i < $len; $i++) {
            $secret .= $alphabet[ord($raw[$i]) & 31];
        }
        return $secret;
    }

    public static function code(string $secretB32, int $timeSlice): string {
        $key = self::base32Decode($secretB32);
        if ($key === '') {
            return '000000';
        }
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % 1000000;
        return str_pad((string) $truncated, 6, '0', STR_PAD_LEFT);
    }

    public static function verify(string $secretB32, string $userCode, int $window = 1): bool {
        $userCode = preg_replace('/\s+/', '', $userCode);
        if (!preg_match('/^\d{6}$/', $userCode)) {
            return false;
        }
        $timeSlice = (int) floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::code($secretB32, $timeSlice + $i), $userCode)) {
                return true;
            }
        }
        return false;
    }
}
