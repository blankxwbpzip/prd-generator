<?php
/**
 * PRD Generator — Configuration Loader
 */

// Guard: block direct access
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    die('Access denied.');
}

// Load environment config
$envPath = __DIR__ . '/environment.php';
if (!file_exists($envPath)) {
    // Fallback: coba load dari .env (legacy)
    $legacyEnv = __DIR__ . '/.env';
    if (file_exists($legacyEnv)) {
        loadDotEnv($legacyEnv);
    }
} else {
    require_once $envPath;
}

/**
 * Legacy .env loader — hanya digunakan jika environment.php tidak ada
 */
function loadDotEnv(string $filePath): void
{
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, '#') || $line === '') continue;

        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }

        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }

    // Map legacy .env keys to defines
    if (!defined('DEEPSEEK_API_KEY')) {
        define('DEEPSEEK_API_KEY', getenv('DEEPSEEK_API_KEY') ?: '');
        define('DEEPSEEK_FLASH_MODEL', getenv('DEEPSEEK_FLASH_MODEL') ?: 'deepseek-chat');
        define('DEEPSEEK_FLASH_MAX_TOKENS', (int)(getenv('DEEPSEEK_FLASH_MAX_TOKENS') ?: 1024));
        define('DEEPSEEK_PRO_MODEL', getenv('DEEPSEEK_PRO_MODEL') ?: 'deepseek-reasoner');
        define('DEEPSEEK_PRO_MAX_TOKENS', (int)(getenv('DEEPSEEK_PRO_MAX_TOKENS') ?: 16384));
        define('DEEPSEEK_THINKING_BUDGET', (int)(getenv('DEEPSEEK_THINKING_BUDGET') ?: 8192));
        define('DEEPSEEK_MODEL', getenv('DEEPSEEK_MODEL') ?: 'deepseek-chat');
        define('DEEPSEEK_API_URL', getenv('DEEPSEEK_API_URL') ?: 'https://api.deepseek.com/chat/completions');
        define('DEEPSEEK_MAX_TOKENS', (int)(getenv('DEEPSEEK_MAX_TOKENS') ?: 8192));
        define('DEEPSEEK_TEMPERATURE', (float)(getenv('DEEPSEEK_TEMPERATURE') ?: 0.7));
    }
}

// App Configuration
define('APP_NAME', 'PRD Generator');
define('APP_VERSION', '1.0.0');
define('BASE_URL', str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])));
