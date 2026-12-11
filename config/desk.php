<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Desk password
    |--------------------------------------------------------------------------
    |
    | Optional shared password for the QA desk login page. Leave empty to let
    | anyone with the login page open the desk. Accepts a plain string or a
    | bcrypt hash ($2y$...).
    |
    */

    'password' => env('DESK_PASSWORD'),

];
