<?php
/**
 * Template: Wizard Form — v2
 * Flow:
 *   Step 0: Audience (AI vs Human) — PERTAMA
 *   Step 1: Project Basics + Product Type multi-select
 *   Step 2 (AI): Integrations
 *   Step 3 (AI): Tech Preferences
 *   Step 4: Business & UX Questions (10)
 *   Step 5: Functional & Technical Questions (10)
 *   Step 6: Timeline & Success Questions (10)
 *   Step 7: Review & Generate
 *
 * @var QuestionEngine $engine
 */

$appProfile     = $engine->getAppProfile();
$appTypes       = $engine->getAppTypes();
$integrationGroups = $engine->getIntegrationGroups();
$techPrefGroups = $engine->getTechPrefGroups();
$categories     = $engine->getCategories();

// Split categories: 0-1 (business+ux), 2-3 (functional+technical), 4-5 (timeline+success)
$catGroup1 = array_slice($categories, 0, 2);   // 10 questions
$catGroup2 = array_slice($categories, 2, 2);   // 10 questions
$catGroup3 = array_slice($categories, 4, 2);   // 10 questions

$TOTAL_STEPS = 8;  // 0–7
$GEN_STEP    = 7;
?>

<div class="wizard-container">
    <!-- ─── Progress Bar ───────────────────────────── -->
    <div class="wizard-progress" id="wizardProgress">
        <div class="progress-info">
            <span class="progress-step-label" id="progressLabel">🤖 Pilih Audience</span>
            <span class="progress-counter" id="progressCounter">1 / <?= $TOTAL_STEPS ?></span>
        </div>
        <div class="progress-bar-track">
            <div class="progress-bar-fill" id="progressBarFill" style="width: 0%"></div>
        </div>
        <div class="progress-categories" id="progressCategories">
            <span class="cat-chip active" data-step="0">🎯 Audience</span>
            <span class="cat-chip" data-step="1">📌 Basics</span>
            <span class="cat-chip cat-chip-ai" data-step="2">🔌 Integrasi</span>
            <span class="cat-chip cat-chip-ai" data-step="3">⚙️ Tech</span>
            <span class="cat-chip" data-step="4">📝 1–10</span>
            <span class="cat-chip" data-step="5">📝 11–20</span>
            <span class="cat-chip" data-step="6">📝 21–30</span>
            <span class="cat-chip cat-chip-generate" data-step="7">🚀</span>
        </div>
    </div>

    <!-- ─── AI Suggestions Panel (Adaptive) ──────────── -->
    <div class="ai-suggestions" id="aiSuggestions" style="display:none;">
        <div class="ai-suggestions-header">
            <span class="ai-suggestions-icon">🧠</span>
            <span>AI Insights</span>
            <span class="ai-suggestions-badge" id="aiSuggestionsBadge">berdasarkan jawaban Anda</span>
            <button type="button" class="ai-suggestions-close" onclick="dismissAiSuggestions()" title="Tutup">×</button>
        </div>
        <div class="ai-suggestions-body" id="aiSuggestionsBody">
            <div class="ai-suggestions-loading">⏳ Menganalisis jawaban Anda...</div>
        </div>
    </div>

    <!-- ─── Form ──────────────────────────────────── -->
    <form id="prdForm" method="POST" action="<?= url() ?>">
        <input type="hidden" name="action" value="generate">
        <input type="hidden" name="current_step" id="currentStepInput" value="0">

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 0: Audience Selector (FIRST)           -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step active audience-first" id="step-0">
            <div class="step-header">
                <span class="step-badge">Step 1 / <?= $TOTAL_STEPS ?></span>
                <h2>Siapa yang akan menggunakan PRD ini?</h2>
                <p class="step-desc">Pilih dulu — ini menentukan format dan detail PRD yang dihasilkan.</p>
            </div>

            <div class="audience-options">
                <label class="audience-card" id="audienceCardHuman">
                    <input type="radio" name="prd_audience" value="human" onchange="onAudienceChange('human')">
                    <span class="audience-icon">👥</span>
                    <span class="audience-title">Tim Manusia</span>
                    <span class="audience-desc">PM, Engineer, Designer, Stakeholder — naratif, meeting-friendly, mudah dibaca.</span>
                    <span class="audience-selected-indicator" style="display:none">✓ Dipilih</span>
                </label>
                <label class="audience-card" id="audienceCardAI">
                    <input type="radio" name="prd_audience" value="ai" onchange="onAudienceChange('ai')">
                    <span class="audience-icon">🤖</span>
                    <span class="audience-title">AI / LLM Agent</span>
                    <span class="audience-desc">Untuk coding agent, AI assistant, automation tool. Lebih terstruktur, machine-readable, detail teknis lengkap.</span>
                    <span class="audience-selected-indicator" style="display:none">✓ Dipilih</span>
                </label>
            </div>

            <div id="audienceHint" style="text-align:center;padding:var(--space-4);color:var(--ink-subtle);font-size:var(--text-sm)">
                ⬆️ Pilih salah satu untuk melanjutkan
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 1: Project Basics + App Type           -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step" id="step-1">
            <div class="step-header">
                <span class="step-badge">Step 2 / <?= $TOTAL_STEPS ?></span>
                <h2>📌 Informasi Produk</h2>
                <p class="step-desc">Nama, target user, problem, dan tipe aplikasi.</p>
            </div>

            <div class="form-group">
                <label for="product_name">✨ Nama Produk / Fitur <span class="required">*</span></label>
                <input type="text" id="product_name" name="product_name"
                       placeholder="Contoh: GoPay Later, Fitur Dark Mode, Dashboard Analytics..."
                       required maxlength="200" autocomplete="off">
                <span class="field-hint">Nama resmi produk atau fitur</span>
            </div>

            <div class="form-group">
                <label for="target_user">👥 Target User / Persona <span class="required">*</span></label>
                <textarea id="target_user" name="target_user" rows="2"
                          placeholder="Siapa yang akan menggunakan produk ini?&#10;Contoh: UMKM owner usia 25-45, tech-savvy, menggunakan smartphone Android..."
                          required maxlength="500"></textarea>
                <span class="field-hint">Demografi, behavior, tech-literacy</span>
            </div>

            <div class="form-group">
                <label for="problem_statement">🎯 Problem Statement <span class="required">*</span></label>
                <textarea id="problem_statement" name="problem_statement" rows="3"
                          placeholder="Masalah apa yang dipecahkan? Kenapa penting?&#10;Contoh: UMKM kesulitan membuat laporan keuangan harian karena proses manual 2-3 jam..."
                          required maxlength="1000"></textarea>
                <span class="field-hint">(1) Masalah (2) Dampak (3) Urgensi</span>
            </div>

            <!-- ── Product Type Multi-Select ──────────── -->
            <div class="form-group">
                <label>📦 Tipe Produk <span class="required">*</span> <span style="font-weight:400;color:var(--ink-subtle);font-size:var(--text-xs)">(bisa pilih lebih dari satu)</span></label>
                <input type="hidden" name="product_type" id="product_type_hidden" value="">
                <div class="option-chips" id="appTypeChips">
                    <?php foreach ($appTypes as $type): ?>
                    <label class="option-chip" data-id="<?= h($type['id']) ?>">
                        <input type="checkbox" name="app_types[]" value="<?= h($type['id']) ?>"
                               onchange="onChipToggle(this)">
                        <span class="chip-icon"><?= h($type['icon']) ?></span>
                        <?= h($type['label']) ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="custom-input-row">
                    <span class="custom-input-label">Custom / Lainnya:</span>
                    <input type="text" name="app_types_custom" placeholder="Tulis tipe aplikasi sendiri..."
                           maxlength="200" onchange="saveFormData()">
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 2 (AI): Integrations                   -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step ai-step" id="step-2">
            <div class="step-header">
                <span class="step-badge">Step 3 / <?= $TOTAL_STEPS ?> · AI Mode</span>
                <h2>🔌 Integrasi & Layanan Eksternal</h2>
                <p class="step-desc">Pilih semua integrasi yang dibutuhkan. Bisa pilih lebih dari satu, dan tambahkan custom bila perlu. <strong>Kosongkan saja jika tidak yakin</strong> — AI akan rekomendasikan.</p>
            </div>

            <?php foreach ($integrationGroups as $groupKey => $group): ?>
            <div class="integration-group">
                <div class="integration-group-header">
                    <span class="ig-icon"><?= h($group['icon']) ?></span>
                    <span><?= h($group['label']) ?></span>
                    <span class="ig-count" id="ig_count_<?= h($groupKey) ?>" style="display:none">0</span>
                </div>
                <div class="option-chips" id="integ_chips_<?= h($groupKey) ?>">
                    <?php foreach ($group['options'] as $opt): ?>
                    <label class="option-chip" data-id="<?= h($opt['id']) ?>">
                        <input type="checkbox" name="integ_<?= h($groupKey) ?>[]"
                               value="<?= h($opt['id']) ?>"
                               onchange="onChipToggle(this); updateGroupCount('<?= h($groupKey) ?>')">
                        <?= h($opt['label']) ?>
                        <span class="chip-desc">— <?= h($opt['desc']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="custom-input-row">
                    <span class="custom-input-label">Custom:</span>
                    <input type="text" name="integ_<?= h($groupKey) ?>_custom"
                           placeholder="Integrasi lain untuk <?= h($group['label']) ?>..."
                           maxlength="300" onchange="saveFormData()">
                </div>
            </div>
            <?php endforeach; ?>

            <div class="wizard-skip-conditional">
                <button type="button" class="btn-link" onclick="skipToStep(3)">Lewati — tidak ada integrasi khusus →</button>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 3 (AI): Tech Preferences               -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step ai-step" id="step-3">
            <div class="step-header">
                <span class="step-badge">Step 4 / <?= $TOTAL_STEPS ?> · AI Mode</span>
                <h2>⚙️ Tech Stack & Infrastruktur</h2>
                <p class="step-desc">Pilih preferensi tech stack, deployment, dan CI/CD. <strong>Opsional</strong> — AI akan rekomendasikan yang sesuai.</p>
            </div>

            <?php foreach ($techPrefGroups as $prefKey => $prefGroup): ?>
            <div class="integration-group">
                <div class="integration-group-header">
                    <span class="ig-icon"><?= h($prefGroup['icon']) ?></span>
                    <span><?= h($prefGroup['label']) ?></span>
                    <span class="ig-count" id="ig_count_tech_<?= h($prefKey) ?>" style="display:none">0</span>
                </div>
                <div class="option-chips" id="tech_chips_<?= h($prefKey) ?>">
                    <?php foreach ($prefGroup['options'] as $opt): ?>
                    <label class="option-chip" data-id="<?= h($opt['id']) ?>">
                        <input type="checkbox" name="tech_<?= h($prefKey) ?>[]"
                               value="<?= h($opt['id']) ?>"
                               onchange="onChipToggle(this); updateGroupCount('tech_<?= h($prefKey) ?>')">
                        <?= h($opt['label']) ?>
                        <span class="chip-desc">— <?= h($opt['desc']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="custom-input-row">
                    <span class="custom-input-label">Custom:</span>
                    <input type="text" name="tech_<?= h($prefKey) ?>_custom"
                           placeholder="Lainnya untuk <?= h($prefGroup['label']) ?>..."
                           maxlength="300" onchange="saveFormData()">
                </div>
            </div>
            <?php endforeach; ?>

            <div class="wizard-skip-conditional">
                <button type="button" class="btn-link" onclick="skipToStep(4)">Lewati — AI tentukan semua →</button>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 4: Business & UX Questions (1–10)      -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step" id="step-4">
            <div class="step-header">
                <span class="step-badge" id="step4Badge">Step 3 / <?= $TOTAL_STEPS ?></span>
                <h2>📝 Detail Produk <span class="step-part">(Pertanyaan 1–10)</span></h2>
                <p class="step-desc">Business, UX — isi sebanyak mungkin. Kosong = AI akan isi otomatis.</p>
            </div>

            <div class="grouped-questions">
                <?php foreach ($catGroup1 as $cat): ?>
                <div class="category-section">
                    <div class="category-section-header">
                        <span class="cat-section-icon"><?= h($cat['icon']) ?></span>
                        <h3><?= h($cat['label']) ?></h3>
                        <button type="button" class="btn-skip-cat-inline" onclick="skipCategoryInline('<?= h($cat['id']) ?>')">
                            ⏭️ Skip grup ini
                        </button>
                    </div>
                    <input type="hidden" name="skip_<?= h($cat['id']) ?>" id="skip_<?= h($cat['id']) ?>" value="0">

                    <?php foreach ($cat['questions'] as $q): ?>
                    <div class="form-group question-block compact" id="block_<?= h($q['id']) ?>">
                        <label for="answer_<?= h($q['id']) ?>"><?= h($q['question']) ?></label>
                        <div class="question-row">
                            <textarea id="answer_<?= h($q['id']) ?>"
                                      name="answer_<?= h($q['id']) ?>"
                                      rows="2"
                                      placeholder="<?= h($q['hint']) ?>"
                                      maxlength="1000"
                                      class="question-textarea"></textarea>
                            <label class="skip-toggle compact-skip">
                                <input type="checkbox" name="skip_q_<?= h($q['id']) ?>" value="1"
                                       onchange="toggleSkipQuestion('<?= h($q['id']) ?>')">
                                <span>Skip</span>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 5: Functional & Technical (11–20)      -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step" id="step-5">
            <div class="step-header">
                <span class="step-badge" id="step5Badge">Step 4 / <?= $TOTAL_STEPS ?></span>
                <h2>📝 Detail Teknis <span class="step-part">(Pertanyaan 11–20)</span></h2>
                <p class="step-desc">Functional & Technical requirements.</p>
            </div>

            <div class="grouped-questions">
                <?php foreach ($catGroup2 as $cat): ?>
                <div class="category-section">
                    <div class="category-section-header">
                        <span class="cat-section-icon"><?= h($cat['icon']) ?></span>
                        <h3><?= h($cat['label']) ?></h3>
                        <button type="button" class="btn-skip-cat-inline" onclick="skipCategoryInlineG2('<?= h($cat['id']) ?>')">
                            ⏭️ Skip grup ini
                        </button>
                    </div>
                    <input type="hidden" name="skip_<?= h($cat['id']) ?>" id="skip2_<?= h($cat['id']) ?>" value="0">

                    <?php foreach ($cat['questions'] as $q): ?>
                    <div class="form-group question-block compact" id="block_<?= h($q['id']) ?>">
                        <label for="answer_<?= h($q['id']) ?>"><?= h($q['question']) ?></label>
                        <div class="question-row">
                            <textarea id="answer_<?= h($q['id']) ?>"
                                      name="answer_<?= h($q['id']) ?>"
                                      rows="2"
                                      placeholder="<?= h($q['hint']) ?>"
                                      maxlength="1000"
                                      class="question-textarea"></textarea>
                            <label class="skip-toggle compact-skip">
                                <input type="checkbox" name="skip_q_<?= h($q['id']) ?>" value="1"
                                       onchange="toggleSkipQuestion('<?= h($q['id']) ?>')">
                                <span>Skip</span>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 6: Timeline & Success (21–30)          -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step" id="step-6">
            <div class="step-header">
                <span class="step-badge" id="step6Badge">Step 5 / <?= $TOTAL_STEPS ?></span>
                <h2>📝 Perencanaan <span class="step-part">(Pertanyaan 21–30)</span></h2>
                <p class="step-desc">Timeline, resources, dan success metrics.</p>
            </div>

            <div class="grouped-questions">
                <?php foreach ($catGroup3 as $cat): ?>
                <div class="category-section">
                    <div class="category-section-header">
                        <span class="cat-section-icon"><?= h($cat['icon']) ?></span>
                        <h3><?= h($cat['label']) ?></h3>
                        <button type="button" class="btn-skip-cat-inline" onclick="skipCategoryInlineG3('<?= h($cat['id']) ?>')">
                            ⏭️ Skip grup ini
                        </button>
                    </div>
                    <input type="hidden" name="skip_<?= h($cat['id']) ?>" id="skip3_<?= h($cat['id']) ?>" value="0">

                    <?php foreach ($cat['questions'] as $q): ?>
                    <div class="form-group question-block compact" id="block_<?= h($q['id']) ?>">
                        <label for="answer_<?= h($q['id']) ?>"><?= h($q['question']) ?></label>
                        <div class="question-row">
                            <textarea id="answer_<?= h($q['id']) ?>"
                                      name="answer_<?= h($q['id']) ?>"
                                      rows="2"
                                      placeholder="<?= h($q['hint']) ?>"
                                      maxlength="1000"
                                      class="question-textarea"></textarea>
                            <label class="skip-toggle compact-skip">
                                <input type="checkbox" name="skip_q_<?= h($q['id']) ?>" value="1"
                                       onchange="toggleSkipQuestion('<?= h($q['id']) ?>')">
                                <span>Skip</span>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- STEP 7: Review & Generate                   -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="wizard-step" id="step-7">
            <div class="step-header">
                <span class="step-badge">Step <?= $TOTAL_STEPS ?> / <?= $TOTAL_STEPS ?></span>
                <h2>🚀 Siap Generate PRD</h2>
                <p class="step-desc">Review ringkasan lalu klik Generate. AI akan menyusun PRD profesional.</p>
            </div>

            <div class="review-summary" id="reviewSummary">
                <p style="text-align:center;color:var(--ink-subtle);">⏳ Menghitung ringkasan...</p>
            </div>

            <div class="generate-cta">
                <button type="submit" class="btn btn-generate" id="btnGenerate">
                    <span class="btn-icon">✨</span>
                    <span class="btn-text">Generate PRD</span>
                </button>
                <p class="generate-note">Ditenagai DeepSeek AI · ~30-60 detik</p>
            </div>
        </div>

        <!-- ─── Navigation ──────────────────────────────── -->
        <div class="wizard-nav">
            <button type="button" class="btn btn-secondary" id="btnPrev" onclick="prevStep()">
                ← Sebelumnya
            </button>
            <div class="nav-spacer"></div>
            <button type="button" class="btn btn-primary" id="btnNext" onclick="nextStep()">
                Selanjutnya →
            </button>
        </div>

        <div class="wizard-skip-all" id="skipAllContainer">
            <button type="button" class="btn btn-fast-forward" id="btnSkipAll" onclick="skipAll()">
                ⏩ Skip Semua & Generate
            </button>
        </div>
    </form>

    <!-- Loading -->
    <div class="loading-overlay" id="loadingOverlay" style="display:none;">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <h3>Menyusun PRD Anda</h3>
            <p>AI menganalisis jawaban dan menyusun dokumen profesional</p>
            <div class="ai-dots">
                <span class="ai-dot"></span><span class="ai-dot"></span><span class="ai-dot"></span>
            </div>
        </div>
    </div>
</div>

<script>
// ─── Wizard State ─────────────────────────────────────
const TOTAL_STEPS   = <?= $TOTAL_STEPS ?>;
const GEN_STEP      = <?= $GEN_STEP ?>;
let currentStep     = 0;
let audience        = null; // 'human' | 'ai' | null

// AI-only step indices
const AI_STEPS = [2, 3];

// ─── Audience Change ───────────────────────────────────
function onAudienceChange(val) {
    audience = val;
    // Update card visuals
    document.querySelectorAll('.audience-card').forEach(card => {
        card.classList.remove('selected');
        card.querySelector('.audience-selected-indicator').style.display = 'none';
    });
    const activeCard = val === 'ai' ? document.getElementById('audienceCardAI') : document.getElementById('audienceCardHuman');
    if (activeCard) {
        activeCard.classList.add('selected');
        activeCard.querySelector('.audience-selected-indicator').style.display = 'inline-block';
    }
    document.getElementById('audienceHint').style.display = 'none';

    // Update AI chip visibility
    updateAiChipVisibility();
    saveFormData();

    // Auto-advance after short delay
    setTimeout(() => { if (currentStep === 0) nextStep(); }, 400);
}

function updateAiChipVisibility() {
    const aiChips = document.querySelectorAll('.cat-chip-ai');
    aiChips.forEach(chip => {
        if (audience === 'ai') {
            chip.style.display = '';
        } else {
            chip.style.display = 'none';
        }
    });
    updateStepBadges();
}

function updateStepBadges() {
    if (audience === 'ai') {
        // Steps: 0=audience, 1=basics, 2=integrations, 3=tech, 4=biz/ux, 5=func/tech, 6=timeline, 7=gen
        // Badges show correct step numbers
        const badge4 = document.getElementById('step4Badge');
        const badge5 = document.getElementById('step5Badge');
        const badge6 = document.getElementById('step6Badge');
        if (badge4) badge4.textContent = 'Step 5 / ' + TOTAL_STEPS;
        if (badge5) badge5.textContent = 'Step 6 / ' + TOTAL_STEPS;
        if (badge6) badge6.textContent = 'Step 7 / ' + TOTAL_STEPS;
    } else {
        const badge4 = document.getElementById('step4Badge');
        const badge5 = document.getElementById('step5Badge');
        const badge6 = document.getElementById('step6Badge');
        if (badge4) badge4.textContent = 'Step 3 / ' + TOTAL_STEPS;
        if (badge5) badge5.textContent = 'Step 4 / ' + TOTAL_STEPS;
        if (badge6) badge6.textContent = 'Step 5 / ' + TOTAL_STEPS;
    }
}

// ─── Init ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    restoreFormData();
    // Check if audience already selected
    const savedAudience = document.querySelector('input[name="prd_audience"]:checked');
    if (savedAudience) {
        audience = savedAudience.value;
        onAudienceChange(audience);
        // If we're on step 0 with audience selected, stay
    }
    updateAiChipVisibility();
    updateAllUI();
});

// ─── Navigation ───────────────────────────────────────
function nextStep() {
    if (currentStep === 0 && !validateAudience()) return;
    if (currentStep === 1 && !validateBasics()) return;

    let next = currentStep + 1;

    // Skip AI steps for human audience
    if (audience === 'human') {
        while (AI_STEPS.includes(next) && next < GEN_STEP) {
            next++;
        }
    }

    if (next <= GEN_STEP) {
        currentStep = next;
        showStep(currentStep);
    }
}

function prevStep() {
    if (currentStep <= 0) return;

    let prev = currentStep - 1;

    // Skip AI steps for human audience
    if (audience === 'human') {
        while (AI_STEPS.includes(prev) && prev > 0) {
            prev--;
        }
    }

    if (prev >= 0) {
        currentStep = prev;
        showStep(currentStep);
    }
}

function skipToStep(step) {
    currentStep = step;
    showStep(currentStep);
}

function showStep(step) {
    document.querySelectorAll('.wizard-step').forEach(el => el.classList.remove('active'));
    const target = document.getElementById('step-' + step);
    if (target) {
        target.classList.add('active');
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.getElementById('currentStepInput').value = step;
    saveFormData();
    updateAllUI();
}

// ─── UI Update ────────────────────────────────────────
function updateAllUI() {
    updateProgress();
    updateNavigation();
    updateChips();
    if (currentStep === GEN_STEP) updateReviewSummary();
}

function updateProgress() {
    // Calculate effective progress based on audience
    let effectiveStep = currentStep;
    let effectiveTotal = TOTAL_STEPS;

    if (audience === 'human') {
        // Human skips steps 2,3 — remap
        const humanMap = {0:0, 1:1, 4:2, 5:3, 6:4, 7:5};
        effectiveStep = humanMap[currentStep] ?? currentStep;
        effectiveTotal = 6; // 0,1,4,5,6,7
    }

    const pct = Math.round((effectiveStep / (effectiveTotal - 1)) * 100);
    document.getElementById('progressBarFill').style.width = pct + '%';
    document.getElementById('progressCounter').textContent = (effectiveStep + 1) + ' / ' + effectiveTotal;

    const labels = {
        0: '🎯 Pilih Audience',
        1: '📌 Informasi Produk',
        2: '🔌 Integrasi',
        3: '⚙️ Tech Stack',
        4: '📝 Detail (1–10)',
        5: '📝 Detail (11–20)',
        6: '📝 Perencanaan (21–30)',
        7: '🚀 Generate PRD'
    };
    document.getElementById('progressLabel').textContent = labels[currentStep] || '';
}

function updateChips() {
    document.querySelectorAll('.cat-chip').forEach(chip => {
        const chipStep = parseInt(chip.dataset.step);
        chip.classList.remove('active', 'completed');

        if (audience === 'human' && AI_STEPS.includes(chipStep)) {
            chip.style.display = 'none';
            return;
        }

        if (chipStep < currentStep) chip.classList.add('completed');
        if (chipStep === currentStep) chip.classList.add('active');
    });
}

function updateNavigation() {
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const btnSkipAll = document.getElementById('btnSkipAll');

    btnPrev.style.display = currentStep > 0 ? '' : 'none';
    btnSkipAll.style.display = currentStep < GEN_STEP ? '' : 'none';

    if (currentStep >= GEN_STEP) {
        btnNext.style.display = 'none';
    } else if (currentStep === GEN_STEP - 1) {
        btnNext.innerHTML = '✨ Generate PRD →';
        btnNext.classList.add('btn-next-highlight');
        btnNext.style.display = '';
    } else {
        btnNext.innerHTML = 'Selanjutnya →';
        btnNext.classList.remove('btn-next-highlight');
        btnNext.style.display = '';
    }
}

// ─── Chip Toggle ───────────────────────────────────────
function onChipToggle(checkbox) {
    const chip = checkbox.closest('.option-chip');
    if (chip) {
        if (checkbox.checked) {
            chip.classList.add('selected');
            chip.classList.add('just-selected');
            setTimeout(() => chip.classList.remove('just-selected'), 300);
        } else {
            chip.classList.remove('selected');
        }
    }
    // Update hidden product_type field
    updateProductTypeHidden();
    updateGroupCounts();
    saveFormData();
}

function updateProductTypeHidden() {
    const checked = document.querySelectorAll('#appTypeChips input[type="checkbox"]:checked');
    const custom = document.querySelector('input[name="app_types_custom"]')?.value.trim() || '';
    const labels = Array.from(checked).map(cb => cb.closest('.option-chip')?.textContent.trim().replace('✓', '').trim() || cb.value);
    if (custom) labels.push(custom);
    document.getElementById('product_type_hidden').value = labels.join(', ');
}

function updateGroupCount(groupKey) {
    const chipsContainer = document.getElementById('integ_chips_' + groupKey) || document.getElementById('tech_chips_' + groupKey);
    const countBadge = document.getElementById('ig_count_' + groupKey);
    if (!chipsContainer || !countBadge) return;

    const count = chipsContainer.querySelectorAll('input:checked').length;
    if (count > 0) {
        countBadge.textContent = count + ' dipilih';
        countBadge.style.display = '';
    } else {
        countBadge.style.display = 'none';
    }
}

function updateGroupCounts() {
    // Update all integration & tech pref groups
    document.querySelectorAll('.ig-count').forEach(badge => {
        const id = badge.id;
        const groupKey = id.replace('ig_count_', '').replace('ig_count_tech_', '');
        updateGroupCount(groupKey);
    });
}

// ─── Validation ───────────────────────────────────────
function validateAudience() {
    const selected = document.querySelector('input[name="prd_audience"]:checked');
    if (!selected) {
        alert('⚠️ Pilih dulu apakah PRD untuk Tim Manusia atau AI/LLM.');
        return false;
    }
    audience = selected.value;
    updateAiChipVisibility();
    return true;
}

function validateBasics() {
    const name = document.getElementById('product_name').value.trim();
    const user = document.getElementById('target_user').value.trim();
    const prob = document.getElementById('problem_statement').value.trim();

    if (!name) { alert('⚠️ Isi nama produk dulu.'); return false; }
    if (!user) { alert('⚠️ Isi target user.'); return false; }
    if (!prob) { alert('⚠️ Isi problem statement.'); return false; }

    updateProductTypeHidden();
    const prodType = document.getElementById('product_type_hidden').value.trim();
    if (!prodType) {
        const hasChecked = document.querySelectorAll('#appTypeChips input[type="checkbox"]:checked').length > 0;
        const hasCustom = document.querySelector('input[name="app_types_custom"]').value.trim() !== '';
        if (!hasChecked && !hasCustom) {
            alert('⚠️ Pilih tipe produk (minimal satu) atau isi custom.');
            return false;
        }
    }

    return true;
}

// ─── Skip ─────────────────────────────────────────────
function toggleSkipQuestion(qId) {
    const block = document.getElementById('block_' + qId);
    const cb = block?.querySelector('input[type="checkbox"]');
    const ta = block?.querySelector('textarea');
    if (cb?.checked) { ta.disabled = true; ta.style.opacity = '0.4'; }
    else { ta.disabled = false; ta.style.opacity = '1'; }
    saveFormData();
}

function skipCategoryInline(catId) {
    const skipInput = document.getElementById('skip_' + catId);
    if (!skipInput) return;
    toggleCategorySkip(skipInput);
}

function skipCategoryInlineG2(catId) {
    const skipInput = document.getElementById('skip2_' + catId);
    if (!skipInput) return;
    toggleCategorySkip(skipInput);
}

function skipCategoryInlineG3(catId) {
    const skipInput = document.getElementById('skip3_' + catId);
    if (!skipInput) return;
    toggleCategorySkip(skipInput);
}

function toggleCategorySkip(skipInput) {
    if (skipInput.value === '1') {
        skipInput.value = '0';
        const section = skipInput.closest('.category-section');
        section?.querySelectorAll('.question-textarea').forEach(ta => { ta.disabled = false; ta.style.opacity = '1'; });
        section?.querySelectorAll('.skip-toggle input').forEach(cb => cb.checked = false);
    } else {
        skipInput.value = '1';
        const section = skipInput.closest('.category-section');
        section?.querySelectorAll('.question-textarea').forEach(ta => { ta.disabled = true; ta.style.opacity = '0.4'; });
        section?.querySelectorAll('.skip-toggle input').forEach(cb => cb.checked = true);
    }
    saveFormData();
}

function skipAll() {
    if (confirm('Skip semua pertanyaan dan langsung generate?\n\nAI akan memberi rekomendasi profesional untuk semua section.')) {
        // Mark all categories as skipped
        document.querySelectorAll('input[name^="skip_"]').forEach(inp => inp.value = '1');
        document.querySelectorAll('.skip-toggle input').forEach(cb => {
            cb.checked = true;
            const qId = cb.name.replace('skip_q_', '');
            const ta = document.getElementById('answer_' + qId);
            if (ta) { ta.disabled = true; ta.style.opacity = '0.4'; }
        });
        currentStep = GEN_STEP;
        showStep(currentStep);
    }
}

// ─── Review ───────────────────────────────────────────
function updateReviewSummary() {
    const summary = document.getElementById('reviewSummary');
    if (!summary) return;

    const basics = {
        name: document.getElementById('product_name')?.value || '(kosong)',
        user: document.getElementById('target_user')?.value || '(kosong)',
        problem: document.getElementById('problem_statement')?.value || '(kosong)',
    };

    const audienceLabel = audience === 'ai'
        ? '<span class="audience-badge ai">🤖 PRD untuk AI / LLM Agent</span>'
        : '<span class="audience-badge human">👥 PRD untuk Tim Manusia</span>';

    let answered = 0, skipped = 0;
    document.querySelectorAll('.question-textarea').forEach(ta => {
        if (ta.disabled) skipped++;
        else if (ta.value.trim()) answered++;
    });

    const total = <?= $engine->getTotalQuestionCount() ?>;
    const pct = total > 0 ? Math.round((answered / total) * 100) : 0;

    // Count selected integrations & tech
    let integCount = 0, techCount = 0;
    document.querySelectorAll('.ai-step .option-chip input:checked').forEach(() => integCount++);
    // Count per step
    const integSelected = document.querySelectorAll('#step-2 input[type="checkbox"]:checked').length;
    const techSelected = document.querySelectorAll('#step-3 input[type="checkbox"]:checked').length;

    // Build selected chips summary
    let appTypeChips = '';
    document.querySelectorAll('#appTypeChips input:checked').forEach(cb => {
        const label = cb.closest('.option-chip')?.textContent.replace('✓', '').trim() || cb.value;
        appTypeChips += `<span class="mini-chip">${esc(label)}</span>`;
    });
    const appTypeCustom = document.querySelector('input[name="app_types_custom"]')?.value.trim() || '';
    if (appTypeCustom) appTypeChips += `<span class="mini-chip">+ ${esc(appTypeCustom)}</span>`;

    // Build integration summary
    let integSummary = '';
    if (audience === 'ai') {
        document.querySelectorAll('.integration-group').forEach(group => {
            const header = group.querySelector('.integration-group-header span:last-child')?.textContent || '';
            const chips = [];
            group.querySelectorAll('input:checked').forEach(cb => {
                const label = cb.closest('.option-chip')?.textContent.replace('✓', '').split('—')[0].trim() || cb.value;
                chips.push(label);
            });
            const customInput = group.querySelector('.custom-input-row input')?.value.trim() || '';
            if (chips.length > 0 || customInput) {
                integSummary += `<p style="margin:2px 0"><strong>${header}</strong>: `;
                integSummary += chips.map(c => `<span class="mini-chip">${esc(c)}</span>`).join(' ');
                if (customInput) integSummary += ` <span class="mini-chip">+ ${esc(customInput)}</span>`;
                integSummary += '</p>';
            }
        });
    }

    summary.innerHTML = `
        <div class="review-card">
            <h4>📌 Project Basics</h4>
            <p><strong>Produk:</strong> ${esc(basics.name)}</p>
            <p><strong>Tipe:</strong> <span class="selected-summary">${appTypeChips || '(belum dipilih)'}</span></p>
            <p><strong>Target:</strong> ${esc(basics.user).substring(0, 80)}</p>
            <p><strong>Problem:</strong> ${esc(basics.problem).substring(0, 120)}</p>
            <p>${audienceLabel}</p>
        </div>
        ${audience === 'ai' && integSummary ? `
        <div class="review-card">
            <h4>🔌 Integrasi & Tech Stack</h4>
            ${integSummary}
        </div>` : ''}
        <div class="review-card">
            <h4>📊 Statistik Jawaban</h4>
            <p>✅ <strong>${answered}</strong> dari <strong>${total}</strong> pertanyaan dijawab (${pct}%)</p>
            <p>⏭️ <strong>${skipped}</strong> di-skip — akan diisi AI</p>
            ${audience === 'ai' ? `<p>🔌 <strong>${integSelected}</strong> integrasi dipilih</p><p>⚙️ <strong>${techSelected}</strong> tech stack dipilih</p>` : ''}
        </div>
    `;
}

function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

// ─── Submit ───────────────────────────────────────────
document.getElementById('prdForm').addEventListener('submit', function(e) {
    if (currentStep < GEN_STEP) {
        e.preventDefault();
        if (!validateAudience()) { currentStep=0; showStep(0); return false; }
        if (!document.getElementById('product_name').value.trim()) { alert('⚠️ Isi nama produk.'); currentStep=1; showStep(1); return false; }
        if (!document.getElementById('problem_statement').value.trim()) { alert('⚠️ Isi problem statement.'); currentStep=1; showStep(1); return false; }
        updateProductTypeHidden();
        currentStep = GEN_STEP; showStep(currentStep);
        return false;
    }
    updateProductTypeHidden();
    document.getElementById('loadingOverlay').style.display = 'flex';
    saveFormData();
    return true;
});

// ─── Session Storage ──────────────────────────────────
function saveFormData() {
    const data = {};
    document.querySelectorAll('#prdForm input, #prdForm textarea, #prdForm select').forEach(el => {
        if (el.name && el.type !== 'submit' && el.type !== 'button') {
            if (el.type === 'radio') { if (el.checked) data[el.name] = el.value; }
            else if (el.type === 'checkbox') {
                // Handle multi-select: store as array
                if (el.name.endsWith('[]')) {
                    const cleanName = el.name.replace('[]', '');
                    if (!data[cleanName]) data[cleanName] = [];
                    if (el.checked) data[cleanName].push(el.value);
                } else {
                    data[el.name] = el.checked;
                }
            }
            else data[el.name] = el.value;
        }
    });
    try { sessionStorage.setItem('prd_form_data', JSON.stringify(data)); } catch(e) {}
}

function restoreFormData() {
    try {
        const saved = sessionStorage.getItem('prd_form_data');
        if (!saved) return;
        const data = JSON.parse(saved);

        for (const [key, value] of Object.entries(data)) {
            if (Array.isArray(value)) {
                // Multi-select: check matching checkboxes
                value.forEach(v => {
                    const el = document.querySelector(`input[name="${key}[]"][value="${v}"]`);
                    if (el) { el.checked = true; onChipToggle(el); }
                });
                continue;
            }

            const el = document.querySelector(`[name="${CSS.escape(key)}"]`);
            if (!el) continue;

            if (el.type === 'radio') { if (el.value === value) { el.checked = true; onAudienceChange(value); } }
            else if (el.type === 'checkbox') {
                el.checked = value;
                if (key.startsWith('skip_q_') && value) {
                    const qId = key.replace('skip_q_', '');
                    const ta = document.getElementById('answer_' + qId);
                    if (ta) { ta.disabled = true; ta.style.opacity = '0.4'; }
                }
            } else { el.value = value; }
        }

        // Restore chip visuals
        document.querySelectorAll('.option-chip input:checked').forEach(cb => onChipToggle(cb));
        updateGroupCounts();
        updateProductTypeHidden();
        updateAiChipVisibility();
    } catch(e) {}
}

// ─── Auto-save on input ───────────────────────────────
document.querySelectorAll('#prdForm input, #prdForm textarea, #prdForm select').forEach(el => {
    el.addEventListener('input', saveFormData);
    el.addEventListener('change', function() {
        saveFormData();
        if (currentStep === GEN_STEP) updateReviewSummary();
    });
});

// ─── Adaptive AI Suggestions ───────────────────────────
const ADAPTIVE_ENDPOINT = '<?= url("adaptive.php") ?>';
let adaptiveCache = {};  // stage → response
let adaptiveInFlight = false;

// Stages where we trigger adaptive analysis
const ADAPTIVE_STAGES = {
    1: 'post_basics',        // After basics + app types
    2: 'post_integrations',  // After integrations (AI only)
    3: 'post_tech',          // After tech prefs (AI only)
    6: 'pre_generate',       // Before final review
};

async function fetchAdaptiveSuggestions(stage) {
    if (adaptiveInFlight) return;
    if (adaptiveCache[stage]) {
        renderAdaptiveSuggestions(adaptiveCache[stage], stage);
        return;
    }

    adaptiveInFlight = true;
    showAdaptiveLoading();

    try {
        const context = collectAdaptiveContext(stage);
        const resp = await fetch(ADAPTIVE_ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ stage, context }),
        });
        const data = await resp.json();

        adaptiveCache[stage] = data;
        renderAdaptiveSuggestions(data, stage);
    } catch (e) {
        console.warn('Adaptive fetch failed:', e);
        document.getElementById('aiSuggestions').style.display = 'none';
    } finally {
        adaptiveInFlight = false;
    }
}

function collectAdaptiveContext(stage) {
    const context = {
        basics: {
            product_name: document.getElementById('product_name')?.value || '',
            product_type: document.getElementById('product_type_hidden')?.value || '',
            target_user: document.getElementById('target_user')?.value || '',
            problem_statement: document.getElementById('problem_statement')?.value || '',
            prd_audience: audience || 'human',
        },
        app_profile: {
            app_types: [],
            app_types_custom: document.querySelector('input[name="app_types_custom"]')?.value || '',
            integrations: {},
            tech_prefs: {},
        },
        categories: {},
    };

    // Collect app types
    document.querySelectorAll('#appTypeChips input:checked').forEach(cb => {
        context.app_profile.app_types.push({
            id: cb.value,
            label: cb.closest('.option-chip')?.textContent.replace('✓', '').trim() || cb.value,
        });
    });

    // Collect integrations
    document.querySelectorAll('#step-2 .integration-group').forEach(group => {
        const headerEl = group.querySelector('.integration-group-header span:last-child');
        const groupName = headerEl?.textContent?.trim() || 'unknown';
        const selected = [];
        group.querySelectorAll('input:checked').forEach(cb => {
            selected.push({
                id: cb.value,
                label: cb.closest('.option-chip')?.textContent.replace('✓', '').split('—')[0].trim() || cb.value,
            });
        });
        const custom = group.querySelector('.custom-input-row input')?.value?.trim() || '';
        if (selected.length > 0 || custom) {
            const key = groupName.toLowerCase().replace(/\s+/g, '_');
            context.app_profile.integrations[key] = { label: groupName, selected, custom };
        }
    });

    // Collect tech prefs
    document.querySelectorAll('#step-3 .integration-group').forEach(group => {
        const headerEl = group.querySelector('.integration-group-header span:last-child');
        const groupName = headerEl?.textContent?.trim() || 'unknown';
        const selected = [];
        group.querySelectorAll('input:checked').forEach(cb => {
            selected.push({
                id: cb.value,
                label: cb.closest('.option-chip')?.textContent.replace('✓', '').split('—')[0].trim() || cb.value,
            });
        });
        const custom = group.querySelector('.custom-input-row input')?.value?.trim() || '';
        if (selected.length > 0 || custom) {
            const key = groupName.toLowerCase().replace(/\s+/g, '_');
            context.app_profile.tech_prefs[key] = { label: groupName, selected, custom };
        }
    });

    return context;
}

function showAdaptiveLoading() {
    const panel = document.getElementById('aiSuggestions');
    const body = document.getElementById('aiSuggestionsBody');
    panel.style.display = '';
    body.innerHTML = '<div class="ai-suggestions-loading">⏳ Menganalisis jawaban Anda...</div>';
}

function renderAdaptiveSuggestions(data, stage) {
    const panel = document.getElementById('aiSuggestions');
    const body = document.getElementById('aiSuggestionsBody');
    const badge = document.getElementById('aiSuggestionsBadge');

    const hints = data.hints || [];
    const followUps = data.follow_up || [];
    const recs = data.recommendations || [];
    const refinements = data.refinements || [];

    const totalItems = hints.length + followUps.length + recs.length + refinements.length;

    if (totalItems === 0) {
        panel.style.display = 'none';
        return;
    }

    badge.textContent = stage === 'pre_generate' ? 'final review' : 'berdasarkan jawaban Anda';
    let html = '';

    // Recommendations always first
    if (recs.length > 0) {
        html += '<div class="ai-suggest-section">';
        html += '<h4 class="ai-suggest-section-title">💡 Rekomendasi</h4>';
        recs.forEach(r => {
            html += `<div class="ai-suggest-item rec">${esc(r.text)}</div>`;
        });
        html += '</div>';
    }

    // Hints
    if (hints.length > 0) {
        html += '<div class="ai-suggest-section">';
        html += '<h4 class="ai-suggest-section-title">🎯 Hint Kontekstual</h4>';
        hints.forEach(h => {
            html += `<div class="ai-suggest-item hint">${esc(h.text)}</div>`;
        });
        html += '</div>';
    }

    // Follow-up questions
    if (followUps.length > 0) {
        html += '<div class="ai-suggest-section">';
        html += '<h4 class="ai-suggest-section-title">❓ Pertanyaan Lanjutan</h4>';
        followUps.forEach(f => {
            html += `<div class="ai-suggest-item follow-up">
                <span class="follow-up-priority priority-${f.priority || 'medium'}">${f.priority || 'medium'}</span>
                ${esc(f.question)}
            </div>`;
        });
        html += '</div>';
    }

    // Refinements
    if (refinements.length > 0) {
        html += '<div class="ai-suggest-section">';
        html += '<h4 class="ai-suggest-section-title">📝 Pertanyaan yang Diperhalus</h4>';
        refinements.forEach(r => {
            html += `<div class="ai-suggest-item refinement">
                <div class="refined-original">Original: ${esc(r.original)}</div>
                <div class="refined-new">→ ${esc(r.refined)}</div>
            </div>`;
        });
        html += '</div>';
    }

    body.innerHTML = html;
    panel.style.display = '';
    // Animate
    panel.classList.add('ai-suggestions-visible');
}

function dismissAiSuggestions() {
    document.getElementById('aiSuggestions').style.display = 'none';
}

// Hook into navigation to trigger adaptive calls
const originalShowStep = showStep;
showStep = function(step) {
    originalShowStep(step);

    // Trigger adaptive analysis after reaching certain steps
    if (ADAPTIVE_STAGES[step]) {
        // Small delay so UI renders first
        setTimeout(() => fetchAdaptiveSuggestions(ADAPTIVE_STAGES[step]), 300);
    }

    // Hide suggestions on step 0
    if (step === 0) {
        document.getElementById('aiSuggestions').style.display = 'none';
    }
};

// ─── CSS.escape polyfill (simplified) ─────────────────
if (!CSS.escape) {
    CSS.escape = function(s) {
        return s.replace(/([^\w-])/g, '\\$1');
    };
}
</script>
