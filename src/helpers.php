<?php
/**
 * PRD Generator — Helper Functions
 */

/**
 * Sanitize string untuk output HTML
 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize user input
 */
function sanitize(string $value): string
{
    return trim(strip_tags($value));
}

/**
 * Redirect ke URL
 */
function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

/**
 * Get current step dari POST/GET
 */
function currentStep(): int
{
    return isset($_POST['step']) ? max(1, (int)$_POST['step']) : 1;
}

/**
 * Build absolute URL
 */
function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    return $base . '/' . ltrim($path, '/');
}

/**
 * JSON response helper
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Log error ke file
 */
function logError(string $message, array $context = []): void
{
    $logDir = __DIR__ . '/data';
    $logFile = $logDir . '/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = $context ? ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $line = "[$timestamp] $message$contextStr" . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Clean PRD HTML — handle both legacy (full HTML doc) and new (scoped div) formats.
 * Ensures no nested <html>/<head>/<body> tags break the page layout.
 *
 * Legacy format (pre-fix): <!DOCTYPE html><html><head><style>...</style></head><body>...</body></html>
 * New format (post-fix): <style scoped>.prd-content ...</style><div>...</div>
 */
function cleanPrdHtml(string $html): string
{
    // Step 0: Strip markdown code fences (old PRDs may have them)
    $html = preg_replace('/```html?\s*\n?/i', '', $html);
    $html = preg_replace('/\n?\s*```/', '', $html);

    // Step 1: Remove <head> section entirely (contains unscoped <style> from legacy)
    $html = preg_replace('/<head[^>]*>.*?<\/head>/is', '', $html);

    // Step 2: Remove any remaining <style> blocks (AI may put them inline)
    $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);

    // Step 3: Extract body content if this is a full HTML document
    if (stripos($html, '<!DOCTYPE') !== false || stripos($html, '<html') !== false) {
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            $html = $matches[1];
        }
    }

    // Step 4: Strip all remaining structural tags
    $html = preg_replace('/<!DOCTYPE[^>]*>/i', '', $html);
    $html = preg_replace('/<\/?html[^>]*>/i', '', $html);
    $html = preg_replace('/<\/?head[^>]*>/i', '', $html);
    $html = preg_replace('/<\/?body[^>]*>/i', '', $html);
    $html = preg_replace('/<title[^>]*>.*?<\/title>/is', '', $html);
    $html = preg_replace('/<meta[^>]*>/i', '', $html);

    return trim($html);
}

/**
 * Get PRD content styles (scoped under .prd-content).
 * Used by view.php and result.php to ensure both old and new PRDs are styled.
 */
function prdStyles(): string
{
    return <<<'CSS'
<style>
.prd-content {
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    line-height: 1.7;
    color: #1a1a2e;
    max-width: 900px;
    background: #fff;
}
.prd-content > *:first-child { margin-top: 0; }
@media print { .prd-content .prd-section { page-break-inside: avoid; } }
.prd-content .prd-section {
    margin-bottom: 32px; padding: 24px; background: #fafbfc;
    border-radius: 10px; border: 1px solid #e1e4e8;
}
.prd-content .prd-section h2 {
    margin-top: 0; color: #0f4c81; font-size: 1.5em;
    border-bottom: 2px solid #0f4c81; padding-bottom: 8px;
}
.prd-content .prd-section h3 { color: #2c3e50; font-size: 1.15em; margin-top: 20px; }
.prd-content .prd-section h4 { color: #2c3e50; font-size: 1.05em; margin-top: 16px; }
.prd-content .prd-table {
    width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 0.95em;
}
.prd-content .prd-table th, .prd-content .prd-table td {
    border: 1px solid #ddd; padding: 10px 14px; text-align: left;
}
.prd-content .prd-table th { background: #0f4c81; color: white; font-weight: 600; }
.prd-content .prd-table tr:nth-child(even) { background: #f6f8fa; }
.prd-content .prd-card {
    background: #fff; border: 1px solid #e1e4e8;
    border-radius: 8px; padding: 16px; margin: 12px 0;
}
.prd-content .prd-risk {
    border-left: 4px solid #e74c3c; background: #fff5f5;
    padding: 12px 16px; margin: 8px 0; border-radius: 0 6px 6px 0;
}
.prd-content blockquote {
    border-left: 4px solid #0f4c81; margin: 12px 0;
    padding: 8px 16px; background: #f0f4f8; border-radius: 0 6px 6px 0;
}
.prd-content code {
    background: #f0f0f0; padding: 2px 6px; border-radius: 3px;
    font-size: 0.9em; word-break: break-word;
}
.prd-content pre {
    background: #f6f8fa; padding: 16px; border-radius: 8px;
    overflow-x: auto; font-size: 0.9em; border: 1px solid #e1e4e8;
    white-space: pre-wrap; word-break: break-word;
}
.prd-content ul, .prd-content ol { padding-left: 24px; }
.prd-content img { max-width: 100%; height: auto; }
</style>
CSS;
}
