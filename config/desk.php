<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Desk password
    |--------------------------------------------------------------------------
    |
    | Required shared password for the login page. Read from ADMIN_PASSWORD.
    | Plain text or a bcrypt hash ($2y$...) are accepted. The desk refuses
    | every board route until this value is set and the visitor signs in.
    |
    */

    'password' => env('ADMIN_PASSWORD', 'admin'),

];
