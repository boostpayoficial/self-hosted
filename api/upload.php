<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/storage.php';

send_cors_headers('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método não permitido. Use POST.'], 405);
}

$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$isJson = str_contains($contentType, 'application/json');
$jsonBody = $isJson ? read_json_body() : null;

require_auth($jsonBody);

try {
    // 1. Upload via JSON (base64 / data_url ou source_url)
    if ($isJson) {
        if (!is_array($jsonBody) || count($jsonBody) === 0) {
            json_response(['error' => 'Corpo JSON inválido ou vazio.'], 400);
        }

        $alt = isset($jsonBody['alt']) ? (string) $jsonBody['alt'] : null;

        if (!empty($jsonBody['base64']) || !empty($jsonBody['data_url'])) {
            $data = (string) ($jsonBody['data_url'] ?? $jsonBody['base64']);
            $filename = (string) ($jsonBody['filename'] ?? 'arquivo');
            $mime = isset($jsonBody['mime_type']) ? (string) $jsonBody['mime_type'] : null;
            $saved = storage_save_base64($data, $filename, $mime, $alt);
            json_response(['success' => true, 'file' => $saved], 201);
        }

        if (!empty($jsonBody['source_url'])) {
            $sourceUrl = (string) $jsonBody['source_url'];
            $filename = isset($jsonBody['filename']) ? (string) $jsonBody['filename'] : null;
            $saved = storage_save_from_url($sourceUrl, $filename, $alt);
            json_response(['success' => true, 'file' => $saved], 201);
        }

        json_response([
            'error' => 'Informe "base64", "data_url" ou "source_url" no JSON, ou envie via multipart/form-data.'
        ], 400);
    }

    // 2. Upload via multipart/form-data
    $alt = isset($_POST['alt']) ? (string) $_POST['alt'] : null;

    if (isset($_FILES['file'])) {
        $saved = storage_save_uploaded_file($_FILES['file'], $alt);
        json_response(['success' => true, 'file' => $saved], 201);
    }

    if (isset($_FILES['files']) && is_array($_FILES['files']['name'])) {
        $results = [];
        $errors = [];
        $count = count($_FILES['files']['name']);
        for ($i = 0; $i < $count; $i++) {
            $single = [
                'name'     => $_FILES['files']['name'][$i],
                'type'     => $_FILES['files']['type'][$i] ?? '',
                'tmp_name' => $_FILES['files']['tmp_name'][$i] ?? '',
                'error'    => $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['files']['size'][$i] ?? 0,
            ];
            try {
                $results[] = storage_save_uploaded_file($single, $alt);
            } catch (Throwable $e) {
                $errors[] = [
                    'file'  => (string) $single['name'],
                    'error' => $e->getMessage(),
                ];
            }
        }
        $status = count($results) > 0 ? 201 : 400;
        json_response([
            'success' => count($results) > 0,
            'files'   => $results,
            'errors'  => $errors,
        ], $status);
    }

    json_response(['error' => 'Nenhum arquivo encontrado no campo "file" ou "files[]".'], 400);
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    json_response(['error' => 'Erro interno ao processar upload: ' . $e->getMessage()], 500);
}
