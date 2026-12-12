<?php
// Development server for the loopback-only preview. Never use this router in production.
declare(strict_types=1);
$host = $_SERVER['HTTP_HOST'] ?? '';
$allowedPort = (int)(parse_url(getenv('DJ_URL'), PHP_URL_PORT) ?: 3188);
if (!in_array($host, ["127.0.0.1:$allowedPort", "localhost:$allowedPort"], true)) {
    http_response_code(403);
    exit;
}
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (!str_contains($path, '..') && preg_match('~^/[a-zA-Z0-9_./-]+\.(css|js|svg|png|gif|ico|webp|woff2?|ttf|map|jpg|jpeg|pdf|html)$~D', $path)
    && is_file($_SERVER['DOCUMENT_ROOT'] . $path)) {
    return false;
}
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['PATH_INFO']);
require $_SERVER['SCRIPT_FILENAME'];
