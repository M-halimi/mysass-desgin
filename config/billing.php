<?php

return [
    'default_currency' => env('FORMIQ_BILLING_CURRENCY', 'MAD'),
    'methods' => ['bank_transfer', 'cash', 'mobile_wallet', 'other'],
    'intervals' => ['free', 'monthly', 'yearly', 'lifetime'],
    'maximum_credit_adjustment' => 1000000,
];
