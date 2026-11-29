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

];
