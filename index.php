<?php
/**
 * PRD Generator v3 — Main Entry Point
 *
 * GET  → Tampilkan form input sederhana (3 field)
 * POST → Validasi & redirect ke stage pipeline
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
require_once __DIR__ . '/src/PrdGenerator.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require authentication
Auth::require();

// ─── Routing ────────────────────────────────────────
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    handleSubmit();
} else {
    handleShowForm();
}

// ─── Handlers ───────────────────────────────────────

/**
 * Tampilkan form input sederhana (v3)
 */
function handleShowForm(): void
{
    include __DIR__ . '/templates/header.php';
    include __DIR__ . '/templates/new-form.php';
    include __DIR__ . '/templates/footer.php';
}

/**
 * Handle form submission — validasi & mulai stage pipeline
 */
function handleSubmit(): void
{
    $builder  = new ContextBuilder();
    $postData = $_POST;

    // Validate input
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

    // Build context & initialize pipeline in session
    $context = StageContext::fromFormData($postData);

    // If iterating from existing PRD, load its content as context
    if ($context->iterationPrdId) {
        try {
            $userId = Auth::user()['id'] ?? 1;
            $oldPrd = Database::getPRD($context->iterationPrdId, $userId);
            if ($oldPrd) {
                $context->iterationPrdName = $oldPrd['product_name'];
                $context->oldPrdContext    = $oldPrd['prd_html'];
            }
        } catch (Exception $e) {
            logError('Failed to load old PRD for iteration: ' . $e->getMessage());
        }
    }

    $_SESSION['prd_pipeline'] = $context->jsonSerialize();

    // Save initial session to database
    try {
        $userId = Auth::user()['id'] ?? 1;
        Database::saveStageSession($context, $userId);
    } catch (Exception $e) {
        logError('Failed to save stage session: ' . $e->getMessage());
    }

    // Redirect to stage workflow
    redirect(url('stage.php'));
}
