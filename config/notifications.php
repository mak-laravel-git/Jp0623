<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin notification email
    |--------------------------------------------------------------------------
    |
    | Fallback for admin notifications (new requests, payment problems, ...).
    | Several addresses can be separated with commas. The addresses saved in
    | Admin > Email notifications take priority over this value.
    |
    */

    'admin_email' => env('ADMIN_NOTIFICATION_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Addresses that never receive email
    |--------------------------------------------------------------------------
    |
    | Demo and fake accounts (such as the seeded user@dev.com) must not be
    | emailed: the mail bounces back to the sender as "Delivery Status
    | Notification" messages. An address is blocked when its domain, or a parent
    | domain, is in the first list, or when it is listed exactly in the second.
    | Comma separated. Set the variable to an empty value to block nothing.
    |
    */

    'blocked_domains' => env(
        'MAIL_BLOCKED_DOMAINS',
        'dev.com,example.com,example.net,example.org,example,test,invalid,local,localhost',
    ),

    'blocked_addresses' => env('MAIL_BLOCKED_ADDRESSES', ''),

];
