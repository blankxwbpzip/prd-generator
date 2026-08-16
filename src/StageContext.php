<?php
/**
 * StageContext — Data structure untuk AI PRD pipeline
 *
 * Menyimpan semua state workflow: project info, hasil tiap stage,
 * approval history, dan selected tech stack version.
 *
 * Serializable ke JSON untuk session & SQLite persistence.
 */

class StageContext implements JsonSerializable
{
    // ─── Project Info ──────────────────────────────────
    public string $sessionId;
    public string $createdAt;
    public string $updatedAt;
    public int    $currentStage = 1;   // 1–5
    public string $status = 'active';  // active | completed | abandoned

    public string  $projectName = '';
    public string  $description = '';
    public ?string $techStack   = null;  // User's optional preference
    public bool    $reasoningEnabled = true;  // v3: reasoning toggle

    // ─── Iteration (v3.1) ──────────────────────────────
    public ?int    $iterationPrdId = null;   // ID PRD lama yang jadi basis
    public ?string $iterationPrdName = null;  // Nama PRD lama
    public ?string $oldPrdContext = null;     // Konten PRD lama (HTML) untuk context AI

    // ─── Stage Data ────────────────────────────────────
    // Keyed by stage number (1–5)
    // Each entry: ['state' => ..., 'output' => ..., 'raw_output' => ..., 'approved' => ..., etc.]
    public array $stages = [];

    // ─── Final Output ──────────────────────────────────
    public ?string $finalPrdHtml      = null;
    public ?string $selectedVersion   = null;  // 'A' | 'B' | 'C'
    public array   $apiUsage          = [];
    public ?string $model             = null;

    // ─── Approval History ──────────────────────────────
    public array $approvalLog = [];

    /**
     * Initialize with default empty stages
     */
    public function __construct()
    {
        $this->sessionId = bin2hex(random_bytes(16));
        $this->createdAt = date('c');
        $this->updatedAt = date('c');

        $stageNames = [
            1 => '🔍 Analisis',
            2 => '⚙️ Tech Stack',
            3 => '📐 Desain Fungsional',
            4 => '🗺️ Roadmap',
            5 => '📋 PRD Final',
        ];

        foreach ($stageNames as $num => $label) {
            $this->stages[$num] = [
                'label'       => $label,
                'state'       => 'pending',   // pending | processing | completed | rejected
                'output'      => null,        // parsed structured output
                'raw_output'  => null,        // raw AI response
                'approved'    => false,
                'feedback'    => null,
                'timestamp'   => null,
                'usage'       => null,
                'model'       => null,
            ];
        }
    }

    /**
     * Create from form submission data
     */
    public static function fromFormData(array $data): self
    {
        $ctx = new self();
        $ctx->projectName      = sanitize($data['product_name'] ?? '');
        $ctx->description      = sanitize($data['description'] ?? '');
        $ctx->techStack        = !empty($data['tech_stack']) ? sanitize($data['tech_stack']) : null;
        $ctx->reasoningEnabled = !empty($data['reasoning_enabled']);
        $ctx->iterationPrdId   = !empty($data['iteration_prd_id']) ? (int)$data['iteration_prd_id'] : null;
        return $ctx;
    }

    /**
     * Create from saved session/SQLite data
     */
    public static function fromArray(array $data): self
    {
        $ctx = new self();
        $ctx->sessionId      = $data['sessionId'] ?? $ctx->sessionId;
        $ctx->createdAt      = $data['createdAt'] ?? $ctx->createdAt;
        $ctx->updatedAt      = $data['updatedAt'] ?? $ctx->updatedAt;
        $ctx->currentStage   = (int)($data['currentStage'] ?? 1);
        $ctx->status         = $data['status'] ?? 'active';
        $ctx->projectName    = $data['projectName'] ?? '';
        $ctx->description    = $data['description'] ?? '';
        $ctx->techStack        = $data['techStack'] ?? null;
        $ctx->reasoningEnabled = $data['reasoningEnabled'] ?? true;
        $ctx->iterationPrdId   = $data['iterationPrdId'] ?? null;
        $ctx->iterationPrdName = $data['iterationPrdName'] ?? null;
        $ctx->oldPrdContext    = $data['oldPrdContext'] ?? null;
        $ctx->stages           = $data['stages'] ?? $ctx->stages;
        $ctx->finalPrdHtml     = $data['finalPrdHtml'] ?? null;
        $ctx->selectedVersion = $data['selectedVersion'] ?? null;
        $ctx->apiUsage       = $data['apiUsage'] ?? [];
        $ctx->model          = $data['model'] ?? null;
        $ctx->approvalLog    = $data['approvalLog'] ?? [];
        return $ctx;
    }

    // ─── Stage Operations ──────────────────────────────

    /**
     * Mark a stage as processing
     */
    public function startStage(int $stageNum): void
    {
        if (!isset($this->stages[$stageNum])) return;
        $this->stages[$stageNum]['state'] = 'processing';
        $this->currentStage = $stageNum;
        $this->touch();
    }

    /**
     * Set stage output after AI completes
     */
    public function completeStage(int $stageNum, array $output, string $rawOutput, ?array $usage = null, ?string $model = null): void
    {
        if (!isset($this->stages[$stageNum])) return;
        $this->stages[$stageNum]['state']      = 'completed';
        $this->stages[$stageNum]['output']     = $output;
        $this->stages[$stageNum]['raw_output'] = $rawOutput;
        $this->stages[$stageNum]['timestamp']  = date('c');
        $this->stages[$stageNum]['usage']      = $usage;
        $this->stages[$stageNum]['model']      = $model;

        // Clear feedback after successful retry — feedback sudah diterapkan
        $this->stages[$stageNum]['feedback']   = null;

        $this->apiUsage[] = $usage;
        $this->model = $model;
        $this->touch();
    }

    /**
     * Approve current stage and advance to next
     */
    public function approveStage(int $stageNum): void
    {
        if (!isset($this->stages[$stageNum])) return;
        $this->stages[$stageNum]['approved'] = true;
        $this->stages[$stageNum]['state']    = 'completed';

        $this->approvalLog[] = [
            'stage'     => $stageNum,
            'action'    => 'approved',
            'timestamp' => date('c'),
        ];

        // Advance to next stage
        if ($stageNum < 5) {
            $this->currentStage = $stageNum + 1;
        }
        $this->touch();
    }

    /**
     * Reject a stage with feedback — keeps it at current stage for retry
     */
    public function rejectStage(int $stageNum, string $feedback): void
    {
        if (!isset($this->stages[$stageNum])) return;
        $this->stages[$stageNum]['state']    = 'rejected';
        $this->stages[$stageNum]['feedback'] = $feedback;

        $this->approvalLog[] = [
            'stage'     => $stageNum,
            'action'    => 'rejected',
            'feedback'  => $feedback,
            'timestamp' => date('c'),
        ];
        $this->touch();
    }

    /**
     * Set selected tech stack version (Stage 2)
     */
    public function selectVersion(string $version): void
    {
        $this->selectedVersion = $version;
        $this->stages[2]['output']['selected_version'] = $version;
        $this->touch();
    }

    /**
     * Check if all stages are complete
     */
    public function isComplete(): bool
    {
        foreach ($this->stages as $stage) {
            if (!$stage['approved']) return false;
        }
        return true;
    }

    /**
     * Mark the workflow as completed with final PRD
     */
    public function finalize(string $prdHtml): void
    {
        $this->finalPrdHtml = $prdHtml;
        $this->status = 'completed';
        $this->touch();
    }

    // ─── Context Getters for Prompts ────────────────────

    /**
     * Get project summary for prompts
     */
    public function getProjectSummary(): array
    {
        return [
            'name'        => $this->projectName,
            'description' => $this->description,
            'tech_stack'  => $this->techStack,
        ];
    }

    /**
     * Get all completed stage outputs (for building cumulative prompts)
     */
    public function getCompletedStageOutputs(): array
    {
        $outputs = [];
        foreach ($this->stages as $num => $stage) {
            if ($stage['approved'] && $stage['output'] !== null) {
                $outputs[$num] = $stage['output'];
            }
        }
        return $outputs;
    }

    /**
     * Get stage result
     */
    public function getStage(int $stageNum): ?array
    {
        return $this->stages[$stageNum] ?? null;
    }

    // ─── Utility ───────────────────────────────────────

    private function touch(): void
    {
        $this->updatedAt = date('c');
    }

    // ─── Serialization ─────────────────────────────────

    public function jsonSerialize(): array
    {
        return [
            'sessionId'       => $this->sessionId,
            'createdAt'       => $this->createdAt,
            'updatedAt'       => $this->updatedAt,
            'currentStage'    => $this->currentStage,
            'status'          => $this->status,
            'projectName'     => $this->projectName,
            'description'     => $this->description,
            'techStack'         => $this->techStack,
            'reasoningEnabled' => $this->reasoningEnabled,
            'iterationPrdId'   => $this->iterationPrdId,
            'iterationPrdName' => $this->iterationPrdName,
            'oldPrdContext'    => $this->oldPrdContext,
            'stages'            => $this->stages,
            'finalPrdHtml'    => $this->finalPrdHtml,
            'selectedVersion' => $this->selectedVersion,
            'apiUsage'        => $this->apiUsage,
            'model'           => $this->model,
            'approvalLog'     => $this->approvalLog,
        ];
    }
}
