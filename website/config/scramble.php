<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

return [

    'api_path' => 'api/v1',
    'export_path' => 'openapi.json',

    'info' => [
        'version' => '1.0.0',
        'description' => 'REST API untuk aplikasi mobile. Aturan umum ada di docs/api-specification.md.',
    ],

    // Halaman /docs/api hanya terbuka di environment lokal.
    'middleware' => ['web', RestrictedDocsAccess::class],

];
