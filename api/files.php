<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/storage.php';

send_cors_headers('GET, DELETE, POST, OPTIONS');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$jsonBody = str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')
    ? read_json_body()
    : null;

require_auth($jsonBody);

if ($method === 'GET') {
    if (!empty($_GET['id'])) {
        $file = storage_get_file((string) $_GET['id']);
        if ($file === null) {
            json_response(['error' => 'Arquivo não encontrado.'], 404);
        }
        json_response(['file' => $file]);
    }

    $category = isset($_GET['category']) ? (string) $_GET['category'] : null;
    $query = isset($_GET['q']) ? (string) $_GET['q'] : null;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 100;
    $files = storage_list_files($category, $query, $limit);

    json_response([
        'files' => $files,
        'count' => count($files),
    ]);
}

if ($method === 'DELETE' || ($method === 'POST' && (($_POST['_method'] ?? '') === 'DELETE' || ($jsonBody['action'] ?? '') === 'delete'))) {
    $id = (string) ($_GET['id'] ?? $_POST['id'] ?? ($jsonBody['id'] ?? ''));
    if ($id === '') {
        json_response(['error' => 'Informe o parâmetro "id".'], 400);
    }

    $deleted = storage_delete_file($id);
    if (!$deleted) {
        json_response(['error' => 'Arquivo não encontrado.'], 404);
    }

    json_response(['success' => true, 'deleted_id' => $id]);
}

json_response(['error' => 'Método não permitido.'], 405);
