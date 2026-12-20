# Self-Hosted Media (PHP + Apache + MCP)

Projeto simples em PHP para hospedar **imagens, GIFs, PDFs, vídeos, áudios, fontes e documentos** com geração automática de URLs diretas e **servidor MCP integrado** para agentes de IA.

Ideal para quando você gera landing pages em HTML estático com IA e cola o HTML direto no checkout (sem subir arquivos junto), permitindo que a própria IA faça upload das imagens e receba as URLs públicas para inserir no código.

## Recursos

- **Upload protegido por token** (`Authorization: Bearer <UPLOAD_TOKEN>` ou `X-API-Token`)
- **Painel web simples** com drag-and-drop, pré-visualização, filtros e cópia rápida de URL / tag `<img>` / Markdown / download
- **URLs diretas** (`/uploads/nome-id.ext`) com suporte a cache e streaming de vídeo/áudio via Apache
- **Link de download forçado** (`/file.php?id=<id>&download=1`)
- **Servidor MCP HTTP Streamable** em `/mcp` (JSON-RPC 2.0) com as ferramentas:
  - `upload_base64` — envia arquivo em base64 ou Data URL
  - `upload_from_url` — baixa de uma URL pública e hospeda permanentemente (com proteção SSRF)
  - `list_files` — lista arquivos hospedados
  - `get_file` — retorna detalhes e URLs de um arquivo
  - `delete_file` — remove um arquivo pelo ID
- **Segurança em `uploads/`**: execução de PHP/scripts desativada via `.htaccess`, SVG servido com `Content-Security-Policy: sandbox` e metadados isolados em `uploads/_meta/`

## Deploy no Easypanel (Docker + Apache)

1. Crie um novo serviço do tipo **App** no Easypanel.
2. Conecte este repositório GitHub (`self-hosted`) usando **Build: Dockerfile**.
3. Em **Environment Variables**, adicione:
   ```env
   UPLOAD_TOKEN=seu-token-unico-aqui
   MAX_UPLOAD_MB=100
   ```
   *(Opcional: defina `PUBLIC_URL=https://media.seudominio.com` caso queira fixar o domínio nos links gerados.)*
4. Em **Mounts / Volumes**, adicione um volume persistente:
   - **Mount Path:** `/var/www/html/uploads`
5. Configure seu domínio e faça o **Deploy**.

> Um único volume em `/var/www/html/uploads` persiste tanto os arquivos quanto os metadados (`uploads/_meta/index.json`).

## Configurar o MCP no agente de IA

```json
{
  "mcpServers": {
    "self-hosted-media": {
      "url": "https://SEU-DOMINIO/mcp",
      "headers": {
        "Authorization": "Bearer SEU_UPLOAD_TOKEN"
      }
    }
  }
}
```

## Exemplos de API HTTP

### Upload multipart
```bash
curl -X POST https://SEU-DOMINIO/api/upload.php \
  -H "Authorization: Bearer SEU_UPLOAD_TOKEN" \
  -F "file=@banner.png"
```

### Upload via JSON (base64 / data_url)
```bash
curl -X POST https://SEU-DOMINIO/api/upload.php \
  -H "Authorization: Bearer SEU_UPLOAD_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"filename":"hero.png","data_url":"data:image/png;base64,..."}'
```

### Listar arquivos
```bash
curl https://SEU-DOMINIO/api/files.php \
  -H "Authorization: Bearer SEU_UPLOAD_TOKEN"
```

### Excluir arquivo
```bash
curl -X DELETE "https://SEU-DOMINIO/api/files.php?id=SEU_ID" \
  -H "Authorization: Bearer SEU_UPLOAD_TOKEN"
```

## Uso local (desenvolvimento)

```bash
cp .env.example .env
# edite .env com seu UPLOAD_TOKEN
php -S 127.0.0.1:8080
```
