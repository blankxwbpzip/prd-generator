<?php
/**
 * PRD Generator — Helper Functions
 */

// Markdown parser (Parsedown — MIT license)
require_once __DIR__ . '/Parsedown.php';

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
 * Clean PRD HTML — handle both legacy (full HTML doc), new (scoped div),
 * AND raw markdown (AI sometimes returns markdown instead of HTML).
 *
 * Returns clean, styled HTML ready to render inside .prd-content.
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

    $html = trim($html);

    // Step 5: If content looks like markdown, convert to HTML
    if (isMarkdown($html)) {
        $html = markdownToPrdHtml($html);
    }

    return $html;
}

/**
 * Detect if content is primarily markdown (not HTML).
 */
function isMarkdown(string $text): bool
{
    // Already HTML — has significant HTML tags
    $htmlTagCount = preg_match_all('/<\/?(div|section|table|h[1-6]|p|ul|ol|li|pre|code|blockquote|strong|em|span)[^>]*>/i', $text);
    if ($htmlTagCount > 3) {
        return false; // Already structured HTML
    }

    // Has markdown patterns?
    $mdPatterns = [
        '/^#{1,6}\s+/m',       // # Headings
        '/\*\*[^*]+\*\*/',     // **bold**
        '/\*[^*]+\*/',         // *italic*
        '/^-\s+/m',            // - list items
        '/^```/m',             // code fences
        '/\[.+?\]\(.+?\)/',    // [links](url)
    ];

    foreach ($mdPatterns as $pattern) {
        if (preg_match($pattern, $text)) {
            return true;
        }
    }

    return false;
}

/**
 * Convert markdown to structured PRD HTML using Parsedown,
 * then wrap sections and add CSS classes.
 */
function markdownToPrdHtml(string $markdown): string
{
    $parsedown = new Parsedown();
    $parsedown->setSafeMode(false); // We trust AI output

    $html = $parsedown->text($markdown);

    // Post-process: wrap sections (between h2 tags), add classes
    $html = postProcessPrdHtml($html);

    return $html;
}

/**
 * Post-process HTML to add PRD structure:
 * - Wrap sections between <h2> tags in <section class="prd-section">
 * - Add .prd-table class to tables
 * - Add .prd-card class to certain blocks
 */
function postProcessPrdHtml(string $html): string
{
    // Add class to all tables
    $html = preg_replace('/<table>/', '<table class="prd-table">', $html);

    // Wrap content between h2 tags in <section class="prd-section">
    // Split by <h2> boundaries
    $parts = preg_split('/(<h2>.+?<\/h2>)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

    $result = '';
    $inSection = false;

    foreach ($parts as $part) {
        if (preg_match('/^<h2>/i', $part)) {
            if ($inSection) {
                $result .= '</section>';
            }
            $result .= '<section class="prd-section">' . $part;
            $inSection = true;
        } else {
            $result .= $part;
        }
    }

    if ($inSection) {
        $result .= '</section>';
    }

    // Wrap any content before first h2 in a section too
    if (!preg_match('/^<section/', $result)) {
        $result = '<section class="prd-section">' . $result . '</section>';
    }

    return $result;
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
    word-wrap: break-word;
}
.prd-content > *:first-child { margin-top: 0; }
@media print { .prd-content .prd-section { page-break-inside: avoid; } }

/* Section cards */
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

/* Headings outside sections (e.g. h1 title) */
.prd-content h1 { font-size: 1.8em; color: #0f4c81; margin: 0 0 24px 0; padding-bottom: 12px; border-bottom: 3px solid #0f4c81; }
.prd-content h2 { font-size: 1.4em; color: #0f4c81; margin: 28px 0 12px 0; }
.prd-content h3 { font-size: 1.15em; color: #2c3e50; margin: 20px 0 8px 0; }
.prd-content h4 { font-size: 1.05em; color: #2c3e50; margin: 16px 0 6px 0; }
.prd-content p { margin: 0 0 12px 0; }

/* Tables */
.prd-content .prd-table,
.prd-content table {
    width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 0.95em;
}
.prd-content .prd-table th, .prd-content .prd-table td,
.prd-content table th, .prd-content table td {
    border: 1px solid #ddd; padding: 10px 14px; text-align: left;
}
.prd-content .prd-table th,
.prd-content table th { background: #0f4c81; color: white; font-weight: 600; }
.prd-content .prd-table tr:nth-child(even),
.prd-content table tr:nth-child(even) { background: #f6f8fa; }

/* Cards & risks */
.prd-content .prd-card {
    background: #fff; border: 1px solid #e1e4e8;
    border-radius: 8px; padding: 16px; margin: 12px 0;
}
.prd-content .prd-risk {
    border-left: 4px solid #e74c3c; background: #fff5f5;
    padding: 12px 16px; margin: 8px 0; border-radius: 0 6px 6px 0;
}

/* Blockquotes */
.prd-content blockquote {
    border-left: 4px solid #0f4c81; margin: 12px 0;
    padding: 8px 16px; background: #f0f4f8; border-radius: 0 6px 6px 0;
}
.prd-content blockquote p { margin: 4px 0; }

/* Code */
.prd-content code {
    background: #f0f0f0; padding: 2px 6px; border-radius: 3px;
    font-size: 0.9em; word-break: break-word;
}
.prd-content pre {
    background: #1e1e2e; color: #cdd6f4; padding: 16px; border-radius: 8px;
    overflow-x: auto; font-size: 0.88em; border: 1px solid #313244;
    white-space: pre-wrap; word-break: break-word;
}
.prd-content pre code {
    background: none; padding: 0; color: inherit; font-size: inherit;
}

/* Lists */
.prd-content ul, .prd-content ol { padding-left: 24px; margin: 8px 0 16px 0; }
.prd-content li { margin-bottom: 4px; }
.prd-content img { max-width: 100%; height: auto; }

/* Horizontal rules */
.prd-content hr { border: none; border-top: 2px solid #e1e4e8; margin: 24px 0; }

/* Links */
.prd-content a { color: #0f4c81; text-decoration: underline; }
</style>
CSS;
}
