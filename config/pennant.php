<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Pennant Store
    |--------------------------------------------------------------------------
    |
    | Feature flags are switched in the admin panel and kept in the feature_flags
    | table (see App\Admin\Flags), so Pennant only works them out for each request
    | and keeps nothing itself: a flag switched off applies at once.
    |
    */

    'default' => 'array',

    'stores' => [

        'array' => [
            'driver' => 'array',
        ],

    ],
];
