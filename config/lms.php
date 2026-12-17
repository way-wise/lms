<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Administrator
    |--------------------------------------------------------------------------
    |
    | Used by the AdminUserSeeder to create the first admin account. Override
    | these with environment variables in production. The password is only
    | applied when the account is first created, never on later seeds.
    |
    */

    'admin' => [
        'name' => env('LMS_ADMIN_NAME', 'Admin'),
        'email' => env('LMS_ADMIN_EMAIL', 'shohanh1@gmail.com'),
        'password' => env('LMS_ADMIN_PASSWORD', '123456789'),
    ],

];
