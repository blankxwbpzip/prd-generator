<?php
/**
 * Template: Result / PRD View
 *
 * @var array  $result  ['success' => bool, 'prd' => string, 'error' => string|null, 'usage' => array|null]
 * @var array  $answers Compiled answers dari user
 */
?>
<div class="result-container">
    <?php if (!$result['success']): ?>
        <!-- Error State -->
        <div class="result-error">
            <div class="error-icon">⚠️</div>
            <h2>Gagal Generate PRD</h2>
            <p class="error-message"><?= h($result['error'] ?? 'Terjadi kesalahan yang tidak diketahui.') ?></p>
            <div class="error-actions">
                <button onclick="history.back()" class="btn btn-primary">← Kembali ke Form</button>
                <button onclick="location.reload()" class="btn btn-secondary">Coba Lagi</button>
            </div>
            <details class="error-details">
                <summary>Debug Info</summary>
                <pre><?= h(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </details>
        </div>
    <?php else: ?>
        <!-- Success State -->
        <div class="result-toolbar" id="resultToolbar">
            <div class="toolbar-left">
                <h2>Product Requirement Document</h2>
            </div>
            <div class="toolbar-right">
                <button class="btn btn-secondary" onclick="copyPRD()" title="Copy seluruh PRD ke clipboard">
                    📋 Copy
                </button>
                <button class="btn btn-secondary" onclick="printPRD()" title="Print atau Save as PDF">
                    🖨️ Print / PDF
                </button>
                <a href="<?= url() ?>" class="btn btn-primary">
                    ✨ Buat PRD Baru
                </a>
            </div>
        </div>

        <?php if (!empty($result['saved_id'])): ?>
        <div class="result-saved-notice">
            <span>💾 PRD tersimpan otomatis — </span>
            <a href="<?= url('view.php?id=' . $result['saved_id']) ?>" class="saved-link">Lihat di History →</a>
        </div>
        <?php endif; ?>

        <?php if (!empty($result['usage'])): ?>
        <div class="result-meta">
            <span>Model: <strong><?= h($result['model'] ?? 'deepseek-chat') ?></strong></span>
            <span>Tokens: <strong><?= number_format($result['usage']['total_tokens'] ?? 0) ?></strong></span>
            <?php if (!empty($result['reasoning'])): ?>
            <span class="reasoning-badge">🧠 Reasoning enabled</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($result['reasoning'])): ?>
        <details class="reasoning-panel" id="reasoningPanel">
            <summary>🧠 Lihat AI Reasoning Process <span class="reasoning-tokens">(<?= number_format($result['usage']['reasoning_tokens'] ?? mb_strlen($result['reasoning'])) ?> tokens)</span></summary>
            <div class="reasoning-content">
                <?= nl2br(h($result['reasoning'])) ?>
            </div>
        </details>
        <?php endif; ?>

        <div class="prd-content" id="prdContent">
            <?= $result['prd'] ?>
        </div>

        <div class="result-toolbar-bottom">
            <button class="btn btn-secondary" onclick="copyPRD()">📋 Copy</button>
            <button class="btn btn-secondary" onclick="printPRD()">🖨️ Print / PDF</button>
            <a href="<?= url() ?>" class="btn btn-primary">✨ Buat PRD Baru</a>
            <button class="btn btn-secondary" onclick="scrollToTop()">⬆️ Kembali ke Atas</button>
        </div>
    <?php endif; ?>
</div>

<script>
function copyPRD() {
    const content = document.getElementById('prdContent');
    if (!content) return;

    // Get text content, preserve structure
    const text = content.innerText;

    navigator.clipboard.writeText(text).then(() => {
        showToast('✅ PRD berhasil di-copy ke clipboard!');
    }).catch(() => {
        // Fallback
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showToast('✅ PRD berhasil di-copy!');
    });
}

function printPRD() {
    window.print();
}

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('toast-show');
    }, 10);

    setTimeout(() => {
        toast.classList.remove('toast-show');
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}
</script>
