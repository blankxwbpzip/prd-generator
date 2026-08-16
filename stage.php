<?php
/**
 * Stage Workflow Handler (v3)
 *
 * GET  → Tampilkan stage progress UI
 * POST → Eksekusi stage, approve, reject, select version, generate final
 *
 * Actions (POST):
 *   execute_stage    — Jalankan AI untuk stage tertentu
 *   approve          — Approve stage & lanjut ke stage berikutnya
 *   reject           — Tolak stage dengan feedback, retry
 *   select_version   — Pilih tech stack version (A/B/C)
 *   generate_final   — Kompilasi final PRD
 */

// ─── Bootstrap ──────────────────────────────────────
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/DeepSeekClient.php';
require_once __DIR__ . '/src/ContextBuilder.php';
require_once __DIR__ . '/src/StageContext.php';
require_once __DIR__ . '/src/StageEngine.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

Auth::require();

// ─── Load or Initialize Context ─────────────────────
function loadContext(): ?StageContext
{
    if (isset($_SESSION['prd_pipeline'])) {
        return StageContext::fromArray($_SESSION['prd_pipeline']);
    }
    return null;
}

function saveContext(StageContext $ctx): void
{
    $_SESSION['prd_pipeline'] = $ctx->jsonSerialize();

    // Also persist to database
    try {
        $userId = Auth::user()['id'] ?? 1;
        Database::updateStageSession($ctx, $userId);
    } catch (Exception $e) {
        logError('Failed to update stage session: ' . $e->getMessage());
    }
}

// ─── Routing ────────────────────────────────────────
$isPost  = $_SERVER['REQUEST_METHOD'] === 'POST';
$isAjax  = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isPost && $isAjax) {
    handleAjax();
} elseif ($isPost) {
    handlePost();
} else {
    handleShow();
}

// ─── GET: Show Stage UI ─────────────────────────────
function handleShow(): void
{
    $context = loadContext();

    if (!$context) {
        // No active pipeline — redirect to form
        redirect(url());
        return;
    }

    $engine = new StageEngine(enableReasoning: $context->reasoningEnabled);

    // If final PRD exists, show result
    if ($context->finalPrdHtml) {
        $result = [
            'success'  => true,
            'prd'      => $context->finalPrdHtml,
            'saved_id' => null,
            'usage'    => $context->apiUsage[count($context->apiUsage) - 1] ?? null,
            'model'    => $context->model,
        ];
        include __DIR__ . '/templates/header.php';
        include __DIR__ . '/templates/result.php';
        include __DIR__ . '/templates/footer.php';
        return;
    }

    include __DIR__ . '/templates/header.php';
    include __DIR__ . '/templates/stage-progress.php';
    include __DIR__ . '/templates/footer.php';
}

// ─── POST: Form Actions ─────────────────────────────
function handlePost(): void
{
    $action = $_POST['action'] ?? '';

    // Init new pipeline from form
    if ($action === 'init') {
        $postData = $_POST;

        // Server-side validation (safety net)
        $builder    = new ContextBuilder();
        $validation = $builder->validate($postData);

        if (!$validation['valid']) {
            $errors = $validation['errors'];
            include __DIR__ . '/templates/header.php';
            echo '<div class="container" style="padding:20px;">';
            echo '<div class="result-error">';
            echo '<div class="error-icon">⚠️</div>';
            echo '<h2>Data Belum Lengkap</h2>';
            foreach ($errors as $error) {
                echo '<p class="error-message">• ' . h($error) . '</p>';
            }
            echo '<a href="' . url() . '" class="btn btn-primary" style="margin-top:16px;">← Kembali ke Form</a>';
            echo '</div></div>';
            include __DIR__ . '/templates/footer.php';
            return;
        }

        $context = StageContext::fromFormData($postData);
        saveContext($context);
        redirect(url('stage.php'));
        return;
    }

    redirect(url('stage.php'));
}

// ─── AJAX: Stage Operations ─────────────────────────
function handleAjax(): void
{
    $body    = json_decode(file_get_contents('php://input'), true);
    if (!$body) {
        $body = $_POST;
    }

    $action  = sanitize($body['action'] ?? '');
    $context = loadContext();

    if (!$context) {
        jsonResponse(['success' => false, 'error' => 'Session pipeline tidak ditemukan. Silakan mulai dari awal.'], 400);
        return;
    }

    switch ($action) {
        case 'execute_stage':
            handleExecuteStage($context, (int)($body['stage'] ?? 1));
            break;
        case 'approve':
            handleApprove($context, (int)($body['stage'] ?? 1));
            break;
        case 'reject':
            handleReject($context, (int)($body['stage'] ?? 1), sanitize($body['feedback'] ?? ''));
            break;
        case 'select_version':
            handleSelectVersion($context, sanitize($body['version'] ?? 'A'));
            break;
        case 'generate_final':
            handleGenerateFinal($context);
            break;
        case 'reset':
            handleReset();
            break;
        default:
            jsonResponse(['success' => false, 'error' => "Unknown action: $action"], 400);
    }
}

// ─── Action Handlers ────────────────────────────────

/**
 * Jalankan AI untuk stage tertentu
 */
function handleExecuteStage(StageContext $context, int $stageNum): void
{
    if ($stageNum < 1 || $stageNum > 5) {
        jsonResponse(['success' => false, 'error' => "Invalid stage: $stageNum"], 400);
        return;
    }

    // Check if previous stage is approved
    if ($stageNum > 1) {
        $prevStage = $context->getStage($stageNum - 1);
        if (!$prevStage || !$prevStage['approved']) {
            jsonResponse(['success' => false, 'error' => 'Stage sebelumnya belum di-approve.'], 400);
            return;
        }
    }

    $context->startStage($stageNum);
    saveContext($context);

    $engine = new StageEngine(enableReasoning: $context->reasoningEnabled);
    $result = $engine->execute($context, $stageNum);

    if (!$result['success']) {
        jsonResponse([
            'success' => false,
            'error'   => $result['error'] ?? 'Gagal menjalankan stage.',
            'stage'   => $stageNum,
        ], 500);
        return;
    }

    $context->completeStage(
        $stageNum,
        $result['output'],
        $result['raw'],
        $result['usage'] ?? null,
        $result['model'] ?? null
    );
    saveContext($context);

    jsonResponse([
        'success'    => true,
        'stage'      => $stageNum,
        'output'     => $result['output'],
        'stage_data' => $context->getStage($stageNum),
    ]);
}

/**
 * Approve stage & lanjut
 */
function handleApprove(StageContext $context, int $stageNum): void
{
    $context->approveStage($stageNum);
    saveContext($context);

    $nextStage = $stageNum < 5 ? $stageNum + 1 : null;

    jsonResponse([
        'success'    => true,
        'stage'      => $stageNum,
        'next_stage' => $nextStage,
        'is_complete' => $context->isComplete(),
    ]);
}

/**
 * Reject stage dengan feedback — untuk retry
 */
function handleReject(StageContext $context, int $stageNum, string $feedback): void
{
    if (empty($feedback)) {
        jsonResponse(['success' => false, 'error' => 'Feedback wajib diisi untuk reject.'], 400);
        return;
    }

    $context->rejectStage($stageNum, $feedback);
    saveContext($context);

    jsonResponse([
        'success' => true,
        'stage'   => $stageNum,
        'message' => 'Stage ditolak. Silakan jalankan ulang dengan feedback.',
    ]);
}

/**
 * Pilih tech stack version (A/B/C) di Stage 2
 */
function handleSelectVersion(StageContext $context, string $version): void
{
    if (!in_array($version, ['A', 'B', 'C'])) {
        jsonResponse(['success' => false, 'error' => 'Version harus A, B, atau C.'], 400);
        return;
    }

    $context->selectVersion($version);
    saveContext($context);

    jsonResponse([
        'success'  => true,
        'version'  => $version,
        'stage_data' => $context->getStage(2),
    ]);
}

/**
 * Generate final PRD (Stage 5)
 */
function handleGenerateFinal(StageContext $context): void
{
    // Ensure stages 1-4 are approved before compiling
    for ($i = 1; $i <= 4; $i++) {
        $stage = $context->getStage($i);
        if (!$stage || !$stage['approved']) {
            jsonResponse(['success' => false, 'error' => "Stage $i belum di-approve. Approve semua stage sebelum kompilasi final."], 400);
            return;
        }
    }

    $context->startStage(5);
    saveContext($context);

    $engine = new StageEngine(enableReasoning: $context->reasoningEnabled);
    $result = $engine->compileFinalPrd($context);

    if (!$result['success']) {
        jsonResponse([
            'success' => false,
            'error'   => $result['error'] ?? 'Gagal mengompilasi PRD final.',
        ], 500);
        return;
    }

    $context->completeStage(
        5,
        ['prd_html' => $result['prd']],
        $result['raw'],
        $result['usage'] ?? null,
        $result['model'] ?? null
    );
    $context->approveStage(5);
    $context->finalize($result['prd']);
    saveContext($context);

    // Save to PRD history
    try {
        $userId = Auth::user()['id'] ?? 1;
        $savedId = Database::savePRD([
            'user_id'      => $userId,
            'product_name' => $context->projectName,
            'product_type' => $context->getStage(1)['output']['product_type'] ?? 'Web Application',
            'audience'     => 'ai',
            'answers'      => ['description' => $context->description, 'tech_stack' => $context->techStack, 'selected_version' => $context->selectedVersion, 'stages' => $context->stages],
            'prd_html'     => $result['prd'],
            'usage'        => $result['usage'] ?? [],
            'model'        => $result['model'] ?? DEEPSEEK_MODEL,
            'reasoning'    => null,
        ]);

        // Mark stage session as completed
        Database::completeStageSession($context->sessionId, $result['prd']);
    } catch (Exception $e) {
        logError('Failed to save final PRD: ' . $e->getMessage());
        $savedId = null;
    }

    jsonResponse([
        'success'  => true,
        'prd_html' => $result['prd'],
        'saved_id' => $savedId ?? null,
        'redirect' => url('stage.php'),
    ]);
}

/**
 * Reset pipeline — kembali ke form
 */
function handleReset(): void
{
    unset($_SESSION['prd_pipeline']);
    jsonResponse(['success' => true, 'redirect' => url()]);
}
