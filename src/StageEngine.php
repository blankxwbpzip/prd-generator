<?php
/**
 * StageEngine — Core AI Pipeline (v3)
 *
 * Mengorkestrasi 5-stage AI workflow untuk menghasilkan PRD:
 *   Stage 1: ANALYZE   — Memahami ide aplikasi
 *   Stage 2: ARCHITECT — Rekomendasi Tech Stack (versi A/B/C)
 *   Stage 3: DESIGN    — Functional requirements & desain
 *   Stage 4: PLAN      — Implementation roadmap
 *   Stage 5: COMPILE   — Kompilasi final PRD
 */

class StageEngine
{
    private DeepSeekClient $pro;
    private bool $reasoningEnabled;

    public const STAGES = [
        1 => ['id' => 'analysis',    'label' => 'Analisis & Pemahaman',     'icon' => '🔍'],
        2 => ['id' => 'tech_stack',  'label' => 'Rekomendasi Tech Stack',  'icon' => '⚙️'],
        3 => ['id' => 'functional',  'label' => 'Desain Fungsional',       'icon' => '📐'],
        4 => ['id' => 'roadmap',     'label' => 'Implementation Roadmap',  'icon' => '🗺️'],
        5 => ['id' => 'compilation', 'label' => 'Kompilasi PRD Final',     'icon' => '📋'],
    ];

    public function __construct(?DeepSeekClient $pro = null, bool $enableReasoning = true)
    {
        $this->reasoningEnabled = $enableReasoning;
        $this->pro = $pro ?? DeepSeekClient::proWithReasoning($enableReasoning);
    }

    /**
     * Jalankan satu stage terhadap context
     *
     * @param StageContext $context  Current pipeline state
     * @param int          $stageNum 1–5
     * @return array ['success' => bool, 'output' => array|null, 'raw' => string, 'error' => string|null]
     */
    public function execute(StageContext $context, int $stageNum): array
    {
        $stageDef = self::STAGES[$stageNum] ?? null;
        if (!$stageDef) {
            return ['success' => false, 'output' => null, 'raw' => '', 'error' => "Invalid stage: $stageNum"];
        }

        // Build prompts
        $prompts = $this->buildPrompt($context, $stageNum);

        // Inject feedback jika ini adalah retry (user reject + kasih masukan)
        $stageData = $context->getStage($stageNum);
        $feedback  = $stageData['feedback'] ?? null;
        if (!empty($feedback)) {
            $prompts['user'] .= "\n\n---\n## ⚠️ FEEDBACK REVISI DARI USER (WAJIB DITERAPKAN):\n\n";
            $prompts['user'] .= "User MENOLAK hasil sebelumnya dan memberikan masukan berikut. **Hasil kamu HARUS berbeda dari sebelumnya dan mencerminkan feedback ini:**\n\n";
            $prompts['user'] .= "\"" . $feedback . "\"\n\n";
            $prompts['user'] .= "**PENTING**: JANGAN ulangi output yang sama. Gunakan feedback di atas untuk menghasilkan output yang BERBEDA dan lebih sesuai dengan keinginan user. Jika feedback meminta perubahan spesifik, LAKUKAN perubahan itu.\n";
            $prompts['user'] .= "\n## Hasil Sebelumnya (yang DITOLAK — jangan ulangi):\n\n";
            $previousRaw = $stageData['raw_output'] ?? '';
            if (!empty($previousRaw)) {
                // Include a summary of what was rejected
                $prompts['user'] .= "Berikut adalah output yang DITOLAK user (sebagai referensi apa yang HARUS DIPERBAIKI):\n\n";
                $prompts['user'] .= mb_substr($previousRaw, 0, 2000) . "\n\n";
                $prompts['user'] .= "---\n**SEKALI LAGI: Jangan ulangi output di atas. Perbaiki sesuai feedback user.**\n";
            }
        }

        // Selalu gunakan Pro model (V4) untuk semua stage
        $client = $this->pro;

        $result = $client->chat([
            ['role' => 'system', 'content' => $prompts['system']],
            ['role' => 'user',   'content' => $prompts['user']],
        ]);

        if (!$result['success']) {
            return [
                'success' => false,
                'output'  => null,
                'raw'     => '',
                'error'   => $result['error'] ?? 'Gagal menghubungi AI',
            ];
        }

        $raw    = $result['content'];
        $parsed = $this->parseOutput($stageNum, $raw);

        return [
            'success' => true,
            'output'  => $parsed,
            'raw'     => $raw,
            'usage'   => $result['usage'] ?? null,
            'model'   => $result['model'] ?? $client->getModel(),
            'error'   => null,
        ];
    }

    // ─── Prompt Builders ─────────────────────────────────

    /**
     * Build system + user prompt untuk stage tertentu
     */
    private function buildPrompt(StageContext $context, int $stageNum): array
    {
        return match ($stageNum) {
            1 => $this->buildAnalysisPrompt($context),
            2 => $this->buildTechStackPrompt($context),
            3 => $this->buildFunctionalPrompt($context),
            4 => $this->buildRoadmapPrompt($context),
            5 => $this->buildCompilationPrompt($context),
            default => ['system' => '', 'user' => ''],
        };
    }

    /**
     * Stage 1: Analisis & Pemahaman
     * AI membaca deskripsi, mengidentifikasi scope, user, problem, asumsi
     */
    private function buildAnalysisPrompt(StageContext $context): array
    {
        $techStackLine = $context->techStack
            ? "Preferensi tech stack dari user: **{$context->techStack}**"
            : "User tidak menyebut tech stack — kamu akan rekomendasikan di stage berikutnya.";

        $isIteration = !empty($context->oldPrdContext);

        $system = $isIteration ? $this->getIterationAnalysisSystemPrompt() : $this->getNewAnalysisSystemPrompt();

        $user = "## Deskripsi Aplikasi\n\n";
        $user .= "**Nama Aplikasi**: {$context->projectName}\n\n";

        if ($isIteration) {
            $user .= "**Ini adalah ITERASI dari PRD sebelumnya**: {$context->iterationPrdName}\n";
            $user .= "**Fitur baru / perubahan yang diminta**: {$context->description}\n\n";
            $user .= "## Konteks PRD Sebelumnya (REFERENSI):\n";
            $user .= "(Gunakan ini sebagai basis — JANGAN mulai dari nol. Fokus pada penambahan/perubahan fitur.)\n\n";
            // Truncate old PRD to reasonable size for context (~8000 chars)
            $oldContext = strip_tags($context->oldPrdContext);
            $oldContext = mb_substr($oldContext, 0, 8000);
            $user .= $oldContext . "\n\n";
        } else {
            $user .= "**Deskripsi**: {$context->description}\n\n";
        }

        $user .= $techStackLine . "\n\n";
        $user .= "---\nAnalisis ide aplikasi di atas. Berikan output dalam format JSON yang diminta.";

        return ['system' => $system, 'user' => $user];
    }

    private function getNewAnalysisSystemPrompt(): string
    {
        return <<<'PROMPT'
Kamu adalah Senior Product Analyst di perusahaan teknologi ternama. Tugasmu: menganalisis deskripsi aplikasi dari user dan menghasilkan pemahaman terstruktur.

## Output Format (WAJIB dalam JSON):
```json
{
  "ringkasan": "Deskripsi ulang ide aplikasi ini dalam 2-3 kalimat yang lebih jelas dan profesional.",
  "tujuan_utama": "Satu kalimat — goal paling penting dari produk ini.",
  "target_users": [
    {"segment": "Nama segmen", "kebutuhan": "Apa yang mereka butuhkan", "pain_point": "Masalah spesifik mereka"}
  ],
  "product_type": "Web App | Mobile App | API | SaaS | Desktop | Chatbot | dsb",
  "core_problem": "Masalah inti yang dipecahkan, dalam 1-2 kalimat.",
  "value_proposition": "Nilai unik yang ditawarkan produk ini.",
  "asumsi_penting": ["Asumsi 1", "Asumsi 2"],
  "risiko_awal": ["Risiko 1", "Risiko 2"],
  "pertanyaan_terbuka": ["Hal yang masih ambigu dan perlu diklarifikasi"]
}
```

## Aturan:
- SEMUA teks dalam BAHASA INDONESIA.
- Jadilah SPESIFIK — infer dari konteks, jangan generik.
- Catat asumsi secara eksplisit.
- Return HANYA JSON yang valid (tanpa markdown code fences).
PROMPT;
    }

    private function getIterationAnalysisSystemPrompt(): string
    {
        return <<<'PROMPT'
Kamu adalah Senior Product Analyst. User ingin MENAMBAHKAN fitur atau MEMODIFIKASI PRD yang sudah ada — ini BUKAN project baru.

Tugasmu: Analisis PRD existing + fitur baru yang diminta, lalu buat analisis TERINTEGRASI yang menggabungkan keduanya.

## Output Format (WAJIB dalam JSON):
```json
{
  "ringkasan": "Deskripsi produk yang SUDAH MENCakup fitur baru — integrasikan dengan deskripsi existing.",
  "tujuan_utama": "Goal produk (existing + target baru dari fitur tambahan).",
  "target_users": [
    {"segment": "Nama segmen", "kebutuhan": "Kebutuhan (existing + baru)", "pain_point": "Pain point"}
  ],
  "product_type": "Web App | Mobile App | API | SaaS | ...",
  "core_problem": "Masalah inti (existing + tambahan).",
  "value_proposition": "Value prop UPDATED — sebutkan apa yang berubah dari sebelumnya.",
  "perubahan_dari_prd_sebelumnya": ["Perubahan 1 — fitur X ditambahkan", "Perubahan 2 — flow Y dimodifikasi"],
  "fitur_yang_dipertahankan": ["Fitur existing yang tetap ada"],
  "asumsi_penting": ["Asumsi"],
  "risiko_awal": ["Risiko (termasuk risiko dari perubahan)"],
  "pertanyaan_terbuka": ["Hal yang perlu diklarifikasi"]
}
```

## Aturan:
- SEMUA teks dalam BAHASA INDONESIA.
- JANGAN mulai dari nol — ini ITERASI dari PRD existing.
- Integrasikan fitur baru ke dalam konteks existing.
- Return HANYA JSON yang valid.
PROMPT;
    }

    /**
     * Stage 2: Rekomendasi Tech Stack (2-3 versi)
     */
    private function buildTechStackPrompt(StageContext $context): array
    {
        // Get Stage 1 output for context
        $stage1Output = $context->getStage(1)['output'] ?? [];
        $ringkasan    = $stage1Output['ringkasan'] ?? $context->description;
        $productType  = $stage1Output['product_type'] ?? 'Web Application';
        $targetUsers  = $stage1Output['target_users'] ?? [];

        $userSummary = "**Tipe Produk**: $productType\n";
        if ($targetUsers) {
            $segments = array_column($targetUsers, 'segment');
            $userSummary .= "**Target Users**: " . implode(', ', $segments) . "\n";
        }

        $system = <<<'PROMPT'
Kamu adalah Senior Solutions Architect. Berdasarkan analisis produk, rekomendasikan 3 versi tech stack (A, B, C) dengan trade-off berbeda.

## Versi yang HARUS direkomendasikan:

**Versi A — "Production-Ready"** (Stabil, proven, banyak talent)
- Teknologi battle-tested dengan ekosistem besar
- Prioritas: maintainability jangka panjang, hiring mudah
- Cocok untuk: tim besar, produk enterprise, long-term project

**Versi B — "Modern & Fast"** (Development cepat, DX bagus)
- Teknologi modern dengan developer experience terbaik
- Prioritas: time-to-market cepat, kode bersih
- Cocok untuk: startup, MVP, iterasi cepat

**Versi C — "Cost-Effective"** (Budget rendah, simpel)
- Infrastruktur minimal, operational cost rendah
- Prioritas: biaya rendah, setup mudah, sedikit moving parts
- Cocok untuk: solo dev, small team, project internal

JIKA USER SUDAH MENYEBUT PREFERENSI TECH STACK:
- Hormati preferensi user — jadikan sebagai constraint
- Tetap berikan 3 versi yang mengelaborasi preference tersebut dengan trade-off berbeda
- Jangan rekomendasikan stack yang bertentangan dengan preference user

## Output Format (WAJIB dalam JSON):
```json
{
  "rekomendasi_utama": "A | B | C",
  "alasan_rekomendasi": "1-2 kalimat kenapa ini yang direkomendasikan",
  "versions": {
    "A": {
      "nama": "Production-Ready",
      "tagline": "Stabil, terbukti di production, talent melimpah",
      "frontend": "Framework + library",
      "backend": "Bahasa + framework",
      "database": "Database + cache",
      "deployment": "Infra + platform",
      "cicd": "CI/CD tools",
      "pros": ["Pro 1", "Pro 2", "Pro 3", "Pro 4"],
      "cons": ["Con 1", "Con 2"],
      "estimasi_biaya": "Rp XX juta/bulan (keterangan)",
      "level_kompleksitas": "Menengah | Tinggi | Rendah",
      "cocok_untuk": "Satu kalimat — siapa/apa yang cocok"
    },
    "B": { ... },
    "C": { ... }
  }
}
```

## Aturan:
- SEMUA teks dalam BAHASA INDONESIA.
- SPESIFIK — sebutkan nama framework, database, platform secara konkret. Jangan "database SQL" — sebut "PostgreSQL 16".
- Estimasi biaya REALISTIS untuk konteks Indonesia.
- Return HANYA JSON yang valid (tanpa markdown code fences).
PROMPT;

        $user = "## Detail Aplikasi\n\n";
        $user .= "**Nama**: {$context->projectName}\n";
        $user .= "**Deskripsi**: {$context->description}\n";
        if ($context->techStack) {
            $user .= "**Preferensi Tech Stack User**: {$context->techStack}\n";
        } else {
            $user .= "**Preferensi Tech Stack User**: (tidak diisi — rekomendasikan yang terbaik)\n";
        }
        $user .= "\n## Hasil Analisis Stage 1\n";
        $user .= "$ringkasan\n";
        $user .= "$userSummary\n";
        $user .= "\n---\nBuat rekomendasi 3 versi tech stack berdasarkan informasi di atas.";

        return ['system' => $system, 'user' => $user];
    }

    /**
     * Stage 3: Desain Fungsional
     */
    private function buildFunctionalPrompt(StageContext $context): array
    {
        $stage1     = $context->getStage(1)['output'] ?? [];
        $stage2     = $context->getStage(2)['output'] ?? [];
        $selected   = $context->selectedVersion ?? 'A';
        $versions   = $stage2['versions'] ?? [];
        $chosenTech = $versions[$selected] ?? null;

        $techSummary = '';
        if ($chosenTech) {
            $techSummary = "**Tech Stack Terpilih (Versi $selected)**:\n";
            $techSummary .= "- Frontend: {$chosenTech['frontend']}\n";
            $techSummary .= "- Backend: {$chosenTech['backend']}\n";
            $techSummary .= "- Database: {$chosenTech['database']}\n";
            $techSummary .= "- Deployment: {$chosenTech['deployment']}\n";
        }

        $system = <<<'PROMPT'
Kamu adalah Senior Product Manager. Berdasarkan analisis produk dan tech stack yang dipilih, buat desain fungsional yang komprehensif.

## Output Format (WAJIB dalam JSON):
```json
{
  "core_features": [
    {
      "id": "F001",
      "nama": "Nama fitur",
      "deskripsi": "Deskripsi 1-2 kalimat",
      "prioritas": "MUST | SHOULD | COULD",
      "acceptance_criteria": [
        "Given [kondisi], When [aksi], Then [hasil yang diharapkan]"
      ],
      "dependencies": ["F000"]
    }
  ],
  "user_personas": [
    {
      "nama": "Nama persona",
      "deskripsi": "Profil singkat",
      "goals": ["Goal 1", "Goal 2"],
      "frustrations": ["Frustration 1"]
    }
  ],
  "user_flows": [
    {
      "nama": "Nama flow",
      "deskripsi": "Dari awal sampai selesai",
      "steps": ["Step 1", "Step 2", "Step 3"],
      "edge_cases": ["Edge case 1"]
    }
  ],
  "data_models": [
    {
      "entity": "NamaEntity",
      "fields": [
        {"nama": "field_name", "tipe": "string|integer|datetime|boolean|uuid|fk", "required": true, "keterangan": "..."}
      ],
      "relationships": ["EntityX (one-to-many)", "EntityY (many-to-one)"]
    }
  ],
  "api_contracts": [
    {
      "method": "GET|POST|PUT|DELETE",
      "path": "/api/v1/resource",
      "deskripsi": "Apa yang dilakukan endpoint ini",
      "request_body": {"field": "tipe"},
      "response": {"id": "uuid", "data": "object"},
      "auth": "JWT | API Key | Public"
    }
  ],
  "non_functional": {
    "performa": "Target response time, concurrent users",
    "keamanan": "Auth method, encryption, OWASP",
    "skalabilitas": "Horizontal/vertical scaling strategy",
    "availability": "Uptime target"
  }
}
```

## Aturan:
- SEMUA teks dalam BAHASA INDONESIA (kecuali field teknis seperti method HTTP, tipe data).
- Buat 6-10 core features minimum.
- Acceptance criteria pakai format BDD (Given/When/Then).
- API contracts HARUS spesifik — method, path, request/response.
- Data models HARUS punya fields konkrit.
- Return HANYA JSON yang valid (tanpa markdown code fences).
PROMPT;

        $user = "## Project: {$context->projectName}\n\n";
        $user .= "**Deskripsi**: {$context->description}\n\n";
        $user .= $techSummary . "\n";
        $user .= "## Analisis Stage 1\n";
        $user .= ($stage1['ringkasan'] ?? $context->description) . "\n\n";
        $user .= "---\nBuat desain fungsional lengkap berdasarkan informasi di atas.";

        return ['system' => $system, 'user' => $user];
    }

    /**
     * Stage 4: Implementation Roadmap
     */
    private function buildRoadmapPrompt(StageContext $context): array
    {
        $stage1   = $context->getStage(1)['output'] ?? [];
        $stage3   = $context->getStage(3)['output'] ?? [];
        $features = $stage3['core_features'] ?? [];

        // Summarize features
        $featureList = '';
        foreach ($features as $f) {
            $featureList .= "- [{$f['prioritas']}] {$f['nama']}: {$f['deskripsi']}\n";
        }

        $system = <<<'PROMPT'
Kamu adalah Senior Engineering Manager. Berdasarkan desain fungsional yang sudah dibuat, susun implementation roadmap yang realistis.

## Output Format (WAJIB dalam JSON):
```json
{
  "fase": [
    {
      "nama": "Fase 1: Foundation",
      "durasi": "2-4 minggu",
      "objective": "Tujuan fase ini",
      "tasks": [
        {"id": "T001", "nama": "Nama task", "estimasi": "2 hari", "output": "Hasil konkrit"},
        {"id": "T002", "nama": "Nama task", "estimasi": "3 hari", "output": "Hasil konkrit"}
      ],
      "milestone": "Apa yang menandakan fase ini selesai",
      "dependencies": []
    }
  ],
  "timeline_total": "3-4 bulan",
  "tim_rekomendasi": {
    "roles": [
      {"role": "Backend Engineer", "jumlah": 2, "skill": "Node.js, PostgreSQL, Redis"},
      {"role": "Frontend Engineer", "jumlah": 1, "skill": "React, TypeScript, Tailwind"}
    ],
    "catatan": "Tambahan tentang hiring/tim"
  },
  "risiko": [
    {"risiko": "Deskripsi risiko", "dampak": "High|Medium|Low", "mitigasi": "Strategi mitigasi"}
  ],
  "estimasi_biaya_pengembangan": {
    "total": "Rp XXX juta",
    "breakdown": [
      {"item": "Development (3 bulan, 3 engineer)", "biaya": "Rp XXX juta"},
      {"item": "Infrastruktur (6 bulan)", "biaya": "Rp XX juta"}
    ]
  }
}
```

## Aturan:
- SEMUA teks dalam BAHASA INDONESIA.
- Estimasi REALISTIS — jangan terlalu optimis.
- 3-5 fase dengan task-task konkrit.
- Risiko harus spesifik dengan mitigasi yang actionable.
- Return HANYA JSON yang valid (tanpa markdown code fences).
PROMPT;

        $user = "## Project: {$context->projectName}\n\n";
        $user .= "## Fitur yang Sudah Didesain:\n";
        $user .= $featureList ?: "(Gunakan analisis stage 1 sebagai acuan)\n";
        $user .= "\n---\nBuat implementation roadmap yang realistis.";

        return ['system' => $system, 'user' => $user];
    }

    /**
     * Stage 5: Kompilasi Final PRD
     */
    private function buildCompilationPrompt(StageContext $context): array
    {
        // Gather all stage outputs
        $stage1 = $context->getStage(1)['output'] ?? [];
        $stage2 = $context->getStage(2)['output'] ?? [];
        $stage3 = $context->getStage(3)['output'] ?? [];
        $stage4 = $context->getStage(4)['output'] ?? [];
        $selected = $context->selectedVersion ?? 'A';
        $versions = $stage2['versions'] ?? [];

        $system = <<<'PROMPT'
Kamu adalah Senior Technical Product Manager. Kompilasi SEMUA hasil analisis dari 4 stage sebelumnya menjadi satu PRD (Product Requirement Document) yang komprehensif, profesional, dan siap digunakan.

## Struktur PRD (WAJIB mengikuti):

### 1. 📋 Executive Summary
- Ringkasan produk dalam 3-5 kalimat
- Value proposition utama
- Target users & market

### 2. 🎯 Problem Statement & Goals
- Masalah yang dipecahkan
- Business goals & product goals
- Success metrics (KPI/OKR)

### 3. 👤 User Personas
- 2-3 persona utama dengan kebutuhan dan pain points

### 4. ⚙️ Tech Stack Decision
- Tech stack yang dipilih + alasan
- Alternatif yang dipertimbangkan (Versi A, B, C — ringkasan)
- Trade-off analysis

### 5. 📐 Functional Requirements
- Core features dengan MoSCoW priority
- Acceptance criteria untuk setiap fitur
- User flows & journeys
- Edge cases & error handling

### 6. 🗄️ Data Model & API Contracts
- Entity relationship overview
- Key API endpoints
- Authentication & authorization model

### 7. 🔒 Non-Functional Requirements
- Performance targets
- Security & compliance
- Scalability strategy
- Reliability & availability

### 8. 🗺️ Implementation Roadmap
- Fase pengembangan dengan milestones
- Timeline & resource planning
- Team composition
- Budget estimation

### 9. ⚠️ Risks & Mitigations
- Technical risks
- Business risks
- Operational risks

### 10. 📎 Appendix
- Asumsi yang dibuat
- Glossary
- Referensi

## HTML Formatting Rules:
- Gunakan <section> untuk setiap section utama dengan class="prd-section"
- Gunakan <h2> untuk judul section dengan emoji
- Gunakan <h3>, <h4> untuk sub-section
- Gunakan <table class="prd-table"> untuk data terstruktur
- Gunakan <ul>/<ol> untuk list
- Gunakan <blockquote> untuk highlight penting
- Gunakan <code> untuk istilah teknis
- Gunakan <pre> untuk code blocks
- Style inline minimal — fokus pada konten

## ATURAN PENTING:
- SEMUA konten dalam BAHASA INDONESIA yang profesional.
- Jadilah SPESIFIK — gunakan angka, nama, detail konkrit.
- PRD harus KOMPREHENSIF — minimal 2500 kata.
- Format dalam HTML yang siap render (bukan markdown).
- JANGAN gunakan ```html code fences.
- Langsung tulis HTML dari awal.
PROMPT;

        // Build comprehensive user prompt with ALL stage data
        $user = "## Project: {$context->projectName}\n\n";

        if ($context->oldPrdContext) {
            $user .= "**⚠️ INI ADALAH ITERASI DARI PRD SEBELUMNYA.**\n";
            $user .= "**PRD Basis**: {$context->iterationPrdName}\n";
            $user .= "**Fitur/perubahan yang diminta**: {$context->description}\n\n";
        } else {
            $user .= "**Deskripsi Original**: {$context->description}\n\n";
        }

        // Stage 1 — Analysis
        $user .= "## Hasil Stage 1: Analisis\n";
        $user .= json_encode($stage1, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

        // Stage 2 — Tech Stack
        $user .= "## Hasil Stage 2: Tech Stack\n";
        $user .= "**Versi Terpilih**: $selected\n";
        if ($versions) {
            $user .= json_encode($versions, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";
        }

        // Stage 3 — Functional Design
        $user .= "## Hasil Stage 3: Desain Fungsional\n";
        $user .= json_encode($stage3, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

        // Stage 4 — Roadmap
        $user .= "## Hasil Stage 4: Roadmap\n";
        $user .= json_encode($stage4, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

        $user .= "---\n";
        $user .= "KOMPILASI semua data di atas menjadi PRD final dalam format HTML. ";
        $user .= "Pastikan setiap section terisi lengkap — jangan ada yang kosong. ";
        $user .= "Langsung tulis HTML, tanpa markdown code fences.";

        return ['system' => $system, 'user' => $user];
    }

    // ─── Output Parsers ──────────────────────────────────

    /**
     * Parse AI output berdasarkan stage
     */
    private function parseOutput(int $stageNum, string $raw): array
    {
        if ($stageNum === 5) {
            // Stage 5: HTML output, no JSON parsing needed
            return ['prd_html' => $raw];
        }

        // Stages 1–4: expect JSON
        $json = $this->extractJson($raw);

        if ($json === null) {
            // Fallback: wrap raw text
            return [
                '_parse_error' => true,
                '_raw_text'    => $raw,
                'ringkasan'    => mb_substr(strip_tags($raw), 0, 500),
            ];
        }

        return $json;
    }

    /**
     * Extract JSON from AI response (handles markdown code fences)
     */
    private function extractJson(string $content): ?array
    {
        $content = trim($content);

        // Try direct decode first
        $data = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }

        // Try extracting from ```json ... ``` fences
        if (preg_match('/```(?:json)?\s*\n?(.*?)\n?```/s', $content, $matches)) {
            $data = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                return $data;
            }
        }

        // Try finding JSON object boundaries
        if (preg_match('/\{(?:[^{}]|(?R))*\}/s', $content, $matches)) {
            $data = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                return $data;
            }
        }

        logError('StageEngine: Failed to parse JSON', [
            'json_error' => json_last_error_msg(),
            'content_preview' => mb_substr($content, 0, 300),
        ]);

        return null;
    }

    // ─── Final PRD Compilation ───────────────────────────

    /**
     * Compile and post-process final PRD HTML
     */
    public function compileFinalPrd(StageContext $context): array
    {
        $result = $this->execute($context, 5);

        if (!$result['success']) {
            return $result;
        }

        $html = $result['output']['prd_html'] ?? $result['raw'];

        // Post-process: clean HTML using existing helpers
        require_once __DIR__ . '/helpers.php';

        $html = cleanPrdHtml($html);

        // Wrap in scoped styles
        $style = prdStyles();
        $html  = $style . "\n" . $html;

        return [
            'success' => true,
            'prd'     => $html,
            'raw'     => $result['raw'],
            'usage'   => $result['usage'] ?? null,
            'model'   => $result['model'] ?? null,
            'error'   => null,
        ];
    }

    // ─── Getters ─────────────────────────────────────────

    public function getStageLabel(int $stageNum): string
    {
        $def = self::STAGES[$stageNum] ?? null;
        return $def ? "{$def['icon']} {$def['label']}" : "Stage $stageNum";
    }

    public function getStageId(int $stageNum): string
    {
        return self::STAGES[$stageNum]['id'] ?? "stage_$stageNum";
    }

    public function getTotalStages(): int
    {
        return count(self::STAGES);
    }
}
