<?php

// Siapkan direktori sementara yang dapat ditulis pada runtime serverless Vercel
$tmpDirs = [
    '/tmp/views',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Teruskan seluruh request Vercel ke entry point standar Laravel
require __DIR__ . '/../public/index.php';
