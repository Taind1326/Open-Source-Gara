<?php

return [
    'api_base_url' => env(
        'SEPAY_API_BASE_URL',
        'https://userapi.sepay.vn/v2'
    ),

    'api_token' => env('SEPAY_API_TOKEN'),

    'bank_account_id' => env('SEPAY_BANK_ACCOUNT_ID'),

    'bank_account' => env('SEPAY_BANK_ACCOUNT'),

    'bank_code' => env('SEPAY_BANK_CODE', 'STB'),

    'bank_bin' => env('SEPAY_BANK_BIN', '970403'),

    'bank_holder' => env('SEPAY_BANK_HOLDER'),

    'store_name' => env('SEPAY_STORE_NAME', 'Open Source Gara'),

    'per_page' => 100,
];
