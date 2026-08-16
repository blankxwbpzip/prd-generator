<?php
/**
 * Template: Result / PRD View (v3)
 *
 * Menampilkan PRD yang sudah digenerate.
 * Bisa berasal dari:
 *   1. Stage pipeline yang sudah completed (konteks dari session)
 *   2. Hasil generate langsung (format v2 compatibility)
 *
 * @var array|null       $result   Result dari PrdGenerator (v2 compatibility)
 * @var StageContext|null $context  Konteks stage pipeline (v3)
 */

// Determine source
$isStageResult = isset($context) && $context instanceof StageContext && $context->finalPrdHtml;
$prdHtml       = $isStageResult ? $context->finalPrdHtml : ($result['prd'] ?? '');
$isSuccess     = $isStageResult || ($result['success'] ?? false);
$error         = $result['error'] ?? null;
$usage         = $result['usage'] ?? null;
$model         = $result['model'] ?? ($context->model ?? null);
$savedId       = $result['saved_id'] ?? null;
?>
<div class="result-container">
    <?php if (!$isSuccess): ?>
        <!-- Error State -->
        <div class="result-error">
            <div class="error-icon">⚠️</div>
            <h2>Gagal Generate PRD</h2>
            <p class="error-message"><?= h($error ?? 'Terjadi kesalahan yang tidak diketahui.') ?></p>
            <div class="error-actions">
                <a href="<?= url() ?>" class="btn btn-primary">← Kembali ke Form</a>
                <button onclick="location.reload()" class="btn btn-secondary">Coba Lagi</button>
            </div>
            <?php if (!empty($error)): ?>
            <details class="error-details">
                <summary>Debug Info</summary>
                <pre><?= h(json_encode(['error' => $error, 'result' => $result ?? null], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </details>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Success State -->
        <div class="result-toolbar" id="resultToolbar">
            <div class="toolbar-left">
                <h2>📋 Product Requirement Document</h2>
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

        <?php if ($isStageResult && $context): ?>
        <!-- Stage Summary (v3) -->
        <div class="result-stage-summary">
            <h3>🧠 Dihasilkan melalui AI 5-Stage Pipeline</h3>
            <div class="stage-summary-grid">
                <?php
                $stageIcons = [1 => '🔍', 2 => '⚙️', 3 => '📐', 4 => '🗺️', 5 => '📋'];
                foreach ($context->stages as $num => $stage):
                    $icon = $stageIcons[$num] ?? '•';
                ?>
                <div class="stage-summary-chip <?= $stage['approved'] ? 'approved' : '' ?>">
                    <span><?= $icon ?></span>
                    <span><?= h($stage['label']) ?></span>
                    <?php if ($stage['approved']): ?><span>✅</span><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($context->selectedVersion): ?>
            <p class="stage-summary-version">
                ⚙️ Tech Stack: <strong>Versi <?= h($context->selectedVersion) ?></strong>
            </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($savedId)): ?>
        <div class="result-saved-notice">
            <span>💾 PRD tersimpan otomatis — </span>
            <a href="<?= url('view.php?id=' . $savedId) ?>" class="saved-link">Lihat di History →</a>
        </div>
        <?php endif; ?>

        <?php if (!empty($usage) || !empty($model)): ?>
        <div class="result-meta">
            <?php if (!empty($model)): ?>
            <span>Model: <strong><?= h($model) ?></strong></span>
            <?php endif; ?>
            <?php if (!empty($usage['total_tokens'])): ?>
            <span>Tokens: <strong><?= number_format($usage['total_tokens']) ?></strong></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="prd-content" id="prdContent">
            <?= $prdHtml ?>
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
    const text = content.innerText;
    navigator.clipboard.writeText(text).then(() => {
        showToast('✅ PRD berhasil di-copy ke clipboard!');
    }).catch(() => {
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
    setTimeout(() => toast.classList.add('toast-show'), 10);
    setTimeout(() => {
        toast.classList.remove('toast-show');
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}
</script>
