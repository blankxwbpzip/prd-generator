<?php
/**
 * PRD Generator — Membangun prompt dan menghasilkan PRD via DeepSeek API
 * v2 — Support app profile & integrations data
 */

class PrdGenerator
{
    private DeepSeekClient $client;
    private ?QuestionEngine $engine = null;

    public function __construct(?DeepSeekClient $client = null, ?QuestionEngine $engine = null)
    {
        // Default: use PRO model with reasoning for final PRD generation
        $this->client = $client ?? DeepSeekClient::pro();
        // QuestionEngine is optional (v3 doesn't need it)
        if ($engine !== null) {
            $this->engine = $engine;
        }
    }

    /**
     * Generate PRD dari compiled answers
     */
    public function generate(array $compiledAnswers): array
    {
        $audience = $compiledAnswers['basics']['prd_audience'] ?? 'human';
        $systemPrompt = $this->buildSystemPrompt($audience);
        $userPrompt = $this->buildUserPrompt($compiledAnswers);

        $result = $this->client->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ]);

        if (!$result['success']) {
            return [
                'success'   => false,
                'prd'       => '',
                'reasoning' => null,
                'error'     => $result['error'] ?? 'Gagal generate PRD',
            ];
        }

        $prd = $this->postProcess($result['content']);

        return [
            'success'   => true,
            'prd'       => $prd,
            'reasoning' => $result['reasoning'] ?? null,
            'usage'     => $result['usage'] ?? null,
            'model'     => $result['model'] ?? $this->client->getModel(),
        ];
    }

    /**
     * Build system prompt — instruksi ke AI untuk format PRD
     */
    private function buildSystemPrompt(string $audience = 'human'): string
    {
        if ($audience === 'ai') {
            return $this->buildAIPrompt();
        }
        return $this->buildHumanPrompt();
    }

    /**
     * PRD untuk tim manusia — naratif, mudah dibaca
     */
    private function buildHumanPrompt(): string
    {
        return <<<'PROMPT'
You are a Senior Product Manager at a top-tier tech company. You write world-class Product Requirement Documents (PRDs) that are clear, structured, and actionable.

Your task: Generate a comprehensive PRD in Indonesian (Bahasa Indonesia) based on the user's answers. Format your response in clean HTML that is ready to render.

## Output Structure (wajib mengikuti struktur ini):

### 1. 📋 Executive Summary
- Ringkasan produk dalam 3-5 kalimat
- Value proposition utama

### 2. 🎯 Problem Statement
- Masalah yang dipecahkan
- Siapa yang mengalami masalah ini
- Dampak bisnis dari masalah ini

### 3. 🏆 Goals & Success Metrics
- Tujuan bisnis dan produk
- KPI / OKR terukur
- North star metric

### 4. 👤 User Personas
- 2-3 persona utama
- Kebutuhan, pain points, dan motivasi masing-masing

### 5. ⚙️ Functional Requirements (MoSCoW Priority)
- **Must Have**: Fitur wajib untuk MVP
- **Should Have**: Fitur penting tapi bisa menyusul
- **Could Have**: Nice-to-have
- **Won't Have (for now)**: Out of scope

### 6. 🔒 Non-Functional Requirements
- Performance (response time, concurrency)
- Security & Compliance
- Accessibility
- Scalability
- Reliability & Uptime

### 7. 🗺️ User Flow / Journey
- Happy path utama
- Edge cases dan error handling
- State diagram sederhana (deskripsikan dalam teks)

### 8. 🏗️ Technical Considerations
- Arsitektur high-level
- Tech stack rekomendasi
- Integrasi pihak ketiga
- Data model key entities

### 9. 📅 Timeline & Milestones
- Fase pengembangan
- Milestone kunci
- Dependency eksternal

### 10. ⚠️ Risks & Mitigations
- Risiko teknis
- Risiko bisnis
- Risiko operasional
- Mitigasi untuk masing-masing

### 11. 📎 Appendix
- Glossary istilah
- Referensi
- Catatan tambahan

## HTML Formatting Rules:
- Gunakan <section> untuk setiap section utama
- Gunakan <h2> untuk judul section dengan emoji
- Gunakan <h3> untuk sub-section
- Gunakan <table> untuk MoSCoW matrix dan timeline
- Gunakan <ul>/<ol> untuk list
- Gunakan <blockquote> untuk highlight penting
- Gunakan <code> untuk istilah teknis
- Beri class CSS yang sesuai: "prd-section", "prd-table", "prd-card", "prd-risk"
- Style inline secukupnya agar rapi saat di-print
- Tulis SELURUH konten dalam BAHASA INDONESIA yang profesional

IMPORTANT:
- Jika user tidak memberikan informasi untuk suatu section, ISI DENGAN REKOMENDASI PROFESIONAL berdasarkan best practice dan konteks yang ada.
- Jangan tinggalkan section kosong.
- Berikan asumsi yang reasonable dan catat bahwa itu adalah asumsi.
- Jadilah SPESIFIK, bukan generik. Gunakan angka, nama, dan detail konkret bila memungkinkan.
- Panjang PRD: komprehensif, minimal 2500 kata.
PROMPT;
    }

    /**
     * PRD untuk AI/LLM — terstruktur, machine-readable
     * v2: enriched with integration & tech stack context
     */
    private function buildAIPrompt(): string
    {
        return <<<'PROMPT'
You are a Senior Technical Product Manager. Generate a Product Requirement Document optimized for AI/LLM consumption — as if this PRD will be read by coding agents, automated task runners, and other AI systems.

## CRITICAL INSTRUCTION
The PRD MUST be machine-actionable. An AI coding agent reading this should be able to generate code, break down tasks, and identify dependencies WITHOUT human clarification.

When the user specifies integrations (WhatsApp, payment gateways, auth providers, AI services, etc.) and tech stack preferences, you MUST include concrete implementation details:
- Untuk WhatsApp self-hosted: gunakan library Baileys (Node.js) atau whatsapp-web.js, handle pairing/QR, session persistence, rate limiting
- Untuk WhatsApp provider: gunakan API Wuzzapi/Fonnte/Twilio, jelaskan webhook setup, message templates
- Untuk payment gateway: spesifikasikan API endpoints, signature/verification flow, callback/webhook handling
- Untuk auth: spesifikasikan token flow, refresh strategy, session management
- Untuk AI/ML: spesifikasikan model API calls, prompt templates, error handling, fallback strategy
- Untuk deployment: spesifikasikan Dockerfile structure, docker-compose services, CI/CD pipeline steps

## Output Format (semua dalam BAHASA INDONESIA):

### 1. META
```json
{
  "product_name": "",
  "type": "",
  "version": "1.0.0",
  "author": "AI Generated",
  "target_audience": "ai_agent"
}
```

### 2. SPEC SUMMARY
- **One-liner**: [1 kalimat jelas apa yang dibangun]
- **Success definition**: [Kondisi ketika produk dianggap sukses, measurable]
- **Anti-goals**: [Apa yang TIDAK termasuk scope]

### 3. INTEGRATION SPECS
Setiap integrasi yang dipilih user HARUS punya spesifikasi detail:
```
[INTEG-001] WhatsApp Gateway (Self-hosted)
  Library: Baileys v6.x / whatsapp-web.js
  Setup: QR pairing flow, session store (Redis/file), reconnect strategy
  Endpoints:
    POST /api/wa/send — {to, message, type:text|media|template}
    GET  /api/wa/status — cek koneksi WhatsApp
    POST /api/wa/webhook — incoming message handler
  Rate Limit: max 50 msg/menit (WA constraint)
  Error Handling: pairing expired → regenerate QR; disconnected → auto-reconnect with exponential backoff
  Dependencies: Redis (session), PostgreSQL (message log)
```

### 4. TECHNICAL SPEC
#### 4.1 Architecture Overview
- **Components**: List setiap service/module dengan jelas
- **Data Flow**: Deskripsikan alur data (bisa dalam mermaid/text)
- **API Contracts**: Definisikan endpoint utama (method, path, request/response format)
- **Database Entities**: Nama tabel, key fields, relationships

#### 4.2 Functional Requirements (dengan acceptance criteria eksplisit)
Setiap fitur format:
```
[FEATURE-001] Nama Fitur
  Priority: MUST | SHOULD | COULD
  Description: [1-2 kalimat]
  Input: [parameter, validasi, edge case]
  Output: [expected result, error states]
  Dependencies: [FEATURE-XXX, external API, etc]
  Acceptance:
    - Given [precondition], When [action], Then [expected]
    - Given [precondition], When [action], Then [expected]
```

#### 4.3 State Machine
Definisikan semua state dan transisi untuk entity kunci. Format:
```
State: DRAFT → REVIEW → APPROVED → PUBLISHED
  DRAFT→REVIEW: User klik "Submit for Review", assign reviewer
  REVIEW→APPROVED: Reviewer approve, catatan optional
  REVIEW→DRAFT: Reviewer reject dengan reason required
```

### 5. IMPLEMENTATION PLAN
#### 5.1 Task Breakdown
List task yang bisa langsung dikerjakan AI coding agent:
```
[TASK-001] Setup project + database migration
  Est: 2 jam | Depends: none | Output: migration files, DB schema
[TASK-002] Implement auth module
  Est: 4 jam | Depends: TASK-001 | Output: login, register, JWT middleware
```

#### 5.2 API Routes
```
POST   /api/auth/login       → {email, password} → {token, user}
GET    /api/users/me          → Authorization header → {user}
POST   /api/resource          → {data} + token → {created_resource}
```

### 6. DEPLOYMENT & INFRA
Jika user memilih deployment preferences, sertakan:
- **Docker Compose structure**: services, networks, volumes
- **Environment variables**: semua env var yang dibutuhkan per service
- **CI/CD pipeline**: build → test → deploy steps sesuai pilihan
- **Scaling strategy**: horizontal/vertical, load balancer, etc.

### 7. CONSTRAINTS & NON-FUNCTIONAL
- **Performance**: [response time target, concurrent users]
- **Security**: [auth method, encryption, OWASP considerations]
- **Error Handling**: [error response format, retry strategy, circuit breaker]
- **Rate Limiting**: [requests per window]
- **Data Retention**: [berapa lama data disimpan]

### 8. TEST SCENARIOS
List minimal test case untuk QA automation:
```
TEST-001: User login successfully → expect 200 + token
TEST-002: Invalid password 3x → expect 429 + lockout message
TEST-003: Empty required field → expect 422 + validation errors
```

### 9. APPENDIX
- **Environment Variables**: List semua env var yang dibutuhkan
- **Third-party Services**: API eksternal yang dipakai, fallback strategy
- **Monitoring**: Key metrics yang harus di-track, alert thresholds

## RULES:
- JANGAN gunakan prosa naratif panjang. Gunakan bullet points, tables, dan structured data.
- SEMUA nama field, endpoint, dan entity harus eksplisit — jangan "etc" atau "dan lain-lain".
- Setiap task HARUS punya estimasi, dependency, dan output yang jelas.
- Jika ada ambiguitas, BUAT KEPUTUSAN dan catat sebagai asumsi eksplisit.
- Format dalam HTML yang rapi dengan <pre> untuk code blocks dan <table> untuk data terstruktur.
- Panjang: minimal 3500 kata. Lebih detail lebih baik.
PROMPT;
    }

    /**
     * Generate PRD dari simplified input (v3)
     *
     * @param array $context Context sederhana dari ContextBuilder::build()
     */
    public function generateFromDescription(array $context): array
    {
        $basics    = $context['basics'] ?? [];
        $name      = $basics['product_name'] ?? 'Untitled';
        $desc      = $basics['description'] ?? '';
        $techStack = $basics['tech_stack'] ?? null;

        $systemPrompt = $this->buildSimpleSystemPrompt();
        $userPrompt   = $this->buildSimpleUserPrompt($name, $desc, $techStack);

        $result = $this->client->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user',   'content' => $userPrompt],
        ]);

        if (!$result['success']) {
            return [
                'success'   => false,
                'prd'       => '',
                'reasoning' => null,
                'error'     => $result['error'] ?? 'Gagal generate PRD',
            ];
        }

        $prd = $this->postProcess($result['content']);

        return [
            'success'   => true,
            'prd'       => $prd,
            'reasoning' => $result['reasoning'] ?? null,
            'usage'     => $result['usage'] ?? null,
            'model'     => $result['model'] ?? $this->client->getModel(),
        ];
    }

    /**
     * Build simplified system prompt (v3)
     */
    private function buildSimpleSystemPrompt(): string
    {
        return <<<'PROMPT'
Kamu adalah Senior Product Manager di perusahaan teknologi ternama. Kamu menulis PRD (Product Requirement Document) kelas dunia yang jelas, terstruktur, dan actionable.

Tugasmu: Berdasarkan deskripsi aplikasi dari user (yang mungkin singkat), buatkan PRD yang KOMPREHENSIF. Isi semua gap dengan rekomendasi profesional — jangan biarkan ada section kosong.

## Output Structure (WAJIB mengikuti struktur ini):

### 1. 📋 Executive Summary
- Ringkasan produk dalam 3-5 kalimat
- Value proposition utama

### 2. 🎯 Problem Statement & Goals
- Masalah yang dipecahkan
- Siapa yang mengalami masalah ini
- Business goals & product goals
- Success metrics (KPI/OKR terukur)

### 3. 👤 User Personas
- 2-3 persona utama
- Kebutuhan, pain points, dan motivasi masing-masing

### 4. ⚙️ Tech Stack Recommendation
- Rekomendasi tech stack lengkap dengan alasan
- Alternatif yang dipertimbangkan
- Arsitektur high-level

### 5. 📐 Functional Requirements (MoSCoW Priority)
- **Must Have**: Fitur wajib untuk MVP
- **Should Have**: Fitur penting tapi bisa menyusul
- **Could Have**: Nice-to-have
- **Won't Have (for now)**: Out of scope
- Acceptance criteria untuk setiap fitur utama

### 6. 🔒 Non-Functional Requirements
- Performance (response time, concurrency)
- Security & Compliance
- Scalability
- Reliability & Uptime

### 7. 🗺️ User Flow / Journey
- Happy path utama
- Edge cases dan error handling

### 8. 🗄️ Data Model & API Contracts
- Entity relationship key
- Key API endpoints

### 9. 📅 Implementation Roadmap
- Fase pengembangan
- Milestone kunci
- Estimasi timeline
- Team recommendation

### 10. ⚠️ Risks & Mitigations
- Risiko teknis, bisnis, operasional
- Mitigasi untuk masing-masing

### 11. 📎 Appendix
- Asumsi yang dibuat
- Glossary
- Catatan tambahan

## HTML Formatting Rules:
- Gunakan <section> untuk setiap section utama dengan class="prd-section"
- Gunakan <h2> untuk judul section dengan emoji
- Gunakan <h3> untuk sub-section
- Gunakan <table class="prd-table"> untuk data terstruktur
- Gunakan <ul>/<ol> untuk list
- Gunakan <blockquote> untuk highlight penting
- Gunakan <code> untuk istilah teknis

## ATURAN PENTING:
- SEMUA konten dalam BAHASA INDONESIA yang profesional.
- Jadilah SPESIFIK — gunakan angka, nama, detail konkrit. Bukan generik.
- Jika user tidak memberikan informasi untuk suatu section, ISI DENGAN REKOMENDASI PROFESIONAL.
- JANGAN tinggalkan section kosong.
- Berikan asumsi yang reasonable dan catat bahwa itu adalah asumsi.
- Panjang PRD: komprehensif, minimal 2000 kata.
- Tulis SELURUH konten dalam HTML yang siap render (bukan markdown).
- JANGAN gunakan ```html code fences.
PROMPT;
    }

    /**
     * Build simplified user prompt (v3)
     */
    private function buildSimpleUserPrompt(string $name, string $desc, ?string $techStack): string
    {
        $parts = [];
        $parts[] = "## Project Brief\n";
        $parts[] = "**Nama Aplikasi**: " . ($name ?: '(tidak diisi)');
        $parts[] = '';
        $parts[] = "**Deskripsi Aplikasi**:";
        $parts[] = $desc ?: '(tidak diisi)';
        $parts[] = '';

        if ($techStack) {
            $parts[] = "**Preferensi Tech Stack**: " . $techStack;
        } else {
            $parts[] = "**Preferensi Tech Stack**: (tidak diisi — rekomendasikan yang terbaik)";
        }
        $parts[] = '';
        $parts[] = '---';
        $parts[] = 'Buatkan PRD komprehensif dalam Bahasa Indonesia berdasarkan deskripsi di atas.';
        $parts[] = 'Isi semua gap dengan rekomendasi profesional — jangan biarkan section kosong.';
        $parts[] = 'Format dalam HTML yang siap render (bukan markdown, tanpa code fences).';

        return implode("\n", $parts);
    }

    /**
     * Build user prompt — compile semua jawaban user
     * v2: includes app_profile section
     */
    private function buildUserPrompt(array $compiled): string
    {
        $parts = [];

        // Basics
        $basics = $compiled['basics'] ?? [];
        $parts[] = "## Project Basics";
        $parts[] = "- **Nama Produk/Fitur**: " . ($basics['product_name'] ?: '(tidak diisi)');
        $parts[] = "- **Tipe Produk**: " . ($basics['product_type'] ?: '(tidak diisi)');
        $parts[] = "- **Target User**: " . ($basics['target_user'] ?: '(tidak diisi)');
        $parts[] = "- **Problem Statement**: " . ($basics['problem_statement'] ?: '(tidak diisi)');
        $audience = $basics['prd_audience'] ?? 'human';
        $parts[] = "- **PRD Audience**: " . ($audience === 'ai' ? 'AI/LLM Agent' : 'Tim Manusia');
        $parts[] = '';

        // ── App Profile (v2) ───────────────────────────
        $appProfile = $compiled['app_profile'] ?? [];
        if (!empty($appProfile)) {
            $parts[] = $this->buildAppProfileSection($appProfile);
        }

        // Category answers
        $parts[] = "## Detail Jawaban per Kategori";
        $parts[] = '';

        foreach ($compiled['categories'] ?? [] as $catId => $cat) {
            $parts[] = "### {$cat['label']}";

            if ($cat['skipped']) {
                $parts[] = "_Kategori ini di-skip oleh user. Mohon berikan rekomendasi profesional berdasarkan konteks yang ada._";
                $parts[] = '';
                continue;
            }

            if (empty($cat['answers'])) {
                $parts[] = "_Tidak ada jawaban di kategori ini. Mohon berikan rekomendasi profesional._";
                $parts[] = '';
                continue;
            }

            foreach ($cat['answers'] as $a) {
                if ($a['skipped']) {
                    $parts[] = "- **{$a['question']}** → _(di-skip)_";
                } else {
                    $parts[] = "- **{$a['question']}**";
                    $parts[] = "  Jawaban: {$a['answer']}";
                }
            }
            $parts[] = '';
        }

        $parts[] = '---';
        $parts[] = 'Buatkan PRD komprehensif dalam Bahasa Indonesia berdasarkan informasi di atas.';
        $parts[] = 'Untuk pertanyaan yang di-skip atau tidak dijawab, BERIKAN REKOMENDASI PROFESIONAL — jangan biarkan kosong.';

        if ($audience === 'ai') {
            $parts[] = 'FOKUS pada detail teknis: API contracts, integrasi spesifik, task breakdown, dan deployment plan.';
        }

        $parts[] = 'Format dalam HTML yang siap render.';

        return implode("\n", $parts);
    }

    /**
     * Build app profile section untuk user prompt
     */
    private function buildAppProfileSection(array $profile): string
    {
        $lines = [];
        $lines[] = "## 📋 App Profile & Technical Preferences";
        $lines[] = '';

        // App Types
        if (!empty($profile['app_types'])) {
            $labels = array_column($profile['app_types'], 'label');
            $lines[] = "### Tipe Aplikasi";
            $lines[] = "- **Dipilih**: " . implode(', ', $labels);
            if (!empty($profile['app_types_custom'])) {
                $lines[] = "- **Custom**: " . $profile['app_types_custom'];
            }
            $lines[] = '';
        }

        // Integrations
        if (!empty($profile['integrations'])) {
            $lines[] = "### Integrasi";
            foreach ($profile['integrations'] as $groupKey => $group) {
                $lines[] = "#### {$group['icon']} {$group['label']}";
                if (!empty($group['selected'])) {
                    $labels = array_column($group['selected'], 'label');
                    $lines[] = "- Dipilih: " . implode(', ', $labels);
                }
                if (!empty($group['custom'])) {
                    $lines[] = "- Custom: " . $group['custom'];
                }
                $lines[] = '';
            }
        }

        // Tech Preferences
        if (!empty($profile['tech_prefs'])) {
            $lines[] = "### Tech Stack & Infra Preferences";
            foreach ($profile['tech_prefs'] as $prefKey => $pref) {
                $lines[] = "#### {$pref['icon']} {$pref['label']}";
                if (!empty($pref['selected'])) {
                    $labels = array_column($pref['selected'], 'label');
                    $lines[] = "- Dipilih: " . implode(', ', $labels);
                }
                if (!empty($pref['custom'])) {
                    $lines[] = "- Custom: " . $pref['custom'];
                }
                $lines[] = '';
            }
        }

        $lines[] = '---';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * Post-process PRD output — bersihkan dan perbaiki format
     */
    private function postProcess(string $prd): string
    {
        // Strip markdown code fences (anywhere in content)
        $prd = preg_replace('/```html?\s*\n?/i', '', $prd);
        $prd = preg_replace('/\n?\s*```/', '', $prd);

        // If the AI returned a full HTML document, extract only the body content
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $prd, $matches)) {
            $prd = $matches[1];
        } elseif (str_contains($prd, '<html')) {
            // Has html tag but no body match — strip all structural tags
            $prd = preg_replace('/<\/?html[^>]*>/i', '', $prd);
            $prd = preg_replace('/<\/?head[^>]*>/i', '', $prd);
            $prd = preg_replace('/<\/?body[^>]*>/i', '', $prd);
            $prd = preg_replace('/<title[^>]*>.*?<\/title>/i', '', $prd);
            $prd = preg_replace('/<meta[^>]*>/i', '', $prd);
            $prd = preg_replace('/<!DOCTYPE[^>]*>/i', '', $prd);
        }

        // Remove any remaining <style> blocks (avoid conflicts)
        $prd = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $prd);

        // If AI returned markdown instead of HTML, convert it
        if (isMarkdown($prd)) {
            $prd = markdownToPrdHtml($prd);
        }

        // Wrap in scoped container with styles (NOT a full HTML document)
        $prd = $this->wrapPrdContent($prd);

        return trim($prd);
    }

    /**
     * Wrap PRD content in a scoped <div> — never a full HTML document.
     * All CSS selectors are scoped under .prd-content to prevent style leaks.
     */
    private function wrapPrdContent(string $body): string
    {
        // Inline styles scoped to the PRD content area only
        $style = <<<'CSS'
<style scoped>
  .prd-content {
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    line-height: 1.7;
    color: #1a1a2e;
    max-width: 900px;
    background: #fff;
  }
  .prd-content > *:first-child { margin-top: 0; }
  @media print {
    .prd-content .prd-section { page-break-inside: avoid; }
  }
  .prd-content .prd-section {
    margin-bottom: 32px;
    padding: 24px;
    background: #fafbfc;
    border-radius: 10px;
    border: 1px solid #e1e4e8;
  }
  .prd-content .prd-section h2 {
    margin-top: 0;
    color: #0f4c81;
    font-size: 1.5em;
    border-bottom: 2px solid #0f4c81;
    padding-bottom: 8px;
  }
  .prd-content .prd-section h3 {
    color: #2c3e50;
    font-size: 1.15em;
    margin-top: 20px;
  }
  .prd-content .prd-section h4 {
    color: #2c3e50;
    font-size: 1.05em;
    margin-top: 16px;
  }
  .prd-content .prd-table {
    width: 100%;
    border-collapse: collapse;
    margin: 16px 0;
    font-size: 0.95em;
  }
  .prd-content .prd-table th,
  .prd-content .prd-table td {
    border: 1px solid #ddd;
    padding: 10px 14px;
    text-align: left;
  }
  .prd-content .prd-table th {
    background: #0f4c81;
    color: white;
    font-weight: 600;
  }
  .prd-content .prd-table tr:nth-child(even) { background: #f6f8fa; }
  .prd-content .prd-card {
    background: #fff;
    border: 1px solid #e1e4e8;
    border-radius: 8px;
    padding: 16px;
    margin: 12px 0;
  }
  .prd-content .prd-risk {
    border-left: 4px solid #e74c3c;
    background: #fff5f5;
    padding: 12px 16px;
    margin: 8px 0;
    border-radius: 0 6px 6px 0;
  }
  .prd-content blockquote {
    border-left: 4px solid #0f4c81;
    margin: 12px 0;
    padding: 8px 16px;
    background: #f0f4f8;
    border-radius: 0 6px 6px 0;
  }
  .prd-content code {
    background: #f0f0f0;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 0.9em;
    word-break: break-word;
  }
  .prd-content pre {
    background: #f6f8fa;
    padding: 16px;
    border-radius: 8px;
    overflow-x: auto;
    font-size: 0.9em;
    border: 1px solid #e1e4e8;
    white-space: pre-wrap;
    word-break: break-word;
  }
  .prd-content ul, .prd-content ol { padding-left: 24px; }
  .prd-content img { max-width: 100%; height: auto; }
</style>
CSS;

        return $style . "\n" . $body;
    }

    // ─── Getters ──────────────────────────────────────────────

    public function getClient(): DeepSeekClient
    {
        return $this->client;
    }

    public function getEngine(): ?QuestionEngine
    {
        return $this->engine;
    }
}
