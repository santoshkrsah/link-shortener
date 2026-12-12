<?php
// Public redirect handler: /abc123 -> r.php?c=abc123 (see .htaccess)
require_once __DIR__ . '/db.php';

$code = (string)($_GET['c'] ?? '');
$url = null;

if (preg_match('/^[A-Za-z0-9_-]{3,30}$/', $code)) {
    try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT url FROM links WHERE code = ?');
        $stmt->execute([$code]);
        $url = $stmt->fetchColumn() ?: null;
        if ($url) $pdo->prepare('UPDATE links SET clicks = clicks + 1 WHERE code = ?')->execute([$code]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

if ($url) {
    header('Cache-Control: no-store');
    header('Location: ' . $url, true, 302);
    exit;
}

http_response_code(404);
// The home page's error page, when this app sits inside it.
$page = __DIR__ . '/../404.html';
if (is_file($page)) {
    readfile($page);
    exit;
}
echo '<!DOCTYPE html><meta charset="utf-8"><title>Not found</title>'
   . '<body style="font-family:system-ui;text-align:center;margin-top:20vh"><h1>404</h1><p>This short link does not exist.</p></body>';
