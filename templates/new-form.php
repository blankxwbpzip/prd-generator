<?php
/**
 * Template: PRD Form v3.1 — Studio Edition
 *
 * Fields:
 *   1. Iteration dropdown (opsional — lanjutkan dari PRD sebelumnya)
 *   2. Nama Aplikasi (required)
 *   3. Deskripsi / Fitur Baru (required)
 *   4. Tech Stack Preference (optional)
 *   5. Reasoning toggle (default ON)
 */

// Fetch user's existing PRDs for iteration dropdown
$userId = Auth::user()['id'] ?? 1;
$existingPrds = [];
try {
    $existingPrds = Database::getPRDs($userId, 30, 0);
} catch (Exception $e) {
    // Silently fail — dropdown will just be empty
}
$hasExistingPrds = !empty($existingPrds);
?>
<div class="form-v3-container">
    <div class="form-v3-hero">
        <h1 class="form-v3-title">Generate Product Requirement Document</h1>
        <p class="form-v3-subtitle">
            Deskripsikan aplikasi yang ingin dibuat. AI akan menganalisis, merekomendasikan tech stack, mendesain fitur, dan mengompilasi PRD profesional dalam 5 stage pipeline.
        </p>
    </div>

    <form id="prdFormV3" method="POST" action="<?= url('stage.php') ?>" class="form-v3">
        <input type="hidden" name="action" value="init">

        <!-- ═══════════════════════════════════════════ -->
        <!-- Iteration Dropdown (opsional)              -->
        <!-- ═══════════════════════════════════════════ -->
        <?php if ($hasExistingPrds): ?>
        <div class="form-v3-group">
            <label class="form-v3-label">
                <span class="form-v3-icon">🔄</span> Iterasi dari PRD Sebelumnya
                <span class="optional-badge">Opsional</span>
            </label>
            <select name="iteration_prd_id" id="iteration_prd_id" class="iteration-select" onchange="onIterationChange()">
                <option value="">✨ Buat PRD baru dari awal</option>
                <?php foreach ($existingPrds as $prd): ?>
                <option value="<?= h($prd['id']) ?>">
                    📄 <?= h($prd['product_name']) ?> (<?= h(date('d M Y', strtotime($prd['created_at'] ?? ''))) ?>)
                </option>
                <?php endforeach; ?>
            </select>
            <span class="form-v3-hint">
                Pilih PRD sebelumnya sebagai basis. AI akan menambahkan fitur baru ke dalam konteks PRD yang sudah ada — tidak mulai dari nol.
            </span>
            <div class="iteration-active-badge" id="iterationActiveBadge" style="display:none;">
                🔄 Mode Iterasi — AI akan membangun dari PRD yang dipilih, fokus pada fitur tambahan
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Field 1: Nama Aplikasi                     -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-group">
            <label for="product_name" class="form-v3-label">
                <span class="form-v3-icon">✨</span> Nama Aplikasi
                <span class="required">*</span>
            </label>
            <input type="text" id="product_name" name="product_name"
                   class="form-v3-input"
                   placeholder="Nama produk atau fitur yang akan dibuat PRD-nya..."
                   maxlength="200" autofocus autocomplete="off"
                   data-validate="required|min:2">
            <span class="field-error" id="err_product_name">
                <span class="field-error-icon">⚠️</span>
                <span class="field-error-text"></span>
            </span>
            <span class="field-hint" id="hint_product_name">Minimal 2 karakter · maksimal 200</span>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Field 2: Deskripsi                         -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-group">
            <label for="description" class="form-v3-label">
                <span class="form-v3-icon" id="descIcon">📝</span>
                <span id="descLabel">Deskripsi Aplikasi</span>
                <span class="required">*</span>
            </label>
            <textarea id="description" name="description"
                      class="form-v3-textarea"
                      rows="6"
                      data-validate="required|min:20"
                      placeholder="Jelaskan aplikasi yang ingin dibuat...&#10;&#10;Siapa target usernya?&#10;Masalah apa yang dipecahkan?&#10;Fitur utama apa yang dibayangkan?&#10;&#10;Contoh: Aplikasi mobile untuk UMKM mencatat keuangan harian dan membuat laporan otomatis. Target user pemilik warung tanpa background akuntansi. Fitur: scan nota dengan kamera, kategorisasi otomatis, generate laporan PDF."
                      maxlength="3000"></textarea>
            <span class="field-error" id="err_description">
                <span class="field-error-icon">⚠️</span>
                <span class="field-error-text"></span>
            </span>
            <div class="form-v3-char-count">
                <span id="charCount">0</span> / 3000
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Field 3: Tech Stack (optional)             -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-group">
            <label for="tech_stack" class="form-v3-label">
                <span class="form-v3-icon">⚙️</span> Preferensi Tech Stack
                <span class="optional-badge">Opsional</span>
            </label>
            <textarea id="tech_stack" name="tech_stack"
                      class="form-v3-textarea form-v3-textarea-sm"
                      rows="2"
                      placeholder="Tech stack yang diinginkan — kosongkan untuk rekomendasi AI&#10;Contoh: React + Node.js + PostgreSQL, atau: Next.js + Supabase"
                      maxlength="500"></textarea>
            <span class="form-v3-hint">
                Kosongkan jika tidak yakin. AI akan merekomendasikan 3 versi tech stack (A/B/C) lengkap dengan analisis — kamu tinggal pilih.
            </span>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Reasoning Toggle                          -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-reasoning">
            <label class="form-v3-toggle">
                <input type="checkbox" name="reasoning_enabled" id="reasoning_enabled" checked onchange="updateReasoningUI()">
                <span class="toggle-slider"></span>
                <span class="toggle-content">
                    <span class="toggle-label">🧠 AI Reasoning</span>
                    <span class="toggle-badge toggle-on">ON — Analitis & mendalam</span>
                    <span class="toggle-badge toggle-off">OFF — Cepat & hemat</span>
                </span>
            </label>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Submit                                     -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-actions">
            <button type="submit" class="btn btn-generate-v3" id="btnGenerateV3">
                <span class="btn-icon">🧠</span>
                <span class="btn-text">Generate PRD</span>
                <span class="btn-sub" id="btnSubLabel">5 Stage Pipeline · Pro + Reasoning · ~90 detik</span>
            </button>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- Pipeline Info                              -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="form-v3-info">
            <div class="info-card">
                <span class="info-icon">🔍</span>
                <div><strong>Analisis</strong> — AI memahami ide & target user</div>
            </div>
            <div class="info-card">
                <span class="info-icon">⚙️</span>
                <div><strong>Tech Stack</strong> — 3 versi rekomendasi, kamu pilih</div>
            </div>
            <div class="info-card">
                <span class="info-icon">📐</span>
                <div><strong>Desain</strong> — Fitur, user flow, data model, API</div>
            </div>
            <div class="info-card">
                <span class="info-icon">🗺️</span>
                <div><strong>Roadmap</strong> — Fase, milestone, estimasi</div>
            </div>
            <div class="info-card">
                <span class="info-icon">📋</span>
                <div><strong>PRD Final</strong> — Dokumen komprehensif siap pakai</div>
            </div>
        </div>
    </form>

    <!-- Loading -->
    <div class="loading-overlay" id="loadingOverlay" style="display:none;">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <h3>Mempersiapkan pipeline...</h3>
            <p id="loadingMessage">AI akan menganalisis dalam 5 stage</p>
            <div class="ai-dots">
                <span class="ai-dot"></span><span class="ai-dot"></span><span class="ai-dot"></span>
            </div>
        </div>
    </div>
</div>

<script>
// ═══════════════════════════════════════════════════════════
// CLIENT-SIDE VALIDATION + TOAST SYSTEM
// ═══════════════════════════════════════════════════════════

// ─── Validation Rules ────────────────────────────────────
const VALIDATION_RULES = {
    required: {
        test: (v) => v.trim().length > 0,
        message: 'Wajib diisi.',
    },
    min: {
        test: (v, len) => v.trim().length >= parseInt(len),
        message: (len) => 'Minimal ' + len + ' karakter.',
    },
};

function parseValidationRules(el) {
    const attr = el.getAttribute('data-validate');
    if (!attr) return [];
    return attr.split('|').map(rule => {
        const [name, param] = rule.split(':');
        return { name, param };
    });
}

function validateField(el) {
    const rules = parseValidationRules(el);
    const errEl = document.getElementById('err_' + el.id);
    const hintEl = document.getElementById('hint_' + el.id);
    let valid = true;
    let errorMsg = '';

    for (const rule of rules) {
        const def = VALIDATION_RULES[rule.name];
        if (!def) continue;
        const passed = def.test(el.value, rule.param);
        if (!passed) {
            valid = false;
            errorMsg = typeof def.message === 'function' ? def.message(rule.param) : def.message;
            break;
        }
    }

    // Update UI
    el.classList.toggle('is-invalid', !valid && el.value.length > 0);
    el.classList.toggle('is-valid', valid && el.value.length > 0);

    if (errEl) {
        const textEl = errEl.querySelector('.field-error-text');
        if (textEl) textEl.textContent = errorMsg;
        errEl.classList.toggle('visible', !valid);
    }

    if (hintEl) {
        hintEl.classList.toggle('warn', !valid);
    }

    return valid;
}

// Attach validation to all fields with data-validate
document.querySelectorAll('[data-validate]').forEach(el => {
    el.addEventListener('blur', () => validateField(el));
    el.addEventListener('input', () => {
        // Only re-validate if already showing error
        if (el.classList.contains('is-invalid')) {
            validateField(el);
        }
    });
});

// ─── Iteration Mode ────────────────────────────────────
function onIterationChange() {
    const select = document.getElementById('iteration_prd_id');
    const badge = document.getElementById('iterationActiveBadge');
    const descIcon = document.getElementById('descIcon');
    const descLabel = document.getElementById('descLabel');
    const descField = document.getElementById('description');

    if (select && select.value) {
        if (badge) badge.style.display = 'flex';
        if (descIcon) descIcon.textContent = '➕';
        if (descLabel) descLabel.textContent = 'Fitur Baru / Perubahan';
        if (descField) {
            descField.placeholder = 'Jelaskan fitur atau perubahan yang ingin ditambahkan ke PRD ini...\n\nContoh: Tambah fitur notifikasi WhatsApp, integrasi payment Gateway, dan dashboard admin.\n\nAI akan membangun dari PRD existing — fokus pada apa yang BARU atau BERUBAH.';
            descField.setAttribute('data-validate', 'required|min:10');
        }
    } else {
        if (badge) badge.style.display = 'none';
        if (descIcon) descIcon.textContent = '📝';
        if (descLabel) descLabel.textContent = 'Deskripsi Aplikasi';
        if (descField) {
            descField.placeholder = 'Jelaskan aplikasi yang ingin dibuat...\n\nSiapa target usernya?\nMasalah apa yang dipecahkan?\nFitur utama apa yang dibayangkan?\n\nContoh: Aplikasi mobile untuk UMKM mencatat keuangan harian dan membuat laporan otomatis. Target user pemilik warung tanpa background akuntansi. Fitur: scan nota dengan kamera, kategorisasi otomatis, generate laporan PDF.';
            descField.setAttribute('data-validate', 'required|min:20');
        }
    }
    saveFormData();
}

// ─── Character Counter ─────────────────────────────────
const descEl = document.getElementById('description');
const charCount = document.getElementById('charCount');
function updateCharCount() {
    if (!descEl || !charCount) return;
    const len = descEl.value.length;
    charCount.textContent = len;
    if (len > 2800) charCount.style.color = '#DC2626';
    else if (len > 2500) charCount.style.color = '#D97706';
    else if (len > 2000) charCount.style.color = '#059669';
    else charCount.style.color = '#A8A29E';
}
if (descEl) { descEl.addEventListener('input', updateCharCount); updateCharCount(); }

// ─── Reasoning UI ──────────────────────────────────────
const reasoningToggle = document.getElementById('reasoning_enabled');
function updateReasoningUI() {
    const isOn = reasoningToggle?.checked;
    const sub = document.getElementById('btnSubLabel');
    if (sub) sub.textContent = isOn ? '5 Stage Pipeline · Pro + Reasoning · ~90 detik' : '5 Stage Pipeline · Pro · ~45 detik';
}

// ─── Toast Notification System ─────────────────────────
function showToast(message, type = 'error', duration = 5000) {
    // Ensure container exists
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = { error: '❌', success: '✅', warning: '⚠️', info: 'ℹ️' };
    const item = document.createElement('div');
    item.className = 'toast-item toast-' + type;
    item.innerHTML = '<span>' + icons[type] + '</span><span>' + message + '</span><button class="toast-dismiss" onclick="this.parentElement.remove()">✕</button>';

    container.appendChild(item);

    // Auto dismiss
    if (duration > 0) {
        setTimeout(() => {
            item.style.animation = 'toastSlideOut 0.3s ease-out forwards';
            setTimeout(() => item.remove(), 300);
        }, duration);
    }

    return item;
}

// ─── Form Submit with Validation ───────────────────────
document.getElementById('prdFormV3').addEventListener('submit', function(e) {
    let allValid = true;
    const validatedFields = [];

    // Validate all required fields
    document.querySelectorAll('[data-validate]').forEach(el => {
        const valid = validateField(el);
        if (!valid) allValid = false;
        validatedFields.push({ el, valid });
    });

    if (!allValid) {
        e.preventDefault();
        // Focus first invalid field
        const firstInvalid = validatedFields.find(f => !f.valid);
        if (firstInvalid) firstInvalid.el.focus();

        // Scroll to first error
        const firstError = document.querySelector('.field-error.visible');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        showToast('Lengkapi data yang wajib diisi terlebih dahulu.', 'warning', 4000);
        return;
    }

    // All valid — show loading
    document.getElementById('loadingOverlay').style.display = 'flex';
});

// ─── Session Storage ──────────────────────────────────
function saveFormData() {
    const data = {
        product_name: document.getElementById('product_name')?.value || '',
        description: descEl?.value || '',
        tech_stack: document.getElementById('tech_stack')?.value || '',
        reasoning_enabled: reasoningToggle?.checked ?? true,
        iteration_prd_id: document.getElementById('iteration_prd_id')?.value || '',
    };
    try { sessionStorage.setItem('prd_v3_form', JSON.stringify(data)); } catch(e) {}
}

function restoreFormData() {
    try {
        const saved = sessionStorage.getItem('prd_v3_form');
        if (!saved) return;
        const data = JSON.parse(saved);
        if (data.product_name) document.getElementById('product_name').value = data.product_name;
        if (data.description) descEl.value = data.description;
        if (data.tech_stack) document.getElementById('tech_stack').value = data.tech_stack;
        if (data.reasoning_enabled !== undefined && reasoningToggle) reasoningToggle.checked = data.reasoning_enabled;
        if (data.iteration_prd_id) {
            const sel = document.getElementById('iteration_prd_id');
            if (sel) { sel.value = data.iteration_prd_id; onIterationChange(); }
        }
        updateCharCount();
        updateReasoningUI();
    } catch(e) {}
}

document.querySelectorAll('#prdFormV3 input, #prdFormV3 textarea, #prdFormV3 select').forEach(el => {
    el.addEventListener('input', saveFormData);
    el.addEventListener('change', saveFormData);
});

restoreFormData();
updateReasoningUI();
</script>
