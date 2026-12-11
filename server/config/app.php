<?php

return [
    'name' => env('APP_NAME', 'Kolabriva'),
    'support_email' => env('SUPPORT_EMAIL'),
    'tenant_invite_code' => env('TENANT_INVITE_CODE'),
    'tenant_slug' => env('DEFAULT_TENANT_SLUG', 'uin-suska-riau'),
    'env' => env('APP_ENV', 'production'), 'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'), 'asset_url' => env('ASSET_URL'), 'timezone' => 'Asia/Jakarta',
    'locale' => env('APP_LOCALE', 'id'), 'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'), 'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'), 'previous_keys' => array_filter(explode(',', env('APP_PREVIOUS_KEYS', ''))),
    'maintenance' => ['driver' => env('APP_MAINTENANCE_DRIVER', 'file'), 'store' => env('APP_MAINTENANCE_STORE', 'database')],
];
