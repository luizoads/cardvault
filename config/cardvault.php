<?php

return [
    'wallet' => [
        'initial_balance' => env('CARDVAULT_INITIAL_BALANCE', '300.00'),
    ],
    'booster' => [
        'default_price' => env('CARDVAULT_DEFAULT_BOOSTER_PRICE', '10.00'),
    ],
];
