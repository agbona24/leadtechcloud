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
     * Payment methods customers may be offered. Never add "Wallet" (it spends the
     * reseller's own balance) or "Trial" (it opens accounts without payment).
     */
    'payment_methods' => ['StripeHosted', 'StripeRecurring', 'PayPalEC', 'WorldPay', 'Skrill'],
];
