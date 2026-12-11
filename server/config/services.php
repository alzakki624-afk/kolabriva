<?php

use App\Infrastructure\Auth\GoogleWebClient;

$callback = env('GOOGLE_REDIRECT_URI') ?: rtrim(env('APP_URL', 'http://localhost:8080'), '/').'/auth/google/callback';
$google = ['client_id' => env('GOOGLE_CLIENT_ID'), 'client_secret' => env('GOOGLE_CLIENT_SECRET')];
if (env('APP_ENV') === 'local' && !$google['client_id'] && !$google['client_secret']) {
    $google = GoogleWebClient::fromDownload(base_path('.env.google-client.json'), $callback) + $google;
}

return [
    'google' => $google + ['redirect' => $callback],
    'ai' => [
        'base_url' => env('AI_BASE_URL', 'https://api.dattioai.com/v1'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'deepseek-v4-flash'),
        'timeout' => (int) env('AI_TIMEOUT', 18),
    ],
    'matcher' => [
        'url' => env('MATCHER_URL', 'http://matcher:8081'),
        'key' => env('MATCHER_API_KEY'),
    ],
];
