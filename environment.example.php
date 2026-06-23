<?php
/**
 * Environment Configuration — EXAMPLE
 * Copy ke environment.php dan isi dengan credential asli
 * File ini TIDAK BOLEH diakses langsung dari web
 */

// Guard: block direct access
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    die('Access denied.');
}

// ═══════════════════════════════════════════════════════
// DeepSeek API Configuration
// Dapatkan API key di https://platform.deepseek.com/api_keys
// ═══════════════════════════════════════════════════════

// Model tiers — flash (fast/cheap) vs pro (reasoning/thinking)
define('DEEPSEEK_FLASH_MODEL', 'deepseek-chat');         // V4 Flash — fast, cheap, adaptive calls
define('DEEPSEEK_FLASH_MAX_TOKENS', 1024);               // Short responses for hints
define('DEEPSEEK_PRO_MODEL', 'deepseek-reasoner');       // V4 Pro — reasoning model for final PRD
define('DEEPSEEK_PRO_MAX_TOKENS', 16384);                // Long PRD output
define('DEEPSEEK_THINKING_BUDGET', 8192);                // Thinking tokens budget for reasoning

// Default (compatibility)
define('DEEPSEEK_API_KEY', 'sk-your-deepseek-api-key');
define('DEEPSEEK_MODEL', 'deepseek-chat');
define('DEEPSEEK_API_URL', 'https://api.deepseek.com/chat/completions');
define('DEEPSEEK_MAX_TOKENS', 8192);
define('DEEPSEEK_TEMPERATURE', 0.7);
