<?php

/*
 * SHA-256 of the files as a fresh Laravel 13 ships them (line endings
 * normalized to "\n" and trimmed). A file is replaced by the kit only
 * when it still matches one of these hashes.
 */

return [
    'app/Providers/AppServiceProvider.php' => [
        '2fb93740ddbb16f046d4c0e7f7a7542c3795e5ad38413281a8711a204652c9c7',
    ],
    'bootstrap/app.php' => [
        '8a7d2cf86dc13ffe279ae79c3bb8a97ec9270bbe45bacc142d8784f24f24df2f',
    ],
    'vite.config.js' => [
        'db532671650255dd06ae473dbc2630e3710073a61dae915f8263989bab7e4a28',
    ],
    'resources/css/app.css' => [
        '4ff9a2e21876db9137ac3844133246856de1fa486f2ecb95c89a48399e141b3a',
    ],
    'resources/js/app.js' => [
        'a2c2339691fc48fbd14fb307292dff3e21222712d9240810742d7df0c6d74dfb',
    ],
];
