<?php
/**
 * ContextBuilder — Minimal context builder (v3)
 *
 * Menggantikan QuestionEngine v2 yang me-load 30 pertanyaan dari questions.json.
 * Sekarang hanya build context dari 3 field: nama, deskripsi, tech stack (optional).
 */

class ContextBuilder
{
    /**
     * Build context array dari form submission
     *
     * @param array $postData Raw $_POST data
     * @return array Structured context untuk PrdGenerator atau StageEngine
     */
    public function build(array $postData): array
    {
        $name        = sanitize($postData['product_name'] ?? '');
        $description = sanitize($postData['description'] ?? '');
        $techStack   = !empty($postData['tech_stack']) ? sanitize($postData['tech_stack']) : null;

        return [
            'basics' => [
                'product_name'    => $name,
                'description'     => $description,
                'tech_stack'      => $techStack,
            ],
            'meta' => [
                'generated_at'    => date('c'),
                'version'         => '3.0',
            ],
        ];
    }

    /**
     * Validate minimal required fields
     *
     * @return array ['valid' => bool, 'errors' => string[]]
     */
    public function validate(array $postData): array
    {
        $errors = [];

        $name = sanitize($postData['product_name'] ?? '');
        $desc = sanitize($postData['description'] ?? '');

        if (empty($name)) {
            $errors[] = 'Nama aplikasi wajib diisi.';
        } elseif (mb_strlen($name) < 2) {
            $errors[] = 'Nama aplikasi terlalu pendek (minimal 2 karakter).';
        }

        if (empty($desc)) {
            $errors[] = 'Deskripsi aplikasi wajib diisi.';
        } elseif (mb_strlen($desc) < 20) {
            $errors[] = 'Deskripsi aplikasi terlalu pendek — jelaskan minimal 1-2 paragraf tentang aplikasi yang ingin dibuat.';
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
        ];
    }
}
