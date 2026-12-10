<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JWT lifetime
    |--------------------------------------------------------------------------
    |
    | Minutes until an API token expires. Defaults to the session lifetime so
    | the browser session and the token end together.
    |
    */

    'ttl' => (int) env('JWT_TTL', env('SESSION_LIFETIME', 120)),

];
