<?php
/**
 * File-based query/cache layer for dashboard aggregates (TTL).
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

function simpleCacheDir(): string {
    $d = BASE_PATH . '/cache/data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

function simpleCacheFile(string $key): string {
    return simpleCacheDir() . '/' . hash('sha256', $key) . '.cache';
}

function simpleCacheGet(string $key) {
    $file = simpleCacheFile($key);
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }
    $data = @json_decode($raw, true);
    if (!is_array($data) || !isset($data['exp'], $data['val'])) {
        return null;
    }
    if ((int) $data['exp'] < time()) {
        @unlink($file);
        return null;
    }
    return $data['val'];
}

function simpleCacheSet(string $key, $value, int $ttlSeconds): void {
    $file = simpleCacheFile($key);
    $payload = json_encode([
        'exp' => time() + max(1, $ttlSeconds),
        'val' => $value,
    ], JSON_UNESCAPED_UNICODE);
    if ($payload !== false) {
        @file_put_contents($file, $payload, LOCK_EX);
    }
}

function simpleCacheForget(string $key): void {
    $file = simpleCacheFile($key);
    if (is_file($file)) {
        @unlink($file);
    }
}
