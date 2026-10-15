<?php

/**
 * Vercel Serverless Function Entry Point for Laravel
 */

// Handle HTTPS behind Vercel edge reverse proxy
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}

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

// Sinkronkan database SQLite pre-seeded ke /tmp yang writable jika belum ada atau ada pembaruan
$sqliteSource = __DIR__ . '/../database/database.sqlite';
$sqliteTarget = '/tmp/database.sqlite';
if (file_exists($sqliteSource)) {
    if (!file_exists($sqliteTarget) || filemtime($sqliteSource) > filemtime($sqliteTarget)) {
        @copy($sqliteSource, $sqliteTarget);
        @chmod($sqliteTarget, 0666);
    }
}

// Forward request to Laravel public entrypoint
require __DIR__ . '/../public/index.php';
