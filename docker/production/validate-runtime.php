<?php

// Deliberately avoids Laravel bootstrap and all network access. Never log values.
$fail = static function (string $message): never {
    fwrite(STDERR, "Runtime configuration error: {$message}\n");
    exit(1);
};
$get = static fn (string $name): string => trim((string) getenv($name));
$withDefault = static function (string $name, string $default): string {
    $value = getenv($name);

    return $value === false ? $default : $value;
};
$require = static function (string $name) use ($get, $fail): void {
    if (in_array(strtolower($get($name)), ['', 'null', '(null)'], true)) {
        $fail("{$name} is required");
    }
};
foreach (['APP_KEY', 'APP_URL', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'REDIS_HOST', 'REDIS_PREFIX', 'CACHE_PREFIX', 'SESSION_COOKIE'] as $name) {
    $require($name);
}
foreach (['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql', 'QUEUE_CONNECTION' => 'redis', 'SESSION_DRIVER' => 'redis', 'SESSION_SECURE_COOKIE' => 'true'] as $name => $expected) {
    if ($get($name) !== $expected) {
        $fail("{$name} must be {$expected}");
    }
}
$store = getenv('CACHE_STORE');
if (($store === false ? $get('CACHE_DRIVER') : trim($store)) !== 'redis') {
    $fail('CACHE_STORE (or legacy CACHE_DRIVER) must be redis');
}
$key = $get('APP_KEY');
if (str_starts_with($key, 'base64:')) {
    $key = base64_decode(substr($key, 7), true);
}
if ($key === false || strlen($key) !== 32) {
    $fail('APP_KEY must be the existing valid AES-256 key');
}
$url = parse_url($get('APP_URL'));
if (! is_array($url) || ($url['scheme'] ?? '') !== 'https' || empty($url['host']) || isset($url['user']) || isset($url['pass'])) {
    $fail('APP_URL must be an HTTPS application URL');
}
foreach (['DB_URL', 'DATABASE_URL', 'REDIS_URL'] as $name) {
    if ($get($name) !== '') {
        $fail("{$name} must be unset; use explicit DB and Redis settings");
    }
}
foreach (['DB_PORT' => 3306, 'REDIS_PORT' => 6379] as $name => $default) {
    $value = $withDefault($name, (string) $default);
    if (! ctype_digit($value) || (int) $value < 1 || (int) $value > 65535) {
        $fail("{$name} must be a valid port");
    }
}
$databases = [];
foreach (['REDIS_DB' => '0', 'REDIS_CACHE_DB' => '1'] as $name => $default) {
    $value = $withDefault($name, $default);
    if (! ctype_digit($value)) {
        $fail("{$name} must be a nonnegative database number");
    }
    $databases[$name] = (int) $value;
}
if ($databases['REDIS_DB'] === $databases['REDIS_CACHE_DB']) {
    $fail('REDIS_DB and REDIS_CACHE_DB must differ');
}
foreach (['QUEUE_WORKER_ENABLED', 'SCHEDULER_ENABLED'] as $name) {
    $raw = getenv($name);
    $flag = ($raw === false || $raw === '') ? 'false' : $raw;
    if (! in_array($flag, ['true', 'false'], true)) {
        $fail("{$name} must be true or false");
    }
}
$retry = $withDefault('REDIS_QUEUE_RETRY_AFTER', '90');
if (! ctype_digit($retry) || (int) $retry <= 300) {
    $fail('REDIS_QUEUE_RETRY_AFTER must exceed the 300 second job timeout');
}
foreach (array_filter(array_map('trim', explode(',', $get('TRUSTED_PROXIES')))) as $proxy) {
    $parts = explode('/', $proxy);
    $max = filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 32 : 128;
    if (! filter_var($parts[0], FILTER_VALIDATE_IP) || count($parts) > 2 || (isset($parts[1]) && (! ctype_digit($parts[1]) || (int) $parts[1] < 1 || (int) $parts[1] > $max))) {
        $fail('TRUSTED_PROXIES must contain bounded IP addresses or CIDRs');
    }
}
if (! in_array($get('MAIL_MAILER'), ['log', 'smtp'], true)) {
    $fail('MAIL_MAILER must be log or smtp');
}
if ($get('MAIL_MAILER') === 'smtp') {
    foreach (['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM_ADDRESS'] as $name) {
        $require($name);
    }
    if (! ctype_digit($get('MAIL_PORT')) || (int) $get('MAIL_PORT') < 1 || (int) $get('MAIL_PORT') > 65535 || ! filter_var($get('MAIL_FROM_ADDRESS'), FILTER_VALIDATE_EMAIL)) {
        $fail('SMTP port and sender must be valid');
    }
}
