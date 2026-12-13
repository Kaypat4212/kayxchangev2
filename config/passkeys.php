<?php

return [
    'enabled' => env('CUSTOMER_PASSKEYS_ENABLED', false),
    'origin' => env('CUSTOMER_PASSKEY_ORIGIN', rtrim(config('app.url'), '/')),
    'relying_party' => [
        'name' => config('app.name'),
        'id' => parse_url(env('CUSTOMER_PASSKEY_ORIGIN', config('app.url')), PHP_URL_HOST),
        'icon' => null,
    ],
    'models' => [
        'passkey' => App\Models\CustomerPasskey::class,
        'authenticatable' => App\Models\User::class,
    ],
    'actions' => [
        'configure_ceremony_step_manager_factory' => App\Services\CustomerPasskeyCeremony::class,
    ],
];
