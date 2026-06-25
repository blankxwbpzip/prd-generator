<?php
/**
 * View — Lihat satu PRD tersimpan
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Database.php';

if (session_status() === PHP_SESSION_NONE) session_start();
Auth::require();

$user = Auth::user();
$userId = $user['id'] ?? 1;
$id = (int) ($_GET['id'] ?? 0);

$prd = Database::getPRD($id, $userId);
if (!$prd) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 — PRD Generator</title>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="' . url('assets/style.css') . '">';
    echo '</head><body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">';
    echo '<div class="result-error"><div class="error-icon">🔍</div>';
    echo '<h2>PRD Tidak Ditemukan</h2>';
    echo '<p class="error-message">PRD dengan ID #' . $id . ' tidak ditemukan atau bukan milik Anda.</p>';
    echo '<a href="' . url('history.php') . '" class="btn btn-primary">← Kembali ke History</a>';
    echo '</div></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($prd['product_name']) ?> — PRD</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
</head>
<body>

<header class="app-header">
    <div class="container">
        <a href="<?= url() ?>" class="logo">
            <span class="logo-icon">📋</span>
            <span><?= h(APP_NAME) ?></span>
        </a>
        <div class="header-right">
            <a href="<?= url('history.php') ?>" class="btn btn-secondary btn-sm">← History</a>
            <a href="<?= url() ?>" class="btn btn-primary btn-sm">+ Buat PRD</a>
            <div class="header-user">
                <span class="header-user-avatar"><?= h(strtoupper(substr($user['name'] ?? $user['username'], 0, 1))) ?></span>
            </div>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Keluar</a>
        </div>
    </div>
</header>

<main class="app-main">
<div class="result-container">
    <!-- Toolbar -->
    <div class="result-toolbar">
        <div class="toolbar-left">
            <h2><?= h($prd['product_name']) ?></h2>
        </div>
        <div class="toolbar-right">
            <button class="btn btn-secondary" onclick="copyPRD()">📋 Copy</button>
            <button class="btn btn-secondary" onclick="printPRD()">🖨️ Print</button>
            <a href="<?= url('history.php') ?>" class="btn btn-secondary">📋 History</a>
        </div>
    </div>

    <!-- Meta -->
    <div class="result-meta">
        <span>Tipe: <strong><?= h($prd['product_type']) ?></strong></span>
        <span>Audience: <strong><?= ($prd['audience'] ?? 'human') === 'ai' ? '🤖 AI' : '👥 Human' ?></strong></span>
        <span>Model: <strong><?= h($prd['model'] ?? 'deepseek-chat') ?></strong></span>
        <span>Dibuat: <strong><?= date('d M Y H:i', strtotime($prd['created_at'])) ?></strong></span>
    </div>

    <!-- PRD Content -->
    <?= prdStyles() ?>
    <div class="prd-content" id="prdContent">
        <?= cleanPrdHtml($prd['prd_html']) ?>
    </div>

    <!-- Bottom Toolbar -->
    <div class="result-toolbar-bottom">
        <button class="btn btn-secondary" onclick="copyPRD()">📋 Copy</button>
        <button class="btn btn-secondary" onclick="printPRD()">🖨️ Print</button>
        <a href="<?= url('history.php') ?>" class="btn btn-secondary">← History</a>
        <button class="btn btn-secondary" onclick="scrollToTop()">⬆️ Atas</button>
    </div>
</div>
</main>

<script>
function copyPRD() {
    const text = document.getElementById('prdContent')?.innerText || '';
    navigator.clipboard.writeText(text).then(() => showToast('✅ Disalin!'));
}
function printPRD() { window.print(); }
function scrollToTop() { window.scrollTo({top:0, behavior:'smooth'}); }
function showToast(m) {
    const t = document.createElement('div'); t.className='toast toast-show'; t.textContent=m;
    document.body.appendChild(t);
    setTimeout(() => { t.classList.remove('toast-show'); setTimeout(() => t.remove(), 300); }, 2000);
}
</script>

</body>
</html>
