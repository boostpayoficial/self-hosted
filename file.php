<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/storage.php';

$id = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$download = isset($_GET['download']) && $_GET['download'] === '1';

if ($id === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'ID do arquivo ausente.';
    exit;
}

$record = storage_get_file($id);
if ($record === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Arquivo não encontrado.';
    exit;
}

$path = rtrim(UPLOAD_DIR, '/') . '/' . basename((string) $record['filename']);
if (!is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Arquivo físico não encontrado.';
    exit;
}

$mime = (string) $record['mime_type'];
$origName = str_replace(['"', "\r", "\n"], '_', (string) $record['original_name']);
$disposition = $download ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . $origName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
header('Access-Control-Allow-Origin: *');

if ($mime === 'image/svg+xml') {
    header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'");
}

readfile($path);
exit;
