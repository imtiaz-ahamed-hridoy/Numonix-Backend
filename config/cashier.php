<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Paddle Keys
    |--------------------------------------------------------------------------
    |
    | The Paddle seller ID and API key will allow your application to call
    | the Paddle API. The seller key is typically used when interacting
    | with Paddle.js, while the "API" key accesses private endpoints.
    |
    */

    'seller_id' => env('PADDLE_SELLER_ID'),

    'client_side_token' => env('PADDLE_CLIENT_SIDE_TOKEN'),

    'api_key' => env('PADDLE_AUTH_CODE') ?? env('PADDLE_API_KEY'),

    'retain_key' => env('PADDLE_RETAIN_KEY'),

    'webhook_secret' => env('PADDLE_WEBHOOK_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Cashier Path
    |--------------------------------------------------------------------------
    |
    | This is the base URI path where Cashier's views, such as the webhook
    | route, will be available. You're free to tweak this path based on
    | the needs of your particular application or design preferences.
    |
    */

    'path' => env('CASHIER_PATH', 'paddle'),

    /*
    |--------------------------------------------------------------------------
    | Cashier Webhook
    |--------------------------------------------------------------------------
    |
    | This is the base URI where webhooks from Paddle will be sent. The URL
    | built into Cashier Paddle is used by default; however, you can add
    | a custom URL when required for any application testing purposes.
    |
    */

    'webhook' => env('CASHIER_WEBHOOK'),

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | This is the default currency that will be used when generating charges
    | from your application. Of course, you are welcome to use any of the
    | various world currencies that are currently supported via Paddle.
    |
    */

    'currency' => env('CASHIER_CURRENCY', 'GBP'),

    /*
    |--------------------------------------------------------------------------
    | Currency Locale
    |--------------------------------------------------------------------------
    |
    | This is the default locale in which your money values are formatted in
    | for display. To utilize other locales besides the default en locale
    | verify you have the "intl" PHP extension installed on the system.
    |
    */

    'currency_locale' => env('CASHIER_CURRENCY_LOCALE', 'en_GB'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Sandbox
    |--------------------------------------------------------------------------
    |
    | This option allows you to toggle between the Paddle live environment
    | and its sandboxed environment.
    |
    */

    'sandbox' => env('PADDLE_SANDBOX', false),

    /*
    |--------------------------------------------------------------------------
    | Paddle Catalog & Founder Programme Settings
    |--------------------------------------------------------------------------
    |
    | Tier 1:   £34/month (wire: tier_2)
    | Tier 2:   £49/month (wire: tier_3)
    | Founders: £25/month (separate price under Tier 2 product, eligible Founders only)
    |
    | The offer validity window controls how many days after the 30-day
    | complimentary trial a Founding Member has to claim their £25/month rate.
    */

    'founder_price_id' => env('PADDLE_FOUNDER_PRICE_ID', 'pri_01placeholder'),

    'tier_2_price_id' => env('PADDLE_TIER_2_PRICE_ID', 'pri_tier_2_placeholder'),

    'tier_3_price_id' => env('PADDLE_TIER_3_PRICE_ID', 'pri_tier_3_placeholder'),

    'founder_offer_validity_days' => (int) env('FOUNDER_OFFER_VALIDITY_DAYS', 14),

];
