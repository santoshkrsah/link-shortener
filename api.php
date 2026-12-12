<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(int $status, $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_admin()) out(401, ['error' => 'Please log in.']);
// A custom header can't be sent cross-site without CORS approval, which blocks CSRF.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') out(400, ['error' => 'Bad request.']);

const RESERVED = ['api', 'index', 'r', 'config', 'db', 'auth', 'login', 'logout', 'admin'];
const ALPHABET = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function new_code(): string {
    $s = '';
    for ($i = 0; $i < 6; $i++) $s .= ALPHABET[random_int(0, strlen(ALPHABET) - 1)];
    return $s;
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $rows = $pdo->query('SELECT code, url, clicks, created FROM links ORDER BY created DESC')->fetchAll();
        foreach ($rows as &$r) { $r['clicks'] = (int)$r['clicks']; $r['created'] = str_replace(' ', 'T', $r['created']) . 'Z'; }
        out(200, $rows);
    }

    if ($method === 'POST') {
        $data  = json_decode(file_get_contents('php://input'), true) ?: [];
        $url   = trim((string)($data['url'] ?? ''));
        $alias = trim((string)($data['alias'] ?? ''));

        if ($url !== '' && !preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $url)) $url = 'https://' . $url;
        $parts = parse_url($url);
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || !filter_var($url, FILTER_VALIDATE_URL) || strlen($url) > 2000) {
            out(400, ['error' => 'Please enter a valid http/https link.']);
        }

        $insert = $pdo->prepare('INSERT INTO links (code, url, clicks, created) VALUES (?, ?, 0, UTC_TIMESTAMP())');

        if ($alias !== '') {
            if (!preg_match('/^[A-Za-z0-9_-]{3,30}$/', $alias)) {
                out(400, ['error' => 'Alias must be 3-30 characters (letters, numbers, - and _).']);
            }
            // Real files and tool folders at the site root win over short links.
            if (in_array(strtolower($alias), RESERVED, true) || file_exists(dirname(__DIR__) . '/' . $alias)) {
                out(409, ['error' => 'That alias is already taken.']);
            }
            try { $insert->execute([$alias, $url]); }
            catch (PDOException $e) {
                if ($e->getCode() === '23000') out(409, ['error' => 'That alias is already taken.']);
                throw $e;
            }
            $code = $alias;
        } else {
            for ($i = 0; $i < 10; $i++) {
                $code = new_code();
                try { $insert->execute([$code, $url]); break; }
                catch (PDOException $e) { if ($e->getCode() !== '23000') throw $e; $code = null; }
            }
            if (!$code) out(500, ['error' => 'Could not generate a code, try again.']);
        }
        out(201, ['code' => $code, 'url' => $url, 'clicks' => 0, 'created' => gmdate('c')]);
    }

    if ($method === 'DELETE') {
        $code = (string)($_GET['code'] ?? '');
        $del = $pdo->prepare('DELETE FROM links WHERE code = ?');
        $del->execute([$code]);
        if ($del->rowCount() === 0) out(404, ['error' => 'Link not found.']);
        out(200, ['ok' => true]);
    }

    out(405, ['error' => 'Method not allowed.']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    out(500, ['error' => 'Server error. Check your database settings in config.php.']);
}
