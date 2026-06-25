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
 */
function cleanPrdHtml(string $html): string
{
    // If this is an old-format full HTML document, extract only the body
    if (stripos($html, '<!DOCTYPE') !== false || stripos($html, '<html') !== false) {
        // Try to extract body content
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            $html = $matches[1];
        }
        // Strip structural tags that shouldn't be nested
        $html = preg_replace('/<!DOCTYPE[^>]*>/i', '', $html);
        $html = preg_replace('/<\/?html[^>]*>/i', '', $html);
        $html = preg_replace('/<\/?head[^>]*>/i', '', $html);
        $html = preg_replace('/<\/?body[^>]*>/i', '', $html);
        $html = preg_replace('/<title[^>]*>.*?<\/title>/i', '', $html);
        $html = preg_replace('/<meta[^>]*>/i', '', $html);
    }
    return trim($html);
}
