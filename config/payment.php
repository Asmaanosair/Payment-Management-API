<?php

return [

    'currency' => env('PAYMENT_CURRENCY', 'USD'),

    'gateways' => [

        'credit_card' => [
            'api_key'    => env('CREDIT_CARD_API_KEY'),
            'api_secret' => env('CREDIT_CARD_API_SECRET'),
            'mode'       => env('CREDIT_CARD_MODE', 'sandbox'),
        ],

        'paypal' => [
            'client_id'     => env('PAYPAL_CLIENT_ID'),
            'client_secret' => env('PAYPAL_CLIENT_SECRET'),
            'mode'          => env('PAYPAL_MODE', 'sandbox'),
        ],

    ],

];
