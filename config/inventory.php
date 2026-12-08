<?php

return [

    /*
    |--------------------------------------------------------------------------
    | QR Code Scan URL
    |--------------------------------------------------------------------------
    |
    | Each asset's QR code encodes this URL with "{tag}" replaced by the asset
    | code. It must be reachable from staff phones, so APP_URL should be the
    | public/LAN address of the system rather than "localhost".
    |
    */

    'scan_url' => env('INVENTORY_SCAN_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/i/{tag}'),

    /*
    |--------------------------------------------------------------------------
    | QR Code Size
    |--------------------------------------------------------------------------
    |
    | Default edge length of generated QR code images, in pixels.
    |
    */

    'qr_size' => (int) env('INVENTORY_QR_SIZE', 300),

    /*
    |--------------------------------------------------------------------------
    | Default Settings
    |--------------------------------------------------------------------------
    |
    | Fallback values for settings editable on the Settings page. Values saved
    | there are stored in the "settings" table and take precedence.
    |
    */

    'settings' => [
        'organization_name' => env('APP_NAME', 'Inventory Management'),
        'it_support_email' => null,
        'asset_code_prefix' => 'ICT',
        'asset_code_padding' => 6,
        'default_loan_days' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Dummy Data Password
    |--------------------------------------------------------------------------
    |
    | Password given to the core accounts created by "php artisan app:dummy-data",
    | and accepted for them when the database has no users yet. The command
    | refuses to run while this is empty.
    |
    */

    'dummy_data_password' => env('DUMMY_DATA_PASSWORD'),

];
