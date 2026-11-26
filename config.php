<?php
// ---- تنظیمات Cloudinary ----

$cloudName = 'your-cloudName';
$apiKey    = 'your-apiKey';
$apiSecret = 'your-apiSecret';
$folder    = 'myPhotos';
// ---- تنظیمات کش دیسکی ----

define('CACHE_ENABLED', true);                  // false = کش خاموش
define('CACHE_DIR', __DIR__ . '/cache');        // پوشه کش
define('CACHE_MAX_BYTES', 10 * 1024 * 1024);    // سقف حجم کل کش (۱۰ مگابایت)

// فرمت‌های مجاز و MIME هرکدام
$MIMES = [
    'jpg'  => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'avif' => 'image/avif',
];

function normalizeExt(string $ext): string {
    $ext = strtolower($ext);
    return $ext === 'jpeg' ? 'jpg' : $ext;
}

// ---- اتصال به SQLite ----
function db(): PDO {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $pdo = new PDO('sqlite:' . $dir . '/images.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE IF NOT EXISTS images (
        id         TEXT PRIMARY KEY,
        public_id  TEXT NOT NULL,
        format     TEXT NOT NULL,
        width      INTEGER,
        height     INTEGER,
        bytes      INTEGER,
        created_at INTEGER NOT NULL
    )');
    return $pdo;
}