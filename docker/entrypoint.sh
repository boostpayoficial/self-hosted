#!/bin/sh
set -e

UPLOAD_PATH="${UPLOAD_DIR:-/var/www/html/uploads}"
mkdir -p "$UPLOAD_PATH/_meta"

# Garante que o Apache consiga gravar mesmo em volumes montados pelo Easypanel
chown -R www-data:www-data "$UPLOAD_PATH" 2>/dev/null || true
chmod -R 775 "$UPLOAD_PATH" 2>/dev/null || true

# Garante proteção do diretório de metadados
if [ ! -f "$UPLOAD_PATH/_meta/.htaccess" ]; then
    echo "Require all denied" > "$UPLOAD_PATH/_meta/.htaccess"
fi

# Copia .htaccess de proteção caso o volume montado esteja vazio
if [ ! -f "$UPLOAD_PATH/.htaccess" ] && [ -f /opt/uploads-htaccess ]; then
    cp /opt/uploads-htaccess "$UPLOAD_PATH/.htaccess"
    chown www-data:www-data "$UPLOAD_PATH/.htaccess" 2>/dev/null || true
fi

exec "$@"
