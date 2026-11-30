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
];
