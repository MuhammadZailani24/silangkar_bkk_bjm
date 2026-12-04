<?php
function app_setting(string $key, $default = '') {
    static $local = null;
    if ($local === null) {
        $path = __DIR__ . '/local.php';
        $local = is_file($path) ? require $path : [];
        if (!is_array($local)) $local = [];
    }
    $env = getenv('SILANGKAR_' . strtoupper($key));
    return $env !== false ? $env : ($local[$key] ?? $default);
}
