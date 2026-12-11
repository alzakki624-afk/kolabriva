<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'register', 'logout'],
    'allowed_methods' => ['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
    'allowed_origins' => array_filter(explode(',', env('CORS_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost')))),
    'allowed_origins_patterns' => [], 'allowed_headers' => ['Accept','Authorization','Content-Type','X-Requested-With','X-XSRF-TOKEN','X-CSRF-TOKEN'],
    'exposed_headers' => [], 'max_age' => 600, 'supports_credentials' => true,
];
