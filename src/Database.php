<?php
/**
 * Database — PDO SQLite wrapper
 * File-based, no server needed
 */

class Database
{
    private static ?PDO $instance = null;
    private static string $dbPath;

    /**
     * Get PDO instance (singleton)
     */
    public static function get(): PDO
    {
        if (self::$instance === null) {
            self::$dbPath = __DIR__ . '/../data/prd.db';
            $isNew = !file_exists(self::$dbPath);

            self::$instance = new PDO(
                'sqlite:' . self::$dbPath,
                null,
                null,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            // Enable WAL mode for better concurrent access
            self::$instance->exec('PRAGMA journal_mode=WAL');
            self::$instance->exec('PRAGMA foreign_keys=ON');

            // Create tables if new
            if ($isNew) {
                self::createTables();
            } else {
                // Ensure tables exist on existing db
                self::createTables();
            }
        }
        return self::$instance;
    }

    /**
     * Create database schema
     */
    private static function createTables(): void
    {
        $db = self::$instance;

        $db->exec('
            CREATE TABLE IF NOT EXISTS prds (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 1,
                product_name TEXT NOT NULL,
                product_type TEXT,
                audience TEXT DEFAULT "human",
                answers_json TEXT,
                prd_html TEXT NOT NULL,
                usage_json TEXT,
                model TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ');

        $db->exec('
            CREATE INDEX IF NOT EXISTS idx_prds_user_id ON prds(user_id)
        ');

        $db->exec('
            CREATE INDEX IF NOT EXISTS idx_prds_created_at ON prds(created_at DESC)
        ');
    }

    // ─── PRD CRUD ──────────────────────────────────────

    /**
     * Save a PRD to database
     */
    public static function savePRD(array $data): int
    {
        $db = self::get();

        $stmt = $db->prepare('
            INSERT INTO prds (user_id, product_name, product_type, audience, answers_json, prd_html, usage_json, model)
            VALUES (:user_id, :product_name, :product_type, :audience, :answers_json, :prd_html, :usage_json, :model)
        ');

        $stmt->execute([
            ':user_id' => $data['user_id'] ?? 1,
            ':product_name' => $data['product_name'] ?? 'Untitled',
            ':product_type' => $data['product_type'] ?? '',
            ':audience' => $data['audience'] ?? 'human',
            ':answers_json' => json_encode($data['answers'] ?? [], JSON_UNESCAPED_UNICODE),
            ':prd_html' => $data['prd_html'] ?? '',
            ':usage_json' => json_encode($data['usage'] ?? [], JSON_UNESCAPED_UNICODE),
            ':model' => $data['model'] ?? 'deepseek-chat',
        ]);

        return (int) $db->lastInsertId();
    }

    /**
     * Get all PRDs for a user (paginated)
     */
    public static function getPRDs(int $userId = 1, int $limit = 20, int $offset = 0): array
    {
        $db = self::get();

        $stmt = $db->prepare('
            SELECT id, user_id, product_name, product_type, audience, model, created_at
            FROM prds
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ');

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get total PRD count
     */
    public static function countPRDs(int $userId = 1): int
    {
        $db = self::get();

        $stmt = $db->prepare('SELECT COUNT(*) as total FROM prds WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);

        return (int) ($stmt->fetch()['total'] ?? 0);
    }

    /**
     * Get a single PRD by ID
     */
    public static function getPRD(int $id, int $userId = 1): ?array
    {
        $db = self::get();

        $stmt = $db->prepare('
            SELECT * FROM prds
            WHERE id = :id AND user_id = :user_id
        ');

        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Delete a PRD
     */
    public static function deletePRD(int $id, int $userId = 1): bool
    {
        $db = self::get();

        $stmt = $db->prepare('DELETE FROM prds WHERE id = :id AND user_id = :user_id');
        $stmt->execute([':id' => $id, ':user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Search PRDs by product name
     */
    public static function searchPRDs(string $query, int $userId = 1, int $limit = 20): array
    {
        $db = self::get();

        $stmt = $db->prepare('
            SELECT id, user_id, product_name, product_type, audience, model, created_at
            FROM prds
            WHERE user_id = :user_id AND product_name LIKE :query
            ORDER BY created_at DESC
            LIMIT :limit
        ');

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':query', '%' . $query . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
