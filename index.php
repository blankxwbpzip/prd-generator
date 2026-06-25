<?php
/**
 * PRD Generator — Main Entry Point
 *
 * GET  → Tampilkan form wizard
 * POST → Generate PRD via DeepSeek API
 */

// ─── Bootstrap ──────────────────────────────────────
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/DeepSeekClient.php';
require_once __DIR__ . '/src/QuestionEngine.php';
require_once __DIR__ . '/src/PrdGenerator.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require authentication
Auth::require();

// ─── Routing ────────────────────────────────────────
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $_POST['action'] ?? null;

if ($isPost && $action === 'generate') {
    handleGenerate();
} else {
    handleShowForm();
}

// ─── Handlers ───────────────────────────────────────

/**
 * Tampilkan form wizard
 */
function handleShowForm(): void
{
    try {
        $engine = new QuestionEngine();
    } catch (Exception $e) {
        logError('Failed to init QuestionEngine: ' . $e->getMessage());
        http_response_code(500);
        echo '<!DOCTYPE html><html><head><title>Error</title></head><body style="font-family:sans-serif;padding:40px;">';
        echo '<h1>⚠️ Konfigurasi Error</h1>';
        echo '<p>Gagal memuat bank pertanyaan. Pastikan file <code>data/questions.json</code> valid.</p>';
        echo '<pre>' . h($e->getMessage()) . '</pre>';
        echo '</body></html>';
        return;
    }

    include __DIR__ . '/templates/header.php';
    include __DIR__ . '/templates/form.php';
    include __DIR__ . '/templates/footer.php';
}

/**
 * Handle generate PRD request
 */
function handleGenerate(): void
{
    try {
        $engine = new QuestionEngine();
        $generator = new PrdGenerator();

        // Compile answers dari POST
        $compiled = $engine->compileAnswers($_POST);

        // Validate basics
        $basics = $compiled['basics'];
        if (empty($basics['product_name']) || empty($basics['product_type']) ||
            empty($basics['target_user']) || empty($basics['problem_statement']) ||
            empty($basics['prd_audience'])) {
            // Build specific error message
            $missing = [];
            if (empty($basics['product_name'])) $missing[] = 'Nama Produk';
            if (empty($basics['product_type'])) $missing[] = 'Tipe Produk (pilih chip atau isi custom)';
            if (empty($basics['target_user'])) $missing[] = 'Target User';
            if (empty($basics['problem_statement'])) $missing[] = 'Problem Statement';
            if (empty($basics['prd_audience'])) $missing[] = 'PRD Audience (AI atau Tim Manusia)';
            $error = 'Mohon isi: ' . implode(', ', $missing);
            include __DIR__ . '/templates/header.php';
            echo '<div class="container" style="padding:20px;"><div class="result-error"><div class="error-icon">⚠️</div>';
            echo '<h2>Data Tidak Lengkap</h2><p class="error-message">' . h($error) . '</p>';
            echo '<a href="' . url() . '" class="btn btn-primary">← Kembali ke Form</a>';
            echo '</div></div>';
            include __DIR__ . '/templates/footer.php';
            return;
        }

        // Generate PRD
        $result = $generator->generate($compiled);

        // Auto-save ke database
        if ($result['success']) {
            try {
                $userId = Auth::user()['id'] ?? 1;
                $savedId = Database::savePRD([
                    'user_id' => $userId,
                    'product_name' => $basics['product_name'],
                    'product_type' => $basics['product_type'],
                    'audience' => $basics['prd_audience'] ?? 'human',
                    'answers' => $compiled,
                    'prd_html' => $result['prd'],
                    'usage' => $result['usage'] ?? [],
                    'model' => $result['model'] ?? DEEPSEEK_MODEL,
                    'reasoning' => $result['reasoning'] ?? null,
                ]);
                $result['saved_id'] = $savedId;
            } catch (Exception $e) {
                logError('Failed to save PRD: ' . $e->getMessage());
                $result['saved_id'] = null;
            }
        }

        // Display result
        include __DIR__ . '/templates/header.php';
        include __DIR__ . '/templates/result.php';
        include __DIR__ . '/templates/footer.php';

    } catch (Exception $e) {
        logError('Generate PRD error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

        include __DIR__ . '/templates/header.php';
        $result = [
            'success' => false,
            'prd' => '',
            'error' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            'usage' => null,
        ];
        include __DIR__ . '/templates/result.php';
        include __DIR__ . '/templates/footer.php';
    }
}
