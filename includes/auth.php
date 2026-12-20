<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function extract_request_token(?array $jsonBody = null): string
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($authHeader === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                $lk = strtolower((string) $k);
                if ($lk === 'authorization') {
                    $authHeader = (string) $v;
                    break;
                }
                if ($lk === 'x-api-token' && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }
        }
    }

    if ($authHeader !== '' && preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $m)) {
        return trim($m[1]);
    }

    if (!empty($_SERVER['HTTP_X_API_TOKEN'])) {
        return trim((string) $_SERVER['HTTP_X_API_TOKEN']);
    }

    if (!empty($_GET['token']) && is_string($_GET['token'])) {
        return trim($_GET['token']);
    }

    if (!empty($_POST['token']) && is_string($_POST['token'])) {
        return trim($_POST['token']);
    }

    if (is_array($jsonBody) && !empty($jsonBody['token']) && is_string($jsonBody['token'])) {
        return trim($jsonBody['token']);
    }

    return '';
}

function is_token_configured(): bool
{
    return UPLOAD_TOKEN !== '';
}

function verify_request_token(?array $jsonBody = null): bool
{
    if (!is_token_configured()) {
        return false;
    }
    $provided = extract_request_token($jsonBody);
    if ($provided === '') {
        return false;
    }
    return hash_equals(UPLOAD_TOKEN, $provided);
}

function require_auth(?array $jsonBody = null): void
{
    if (!is_token_configured()) {
        json_response([
            'error' => 'UPLOAD_TOKEN não está configurado no servidor.',
            'hint' => 'Defina a variável de ambiente UPLOAD_TOKEN no Easypanel ou no arquivo .env.'
        ], 503);
    }

    if (!verify_request_token($jsonBody)) {
        header('WWW-Authenticate: Bearer realm="Self-Hosted Media"');
        json_response([
            'error' => 'Token inválido ou ausente.',
            'hint' => 'Envie o header Authorization: Bearer <UPLOAD_TOKEN> ou X-API-Token: <UPLOAD_TOKEN>.'
        ], 401);
    }
}
