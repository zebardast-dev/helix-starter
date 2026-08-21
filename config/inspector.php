<?php

return [

    /*
     * Enable the Helix Inspector panel. Requires APP_DEBUG on AND a
     * non-production environment, so a .env copied to a live server
     * cannot expose it.
     */
    'enabled' => (bool) env('APP_DEBUG', false)
        && env('APP_ENV', 'production') !== 'production',

    /*
     * Collectors to activate.
     * Remove a key to disable that collector.
     */
    'collectors' => [
        'errors',
        'hooks',
        'performance',
        'queries',
        'views',
        'seo',
        'environment',
    ],

];
