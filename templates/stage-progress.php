<?php
/**
 * Template: Stage Progress UI (v3)
 *
 * Menampilkan 5-stage progress bar + konten stage yang sedang aktif.
 * AJAX-driven — tidak reload halaman.
 *
 * @var StageContext $context
 * @var StageEngine  $engine
 */
// $context and $engine are passed from stage.php handleShow()
if (!isset($context) || !$context) {
    redirect(url());
    return;
}
if (!isset($engine)) {
    $engine = new StageEngine();
}

$currentStage  = $context->currentStage;
$totalStages   = $engine->getTotalStages();
$stageDefs     = StageEngine::STAGES;
?>
<div class="stage-container">
    <!-- ═══════════════════════════════════════════ -->
    <!-- Stage Progress Bar                        -->
    <!-- ═══════════════════════════════════════════ -->
    <div class="stage-progress-bar" id="stageProgressBar">
        <?php for ($i = 1; $i <= $totalStages; $i++):
            $def   = $stageDefs[$i];
            $stage = $context->getStage($i);
            $isCurrent   = $i === $currentStage;
            $isCompleted = $stage && $stage['approved'];
            $isRejected  = $stage && $stage['state'] === 'rejected';
            $isPending   = !$stage || $stage['state'] === 'pending';
            $stateClass  = $isCompleted ? 'completed' : ($isRejected ? 'rejected' : ($isCurrent ? 'active' : 'pending'));
        ?>
        <div class="stage-dot-wrapper">
            <div class="stage-dot <?= $stateClass ?>" id="stageDot<?= $i ?>"
                 title="<?= h($def['icon'] . ' ' . $def['label']) ?>"
                 onclick="scrollToStage(<?= $i ?>)">
                <?php if ($isCompleted): ?>
                    <span class="stage-dot-check">✓</span>
                <?php elseif ($isRejected): ?>
                    <span class="stage-dot-cross">✗</span>
                <?php else: ?>
                    <span class="stage-dot-num"><?= $i ?></span>
                <?php endif; ?>
            </div>
            <span class="stage-dot-label"><?= h($def['label']) ?></span>
        </div>
        <?php if ($i < $totalStages): ?>
        <div class="stage-connector <?= $isCompleted ? 'completed' : '' ?>" id="stageConnector<?= $i ?>"></div>
        <?php endif; ?>
        <?php endfor; ?>
    </div>

    <!-- ═══════════════════════════════════════════ -->
    <!-- Project Info Bar                          -->
    <!-- ═══════════════════════════════════════════ -->
    <div class="stage-project-info">
        <h2 class="stage-project-name"><?= h($context->projectName) ?></h2>
        <div class="stage-project-meta">
            <?php if ($context->oldPrdContext): ?>
            <span class="stage-badge stage-badge-iterasi">🔄 Iterasi: <?= h($context->iterationPrdName) ?></span>
            <?php endif; ?>
            <span class="stage-badge stage-badge-<?= $context->selectedVersion ? 'active' : 'pending' ?>">
                <?php if ($context->selectedVersion): ?>
                    ⚙️ Versi <?= h($context->selectedVersion) ?>
                <?php else: ?>
                    ⚙️ Tech Stack: Belum dipilih
                <?php endif; ?>
            </span>
            <?php if ($context->reasoningEnabled): ?>
            <span class="stage-badge stage-badge-active">🧠 Reasoning ON</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════ -->
    <!-- Stage Content Area                        -->
    <!-- ═══════════════════════════════════════════ -->
    <div class="stage-content-area" id="stageContentArea">
        <?php
        // Render stage content based on current stage state
        $stage = $context->getStage($currentStage);
        $state = $stage['state'] ?? 'pending';

        if ($state === 'pending' || $state === 'rejected'):
            renderStagePending($currentStage, $context, $engine, $stage);
        elseif ($state === 'processing'):
            renderStageLoading($currentStage);
        elseif ($state === 'completed' && !($stage['approved'] ?? false)):
            renderStageResult($currentStage, $context, $engine);
        else:
            renderStagePending($currentStage, $context, $engine, $stage);
        endif;
        ?>
    </div>

    <!-- ═══════════════════════════════════════════ -->
    <!-- Navigation Buttons                        -->
    <!-- ═══════════════════════════════════════════ -->
    <div class="stage-nav" id="stageNav">
        <button class="btn btn-secondary" onclick="resetPipeline()" title="Kembali ke form">
            🏠 Mulai Ulang
        </button>
        <div class="nav-spacer"></div>
        <div id="stageActionButtons"></div>
    </div>
</div>

<!-- Loading Overlay (AJAX) -->
<div class="loading-overlay" id="stageLoadingOverlay" style="display:none;">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <h3 id="stageLoadingTitle">AI sedang bekerja...</h3>
        <p id="stageLoadingMessage">Mohon tunggu sebentar</p>
        <div class="ai-dots">
            <span class="ai-dot"></span><span class="ai-dot"></span><span class="ai-dot"></span>
        </div>
    </div>
</div>

<?php
// ─── Helper Functions ──────────────────────────────────

function renderStagePending(int $stageNum, StageContext $context, StageEngine $engine, ?array $stage): void
{
    $def        = StageEngine::STAGES[$stageNum];
    $isRejected = $stage && $stage['state'] === 'rejected';
    $feedback   = $stage['feedback'] ?? '';
    ?>
    <div class="stage-card stage-card-pending" id="stageCard<?= $stageNum ?>">
        <div class="stage-card-header">
            <span class="stage-card-icon"><?= h($def['icon']) ?></span>
            <div>
                <h3><?= h($def['label']) ?></h3>
                <p class="stage-card-desc">Stage <?= $stageNum ?> dari 5</p>
            </div>
        </div>

        <?php if ($isRejected): ?>
        <div class="stage-rejected-notice">
            <span class="rejected-icon">✗</span>
            <div>
                <strong>Ditolak dengan feedback:</strong>
                <p><?= h($feedback) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="stage-card-body">
            <?= getStageDescription($stageNum) ?>
        </div>

        <div class="stage-card-actions">
            <button class="btn btn-primary btn-execute-stage" onclick="executeStage(<?= $stageNum ?>)">
                <?= $isRejected ? '🔄 Jalankan Ulang (dengan Feedback)' : '▶️ Mulai Stage ' . $stageNum ?>
            </button>
        </div>
    </div>
    <?php
}

function renderStageLoading(int $stageNum): void
{
    $def = StageEngine::STAGES[$stageNum];
    ?>
    <div class="stage-card stage-card-loading" id="stageCard<?= $stageNum ?>">
        <div class="stage-card-header">
            <span class="stage-card-icon"><?= h($def['icon']) ?></span>
            <div>
                <h3><?= h($def['label']) ?></h3>
                <p class="stage-card-desc">AI sedang memproses...</p>
            </div>
        </div>
        <div class="stage-card-body">
            <div class="stage-loading-animation">
                <div class="stage-loading-pulse"></div>
                <p>🧠 AI sedang menganalisis dan menghasilkan output untuk stage ini...</p>
            </div>
        </div>
    </div>
    <?php
}

function renderStageResult(int $stageNum, StageContext $context, StageEngine $engine): void
{
    $def   = StageEngine::STAGES[$stageNum];
    $stage = $context->getStage($stageNum);
    $output = $stage['output'] ?? [];

    if ($stageNum === 2 && !empty($output['versions'])) {
        // Special rendering for tech stack versions
        renderTechStackVersions($output, $context);
        return;
    }
    ?>
    <div class="stage-card stage-card-result" id="stageCard<?= $stageNum ?>">
        <div class="stage-card-header">
            <span class="stage-card-icon"><?= h($def['icon']) ?></span>
            <div>
                <h3><?= h($def['label']) ?></h3>
                <p class="stage-card-desc">✅ Selesai — review hasil di bawah</p>
            </div>
        </div>
        <div class="stage-card-body">
            <?= renderStageOutput($stageNum, $output) ?>
        </div>
        <div class="stage-card-actions">
            <button class="btn btn-approve stage-btn-approve" onclick="approveStage(<?= $stageNum ?>)">
                ✅ Setuju & Lanjutkan
            </button>
            <button class="btn btn-secondary" onclick="showRejectForm(<?= $stageNum ?>)">
                🔄 Revisi (beri feedback)
            </button>
            <div class="stage-reject-form" id="rejectForm<?= $stageNum ?>" style="display:none;">
                <textarea id="feedbackText<?= $stageNum ?>" class="stage-feedback-input"
                          placeholder="Tulis feedback untuk AI — apa yang perlu diperbaiki atau ditambahkan..."></textarea>
                <button class="btn btn-warning btn-sm" onclick="rejectStage(<?= $stageNum ?>)">
                    Kirim Feedback & Retry
                </button>
                <button class="btn btn-link btn-sm" onclick="hideRejectForm(<?= $stageNum ?>)">Batal</button>
            </div>
        </div>
    </div>
    <?php
}

function renderTechStackVersions(array $output, StageContext $context): void
{
    $versions      = $output['versions'] ?? [];
    $rekomendasi   = $output['rekomendasi_utama'] ?? 'A';
    $alasan        = $output['alasan_rekomendasi'] ?? '';
    $selected      = $context->selectedVersion;
    ?>
    <div class="stage-card stage-card-versions" id="stageCard2">
        <div class="stage-card-header">
            <span class="stage-card-icon">⚙️</span>
            <div>
                <h3>Rekomendasi Tech Stack</h3>
                <p class="stage-card-desc">AI merekomendasikan 3 versi — pilih yang paling sesuai</p>
            </div>
        </div>

        <?php if (!empty($alasan)): ?>
        <div class="stage-recommendation-banner">
            💡 <strong>AI merekomendasikan Versi <?= h($rekomendasi) ?>:</strong> <?= h($alasan) ?>
        </div>
        <?php endif; ?>

        <div class="versions-grid">
            <?php foreach (['A', 'B', 'C'] as $ver):
                $v = $versions[$ver] ?? null;
                if (!$v) continue;
                $isSelected = $selected === $ver;
                $isRec      = $rekomendasi === $ver;
                ?>
            <div class="version-card <?= $isSelected ? 'selected' : '' ?> <?= $isRec ? 'recommended' : '' ?>"
                 id="versionCard<?= $ver ?>">
                <?php if ($isRec): ?>
                <div class="version-recommended-badge">⭐ Rekomendasi AI</div>
                <?php endif; ?>
                <?php if ($isSelected): ?>
                <div class="version-selected-badge">✅ Dipilih</div>
                <?php endif; ?>

                <h4 class="version-title">Versi <?= $ver ?>: <?= h($v['nama'] ?? '') ?></h4>
                <p class="version-tagline"><?= h($v['tagline'] ?? '') ?></p>

                <div class="version-stack">
                    <div class="version-stack-item">
                        <span class="stack-label">Frontend</span>
                        <span class="stack-value"><?= h($v['frontend'] ?? '-') ?></span>
                    </div>
                    <div class="version-stack-item">
                        <span class="stack-label">Backend</span>
                        <span class="stack-value"><?= h($v['backend'] ?? '-') ?></span>
                    </div>
                    <div class="version-stack-item">
                        <span class="stack-label">Database</span>
                        <span class="stack-value"><?= h($v['database'] ?? '-') ?></span>
                    </div>
                    <div class="version-stack-item">
                        <span class="stack-label">Deployment</span>
                        <span class="stack-value"><?= h($v['deployment'] ?? '-') ?></span>
                    </div>
                    <div class="version-stack-item">
                        <span class="stack-label">CI/CD</span>
                        <span class="stack-value"><?= h($v['cicd'] ?? '-') ?></span>
                    </div>
                </div>

                <div class="version-pros-cons">
                    <div class="version-pros">
                        <strong>✅ Pros</strong>
                        <ul>
                            <?php foreach ($v['pros'] ?? [] as $pro): ?>
                            <li><?= h($pro) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="version-cons">
                        <strong>⚠️ Cons</strong>
                        <ul>
                            <?php foreach ($v['cons'] ?? [] as $con): ?>
                            <li><?= h($con) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="version-meta">
                    <span class="version-meta-item">💰 <?= h($v['estimasi_biaya'] ?? '-') ?></span>
                    <span class="version-meta-item">📊 <?= h($v['level_kompleksitas'] ?? '-') ?></span>
                </div>
                <p class="version-cocok">🎯 <?= h($v['cocok_untuk'] ?? '') ?></p>

                <button class="btn <?= $isSelected ? 'btn-selected' : 'btn-primary' ?> btn-select-version"
                        onclick="selectVersion('<?= $ver ?>')"
                        <?= $isSelected ? 'disabled' : '' ?>>
                    <?= $isSelected ? '✅ Dipilih' : 'Pilih Versi ' . $ver ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="stage-card-actions" style="margin-top:24px;">
            <button class="btn btn-approve stage-btn-approve" id="btnApproveStage2"
                    <?= $selected ? '' : 'disabled' ?>
                    onclick="approveStage(2)">
                <?= $selected ? '✅ Setuju & Lanjut ke Stage 3' : '⚠️ Pilih versi dulu' ?>
            </button>
            <button class="btn btn-secondary" onclick="showRejectForm(2)">
                🔄 Minta rekomendasi ulang
            </button>
            <div class="stage-reject-form" id="rejectForm2" style="display:none;">
                <textarea id="feedbackText2" class="stage-feedback-input"
                          placeholder="Tulis preferensi tech stack yang diinginkan...&#10;Contoh: Saya lebih suka pakai Go daripada Node.js, atau infrastruktur harus di AWS..."></textarea>
                <button class="btn btn-warning btn-sm" onclick="rejectStage(2)">Kirim & Retry</button>
                <button class="btn btn-link btn-sm" onclick="hideRejectForm(2)">Batal</button>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Render generic stage output
 */
function renderStageOutput(int $stageNum, array $output): string
{
    if (isset($output['_parse_error']) && $output['_parse_error']) {
        return '<div class="stage-raw-output">' . nl2br(h($output['_raw_text'] ?? '')) . '</div>';
    }

    switch ($stageNum) {
        case 1:
            return renderAnalysisOutput($output);
        case 3:
            return renderFunctionalOutput($output);
        case 4:
            return renderRoadmapOutput($output);
        default:
            return '<pre class="stage-json-preview">' . h(json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
    }
}

function renderAnalysisOutput(array $o): string
{
    $html = '';
    if (!empty($o['ringkasan'])) {
        $html .= '<div class="stage-output-section"><h4>📋 Ringkasan</h4><p>' . h($o['ringkasan']) . '</p></div>';
    }
    if (!empty($o['tujuan_utama'])) {
        $html .= '<div class="stage-output-section"><h4>🎯 Tujuan Utama</h4><p>' . h($o['tujuan_utama']) . '</p></div>';
    }
    if (!empty($o['product_type'])) {
        $html .= '<div class="stage-output-section"><h4>📦 Tipe Produk</h4><span class="stage-tag">' . h($o['product_type']) . '</span></div>';
    }
    if (!empty($o['core_problem'])) {
        $html .= '<div class="stage-output-section"><h4>❗ Core Problem</h4><p>' . h($o['core_problem']) . '</p></div>';
    }
    if (!empty($o['target_users'])) {
        $html .= '<div class="stage-output-section"><h4>👥 Target Users</h4>';
        foreach ($o['target_users'] as $u) {
            $html .= '<div class="stage-user-card"><strong>' . h($u['segment'] ?? '') . '</strong>';
            $html .= '<p>Kebutuhan: ' . h($u['kebutuhan'] ?? '-') . '</p>';
            $html .= '<p>Pain Point: ' . h($u['pain_point'] ?? '-') . '</p></div>';
        }
        $html .= '</div>';
    }
    if (!empty($o['value_proposition'])) {
        $html .= '<div class="stage-output-section"><h4>💎 Value Proposition</h4><p>' . h($o['value_proposition']) . '</p></div>';
    }
    if (!empty($o['asumsi_penting'])) {
        $html .= '<div class="stage-output-section"><h4>📌 Asumsi Penting</h4><ul>';
        foreach ($o['asumsi_penting'] as $a) $html .= '<li>' . h($a) . '</li>';
        $html .= '</ul></div>';
    }
    if (!empty($o['risiko_awal'])) {
        $html .= '<div class="stage-output-section"><h4>⚠️ Risiko Awal</h4><ul>';
        foreach ($o['risiko_awal'] as $r) $html .= '<li>' . h($r) . '</li>';
        $html .= '</ul></div>';
    }
    return $html;
}

function renderFunctionalOutput(array $o): string
{
    $html = '';
    if (!empty($o['core_features'])) {
        $html .= '<div class="stage-output-section"><h4>⚙️ Core Features</h4>';
        foreach (array_slice($o['core_features'], 0, 15) as $f) {
            $priorityClass = strtolower($f['prioritas'] ?? 'should');
            $html .= '<div class="stage-feature-card">';
            $html .= '<span class="feature-priority priority-' . $priorityClass . '">' . h($f['prioritas'] ?? '') . '</span>';
            $html .= '<strong>' . h($f['nama'] ?? '') . '</strong>';
            $html .= '<p>' . h($f['deskripsi'] ?? '') . '</p>';
            $html .= '</div>';
        }
        $html .= '</div>';
    }
    if (!empty($o['non_functional'])) {
        $nf = $o['non_functional'];
        $html .= '<div class="stage-output-section"><h4>🔒 Non-Functional Requirements</h4>';
        $html .= '<table class="stage-table">';
        foreach ($nf as $key => $val) {
            $html .= '<tr><th>' . h(ucfirst($key)) . '</th><td>' . h(is_string($val) ? $val : json_encode($val, JSON_UNESCAPED_UNICODE)) . '</td></tr>';
        }
        $html .= '</table></div>';
    }
    return $html;
}

function renderRoadmapOutput(array $o): string
{
    $html = '';
    if (!empty($o['fase'])) {
        $html .= '<div class="stage-output-section"><h4>📅 Fase Pengembangan</h4>';
        foreach ($o['fase'] as $fase) {
            $html .= '<div class="stage-phase-card">';
            $html .= '<h5>' . h($fase['nama'] ?? '') . ' <span class="phase-duration">(' . h($fase['durasi'] ?? '') . ')</span></h5>';
            $html .= '<p>' . h($fase['objective'] ?? '') . '</p>';
            if (!empty($fase['milestone'])) {
                $html .= '<p>🏁 <strong>Milestone:</strong> ' . h($fase['milestone']) . '</p>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
    }
    if (!empty($o['timeline_total'])) {
        $html .= '<div class="stage-output-section"><h4>⏱️ Total Timeline</h4><p class="stage-highlight">' . h($o['timeline_total']) . '</p></div>';
    }
    if (!empty($o['risiko'])) {
        $html .= '<div class="stage-output-section"><h4>⚠️ Risiko</h4>';
        foreach ($o['risiko'] as $r) {
            $html .= '<div class="stage-risk-card"><strong>' . h($r['risiko'] ?? '') . '</strong>';
            $html .= '<span class="risk-impact risk-' . strtolower($r['dampak'] ?? 'medium') . '">' . h($r['dampak'] ?? '') . '</span>';
            $html .= '<p>Mitigasi: ' . h($r['mitigasi'] ?? '') . '</p></div>';
        }
        $html .= '</div>';
    }
    return $html;
}

function getStageDescription(int $stageNum): string
{
    return match ($stageNum) {
        1 => '<p>AI akan menganalisis deskripsi aplikasi kamu: mengidentifikasi target users, core problem, product type, value proposition, asumsi penting, dan risiko awal.</p>',
        2 => '<p>AI akan merekomendasikan <strong>3 versi tech stack</strong> (A, B, C) dengan trade-off berbeda. Kamu tinggal pilih yang paling cocok.</p>',
        3 => '<p>AI akan mendesain <strong>functional requirements</strong> lengkap: core features dengan MoSCoW priority, user flows, data models, API contracts, dan non-functional requirements.</p>',
        4 => '<p>AI akan menyusun <strong>implementation roadmap</strong>: fase pengembangan, milestone, task breakdown, estimasi biaya, tim yang dibutuhkan, dan risiko.</p>',
        5 => '<p>AI akan <strong>mengompilasi semua hasil</strong> menjadi PRD final yang komprehensif — siap digunakan untuk development.</p>',
        default => '',
    };
}
?>

<script>
// ═══════════════════════════════════════════════════════════
// STAGE PIPELINE JS — Toast-based error handling
// ═══════════════════════════════════════════════════════════
const STAGE_URL = '<?= url("stage.php") ?>';
let currentStage = <?= $currentStage ?>;

// ─── Toast System ────────────────────────────────────────
function showToast(message, type, duration) {
    type = type || 'error';
    duration = duration || 5000;
    var container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    var icons = { error: '❌', success: '✅', warning: '⚠️', info: 'ℹ️' };
    var item = document.createElement('div');
    item.className = 'toast-item toast-' + type;
    item.innerHTML = '<span>' + icons[type] + '</span><span>' + message + '</span><button class="toast-dismiss" onclick="this.parentElement.remove()">✕</button>';
    container.appendChild(item);
    if (duration > 0) {
        setTimeout(function() {
            item.style.animation = 'toastSlideOut 0.3s ease-out forwards';
            setTimeout(function() { item.remove(); }, 300);
        }, duration);
    }
    return item;
}

// ─── Execute Stage ──────────────────────────────────────
async function executeStage(stageNum) {
    showLoading('Menjalankan Stage ' + stageNum + '...', 'AI sedang bekerja — mohon tunggu');

    try {
        const resp = await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'execute_stage', stage: stageNum }),
        });
        const data = await resp.json();
        hideLoading();

        if (!data.success) {
            showToast(data.error || 'Gagal menjalankan stage.', 'error');
            return;
        }

        // Reload to show results
        location.reload();

    } catch (e) {
        hideLoading();
        showToast('Gagal terhubung ke server: ' + e.message, 'error');
    }
}

// ─── Approve Stage ──────────────────────────────────────
async function approveStage(stageNum) {
    showLoading('Menyetujui Stage ' + stageNum + '...', '');

    try {
        const resp = await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'approve', stage: stageNum }),
        });
        const data = await resp.json();
        hideLoading();

        if (!data.success) {
            showToast(data.error || 'Gagal approve stage.', 'error');
            return;
        }

        // If all stages complete, auto-generate final
        if (data.is_complete) {
            await generateFinal();
        } else {
            location.reload();
        }

    } catch (e) {
        hideLoading();
        showToast('Gagal terhubung ke server: ' + e.message, 'error');
    }
}

// ─── Reject Stage ──────────────────────────────────────
async function rejectStage(stageNum) {
    const feedback = document.getElementById('feedbackText' + stageNum)?.value.trim();
    if (!feedback) {
        showToast('Isi feedback dulu sebelum minta revisi.', 'warning');
        // Focus the feedback textarea
        const ta = document.getElementById('feedbackText' + stageNum);
        if (ta) ta.focus();
        return;
    }

    showLoading('Mengirim feedback...', 'AI akan menjalankan ulang dengan masukan kamu');

    try {
        const resp = await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'reject', stage: stageNum, feedback: feedback }),
        });
        const data = await resp.json();
        hideLoading();

        if (!data.success) {
            showToast(data.error || 'Gagal reject stage.', 'error');
            return;
        }

        showToast('Feedback diterima! AI akan menjalankan ulang dengan masukan kamu...', 'success', 3000);

        // Auto re-execute after reject
        await executeStage(stageNum);

    } catch (e) {
        hideLoading();
        showToast('Gagal terhubung ke server: ' + e.message, 'error');
    }
}

// ─── Select Tech Stack Version ──────────────────────────
async function selectVersion(version) {
    showLoading('Memilih Versi ' + version + '...', '');

    try {
        const resp = await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'select_version', version: version }),
        });
        const data = await resp.json();
        hideLoading();

        if (!data.success) {
            showToast(data.error || 'Gagal memilih versi.', 'error');
            return;
        }

        location.reload();

    } catch (e) {
        hideLoading();
        showToast('Gagal terhubung ke server: ' + e.message, 'error');
    }
}

// ─── Generate Final PRD ─────────────────────────────────
async function generateFinal() {
    showLoading('Mengompilasi PRD Final...', 'AI menyusun semua hasil menjadi dokumen PRD komprehensif');

    try {
        const resp = await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'generate_final' }),
        });
        const data = await resp.json();
        hideLoading();

        if (!data.success) {
            showToast(data.error || 'Gagal generate PRD final.', 'error');
            return;
        }

        location.reload();

    } catch (e) {
        hideLoading();
        showToast('Gagal terhubung ke server: ' + e.message, 'error');
    }
}

// ─── Reset Pipeline ─────────────────────────────────────
async function resetPipeline() {
    if (!confirm('Mulai ulang dari awal? Data stage yang sudah dijalankan akan hilang.')) return;

    try {
        await fetch(STAGE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ action: 'reset' }),
        });
        window.location.href = '<?= url() ?>';
    } catch (e) {
        window.location.href = '<?= url() ?>';
    }
}

// ─── Reject Form Toggle ─────────────────────────────────
function showRejectForm(stageNum) {
    const form = document.getElementById('rejectForm' + stageNum);
    if (form) {
        form.style.display = '';
        // Auto-focus the textarea
        setTimeout(() => {
            const ta = document.getElementById('feedbackText' + stageNum);
            if (ta) ta.focus();
        }, 100);
    }
}

function hideRejectForm(stageNum) {
    const form = document.getElementById('rejectForm' + stageNum);
    if (form) form.style.display = 'none';
}

// ─── Loading ────────────────────────────────────────────
function showLoading(title, message) {
    document.getElementById('stageLoadingTitle').textContent = title || 'AI sedang bekerja...';
    document.getElementById('stageLoadingMessage').textContent = message || 'Mohon tunggu sebentar';
    document.getElementById('stageLoadingOverlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('stageLoadingOverlay').style.display = 'none';
}

// ─── Scroll to Stage ────────────────────────────────────
function scrollToStage(stageNum) {
    const card = document.getElementById('stageCard' + stageNum);
    if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}
</script>
