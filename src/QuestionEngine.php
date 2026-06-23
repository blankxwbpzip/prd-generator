<?php
/**
 * Question Engine — Load dan kelola bank pertanyaan PRD
 * v2 — Support multi-select options & custom input
 */

class QuestionEngine
{
    private array $data;
    private string $jsonPath;

    public function __construct(?string $jsonPath = null)
    {
        $this->jsonPath = $jsonPath ?? __DIR__ . '/../data/questions.json';

        if (!file_exists($this->jsonPath)) {
            throw new RuntimeException("Question bank not found: {$this->jsonPath}");
        }

        $json = file_get_contents($this->jsonPath);
        $this->data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Invalid questions.json: ' . json_last_error_msg());
        }
    }

    // ─── App Profile (multi-select data) ──────────────────

    /**
     * Get app profile config (app_types, integrations, tech_prefs)
     */
    public function getAppProfile(): array
    {
        return $this->data['app_profile'] ?? [];
    }

    /**
     * Get app type options
     */
    public function getAppTypes(): array
    {
        return $this->data['app_profile']['app_types'] ?? [];
    }

    /**
     * Get integration groups
     */
    public function getIntegrationGroups(): array
    {
        return $this->data['app_profile']['integrations'] ?? [];
    }

    /**
     * Get tech preference groups
     */
    public function getTechPrefGroups(): array
    {
        return $this->data['app_profile']['tech_prefs'] ?? [];
    }

    // ─── Categories ──────────────────────────────────────

    /**
     * Get semua kategori
     */
    public function getCategories(): array
    {
        return $this->data['categories'] ?? [];
    }

    /**
     * Get satu kategori by ID
     */
    public function getCategory(string $categoryId): ?array
    {
        foreach ($this->data['categories'] as $cat) {
            if ($cat['id'] === $categoryId) {
                return $cat;
            }
        }
        return null;
    }

    /**
     * Get questions untuk kategori tertentu
     */
    public function getQuestions(string $categoryId): array
    {
        $category = $this->getCategory($categoryId);
        return $category['questions'] ?? [];
    }

    /**
     * Get total jumlah pertanyaan (semua kategori)
     */
    public function getTotalQuestionCount(): int
    {
        $total = 0;
        foreach ($this->data['categories'] as $cat) {
            $total += count($cat['questions'] ?? []);
        }
        return $total;
    }

    /**
     * Get jumlah pertanyaan per kategori
     */
    public function getQuestionCount(string $categoryId): int
    {
        return count($this->getQuestions($categoryId));
    }

    /**
     * Get array asosiatif: category_id => question_count
     */
    public function getAllQuestionCounts(): array
    {
        $counts = [];
        foreach ($this->data['categories'] as $cat) {
            $counts[$cat['id']] = count($cat['questions'] ?? []);
        }
        return $counts;
    }

    // ─── Answer Compilation ──────────────────────────────

    /**
     * Compile semua jawaban user menjadi array terstruktur
     *
     * @param array $postData Raw $_POST data
     * @return array Structured answers grouped by section
     */
    public function compileAnswers(array $postData): array
    {
        $compiled = [
            'basics' => [
                'product_name' => sanitize($postData['product_name'] ?? ''),
                'product_type' => sanitize($postData['product_type'] ?? ''),
                'target_user' => sanitize($postData['target_user'] ?? ''),
                'problem_statement' => sanitize($postData['problem_statement'] ?? ''),
                'prd_audience' => sanitize($postData['prd_audience'] ?? 'human'),
            ],
            'app_profile' => $this->compileAppProfile($postData),
            'categories' => [],
            'skipped' => [],
        ];

        foreach ($this->data['categories'] as $cat) {
            $catId = $cat['id'];
            $skipKey = "skip_{$catId}";

            // Check if entire category was skipped
            if (!empty($postData[$skipKey]) && $postData[$skipKey] === '1') {
                $compiled['skipped'][] = $catId;
                $compiled['categories'][$catId] = [
                    'label' => $cat['label'],
                    'skipped' => true,
                    'answers' => [],
                ];
                continue;
            }

            $answers = [];
            foreach ($cat['questions'] as $q) {
                $qId = $q['id'];
                $skipQKey = "skip_q_{$qId}";
                $answerKey = "answer_{$qId}";

                $skippedQ = !empty($postData[$skipQKey]) && $postData[$skipQKey] === '1';
                $answer = $skippedQ ? '' : sanitize($postData[$answerKey] ?? '');

                // Only include if answered or explicitly skipped
                if (!empty($answer) || $skippedQ) {
                    $answers[] = [
                        'id' => $qId,
                        'question' => $q['question'],
                        'answer' => $answer,
                        'skipped' => $skippedQ,
                    ];
                }
            }

            $compiled['categories'][$catId] = [
                'label' => $cat['label'],
                'skipped' => false,
                'answers' => $answers,
            ];
        }

        return $compiled;
    }

    /**
     * Compile app profile data (multi-select + custom inputs)
     */
    private function compileAppProfile(array $postData): array
    {
        $profile = [
            'app_types' => [],
            'app_types_custom' => '',
            'integrations' => [],
            'tech_prefs' => [],
        ];

        // ── App Types ──────────────────────────────
        $selectedTypes = $postData['app_types'] ?? [];
        if (is_array($selectedTypes)) {
            $appTypeOptions = $this->getAppTypes();
            $typeMap = [];
            foreach ($appTypeOptions as $opt) {
                $typeMap[$opt['id']] = $opt['label'];
            }
            foreach ($selectedTypes as $typeId) {
                $typeId = sanitize($typeId);
                if (!empty($typeId)) {
                    $profile['app_types'][] = [
                        'id' => $typeId,
                        'label' => $typeMap[$typeId] ?? $typeId,
                    ];
                }
            }
        }
        $profile['app_types_custom'] = sanitize($postData['app_types_custom'] ?? '');

        // ── Integrations ───────────────────────────
        $integrations = $this->getIntegrationGroups();
        foreach ($integrations as $groupKey => $group) {
            $selectedKey = "integ_{$groupKey}";
            $customKey = "integ_{$groupKey}_custom";
            $selected = $postData[$selectedKey] ?? [];

            $compiled = [
                'label' => $group['label'],
                'icon' => $group['icon'] ?? '',
                'selected' => [],
                'custom' => '',
            ];

            if (is_array($selected)) {
                $optMap = [];
                foreach ($group['options'] as $opt) {
                    $optMap[$opt['id']] = $opt['label'];
                }
                foreach ($selected as $optId) {
                    $optId = sanitize($optId);
                    if (!empty($optId)) {
                        $compiled['selected'][] = [
                            'id' => $optId,
                            'label' => $optMap[$optId] ?? $optId,
                        ];
                    }
                }
            }

            $compiled['custom'] = sanitize($postData[$customKey] ?? '');

            // Only include if something was selected or custom filled
            if (!empty($compiled['selected']) || !empty($compiled['custom'])) {
                $profile['integrations'][$groupKey] = $compiled;
            }
        }

        // ── Tech Preferences ───────────────────────
        $techPrefs = $this->getTechPrefGroups();
        foreach ($techPrefs as $prefKey => $prefGroup) {
            $selectedKey = "tech_{$prefKey}";
            $customKey = "tech_{$prefKey}_custom";
            $selected = $postData[$selectedKey] ?? [];

            $compiled = [
                'label' => $prefGroup['label'],
                'icon' => $prefGroup['icon'] ?? '',
                'selected' => [],
                'custom' => '',
            ];

            if (is_array($selected)) {
                $optMap = [];
                foreach ($prefGroup['options'] as $opt) {
                    $optMap[$opt['id']] = $opt['label'];
                }
                foreach ($selected as $optId) {
                    $optId = sanitize($optId);
                    if (!empty($optId)) {
                        $compiled['selected'][] = [
                            'id' => $optId,
                            'label' => $optMap[$optId] ?? $optId,
                        ];
                    }
                }
            }

            $compiled['custom'] = sanitize($postData[$customKey] ?? '');

            if (!empty($compiled['selected']) || !empty($compiled['custom'])) {
                $profile['tech_prefs'][$prefKey] = $compiled;
            }
        }

        return $profile;
    }

    /**
     * Get progress percentage based on answered questions
     */
    public function calculateProgress(array $compiledAnswers): int
    {
        $total = $this->getTotalQuestionCount();
        if ($total === 0) return 0;

        $answered = 0;
        foreach ($compiledAnswers['categories'] as $cat) {
            if ($cat['skipped']) continue;
            foreach ($cat['answers'] as $a) {
                if (!$a['skipped'] && !empty($a['answer'])) {
                    $answered++;
                }
            }
        }

        return (int)round(($answered / $total) * 100);
    }

    /**
     * Get array of category IDs
     */
    public function getCategoryIds(): array
    {
        return array_column($this->data['categories'], 'id');
    }
}
