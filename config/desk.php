<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Desk password
    |--------------------------------------------------------------------------
    |
    | Required shared password for the QA desk login page. Accepts a plain
    | string or a bcrypt hash ($2y$...). The desk stays locked until this
    | value is set in the environment.
    |
    */

    'password' => env('DESK_PASSWORD'),

];
