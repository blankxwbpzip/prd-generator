<?php
/**
 * Authentication Manager
 * Simple file-based auth dengan password hashing
 */

class Auth
{
    private string $usersFile;
    private array $users = [];

    public function __construct(?string $usersFile = null)
    {
        $this->usersFile = $usersFile ?? __DIR__ . '/../data/users.json';
        $this->loadUsers();
    }

    // ─── User Management ──────────────────────────────

    /**
     * Load users dari JSON file
     */
    private function loadUsers(): void
    {
        if (!file_exists($this->usersFile)) {
            // Create default admin user
            $this->users = [
                [
                    'id' => 1,
                    'username' => 'admin',
                    'password_hash' => password_hash('admin123', PASSWORD_BCRYPT),
                    'name' => 'Administrator',
                    'role' => 'admin',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
            ];
            $this->saveUsers();
            return;
        }

        $json = file_get_contents($this->usersFile);
        $data = json_decode($json, true);
        $this->users = $data['users'] ?? [];
    }

    /**
     * Save users ke JSON file
     */
    private function saveUsers(): void
    {
        $dir = dirname($this->usersFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $data = ['users' => $this->users];
        file_put_contents(
            $this->usersFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    // ─── Authentication Methods ───────────────────────

    /**
     * Attempt login — returns user array on success, null on failure
     */
    public function login(string $username, string $password): ?array
    {
        foreach ($this->users as &$user) {
            if ($user['username'] === $username && password_verify($password, $user['password_hash'])) {
                // Update last login
                $user['last_login'] = date('Y-m-d H:i:s');
                $this->saveUsers();
                return $user;
            }
        }
        return null;
    }

    /**
     * Register new user
     */
    public function register(string $username, string $password, string $name = '', string $role = 'user'): ?array
    {
        // Check if username already exists
        foreach ($this->users as $user) {
            if ($user['username'] === $username) {
                return null; // Username taken
            }
        }

        $newUser = [
            'id' => count($this->users) + 1,
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'name' => $name ?: $username,
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => null,
        ];

        $this->users[] = $newUser;
        $this->saveUsers();

        return $newUser;
    }

    /**
     * Check if user is logged in via session
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }

    /**
     * Get current logged-in user
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return $_SESSION['user'] ?? null;
    }

    /**
     * Require authentication — redirect ke login jika belum login
     */
    public static function require(): void
    {
        if (!self::check()) {
            $currentUrl = $_SERVER['REQUEST_URI'] ?? '/';
            $loginUrl = dirname($_SERVER['SCRIPT_NAME']) . '/login.php';
            // Make sure no double slashes
            $loginUrl = str_replace('//', '/', $loginUrl);
            header('Location: ' . $loginUrl . '?redirect=' . urlencode($currentUrl));
            exit;
        }
    }

    /**
     * Set user session setelah login sukses
     */
    public static function setSession(array $user): void
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user;
        session_regenerate_id(true);
    }

    /**
     * Clear session (logout)
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    // ─── User CRUD ────────────────────────────────────

    /**
     * Get all users
     */
    public function getAllUsers(): array
    {
        return $this->users;
    }

    /**
     * Change user password
     */
    public function changePassword(int $userId, string $newPassword): bool
    {
        foreach ($this->users as &$user) {
            if ($user['id'] === $userId) {
                $user['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT);
                $this->saveUsers();
                return true;
            }
        }
        return false;
    }

    /**
     * Delete user
     */
    public function deleteUser(int $userId): bool
    {
        foreach ($this->users as $i => $user) {
            if ($user['id'] === $userId) {
                array_splice($this->users, $i, 1);
                $this->saveUsers();
                return true;
            }
        }
        return false;
    }
}
