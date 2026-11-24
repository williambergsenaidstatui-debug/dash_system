<?php

return [
    'asaas' => [
        'url' => env('DASHCORTES_ASAAS_URL', env('ASAAS_URL', env('ASAAS_ENV', 'sandbox') === 'production'
            ? env('ASAAS_PRODUCTION_URL', 'https://api.asaas.com/v3')
            : env('ASAAS_SANDBOX_URL', 'https://api-sandbox.asaas.com/v3'))),
        'api_key' => env('DASHCORTES_ASAAS_API_KEY', env('ASAAS_API_KEY', env('ASAAS_ACCESS_TOKEN'))),
        'webhook_token' => env('DASHCORTES_ASAAS_WEBHOOK_TOKEN', env('ASAAS_WEBHOOK_TOKEN')),
    ],
    'recebimento' => env('DASHCORTES_RECEBIMENTO'),
    'mensalidade_centavos' => (int) env('DASHCORTES_MENSALIDADE_CENTAVOS', 5000),
    'privacidade_email' => env('DASHCORTES_PRIVACIDADE_EMAIL', env('MAIL_FROM_ADDRESS')),
];
