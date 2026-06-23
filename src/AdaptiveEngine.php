<?php
/**
 * Adaptive Engine v2
 * Menganalisis jawaban user sebelumnya dan menghasilkan:
 * - Pertanyaan lanjutan yang kontekstual
 * - Hint yang di-refine berdasarkan pilihan user
 * - Rekomendasi yang relevan
 *
 * Menggunakan model FLASH (fast/cheap) untuk adaptive calls.
 */

class AdaptiveEngine
{
    private DeepSeekClient $client;
    private QuestionEngine $engine;

    public function __construct(?DeepSeekClient $client = null, ?QuestionEngine $engine = null)
    {
        $this->client = $client ?? DeepSeekClient::flash();
        $this->engine = $engine ?? new QuestionEngine();
    }

    /**
     * Analisis jawaban user dan kembalikan saran adaptif
     *
     * @param string $stage Stage identifikasi: 'post_basics', 'post_integrations', 'post_tech', 'pre_generate'
     * @param array  $context Data yang sudah diisi user (full compiled atau partial)
     * @return array ['hints' => [...], 'follow_up' => [...], 'refinements' => [...]]
     */
    public function analyze(string $stage, array $context): array
    {
        $systemPrompt = $this->buildSystemPrompt($stage);
        $userPrompt   = $this->buildContextPrompt($stage, $context);

        $result = $this->client->quickAsk($systemPrompt, $userPrompt);

        if (!$result['success']) {
            // Fallback: return empty suggestions
            return [
                'hints'        => [],
                'follow_up'    => [],
                'refinements'  => [],
                'recommendations' => [],
                '_error'       => $result['error'] ?? null,
            ];
        }

        return $this->parseResponse($result['content']);
    }

    /**
     * Build system prompt based on stage
     */
    private function buildSystemPrompt(string $stage): string
    {
        $baseInstructions = <<<'PROMPT'
You are an adaptive PRD assistant. Based on the user's previous answers, provide contextual suggestions to improve the next questions. Return ONLY valid JSON (no markdown, no code blocks).

Output format:
{
  "hints": [
    {"target": "question_id or category_id", "text": "refined contextual hint in Indonesian"}
  ],
  "follow_up": [
    {"question": "contextual follow-up question in Indonesian", "category": "category_id", "priority": "high|medium|low"}
  ],
  "refinements": [
    {"original": "original question text", "refined": "more contextual version in Indonesian"}
  ],
  "recommendations": [
    {"text": "specific recommendation based on user's choices, in Indonesian", "category": "category_id"}
  ]
}

Rules:
- ALL text must be in Bahasa Indonesia
- Be SPECIFIC — reference the user's actual choices (app type, integrations, etc.)
- Hints should help the user answer the NEXT questions better
- Follow-up questions should fill gaps or explore implications of user's choices
- Recommendations should be actionable and concrete
- If nothing relevant, return empty arrays
PROMPT;

        $stageInstructions = match ($stage) {
            'post_basics' => <<<'STAGE'
CURRENT STAGE: User just filled product basics (name, type, target, problem) and app types.

Focus on:
- Based on app type (web/mobile/API/etc.), what technical considerations should they think about?
- Based on target user, what UX/design considerations are important?
- Based on problem statement, what features might be critical?
- What integrations are commonly needed for this app type?
- Refine hints for the upcoming Business & UX questions

Provide hints that will appear in Step 4-6 (Business, UX, Functional, Technical, Timeline, Success questions).
STAGE,
            'post_integrations' => <<<'STAGE'
CURRENT STAGE: User just selected integrations (communication, payment, auth, storage, AI/ML, etc.).

Focus on:
- Based on chosen integrations, what tech stack complements them?
- For self-hosted WhatsApp Gateway — suggest infrastructure needs (Redis for session, PM2 for process management, etc.)
- For payment integrations — suggest PCI/DSS considerations, webhook security
- For AI/ML integrations — suggest API key management, rate limiting, fallback models
- What deployment strategy fits these integrations?
- Cross-cutting concerns: logging, monitoring, error tracking for multi-integration systems
- If multiple integrations chosen, suggest integration patterns (message queue, saga pattern, etc.)

Provide hints for the Tech Preferences step and Technical Requirements category.
STAGE,
            'post_tech' => <<<'STAGE'
CURRENT STAGE: User just selected tech preferences (database, deployment, CI/CD, target platform).

Focus on:
- Based on complete stack, what are the critical non-functional requirements?
- Scaling strategy for the chosen deployment
- Security considerations specific to the tech stack
- Testing strategy recommendations
- Timeline and resource estimation based on complexity
- Potential technical risks with the chosen stack
- Monitoring and observability recommendations

Provide hints for Timeline, Success Metrics, and remaining questions.
STAGE,
            'pre_generate' => <<<'STAGE'
CURRENT STAGE: User is about to generate the PRD.

Focus on:
- Review all choices and identify gaps
- Suggest any missing critical considerations
- Flag potential conflicts (e.g., SQLite for high-concurrency app, shared hosting for WebSocket)
- Final recommendations before generation
- Key sections that need special attention

Provide final hints and recommendations.
STAGE,
            default => '',
        };

        return $baseInstructions . "\n\n" . $stageInstructions;
    }

    /**
     * Build context prompt from user's accumulated answers
     */
    private function buildContextPrompt(string $stage, array $context): string
    {
        $lines = [];
        $lines[] = "## User's Answers So Far";

        // Basics
        $basics = $context['basics'] ?? [];
        if (!empty($basics)) {
            $lines[] = "### Project Basics";
            $lines[] = "- **Product**: " . ($basics['product_name'] ?? '(not set)');
            $lines[] = "- **Type**: " . ($basics['product_type'] ?? '(not set)');
            $lines[] = "- **Target User**: " . (mb_substr($basics['target_user'] ?? '', 0, 150));
            $lines[] = "- **Problem**: " . (mb_substr($basics['problem_statement'] ?? '', 0, 200));
            $lines[] = "- **PRD Audience**: " . ($basics['prd_audience'] ?? 'human');
            $lines[] = '';
        }

        // App Profile
        $appProfile = $context['app_profile'] ?? [];
        if (!empty($appProfile)) {
            // App Types
            if (!empty($appProfile['app_types'])) {
                $labels = array_column($appProfile['app_types'], 'label');
                $lines[] = "### App Types Selected: " . implode(', ', $labels);
                if (!empty($appProfile['app_types_custom'])) {
                    $lines[] = "- Custom: " . $appProfile['app_types_custom'];
                }
                $lines[] = '';
            }

            // Integrations
            if (!empty($appProfile['integrations'])) {
                $lines[] = "### Integrations Selected:";
                foreach ($appProfile['integrations'] as $groupKey => $group) {
                    $parts = [];
                    if (!empty($group['selected'])) {
                        $parts[] = implode(', ', array_column($group['selected'], 'label'));
                    }
                    if (!empty($group['custom'])) {
                        $parts[] = 'Custom: ' . $group['custom'];
                    }
                    if (!empty($parts)) {
                        $lines[] = "- **{$group['label']}**: " . implode(' | ', $parts);
                    }
                }
                $lines[] = '';
            }

            // Tech Preferences
            if (!empty($appProfile['tech_prefs'])) {
                $lines[] = "### Tech Stack Selected:";
                foreach ($appProfile['tech_prefs'] as $prefKey => $pref) {
                    $parts = [];
                    if (!empty($pref['selected'])) {
                        $parts[] = implode(', ', array_column($pref['selected'], 'label'));
                    }
                    if (!empty($pref['custom'])) {
                        $parts[] = 'Custom: ' . $pref['custom'];
                    }
                    if (!empty($parts)) {
                        $lines[] = "- **{$pref['label']}**: " . implode(' | ', $parts);
                    }
                }
                $lines[] = '';
            }
        }

        // Category answers (partial — only what's been answered so far)
        $categories = $context['categories'] ?? [];
        if (!empty($categories)) {
            $lines[] = "### Questions Answered:";
            foreach ($categories as $catId => $cat) {
                if ($cat['skipped'] ?? false) continue;
                if (empty($cat['answers'])) continue;
                $lines[] = "**{$cat['label']}**:";
                foreach ($cat['answers'] as $a) {
                    if ($a['skipped'] ?? false) continue;
                    if (empty($a['answer'])) continue;
                    $lines[] = "- Q: {$a['question']}";
                    $lines[] = "  A: " . mb_substr($a['answer'], 0, 200);
                }
            }
            $lines[] = '';
        }

        $lines[] = '---';
        $lines[] = "Stage: $stage";
        $lines[] = 'Provide adaptive suggestions based on the above context. Return JSON.';

        return implode("\n", $lines);
    }

    /**
     * Parse JSON response from the model
     */
    private function parseResponse(string $content): array
    {
        // Try to extract JSON from possible markdown code blocks
        $content = trim($content);

        // Remove markdown code fences
        if (preg_match('/```(?:json)?\s*\n?(.*?)\n?```/s', $content, $matches)) {
            $content = $matches[1];
        }

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            logError('AdaptiveEngine: Failed to parse JSON response', [
                'error' => json_last_error_msg(),
                'content' => mb_substr($content, 0, 500),
            ]);
            return [
                'hints'        => [],
                'follow_up'    => [],
                'refinements'  => [],
                'recommendations' => [],
                '_parse_error' => json_last_error_msg(),
            ];
        }

        return [
            'hints'           => $data['hints'] ?? [],
            'follow_up'       => $data['follow_up'] ?? [],
            'refinements'     => $data['refinements'] ?? [],
            'recommendations' => $data['recommendations'] ?? [],
        ];
    }

    // ─── Getters ──────────────────────────────────────────

    public function getClient(): DeepSeekClient
    {
        return $this->client;
    }
}
