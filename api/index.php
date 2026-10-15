<?php

/**
 * Vercel Serverless Function Entry Point for Laravel
 */

// Pastikan folder-folder /tmp dibuat untuk serverless file cache, views, sessions, dan logs
$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Forward request to Laravel public entrypoint
require __DIR__ . '/../public/index.php';
