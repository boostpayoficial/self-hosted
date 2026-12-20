<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function allowed_extensions_map(): array
{
    return [
        // Imagens
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'bmp'  => 'image/bmp',
        'tiff' => 'image/tiff',
        'tif'  => 'image/tiff',
        // Vídeos
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'mov'  => 'video/quicktime',
        'm4v'  => 'video/x-m4v',
        'ogg'  => 'video/ogg',
        'ogv'  => 'video/ogg',
        // Áudios
        'mp3'  => 'audio/mpeg',
        'wav'  => 'audio/wav',
        'm4a'  => 'audio/mp4',
        'aac'  => 'audio/aac',
        'oga'  => 'audio/ogg',
        'flac' => 'audio/flac',
        'opus' => 'audio/opus',
        // Documentos & PDF
        'pdf'  => 'application/pdf',
        'txt'  => 'text/plain',
        'csv'  => 'text/csv',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        // Arquivos compactados & Fontes
        'zip'   => 'application/zip',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'otf'   => 'font/otf',
        'json'  => 'application/json',
    ];
}

function extension_from_mime(string $mime): ?string
{
    $mime = strtolower(trim(explode(';', $mime)[0]));
    $map = [
        'image/jpeg'      => 'jpg',
        'image/jpg'       => 'jpg',
        'image/png'       => 'png',
        'image/gif'       => 'gif',
        'image/webp'      => 'webp',
        'image/avif'      => 'avif',
        'image/svg+xml'   => 'svg',
        'image/x-icon'    => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/bmp'       => 'bmp',
        'image/tiff'      => 'tiff',
        'video/mp4'       => 'mp4',
        'video/webm'      => 'webm',
        'video/quicktime' => 'mov',
        'video/x-m4v'     => 'm4v',
        'video/ogg'       => 'ogv',
        'audio/mpeg'      => 'mp3',
        'audio/mp3'       => 'mp3',
        'audio/wav'       => 'wav',
        'audio/x-wav'     => 'wav',
        'audio/mp4'       => 'm4a',
        'audio/x-m4a'     => 'm4a',
        'audio/aac'       => 'aac',
        'audio/ogg'       => 'oga',
        'audio/flac'      => 'flac',
        'audio/opus'      => 'opus',
        'application/pdf' => 'pdf',
        'text/plain'      => 'txt',
        'text/csv'        => 'csv',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/json' => 'json',
        'font/woff'       => 'woff',
        'font/woff2'      => 'woff2',
        'font/ttf'        => 'ttf',
        'font/otf'        => 'otf',
    ];
    return $map[$mime] ?? null;
}

function classify_mime(string $mime, string $ext): string
{
    if (str_starts_with($mime, 'image/')) {
        return 'image';
    }
    if (str_starts_with($mime, 'video/')) {
        return 'video';
    }
    if (str_starts_with($mime, 'audio/')) {
        return 'audio';
    }
    if ($mime === 'application/pdf' || $ext === 'pdf') {
        return 'pdf';
    }
    if (in_array($ext, ['zip'], true)) {
        return 'archive';
    }
    if (in_array($ext, ['woff', 'woff2', 'ttf', 'otf'], true)) {
        return 'font';
    }
    return 'document';
}

function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $value = $bytes / 1024;
    $idx = 0;
    while ($value >= 1024 && $idx < count($units) - 1) {
        $value /= 1024;
        $idx++;
    }
    return number_format($value, $value >= 100 ? 0 : 1, ',', '.') . ' ' . $units[$idx];
}

function sanitize_slug(string $name): string
{
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $base) ?? '';
    $base = trim($base, '-_');
    if ($base === '') {
        return '';
    }
    return strtolower(substr($base, 0, 48));
}

function generate_file_id(): string
{
    return bin2hex(random_bytes(8));
}

function storage_with_lock(callable $callback): mixed
{
    if (!is_dir(META_DIR)) {
        @mkdir(META_DIR, 0775, true);
    }

    $fp = fopen(META_FILE, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Não foi possível abrir o arquivo de metadados.');
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            throw new RuntimeException('Não foi possível obter lock do arquivo de metadados.');
        }

        $raw = stream_get_contents($fp);
        $records = [];
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $records = $decoded;
            }
        }

        $result = $callback($records, function (array $updated) use ($fp): void {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(array_values($updated), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            fflush($fp);
        });

        flock($fp, LOCK_UN);
        return $result;
    } finally {
        fclose($fp);
    }
}

function detect_mime_from_file(string $path, string $ext): string
{
    $detected = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $m = finfo_file($finfo, $path);
            finfo_close($finfo);
            if (is_string($m)) {
                $detected = strtolower(trim($m));
            }
        }
    }

    $allowed = allowed_extensions_map();
    if ($detected === '' || $detected === 'application/octet-stream') {
        return $allowed[$ext] ?? 'application/octet-stream';
    }

    // Corrige casos onde finfo detecta SVG como text/xml ou text/plain
    if ($ext === 'svg' && in_array($detected, ['text/xml', 'text/plain', 'application/xml', 'image/svg'], true)) {
        return 'image/svg+xml';
    }

    // Corrige CSV/JSON/fontes eventualmente detectados como text/plain
    if (isset($allowed[$ext]) && in_array($ext, ['css', 'csv', 'json', 'woff', 'woff2', 'ttf', 'otf'], true)) {
        return $allowed[$ext];
    }

    return $detected;
}

function storage_register_file(string $tmpPath, string $originalName, ?string $declaredMime = null, bool $isUploadedFile = false, ?string $altText = null): array
{
    if (!is_file($tmpPath)) {
        throw new InvalidArgumentException('Arquivo temporário não encontrado.');
    }

    $size = filesize($tmpPath);
    if ($size === false || $size <= 0) {
        throw new InvalidArgumentException('O arquivo enviado está vazio.');
    }
    if ($size > MAX_UPLOAD_BYTES) {
        throw new InvalidArgumentException('Arquivo excede o limite máximo de ' . MAX_UPLOAD_MB . ' MB.');
    }

    $allowed = allowed_extensions_map();
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === '' && $declaredMime !== null) {
        $ext = extension_from_mime($declaredMime) ?? '';
    }

    $detectedMime = detect_mime_from_file($tmpPath, $ext);
    if ($ext === '') {
        $ext = extension_from_mime($detectedMime) ?? '';
    }

    if ($ext === '' || !array_key_exists($ext, $allowed)) {
        $allowedList = implode(', ', array_keys($allowed));
        throw new InvalidArgumentException("Tipo de arquivo não permitido (.{$ext}). Permitidos: {$allowedList}");
    }

    // Bloqueia conteúdo executável PHP disfarçado em SVG/TXT etc.
    if (in_array($ext, ['svg', 'txt', 'csv', 'json'], true)) {
        $sample = file_get_contents($tmpPath, false, null, 0, 1024) ?: '';
        if (stripos($sample, '<?php') !== false) {
            throw new InvalidArgumentException('Conteúdo potencialmente inseguro detectado.');
        }
    }

    $id = generate_file_id();
    $slug = sanitize_slug($originalName);
    $storedFilename = ($slug !== '' ? $slug . '-' : '') . $id . '.' . $ext;
    $destination = rtrim(UPLOAD_DIR, '/') . '/' . $storedFilename;

    if ($isUploadedFile) {
        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Falha ao salvar o arquivo no diretório de uploads.');
        }
    } else {
        if (!rename($tmpPath, $destination)) {
            if (!copy($tmpPath, $destination)) {
                throw new RuntimeException('Falha ao gravar o arquivo no diretório de uploads.');
            }
            @unlink($tmpPath);
        }
    }

    @chmod($destination, 0644);

    $finalMime = $allowed[$ext];
    // Se for imagem/vídeo/áudio, mantém o MIME detectado quando for específico e seguro
    if (
        str_starts_with($detectedMime, 'image/') ||
        str_starts_with($detectedMime, 'video/') ||
        str_starts_with($detectedMime, 'audio/')
    ) {
        $finalMime = $detectedMime === 'image/svg' ? 'image/svg+xml' : $detectedMime;
    }

    $record = [
        'id'            => $id,
        'filename'      => $storedFilename,
        'original_name' => basename($originalName) !== '' ? basename($originalName) : $storedFilename,
        'mime_type'     => $finalMime,
        'category'      => classify_mime($finalMime, $ext),
        'extension'     => $ext,
        'size'          => $size,
        'alt'           => $altText !== null && trim($altText) !== '' ? trim($altText) : null,
        'created_at'    => gmdate('c'),
    ];

    storage_with_lock(function (array $records, callable $save) use ($record): void {
        array_unshift($records, $record);
        $save($records);
    });

    return storage_format_file($record);
}

function storage_save_uploaded_file(array $file, ?string $altText = null): array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'Arquivo excede upload_max_filesize do servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'Arquivo excede o limite do formulário.',
            UPLOAD_ERR_PARTIAL    => 'Upload incompleto.',
            UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário ausente no servidor.',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao gravar arquivo no disco.',
            UPLOAD_ERR_EXTENSION  => 'Upload bloqueado por extensão do PHP.',
        ];
        throw new InvalidArgumentException($messages[$error] ?? 'Erro no upload.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $origName = (string) ($file['name'] ?? 'arquivo');
    $mime = isset($file['type']) ? (string) $file['type'] : null;

    return storage_register_file($tmpName, $origName, $mime, true, $altText);
}

function storage_save_base64(string $data, string $filename = 'arquivo', ?string $mimeType = null, ?string $altText = null): array
{
    $data = trim($data);
    if ($data === '') {
        throw new InvalidArgumentException('Conteúdo base64 vazio.');
    }

    // Suporta Data URL: data:image/png;base64,iVBOR...
    if (preg_match('/^data:([^;,]+)(?:;[^,]+)*;base64,(.*)$/is', $data, $matches)) {
        $mimeType = $mimeType ?: trim($matches[1]);
        $data = $matches[2];
    }

    $cleaned = preg_replace('/\s+/', '', $data) ?? '';
    $decoded = base64_decode($cleaned, true);
    if ($decoded === false || $decoded === '') {
        throw new InvalidArgumentException('Base64 inválido.');
    }
    if (strlen($decoded) > MAX_UPLOAD_BYTES) {
        throw new InvalidArgumentException('Arquivo excede o limite máximo de ' . MAX_UPLOAD_MB . ' MB.');
    }

    $tmpFile = tempnam(sys_get_temp_dir(), 'sh_b64_');
    if ($tmpFile === false) {
        throw new RuntimeException('Falha ao criar arquivo temporário.');
    }

    try {
        file_put_contents($tmpFile, $decoded);
        return storage_register_file($tmpFile, $filename, $mimeType, false, $altText);
    } finally {
        if (is_file($tmpFile)) {
            @unlink($tmpFile);
        }
    }
}

function is_public_ip(string $ip): bool
{
    return filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

function validate_remote_url(string $url): void
{
    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        throw new InvalidArgumentException('URL inválida.');
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('Apenas URLs http:// ou https:// são permitidas.');
    }

    $host = strtolower($parts['host']);
    if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        throw new InvalidArgumentException('Host não permitido.');
    }

    // Resolve DNS e bloqueia IPs privados/reservados (proteção contra SSRF)
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        if (!is_public_ip($host)) {
            throw new InvalidArgumentException('Endereço IP privado ou reservado não é permitido.');
        }
        return;
    }

    $records = @dns_get_record($host, DNS_A + DNS_AAAA);
    if (!is_array($records) || count($records) === 0) {
        $ip = gethostbyname($host);
        if ($ip === $host || !is_public_ip($ip)) {
            throw new InvalidArgumentException('Não foi possível validar o destino da URL.');
        }
        return;
    }

    foreach ($records as $rec) {
        $ip = $rec['ip'] ?? ($rec['ipv6'] ?? '');
        if ($ip !== '' && !is_public_ip($ip)) {
            throw new InvalidArgumentException('URL aponta para IP privado/reservado não permitido.');
        }
    }
}

function storage_save_from_url(string $url, ?string $filename = null, ?string $altText = null): array
{
    $url = trim($url);
    validate_remote_url($url);

    $tmpFile = tempnam(sys_get_temp_dir(), 'sh_url_');
    if ($tmpFile === false) {
        throw new RuntimeException('Falha ao criar arquivo temporário.');
    }

    $contentType = null;
    try {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $fp = fopen($tmpFile, 'wb');
            if ($ch === false || $fp === false) {
                throw new RuntimeException('Falha ao iniciar download remoto.');
            }

            curl_setopt_array($ch, [
                CURLOPT_FILE           => $fp,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 60,
                CURLOPT_USERAGENT      => 'SelfHostedMedia/1.0',
                CURLOPT_NOPROGRESS     => false,
                CURLOPT_PROGRESSFUNCTION => function ($ch, int $dlTotal, int $dlNow): int {
                    if ($dlNow > MAX_UPLOAD_BYTES || $dlTotal > MAX_UPLOAD_BYTES) {
                        return 1;
                    }
                    return 0;
                },
            ]);

            $ok = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            $err = curl_error($ch);
            curl_close($ch);
            fclose($fp);

            if ($ok === false || $httpCode >= 400 || $httpCode === 0) {
                throw new RuntimeException("Falha ao baixar URL (HTTP {$httpCode}): {$err}");
            }
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method'          => 'GET',
                    'timeout'         => 30,
                    'follow_location' => 0,
                    'user_agent'      => 'SelfHostedMedia/1.0',
                ],
            ]);
            $data = @file_get_contents($url, false, $ctx, 0, MAX_UPLOAD_BYTES + 1);
            if ($data === false) {
                throw new RuntimeException('Falha ao baixar arquivo da URL.');
            }
            if (strlen($data) > MAX_UPLOAD_BYTES) {
                throw new InvalidArgumentException('Arquivo remoto excede o limite de ' . MAX_UPLOAD_MB . ' MB.');
            }
            file_put_contents($tmpFile, $data);
        }

        if ($filename === null || trim($filename) === '') {
            $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
            $filename = basename($path) !== '' ? basename($path) : 'arquivo';
        }

        return storage_register_file($tmpFile, $filename, $contentType ?: null, false, $altText);
    } finally {
        if (is_file($tmpFile)) {
            @unlink($tmpFile);
        }
    }
}

function storage_format_file(array $record): array
{
    $baseUrl = detect_base_url();
    $filename = (string) $record['filename'];
    $id = (string) $record['id'];
    $url = $baseUrl . '/uploads/' . rawurlencode($filename);
    $viewUrl = $baseUrl . '/file.php?id=' . rawurlencode($id);
    $downloadUrl = $baseUrl . '/file.php?id=' . rawurlencode($id) . '&download=1';
    $alt = htmlspecialchars((string) ($record['alt'] ?? pathinfo((string) $record['original_name'], PATHINFO_FILENAME)), ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $category = (string) ($record['category'] ?? 'document');

    $htmlTag = match ($category) {
        'image' => sprintf('<img src="%s" alt="%s" loading="lazy">', $safeUrl, $alt),
        'video' => sprintf('<video src="%s" controls playsinline></video>', $safeUrl),
        'audio' => sprintf('<audio src="%s" controls></audio>', $safeUrl),
        default => sprintf('<a href="%s" target="_blank" rel="noopener">%s</a>', $safeUrl, $alt),
    };

    $markdown = $category === 'image'
        ? sprintf('![%s](%s)', $record['alt'] ?? $record['original_name'], $url)
        : sprintf('[%s](%s)', $record['original_name'], $url);

    return [
        'id'            => $id,
        'filename'      => $filename,
        'original_name' => $record['original_name'],
        'mime_type'     => $record['mime_type'],
        'category'      => $category,
        'extension'     => $record['extension'],
        'size'          => (int) $record['size'],
        'size_human'    => format_bytes((int) $record['size']),
        'alt'           => $record['alt'] ?? null,
        'url'           => $url,
        'view_url'      => $viewUrl,
        'download_url'  => $downloadUrl,
        'html_tag'      => $htmlTag,
        'markdown'      => $markdown,
        'created_at'    => $record['created_at'],
    ];
}

function storage_list_files(?string $category = null, ?string $query = null, int $limit = 100): array
{
    $records = storage_with_lock(fn (array $records): array => $records);
    $category = $category !== null ? strtolower(trim($category)) : '';
    $query = $query !== null ? strtolower(trim($query)) : '';
    $limit = max(1, min(500, $limit));

    $out = [];
    foreach ($records as $record) {
        if ($category !== '' && $category !== 'all' && ($record['category'] ?? '') !== $category) {
            continue;
        }
        if ($query !== '') {
            $haystack = strtolower(($record['original_name'] ?? '') . ' ' . ($record['filename'] ?? '') . ' ' . ($record['alt'] ?? ''));
            if (!str_contains($haystack, $query)) {
                continue;
            }
        }
        $out[] = storage_format_file($record);
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function storage_get_file(string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }

    $found = storage_with_lock(function (array $records) use ($id): ?array {
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                return $record;
            }
        }
        return null;
    });

    return $found !== null ? storage_format_file($found) : null;
}

function storage_delete_file(string $id): bool
{
    $id = trim($id);
    if ($id === '') {
        return false;
    }

    return (bool) storage_with_lock(function (array $records, callable $save) use ($id): bool {
        $remaining = [];
        $deleted = null;
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                $deleted = $record;
                continue;
            }
            $remaining[] = $record;
        }
        if ($deleted === null) {
            return false;
        }
        $save($remaining);
        $path = rtrim(UPLOAD_DIR, '/') . '/' . basename((string) $deleted['filename']);
        if (is_file($path)) {
            @unlink($path);
        }
        return true;
    });
}
