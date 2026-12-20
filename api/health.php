<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

json_response([
    'status'           => 'ok',
    'service'          => APP_NAME,
    'token_configured' => UPLOAD_TOKEN !== '',
    'max_upload_mb'    => MAX_UPLOAD_MB,
    'uploads_writable' => is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR),
]);
