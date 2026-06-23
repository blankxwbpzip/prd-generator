<?php
/**
 * Template: Header — Minimal glass-morphism
 */
$currentUser = Auth::user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h(APP_NAME) ?> — AI-Powered Product Requirement Document</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>
<body>

<header class="app-header">
    <div class="container">
        <a href="<?= url() ?>" class="logo">
            <span class="logo-icon">📋</span>
            <span><?= h(APP_NAME) ?></span>
        </a>
        <div class="header-right">
            <?php if ($currentUser): ?>
            <a href="<?= url('history.php') ?>" class="btn btn-secondary btn-sm">📋 History</a>
            <div class="header-user">
                <span class="header-user-avatar"><?= h(strtoupper(substr($currentUser['name'] ?? $currentUser['username'], 0, 1))) ?></span>
                <span><?= h($currentUser['name'] ?? $currentUser['username']) ?></span>
            </div>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Keluar</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="app-main">
