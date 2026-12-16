<?php

declare(strict_types=1);

$_SERVER['VERCEL'] = $_SERVER['VERCEL'] ?? '1';
$_ENV['VERCEL'] = $_ENV['VERCEL'] ?? '1';
putenv('VERCEL=1');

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

if (! is_file(__DIR__.'/../vendor/autoload.php')) {
    error_log('[MediCore Vercel Error] vendor/autoload.php not found.');
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'MediCore startup error: Composer dependencies missing in Vercel bundle.';
    exit;
}

try {
    require __DIR__.'/../public/index.php';
} catch (Throwable $e) {
    error_log('[MediCore Vercel Error] '.$e::class.': '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'MediCore startup failed ['.basename(str_replace('\\', '/', $e::class)).']. Check Vercel Function Logs.';
}
