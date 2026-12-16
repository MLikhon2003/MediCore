<?php

declare(strict_types=1);

// Ensure writable /tmp cache & view directories exist in Vercel's read-only serverless filesystem.
foreach ([
    '/tmp/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

require __DIR__.'/../public/index.php';
