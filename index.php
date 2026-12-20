<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$baseUrl = detect_base_url();
$tokenConfigured = UPLOAD_TOKEN !== '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  :root {
    --bg: #0f1115;
    --card: #171a21;
    --card-2: #1f242e;
    --border: #2a3140;
    --text: #e6eaf2;
    --muted: #8b95a7;
    --accent: #3b82f6;
    --accent-hover: #2563eb;
    --ok: #10b981;
    --danger: #ef4444;
    --radius: 12px;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.5;
  }
  .container {
    max-width: 1120px;
    margin: 0 auto;
    padding: 24px 16px 64px;
  }
  header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
  }
  header h1 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    letter-spacing: -0.02em;
  }
  .subtitle { color: var(--muted); font-size: 13px; margin-top: 2px; }
  .actions { display: flex; gap: 8px; flex-wrap: wrap; }
  button, .btn {
    border: 1px solid var(--border);
    background: var(--card-2);
    color: var(--text);
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background .15s, border-color .15s;
  }
  button:hover, .btn:hover { background: #282f3c; border-color: #3a4457; }
  button.primary { background: var(--accent); border-color: var(--accent); color: #fff; }
  button.primary:hover { background: var(--accent-hover); }
  button.danger { color: #fca5a5; border-color: #4c2328; background: #2a1719; }
  button.danger:hover { background: #3b1c20; }
  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 18px;
    margin-bottom: 18px;
  }
  .alert {
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 13px;
    margin-bottom: 16px;
    border: 1px solid #5c3a1f;
    background: #2b1d12;
    color: #fdba74;
  }
  .token-row {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
  }
  input[type="text"], input[type="password"], select {
    background: var(--bg);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 9px 12px;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
  }
  input[type="text"]:focus, input[type="password"]:focus, select:focus {
    border-color: var(--accent);
  }
  .token-row input { flex: 1; min-width: 240px; }
  .dropzone {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 36px 20px;
    text-align: center;
    cursor: pointer;
    transition: border-color .15s, background .15s;
  }
  .dropzone.dragover {
    border-color: var(--accent);
    background: rgba(59, 130, 246, 0.08);
  }
  .dropzone p { margin: 6px 0; color: var(--muted); font-size: 14px; }
  .dropzone strong { color: var(--text); }
  .toolbar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
  }
  .toolbar-left { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 14px;
  }
  .file-card {
    background: var(--card-2);
    border: 1px solid var(--border);
    border-radius: 10px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }
  .preview {
    height: 160px;
    background: #0b0d11;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
  }
  .preview img, .preview video {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }
  .preview audio { width: 92%; }
  .badge {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    padding: 4px 8px;
    border-radius: 6px;
    background: #232936;
    color: #93c5fd;
    letter-spacing: 0.04em;
  }
  .file-body { padding: 12px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
  .file-name {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .file-meta { font-size: 12px; color: var(--muted); }
  .file-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: auto; }
  .file-actions button, .file-actions a { padding: 5px 9px; font-size: 12px; }
  pre {
    background: #0b0d11;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px;
    overflow-x: auto;
    font-size: 12px;
    color: #c9d1d9;
    margin: 8px 0 0;
  }
  .hidden { display: none !important; }
  .toast {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: var(--ok);
    color: #052e1c;
    font-weight: 600;
    font-size: 13px;
    padding: 10px 16px;
    border-radius: 8px;
    opacity: 0;
    transform: translateY(10px);
    transition: opacity .2s, transform .2s;
    pointer-events: none;
    z-index: 50;
  }
  .toast.show { opacity: 1; transform: translateY(0); }
  .toast.error { background: var(--danger); color: #fff; }
  .status-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--muted);
    margin-right: 4px;
  }
  .status-dot.ok { background: var(--ok); }
</style>
</head>
<body>
<div class="container">
  <header>
    <div>
      <h1><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
      <div class="subtitle">Hospedagem direta de imagens, GIFs, PDFs, vídeos e áudios + Servidor MCP para agentes de IA</div>
    </div>
    <div class="actions">
      <button type="button" id="toggleMcp">Configurar MCP</button>
      <button type="button" id="logoutBtn" class="hidden">Sair</button>
    </div>
  </header>

  <?php if (!$tokenConfigured): ?>
  <div class="alert">
    <strong>Atenção:</strong> A variável de ambiente <code>UPLOAD_TOKEN</code> ainda não está configurada neste servidor. Defina-a no Easypanel (ou no arquivo <code>.env</code>) para habilitar uploads e autenticação MCP.
  </div>
  <?php endif; ?>

  <div class="card hidden" id="mcpPanel">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
      <strong>Conexão MCP (HTTP Streamable)</strong>
      <button type="button" id="copyMcpConfig">Copiar JSON</button>
    </div>
    <p class="subtitle" style="margin:6px 0 8px;">
      Endpoint: <code><?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/mcp</code> &bull;
      Ferramentas: <code>upload_base64</code>, <code>upload_from_url</code>, <code>list_files</code>, <code>get_file</code>, <code>delete_file</code>
    </p>
    <pre id="mcpJson">{
  "mcpServers": {
    "self-hosted-media": {
      "url": "<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/mcp",
      "headers": {
        "Authorization": "Bearer SEU_UPLOAD_TOKEN"
      }
    }
  }
}</pre>
  </div>

  <div class="card" id="authCard">
    <div class="token-row">
      <input type="password" id="tokenInput" placeholder="Cole seu UPLOAD_TOKEN para gerenciar e enviar arquivos" autocomplete="off">
      <button type="button" class="primary" id="saveTokenBtn">Conectar</button>
    </div>
  </div>

  <div id="appArea" class="hidden">
    <div class="card">
      <div class="dropzone" id="dropzone">
        <strong>Arraste e solte arquivos aqui</strong> ou clique para selecionar
        <p>Imagens, GIFs, PDFs, vídeos, áudios, fontes e documentos (máx. <?= (int) MAX_UPLOAD_MB ?> MB por arquivo)</p>
        <input type="file" id="fileInput" multiple class="hidden">
      </div>
      <div id="uploadStatus" class="subtitle" style="margin-top:10px;"></div>
    </div>

    <div class="card">
      <div class="toolbar">
        <div class="toolbar-left">
          <span class="subtitle"><span class="status-dot ok"></span><span id="fileCount">0 arquivos</span></span>
          <select id="categoryFilter">
            <option value="all">Todas as categorias</option>
            <option value="image">Imagens / GIFs</option>
            <option value="video">Vídeos</option>
            <option value="audio">Áudios</option>
            <option value="pdf">PDFs</option>
            <option value="document">Documentos</option>
            <option value="archive">Compactados</option>
            <option value="font">Fontes</option>
          </select>
          <input type="text" id="searchInput" placeholder="Buscar por nome...">
        </div>
        <button type="button" id="refreshBtn">Atualizar</button>
      </div>
      <div id="filesGrid" class="grid"></div>
      <p id="emptyMsg" class="subtitle hidden" style="text-align:center;padding:24px 0;">Nenhum arquivo encontrado.</p>
    </div>
  </div>
</div>

<div id="toast" class="toast"></div>

<script>
(() => {
  const TOKEN_KEY = 'sh_media_token';
  const authCard = document.getElementById('authCard');
  const appArea = document.getElementById('appArea');
  const logoutBtn = document.getElementById('logoutBtn');
  const tokenInput = document.getElementById('tokenInput');
  const saveTokenBtn = document.getElementById('saveTokenBtn');
  const dropzone = document.getElementById('dropzone');
  const fileInput = document.getElementById('fileInput');
  const uploadStatus = document.getElementById('uploadStatus');
  const filesGrid = document.getElementById('filesGrid');
  const emptyMsg = document.getElementById('emptyMsg');
  const fileCount = document.getElementById('fileCount');
  const categoryFilter = document.getElementById('categoryFilter');
  const searchInput = document.getElementById('searchInput');
  const refreshBtn = document.getElementById('refreshBtn');
  const toggleMcp = document.getElementById('toggleMcp');
  const mcpPanel = document.getElementById('mcpPanel');
  const copyMcpConfig = document.getElementById('copyMcpConfig');
  const mcpJson = document.getElementById('mcpJson');
  const toastEl = document.getElementById('toast');

  let toastTimer = null;
  let searchTimer = null;

  function toast(msg, isError = false) {
    toastEl.textContent = msg;
    toastEl.className = 'toast show' + (isError ? ' error' : '');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toastEl.className = 'toast'; }, 2400);
  }

  function getToken() {
    return localStorage.getItem(TOKEN_KEY) || '';
  }

  function setConnected(connected) {
    authCard.classList.toggle('hidden', connected);
    appArea.classList.toggle('hidden', !connected);
    logoutBtn.classList.toggle('hidden', !connected);
    updateMcpSnippet();
  }

  function updateMcpSnippet() {
    const t = getToken() || 'SEU_UPLOAD_TOKEN';
    mcpJson.textContent = JSON.stringify({
      mcpServers: {
        'self-hosted-media': {
          url: window.location.origin + '/mcp',
          headers: {
            Authorization: 'Bearer ' + t
          }
        }
      }
    }, null, 2);
  }

  async function apiFetch(path, options = {}) {
    const headers = Object.assign({}, options.headers || {}, {
      'Authorization': 'Bearer ' + getToken()
    });
    const res = await fetch(path, Object.assign({}, options, { headers }));
    const data = await res.json().catch(() => ({}));
    if (res.status === 401) {
      localStorage.removeItem(TOKEN_KEY);
      setConnected(false);
      throw new Error(data.error || 'Token inválido.');
    }
    if (!res.ok) {
      throw new Error(data.error || ('Erro HTTP ' + res.status));
    }
    return data;
  }

  async function copyText(text, label) {
    try {
      await navigator.clipboard.writeText(text);
      toast(label + ' copiado!');
    } catch {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
      toast(label + ' copiado!');
    }
  }

  function escapeHtml(str) {
    return String(str)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#39;');
  }

  function renderPreview(file) {
    if (file.category === 'image') {
      return `<img src="${escapeHtml(file.url)}" alt="${escapeHtml(file.original_name)}" loading="lazy">`;
    }
    if (file.category === 'video') {
      return `<video src="${escapeHtml(file.url)}" controls preload="metadata"></video>`;
    }
    if (file.category === 'audio') {
      return `<audio src="${escapeHtml(file.url)}" controls preload="metadata"></audio>`;
    }
    return `<span class="badge">${escapeHtml(file.extension || file.category)}</span>`;
  }

  function renderFiles(files) {
    fileCount.textContent = files.length === 1 ? '1 arquivo' : `${files.length} arquivos`;
    emptyMsg.classList.toggle('hidden', files.length > 0);
    filesGrid.innerHTML = files.map(file => `
      <div class="file-card" data-id="${escapeHtml(file.id)}">
        <div class="preview">${renderPreview(file)}</div>
        <div class="file-body">
          <div class="file-name" title="${escapeHtml(file.original_name)}">${escapeHtml(file.original_name)}</div>
          <div class="file-meta">${escapeHtml(file.size_human)} &bull; ${escapeHtml(file.mime_type)}</div>
          <div class="file-actions">
            <button type="button" data-copy="${escapeHtml(file.url)}" data-label="URL">URL</button>
            <button type="button" data-copy="${escapeHtml(file.html_tag)}" data-label="HTML">HTML</button>
            <button type="button" data-copy="${escapeHtml(file.markdown)}" data-label="Markdown">MD</button>
            <a class="btn" href="${escapeHtml(file.download_url)}">Baixar</a>
            <button type="button" class="danger" data-delete="${escapeHtml(file.id)}">Excluir</button>
          </div>
        </div>
      </div>
    `).join('');

    filesGrid.querySelectorAll('[data-copy]').forEach(btn => {
      btn.addEventListener('click', () => copyText(btn.dataset.copy, btn.dataset.label));
    });
    filesGrid.querySelectorAll('[data-delete]').forEach(btn => {
      btn.addEventListener('click', async () => {
        if (!confirm('Remover este arquivo permanentemente?')) return;
        try {
          await apiFetch('api/files.php?id=' + encodeURIComponent(btn.dataset.delete), { method: 'DELETE' });
          toast('Arquivo removido.');
          loadFiles();
        } catch (err) {
          toast(err.message, true);
        }
      });
    });
  }

  async function loadFiles() {
    try {
      const params = new URLSearchParams();
      if (categoryFilter.value !== 'all') params.set('category', categoryFilter.value);
      if (searchInput.value.trim() !== '') params.set('q', searchInput.value.trim());
      const data = await apiFetch('api/files.php?' + params.toString());
      renderFiles(data.files || []);
    } catch (err) {
      toast(err.message, true);
    }
  }

  async function uploadFiles(fileList) {
    if (!fileList || fileList.length === 0) return;
    uploadStatus.textContent = `Enviando ${fileList.length} arquivo(s)...`;
    const form = new FormData();
    if (fileList.length === 1) {
      form.append('file', fileList[0]);
    } else {
      for (const f of fileList) form.append('files[]', f);
    }

    try {
      const res = await apiFetch('api/upload.php', { method: 'POST', body: form });
      const count = res.file ? 1 : (res.files ? res.files.length : 0);
      uploadStatus.textContent = `${count} arquivo(s) enviado(s) com sucesso.`;
      if (res.file) {
        copyText(res.file.url, 'URL do arquivo');
      } else {
        toast(`${count} arquivo(s) enviados!`);
      }
      loadFiles();
    } catch (err) {
      uploadStatus.textContent = 'Erro: ' + err.message;
      toast(err.message, true);
    } finally {
      fileInput.value = '';
    }
  }

  saveTokenBtn.addEventListener('click', async () => {
    const token = tokenInput.value.trim();
    if (!token) {
      toast('Informe o token.', true);
      return;
    }
    localStorage.setItem(TOKEN_KEY, token);
    try {
      await apiFetch('api/files.php?limit=1');
      setConnected(true);
      tokenInput.value = '';
      loadFiles();
      toast('Conectado com sucesso!');
    } catch (err) {
      toast(err.message, true);
    }
  });

  tokenInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') saveTokenBtn.click();
  });

  logoutBtn.addEventListener('click', () => {
    localStorage.removeItem(TOKEN_KEY);
    setConnected(false);
  });

  dropzone.addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', () => uploadFiles(fileInput.files));
  dropzone.addEventListener('dragover', e => {
    e.preventDefault();
    dropzone.classList.add('dragover');
  });
  dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
  dropzone.addEventListener('drop', e => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    uploadFiles(e.dataTransfer.files);
  });

  categoryFilter.addEventListener('change', loadFiles);
  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadFiles, 250);
  });
  refreshBtn.addEventListener('click', loadFiles);
  toggleMcp.addEventListener('click', () => mcpPanel.classList.toggle('hidden'));
  copyMcpConfig.addEventListener('click', () => copyText(mcpJson.textContent, 'Configuração MCP'));

  if (getToken()) {
    setConnected(true);
    loadFiles();
  }
})();
</script>
</body>
</html>
