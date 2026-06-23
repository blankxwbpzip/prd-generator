<?php
/**
 * Adaptive AJAX Endpoint
 *
 * Menerima context dari form (jawaban yang sudah diisi) dan
 * mengembalikan saran adaptif: hints, follow-up questions, rekomendasi.
 *
 * Dipanggil via fetch() dari form setelah setiap step kunci.
 *
 * POST /adaptive.php
 * Body: { stage: 'post_basics'|'post_integrations'|'post_tech'|'pre_generate', context: {...} }
 */

// Bootstrap
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/DeepSeekClient.php';
require_once __DIR__ . '/src/QuestionEngine.php';
require_once __DIR__ . '/src/AdaptiveEngine.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'POST required'], 405);
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Parse input
    $body = json_decode(file_get_contents('php://input'), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        // Try POST fields instead
        $body = $_POST;
    }

    $stage = sanitize($body['stage'] ?? '');
    $context = $body['context'] ?? [];

    if (empty($stage)) {
        jsonResponse(['error' => 'Missing stage parameter'], 400);
    }

    // Validate stage
    $validStages = ['post_basics', 'post_integrations', 'post_tech', 'pre_generate'];
    if (!in_array($stage, $validStages, true)) {
        jsonResponse(['error' => 'Invalid stage. Valid: ' . implode(', ', $validStages)], 400);
    }

    // Run adaptive analysis
    $adaptive = new AdaptiveEngine();
    $result = $adaptive->analyze($stage, $context);

    // Add metadata
    $result['stage'] = $stage;
    $result['timestamp'] = date('c');

    jsonResponse($result);

} catch (Exception $e) {
    logError('Adaptive endpoint error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
    jsonResponse([
        'error' => $e->getMessage(),
        'hints' => [],
        'follow_up' => [],
        'refinements' => [],
        'recommendations' => [],
    ], 500);
}
