<?php

return [
    // Demo mode serves built-in sample data and never contacts ResellersPanel.
    'demo' => (bool) env('RESELLERSPANEL_DEMO', true),

    'url' => env('RESELLERSPANEL_URL', 'https://api.duoservers.com'),
    'store_name' => env('RESELLERSPANEL_STORE_NAME'),
    'password' => env('RESELLERSPANEL_PASSWORD'),
    'store_id' => env('RESELLERSPANEL_STORE_ID'),
    'timeout' => (int) env('RESELLERSPANEL_TIMEOUT', 20),

    // Sends TEST_MODE=1 with each order, so nothing is charged or provisioned.
    'test_mode' => (bool) env('RESELLERSPANEL_TEST_MODE', true),

    'currency' => env('STORE_CURRENCY', 'USD'),
    'control_panel_url' => env('CUSTOMER_PANEL_URL'),

    /*
     * New accounts use ResellersPanel's standard "Trial" sign-up, exactly like its own
     * order form: hosting starts as a free trial and domains are paid for straight away.
     * Never use "Wallet" here: it would pay for customers' orders from your balance.
     */
    'signup_method' => 'Trial',

    // The original ResellersPanel store, still used for products not sold here yet.
    'original_store_url' => env('ORIGINAL_STORE_URL'),
];
