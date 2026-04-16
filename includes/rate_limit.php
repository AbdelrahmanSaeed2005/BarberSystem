<?php
/**
 * Per-IP rate limiting (default: 10 requests per 60s window).
 * Use for login/register POST and sensitive endpoints.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

function rateLimitDirectory(): string {
    $d = BASE_PATH . '/cache/ratelimit';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

/**
 * @return bool true if under limit, false if exceeded
 */
function rateLimitAllow(string $bucketKey, int $maxAttempts = 10, int $windowSeconds = 60): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $slice = (int) floor(time() / max(1, $windowSeconds));
    $file = rateLimitDirectory() . '/' . hash('sha256', $ip . '|' . $bucketKey . '|' . (string) $slice) . '.rl';

    $count = 0;
    if (is_file($file)) {
        $count = (int) @file_get_contents($file);
    }
    $count++;
    @file_put_contents($file, (string) $count, LOCK_EX);

    return $count <= $maxAttempts;
}

/**
 * HTTP 429 and exit if limit exceeded.
 */
function rateLimitEnforce(string $bucketKey, int $maxAttempts = 10, int $windowSeconds = 60): void {
    if (rateLimitAllow($bucketKey, $maxAttempts, $windowSeconds)) {
        return;
    }
    http_response_code(429);
    header('Retry-After: ' . max(1, $windowSeconds));
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('تم تجاوز الحد المسموح للطلبات. يرجى المحاولة بعد دقيقة.');
}
