<?php
require __DIR__ . '/config.php';




$message = '';
$link = '';
$base = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $message = 'لطفاً یک تصویر انتخاب کنید.';
    } elseif (!in_array(mime_content_type($_FILES['image']['tmp_name']),
        ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'], true)) {
        $message = 'فقط jpg, png, gif, webp, avif مجاز است.';
    } else {
        $timestamp = time();
        $signature = sha1("folder={$folder}&timestamp={$timestamp}" . $apiSecret);

        $ch = curl_init("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload");
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => [
                'file'      => new CURLFile($_FILES['image']['tmp_name'], $_FILES['image']['type'], $_FILES['image']['name']),
                'api_key'   => $apiKey,
                'timestamp' => $timestamp,
                'folder'    => $folder,
                'signature' => $signature,
            ],
        ]);
        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        $result = json_decode((string)$response, true);

        if ($error) {
            $message = 'خطا در اتصال: ' . $error;
        } elseif (isset($result['public_id'], $result['format'])) {
            $id  = bin2hex(random_bytes(5)); // شناسه ۱۰ کاراکتری
            $ext = normalizeExt($result['format']);

            $stmt = db()->prepare('INSERT INTO images (id, public_id, format, width, height, bytes, created_at)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $id, $result['public_id'], $ext,
                $result['width'] ?? null, $result['height'] ?? null,
                $result['bytes'] ?? null, time(),
            ]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $base   = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $link   = "{$base}/images/{$id}.{$ext}";
            $message = 'آپلود موفق بود ✅';
        } else {
            $message = 'خطا: ' . ($result['error']['message'] ?? 'نامشخص');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>آپلود تصویر</title>
    <style>
        body { font-family: sans-serif; max-width: 560px; margin: 60px auto; padding: 0 16px; }
        button { padding: 8px 16px; margin-top: 12px; cursor: pointer; }
        img { max-width: 100%; margin-top: 16px; border-radius: 8px; }
        code { direction: ltr; display: block; background: #f3f3f3; padding: 6px 8px; margin: 6px 0; word-break: break-all; }
    </style>
</head>
<body>
    <h2>آپلود تصویر</h2>

    <form method="post" enctype="multipart/form-data">
        <input type="file" name="image" accept="image/*" required>
        <br>
        <button type="submit">آپلود</button>
    </form>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($link): ?>
        <p>لینک تصویر:</p>
        <code><?= htmlspecialchars($link) ?></code>

        <p>نمونه با پارامتر:</p>
        <code><?= htmlspecialchars($link) ?>?width=250&amp;quality=80&amp;format=webp</code>

        <img src="<?= htmlspecialchars($link) ?>?width=500" alt="uploaded">
    <?php endif; ?>
</body>
</html>