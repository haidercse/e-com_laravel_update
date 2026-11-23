<?php

// Only the keys set here override the package defaults (the rest come from
// vendor/barryvdh/laravel-debugbar/config/debugbar.php).
return [
    // The Vue storefront talks to /api/*. Debugbar adds ~0.5s to every API call
    // and its data is useless on JSON responses, so it is kept to web pages.
    'except' => [
        'telescope*',
        'horizon*',
        'api/*',
    ],
];
