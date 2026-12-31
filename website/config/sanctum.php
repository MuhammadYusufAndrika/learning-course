<?php

use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return [

    // API hanya menerima bearer token. Web memakai session lewat Inertia.
    'stateful' => [],
    'guard' => [],

    // Masa berlaku ditentukan per token oleh IssueSession.
    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'gc_'),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
    ],

];
