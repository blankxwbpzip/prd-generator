<?php
/**
 * History — Daftar PRD yang pernah digenerate
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Database.php';

if (session_status() === PHP_SESSION_NONE) session_start();
Auth::require();

$user = Auth::user();
$userId = $user['id'] ?? 1;

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int) $_POST['delete_id'];
    Database::deletePRD($deleteId, $userId);
    redirect(url('history.php?deleted=1'));
}

// Get PRDs
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$search = trim($_GET['q'] ?? '');
if ($search) {
    $prds = Database::searchPRDs($search, $userId, $limit);
    $total = count($prds);
} else {
    $prds = Database::getPRDs($userId, $limit, $offset);
    $total = Database::countPRDs($userId);
}
$totalPages = max(1, ceil($total / $limit));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat PRD — <?= h(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/history.css') ?>">
</head>
<body>

<header class="app-header">
    <div class="container">
        <a href="<?= url() ?>" class="logo">
            <span class="logo-icon">📋</span>
            <span><?= h(APP_NAME) ?></span>
        </a>
        <div class="header-right">
            <a href="<?= url() ?>" class="btn btn-secondary btn-sm">+ Buat PRD</a>
            <div class="header-user">
                <span class="header-user-avatar"><?= h(strtoupper(substr($user['name'] ?? $user['username'], 0, 1))) ?></span>
                <span><?= h($user['name'] ?? $user['username']) ?></span>
            </div>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Keluar</a>
        </div>
    </div>
</header>

<main class="app-main">
<div class="history-container">
    <div class="history-header">
        <div>
            <h1>📋 Riwayat PRD</h1>
            <p class="history-subtitle"><?= $total ?> PRD tersimpan</p>
        </div>
        <div class="history-actions">
            <form method="GET" class="search-form">
                <input type="text" name="q" placeholder="Cari PRD..." value="<?= h($search) ?>" class="search-input">
                <?php if ($search): ?>
                <a href="<?= url('history.php') ?>" class="search-clear">✕</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
    <div class="toast toast-show" id="deleteToast" style="position:static;margin-bottom:16px;">✅ PRD berhasil dihapus</div>
    <?php endif; ?>

    <?php if (empty($prds)): ?>
    <div class="history-empty">
        <div class="empty-icon">📭</div>
        <h2><?= $search ? 'Tidak ditemukan' : 'Belum ada PRD tersimpan' ?></h2>
        <p><?= $search ? "Tidak ada PRD dengan kata kunci \"".h($search)."\"" : 'Generate PRD pertama Anda untuk melihatnya di sini.' ?></p>
        <a href="<?= url() ?>" class="btn btn-primary">✨ Generate PRD</a>
    </div>
    <?php else: ?>
    <div class="prd-list">
        <?php foreach ($prds as $prd): ?>
        <a href="<?= url('view.php?id=' . $prd['id']) ?>" class="prd-list-item">
            <div class="prd-item-icon">
                <?php $icons = ['Web Application'=>'🌐','Mobile App'=>'📱','API'=>'🔌','Desktop'=>'🖥️','SaaS'=>'☁️','E-commerce'=>'🛒','Internal Tool'=>'🔧','Hardware'=>'🔩']; ?>
                <?= $icons[$prd['product_type']] ?? '📋' ?>
            </div>
            <div class="prd-item-content">
                <h3><?= h($prd['product_name']) ?></h3>
                <div class="prd-item-meta">
                    <span class="meta-tag"><?= h($prd['product_type']) ?></span>
                    <span class="meta-tag"><?= ($prd['audience'] ?? 'human') === 'ai' ? '🤖 AI' : '👥 Human' ?></span>
                    <span class="meta-date"><?= date('d M Y H:i', strtotime($prd['created_at'])) ?></span>
                </div>
            </div>
            <div class="prd-item-actions" onclick="event.preventDefault(); event.stopPropagation();">
                <form method="POST" onsubmit="return confirm('Hapus PRD ini?')" style="display:inline;">
                    <input type="hidden" name="delete_id" value="<?= $prd['id'] ?>">
                    <button type="submit" class="btn-delete" title="Hapus">🗑️</button>
                </form>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="btn btn-secondary">← Prev</a>
        <?php endif; ?>
        <span class="page-info">Halaman <?= $page ?> dari <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page+1 ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="btn btn-secondary">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
</main>

</body>
</html>
