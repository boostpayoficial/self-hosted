<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/storage.php';

send_cors_headers('GET, POST, DELETE, OPTIONS');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method === 'GET') {
    json_response([
        'name'          => 'self-hosted-media',
        'version'       => '1.0.0',
        'protocol'      => 'MCP Streamable HTTP (JSON-RPC 2.0)',
        'endpoint'      => detect_base_url() . '/mcp',
        'auth_required' => true,
        'tools'         => [
            'upload_base64',
            'upload_from_url',
            'list_files',
            'get_file',
            'delete_file',
        ],
    ]);
}

if ($method === 'DELETE') {
    http_response_code(204);
    exit;
}

if ($method !== 'POST') {
    json_response(['error' => 'Método não permitido. Use POST para chamadas MCP JSON-RPC.'], 405);
}

$raw = file_get_contents('php://input');
$payload = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
$authContext = is_array($payload) && !array_is_list($payload) ? $payload : null;

require_auth($authContext);

if (!is_array($payload)) {
    json_response([
        'jsonrpc' => '2.0',
        'id'      => null,
        'error'   => [
            'code'    => -32700,
            'message' => 'Parse error: JSON inválido.',
        ],
    ], 400);
}

function mcp_tools_definitions(): array
{
    return [
        [
            'name'        => 'upload_base64',
            'description' => 'Faz upload de uma imagem, GIF, PDF, vídeo, áudio ou outro arquivo codificado em base64 (ou Data URL) e retorna a URL pública direta para inserir em HTML de landing pages/checkouts, além da tag HTML e link de download.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'content_base64' => [
                        'type'        => 'string',
                        'description' => 'Conteúdo do arquivo em base64 puro ou Data URL (ex: data:image/png;base64,...).',
                    ],
                    'filename' => [
                        'type'        => 'string',
                        'description' => 'Nome do arquivo com extensão (ex: hero-produto.png, banner.webp, ebook.pdf).',
                    ],
                    'mime_type' => [
                        'type'        => 'string',
                        'description' => 'MIME type opcional (ex: image/png, image/webp, video/mp4, application/pdf).',
                    ],
                    'alt' => [
                        'type'        => 'string',
                        'description' => 'Texto alternativo (alt) sugerido para a tag <img> no HTML.',
                    ],
                ],
                'required'   => ['content_base64', 'filename'],
            ],
        ],
        [
            'name'        => 'upload_from_url',
            'description' => 'Baixa um arquivo de uma URL pública (http/https) e hospeda permanentemente neste servidor, retornando a URL direta pronta para usar no HTML estático.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'url' => [
                        'type'        => 'string',
                        'description' => 'URL pública do arquivo a ser baixado e hospedado.',
                    ],
                    'filename' => [
                        'type'        => 'string',
                        'description' => 'Nome opcional para salvar o arquivo (com extensão).',
                    ],
                    'alt' => [
                        'type'        => 'string',
                        'description' => 'Texto alternativo (alt) sugerido para a tag <img>.',
                    ],
                ],
                'required'   => ['url'],
            ],
        ],
        [
            'name'        => 'list_files',
            'description' => 'Lista os arquivos hospedados neste servidor com suas URLs diretas, tags HTML e metadados.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'category' => [
                        'type'        => 'string',
                        'enum'        => ['all', 'image', 'video', 'audio', 'pdf', 'document', 'archive', 'font'],
                        'description' => 'Filtrar por categoria de mídia.',
                    ],
                    'query' => [
                        'type'        => 'string',
                        'description' => 'Filtro de busca por nome ou texto alt.',
                    ],
                    'limit' => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'maximum'     => 200,
                        'description' => 'Quantidade máxima de arquivos retornados (padrão: 50).',
                    ],
                ],
            ],
        ],
        [
            'name'        => 'get_file',
            'description' => 'Obtém os detalhes e URLs (visualização, download, tag HTML) de um arquivo específico pelo ID.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'id' => [
                        'type'        => 'string',
                        'description' => 'ID do arquivo retornado no upload ou listagem.',
                    ],
                ],
                'required'   => ['id'],
            ],
        ],
        [
            'name'        => 'delete_file',
            'description' => 'Remove permanentemente um arquivo hospedado pelo seu ID.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'id' => [
                        'type'        => 'string',
                        'description' => 'ID do arquivo a ser removido.',
                    ],
                ],
                'required'   => ['id'],
            ],
        ],
    ];
}

function mcp_tool_success(array $data): array
{
    return [
        'content' => [
            [
                'type' => 'text',
                'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ],
        ],
        'structuredContent' => $data,
        'isError'           => false,
    ];
}

function mcp_tool_error(string $message): array
{
    return [
        'content' => [
            [
                'type' => 'text',
                'text' => $message,
            ],
        ],
        'isError' => true,
    ];
}

function mcp_call_tool(string $name, array $args): array
{
    try {
        return match ($name) {
            'upload_base64' => (function () use ($args): array {
                $b64 = (string) ($args['content_base64'] ?? '');
                $filename = (string) ($args['filename'] ?? 'arquivo');
                $mime = isset($args['mime_type']) ? (string) $args['mime_type'] : null;
                $alt = isset($args['alt']) ? (string) $args['alt'] : null;
                $saved = storage_save_base64($b64, $filename, $mime, $alt);
                return mcp_tool_success(['success' => true, 'file' => $saved]);
            })(),

            'upload_from_url' => (function () use ($args): array {
                $url = (string) ($args['url'] ?? '');
                $filename = isset($args['filename']) ? (string) $args['filename'] : null;
                $alt = isset($args['alt']) ? (string) $args['alt'] : null;
                $saved = storage_save_from_url($url, $filename, $alt);
                return mcp_tool_success(['success' => true, 'file' => $saved]);
            })(),

            'list_files' => (function () use ($args): array {
                $category = isset($args['category']) ? (string) $args['category'] : null;
                $query = isset($args['query']) ? (string) $args['query'] : null;
                $limit = isset($args['limit']) ? (int) $args['limit'] : 50;
                $files = storage_list_files($category, $query, $limit);
                return mcp_tool_success(['files' => $files, 'count' => count($files)]);
            })(),

            'get_file' => (function () use ($args): array {
                $id = (string) ($args['id'] ?? '');
                $file = storage_get_file($id);
                if ($file === null) {
                    return mcp_tool_error('Arquivo não encontrado: ' . $id);
                }
                return mcp_tool_success(['file' => $file]);
            })(),

            'delete_file' => (function () use ($args): array {
                $id = (string) ($args['id'] ?? '');
                $ok = storage_delete_file($id);
                if (!$ok) {
                    return mcp_tool_error('Arquivo não encontrado para exclusão: ' . $id);
                }
                return mcp_tool_success(['success' => true, 'deleted_id' => $id]);
            })(),

            default => mcp_tool_error("Ferramenta desconhecida: {$name}"),
        };
    } catch (Throwable $e) {
        return mcp_tool_error($e->getMessage());
    }
}

function mcp_handle_request(mixed $req): ?array
{
    if (!is_array($req)) {
        return [
            'jsonrpc' => '2.0',
            'id'      => null,
            'error'   => ['code' => -32600, 'message' => 'Invalid Request'],
        ];
    }

    $id = $req['id'] ?? null;
    $hasId = array_key_exists('id', $req);
    $method = (string) ($req['method'] ?? '');
    $params = is_array($req['params'] ?? null) ? $req['params'] : [];

    // Notificações JSON-RPC (sem id) não retornam resposta
    if (!$hasId || str_starts_with($method, 'notifications/')) {
        return null;
    }

    switch ($method) {
        case 'initialize':
            $requestedVersion = (string) ($params['protocolVersion'] ?? '2025-03-26');
            $supported = ['2025-06-18', '2025-03-26', '2024-11-05'];
            $version = in_array($requestedVersion, $supported, true) ? $requestedVersion : '2025-03-26';
            return [
                'jsonrpc' => '2.0',
                'id'      => $id,
                'result'  => [
                    'protocolVersion' => $version,
                    'capabilities'    => [
                        'tools' => ['listChanged' => false],
                    ],
                    'serverInfo'      => [
                        'name'    => 'self-hosted-media',
                        'version' => '1.0.0',
                    ],
                    'instructions'    => 'Use upload_base64 ou upload_from_url para hospedar imagens, GIFs, PDFs, vídeos ou áudios e insira a URL retornada (campo url) diretamente no HTML.',
                ],
            ];

        case 'ping':
            return [
                'jsonrpc' => '2.0',
                'id'      => $id,
                'result'  => new stdClass(),
            ];

        case 'tools/list':
            return [
                'jsonrpc' => '2.0',
                'id'      => $id,
                'result'  => [
                    'tools' => mcp_tools_definitions(),
                ],
            ];

        case 'tools/call':
            $toolName = (string) ($params['name'] ?? '');
            $toolArgs = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
            if ($toolName === '') {
                return [
                    'jsonrpc' => '2.0',
                    'id'      => $id,
                    'error'   => ['code' => -32602, 'message' => 'Parâmetro "name" é obrigatório em tools/call.'],
                ];
            }
            return [
                'jsonrpc' => '2.0',
                'id'      => $id,
                'result'  => mcp_call_tool($toolName, $toolArgs),
            ];

        default:
            return [
                'jsonrpc' => '2.0',
                'id'      => $id,
                'error'   => ['code' => -32601, 'message' => "Método não encontrado: {$method}"],
            ];
    }
}

if (array_is_list($payload)) {
    $responses = [];
    foreach ($payload as $item) {
        $resp = mcp_handle_request($item);
        if ($resp !== null) {
            $responses[] = $resp;
        }
    }
    if (count($responses) === 0) {
        http_response_code(202);
        exit;
    }
    json_response($responses, 200);
}

$response = mcp_handle_request($payload);
if ($response === null) {
    http_response_code(202);
    exit;
}

json_response($response, 200);
