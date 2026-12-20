<?php
declare(strict_types=1);

// Carrega arquivo .env local caso exista (sem sobrescrever variáveis já definidas no ambiente)
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', env_str('APP_NAME', 'Self-Hosted Media'));
define('UPLOAD_TOKEN', env_str('UPLOAD_TOKEN', ''));
define('UPLOAD_DIR', env_str('UPLOAD_DIR', APP_ROOT . '/uploads'));
define('META_DIR', UPLOAD_DIR . '/_meta');
define('META_FILE', META_DIR . '/index.json');
define('MAX_UPLOAD_MB', max(1, (int) env_str('MAX_UPLOAD_MB', '100')));
define('MAX_UPLOAD_BYTES', MAX_UPLOAD_MB * 1024 * 1024);
define('CORS_ORIGIN', env_str('CORS_ORIGIN', '*'));

// Garante que os diretórios de upload e metadados existam
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0775, true);
}
if (!is_dir(META_DIR)) {
    @mkdir(META_DIR, 0775, true);
}

// Garante proteção contra acesso direto a metadados e execução de scripts em uploads/
$metaHtaccess = META_DIR . '/.htaccess';
if (!is_file($metaHtaccess)) {
    @file_put_contents($metaHtaccess, "Require all denied\n");
}

function env_str(string $key, string $default = ''): string
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    $trimmed = trim($value);
    return $trimmed === '' ? $default : $trimmed;
}

function detect_base_url(): string
{
    $configured = env_str('PUBLIC_URL', '');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $isHttps = (
        strtolower($forwardedProto) === 'https' ||
        (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
        ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
    );
    $scheme = $isHttps ? 'https' : 'http';

    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    // Se houver múltiplos hosts em proxy reverso, pega o primeiro
    if (str_contains($host, ',')) {
        $host = trim(explode(',', $host)[0]);
    }

    return $scheme . '://' . $host;
}

function send_cors_headers(string $methods = 'GET, POST, DELETE, OPTIONS'): void
{
    header('Access-Control-Allow-Origin: ' . CORS_ORIGIN);
    header('Access-Control-Allow-Methods: ' . $methods);
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-Token, Mcp-Session-Id');
    header('Access-Control-Expose-Headers: Mcp-Session-Id');
}

function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}
