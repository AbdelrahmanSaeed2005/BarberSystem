<?php
/**
 * At-rest encryption for sensitive column values (phone, email, TOTP secret backup).
 * Requires APP_SECRET in config (32+ bytes recommended).
 */

function appSecretKeyBinary(): string {
    if (!defined('BASE_PATH')) {
        define('BASE_PATH', dirname(__DIR__));
    }
    if (!defined('APP_SECRET') || APP_SECRET === '' || APP_SECRET === 'CHANGE_THIS_TO_RANDOM_64_HEX_IN_PRODUCTION') {
        return hash('sha256', BASE_PATH . 'barberflow-fallback', true);
    }
    return hash('sha256', APP_SECRET, true);
}

function encryptField(string $plaintext): string {
    if ($plaintext === '') {
        return '';
    }
    $key = appSecretKeyBinary();
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('encryptField failed');
    }
    return base64_encode($iv . $tag . $cipher);
}

function decryptField(string $stored): string {
    if ($stored === '') {
        return '';
    }
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) < 28) {
        return '';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $key = appSecretKeyBinary();
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plain !== false ? $plain : '';
}
