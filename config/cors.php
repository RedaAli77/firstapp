<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'broadcasting/auth',
        'api/broadcasting/auth',
    ],

    'allowed_methods' => [
        '*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Development Origins
    |--------------------------------------------------------------------------
    |
    | Flutter Web يعمل عادة على localhost مع Port متغير،
    | لذلك نستخدم allowed_origins_patterns.
    |
    */

    'allowed_origins' => [],

    'allowed_origins_patterns' => [
        '#^http://localhost:\d+$#',
        '#^http://127\.0\.0\.1:\d+$#',
    ],

    'allowed_headers' => [
        '*',
    ],

    'exposed_headers' => [],

    'max_age' => 3600,

    /*
    |--------------------------------------------------------------------------
    | Bearer Token Authentication
    |--------------------------------------------------------------------------
    |
    | نحن نستخدم Sanctum Bearer Tokens، وليس Cookie Session Authentication
    | في تطبيقات Flutter.
    |
    */

    'supports_credentials' => false,

];