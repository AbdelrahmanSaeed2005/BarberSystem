<?php
/**
 * Application logging (separate from PHP error_log).
 */

function app_logger_path(string $channel = 'app'): string {
    $dir = BASE_PATH . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir . '/' . preg_replace('/[^a-z0-9_\-]/', '', $channel) . '.log';
}

function app_log(string $channel, string $message, array $context = []): void {
    $line = date('Y-m-d H:i:s') . ' [' . ($context['level'] ?? 'INFO') . '] ' . $message;
    if ($context !== []) {
        unset($context['level']);
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }
    }
    $line .= PHP_EOL;
    @error_log($line, 3, app_logger_path($channel));
}
