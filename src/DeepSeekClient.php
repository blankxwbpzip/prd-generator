<?php
/**
 * DeepSeek API Client v2
 * OpenAI-compatible chat completions via cURL
 * Supports: fast mode (flash), pro mode with reasoning/thinking
 */

class DeepSeekClient
{
    private string $apiKey;
    private string $apiUrl;
    private string $model;
    private int $maxTokens;
    private float $temperature;
    private int $timeout;
    private int $maxRetries;

    // v2: Reasoning / thinking support
    private bool $reasoningMode;
    private ?int $thinkingBudget;

    public function __construct(array $config = [])
    {
        $this->apiKey         = $config['api_key']         ?? DEEPSEEK_API_KEY;
        $this->apiUrl          = $config['api_url']          ?? DEEPSEEK_API_URL;
        $this->model           = $config['model']           ?? DEEPSEEK_MODEL;
        $this->maxTokens       = $config['max_tokens']       ?? DEEPSEEK_MAX_TOKENS;
        $this->temperature     = $config['temperature']     ?? DEEPSEEK_TEMPERATURE;
        $this->timeout         = $config['timeout']         ?? 120;
        $this->maxRetries      = $config['max_retries']      ?? 2;
        $this->reasoningMode   = $config['reasoning_mode']   ?? false;
        $this->thinkingBudget  = $config['thinking_budget']  ?? null;
    }

    // ─── Factory Methods ─────────────────────────────────

    /**
     * Create a "flash" (fast/cheap) client for adaptive calls
     */
    public static function flash(): self
    {
        return new self([
            'model'           => defined('DEEPSEEK_FLASH_MODEL') ? DEEPSEEK_FLASH_MODEL : DEEPSEEK_MODEL,
            'max_tokens'      => defined('DEEPSEEK_FLASH_MAX_TOKENS') ? DEEPSEEK_FLASH_MAX_TOKENS : 1024,
            'temperature'     => 0.6,
            'timeout'         => 30,
            'max_retries'     => 1,
            'reasoning_mode'  => false,
        ]);
    }

    /**
     * Create a "pro" client for PRD generation — dengan reasoning (default)
     */
    public static function pro(): self
    {
        return new self([
            'model'           => defined('DEEPSEEK_PRO_MODEL') ? DEEPSEEK_PRO_MODEL : DEEPSEEK_MODEL,
            'max_tokens'      => defined('DEEPSEEK_PRO_MAX_TOKENS') ? DEEPSEEK_PRO_MAX_TOKENS : 16384,
            'temperature'     => 0.7,
            'timeout'         => 180,
            'max_retries'     => 2,
            'reasoning_mode'  => true,
            'thinking_budget' => defined('DEEPSEEK_THINKING_BUDGET') ? DEEPSEEK_THINKING_BUDGET : 8192,
        ]);
    }

    /**
     * Create a "pro" client TANPA reasoning (lebih cepat, lebih murah)
     */
    public static function proNoReasoning(): self
    {
        return new self([
            'model'          => defined('DEEPSEEK_PRO_MODEL') ? DEEPSEEK_PRO_MODEL : DEEPSEEK_MODEL,
            'max_tokens'     => defined('DEEPSEEK_PRO_MAX_TOKENS') ? DEEPSEEK_PRO_MAX_TOKENS : 16384,
            'temperature'    => 0.7,
            'timeout'        => 120,
            'max_retries'    => 2,
            'reasoning_mode' => false,
        ]);
    }

    /**
     * Create a pro client with configurable reasoning
     */
    public static function proWithReasoning(bool $enableReasoning): self
    {
        return $enableReasoning ? self::pro() : self::proNoReasoning();
    }

    // ─── Chat API ────────────────────────────────────────

    /**
     * Generate completion dari DeepSeek API
     *
     * @param array $messages Array of ['role' => 'system'|'user'|'assistant', 'content' => string]
     * @return array ['success' => bool, 'content' => string, 'reasoning' => string|null, 'error' => string|null, 'usage' => array|null]
     */
    public function chat(array $messages): array
    {
        $payload = $this->buildPayload($messages);

        $attempt = 0;
        $lastError = null;

        while ($attempt <= $this->maxRetries) {
            $result = $this->makeRequest($payload);

            if ($result['success']) {
                return $result;
            }

            $lastError = $result['error'];
            $attempt++;

            if ($attempt <= $this->maxRetries && $this->isRetryable($result)) {
                $delay = (int) pow(2, $attempt);
                usleep($delay * 1000000);
            } else {
                break;
            }
        }

        return [
            'success'   => false,
            'content'   => '',
            'reasoning' => null,
            'error'     => $lastError ?? 'Unknown error',
            'usage'     => null,
        ];
    }

    /**
     * Build API payload — handles reasoning mode
     */
    private function buildPayload(array $messages): array
    {
        $payload = [
            'model'       => $this->model,
            'messages'    => $messages,
            'temperature' => $this->temperature,
            'max_tokens'  => $this->maxTokens,
            'stream'      => false,
        ];

        // Reasoning / thinking mode (DeepSeek R1 / reasoner)
        // DeepSeek reasoner models handle reasoning internally —
        // no extra parameters needed unlike Anthropic/OpenAI
        if ($this->reasoningMode) {
            // Let the reasoner model do its thing natively
            // No extra payload params — DeepSeek ignores unknown params
        }

        return $payload;
    }

    /**
     * Execute HTTP request ke DeepSeek API
     */
    private function makeRequest(array $payload): array
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_ENCODING       => 'gzip',
        ]);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        // cURL error
        if ($curlErrno !== 0) {
            logError("DeepSeek cURL error: $curlError", ['errno' => $curlErrno]);
            return [
                'success'   => false,
                'error'     => "Connection error: $curlError",
                'http_code' => $httpCode,
            ];
        }

        // Parse response
        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            logError("DeepSeek JSON parse error", ['response' => substr($response, 0, 500)]);
            return [
                'success'   => false,
                'error'     => 'Invalid JSON response from API',
                'http_code' => $httpCode,
            ];
        }

        // Check for API errors
        if ($httpCode !== 200) {
            $errorMsg = $data['error']['message'] ?? "HTTP $httpCode";
            logError("DeepSeek API error: $errorMsg", ['http_code' => $httpCode, 'response' => $data]);
            return [
                'success'   => false,
                'error'     => $errorMsg,
                'http_code' => $httpCode,
                'response'  => $data,
            ];
        }

        // Success — extract content + reasoning
        $choice    = $data['choices'][0] ?? [];
        $message   = $choice['message'] ?? [];
        $content   = $message['content'] ?? '';
        $reasoning = $message['reasoning_content'] ?? null; // R1/V4 reasoning field

        // If reasoning_content is not set, check for it in other fields
        if ($reasoning === null && !empty($message['reasoning'])) {
            $reasoning = $message['reasoning'];
        }

        return [
            'success'    => true,
            'content'    => $content,
            'reasoning'  => $reasoning,
            'error'      => null,
            'http_code'  => $httpCode,
            'usage'      => $data['usage'] ?? null,
            'model'      => $data['model'] ?? $this->model,
        ];
    }

    /**
     * Check if error is retryable
     */
    private function isRetryable(array $result): bool
    {
        $httpCode = $result['http_code'] ?? 0;

        if ($httpCode >= 500 || $httpCode === 429) {
            return true;
        }

        if ($httpCode === 0 && str_contains($result['error'] ?? '', 'Connection')) {
            return true;
        }

        return false;
    }

    // ─── Utility ─────────────────────────────────────────

    /**
     * Test API connection
     */
    public function testConnection(): array
    {
        $result = $this->chat([
            ['role' => 'user', 'content' => 'Reply with just: OK'],
        ]);

        return [
            'success' => $result['success'],
            'model'   => $result['model'] ?? $this->model,
            'error'   => $result['error'] ?? null,
        ];
    }

    /**
     * Quick chat with a single prompt (for adaptive calls)
     */
    public function quickAsk(string $systemPrompt, string $userPrompt): array
    {
        return $this->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user',   'content' => $userPrompt],
        ]);
    }

    // ─── Getters ──────────────────────────────────────────

    public function getModel(): string        { return $this->model; }
    public function getMaxTokens(): int        { return $this->maxTokens; }
    public function isReasoningMode(): bool    { return $this->reasoningMode; }
    public function getThinkingBudget(): ?int  { return $this->thinkingBudget; }
}
