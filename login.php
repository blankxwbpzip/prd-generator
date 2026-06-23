<?php
/**
 * Login Page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (Auth::check()) {
    redirect(url());
}

$error = '';
$success = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Mohon isi username dan password.';
        } else {
            $auth = new Auth();
            $user = $auth->login($username, $password);

            if ($user) {
                Auth::setSession($user);
                $redirect = $_GET['redirect'] ?? url();
                redirect($redirect);
            } else {
                $error = 'Username atau password salah.';
            }
        }
    } elseif ($action === 'register') {
        $username = trim($_POST['reg_username'] ?? '');
        $password = $_POST['reg_password'] ?? '';
        $name = trim($_POST['reg_name'] ?? '');

        if (empty($username) || empty($password)) {
            $error = 'Mohon isi username dan password.';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } else {
            $auth = new Auth();
            $newUser = $auth->register($username, $password, $name);

            if ($newUser) {
                $success = 'Registrasi berhasil! Silakan login.';
            } else {
                $error = 'Username sudah digunakan.';
            }
        }
    }
}

// Ambil redirect URL
$redirectUrl = $_GET['redirect'] ?? url();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= h(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/auth.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>
<body class="auth-page">

<div class="auth-container">
    <!-- Branding -->
    <div class="auth-brand">
        <div class="auth-logo">
            <span class="logo-mark">📋</span>
        </div>
        <h1 class="auth-title">PRD Generator</h1>
        <p class="auth-subtitle">Product Requirement Document berbasis AI</p>
    </div>

    <!-- Card -->
    <div class="auth-card" id="authCard">
        <!-- Tabs -->
        <div class="auth-tabs">
            <button class="auth-tab active" data-tab="login">Login</button>
            <button class="auth-tab" data-tab="register">Register</button>
        </div>

        <!-- Error / Success Message -->
        <?php if ($error): ?>
        <div class="auth-message auth-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="auth-message auth-success"><?= h($success) ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" class="auth-form active" id="loginForm">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="redirect" value="<?= h($redirectUrl) ?>">

            <div class="field">
                <label for="username" class="field-label">Username</label>
                <input type="text" id="username" name="username"
                       class="field-input"
                       placeholder="Masukkan username"
                       autocomplete="username" autofocus required>
            </div>

            <div class="field">
                <label for="password" class="field-label">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           class="field-input"
                           placeholder="Masukkan password"
                           autocomplete="current-password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')" tabindex="-1">
                        <span class="eye-icon">👁️</span>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-auth">
                <span>Masuk</span>
                <span class="btn-arrow">→</span>
            </button>
        </form>

        <!-- Register Form -->
        <form method="POST" class="auth-form" id="registerForm">
            <input type="hidden" name="action" value="register">

            <div class="field">
                <label for="reg_name" class="field-label">Nama</label>
                <input type="text" id="reg_name" name="reg_name"
                       class="field-input"
                       placeholder="Nama lengkap">
            </div>

            <div class="field">
                <label for="reg_username" class="field-label">Username</label>
                <input type="text" id="reg_username" name="reg_username"
                       class="field-input"
                       placeholder="Pilih username"
                       autocomplete="off" required>
            </div>

            <div class="field">
                <label for="reg_password" class="field-label">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="reg_password" name="reg_password"
                           class="field-input"
                           placeholder="Minimal 6 karakter"
                           autocomplete="new-password" required minlength="6">
                    <button type="button" class="password-toggle" onclick="togglePassword('reg_password')" tabindex="-1">
                        <span class="eye-icon">👁️</span>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-auth">
                <span>Daftar</span>
                <span class="btn-arrow">→</span>
            </button>
        </form>
    </div>

    <p class="auth-footer-text">
        Dibuat dengan <span style="color:var(--accent)">♥</span> untuk Product Manager Indonesia
    </p>
</div>

<script>
// Tab switching
document.querySelectorAll('.auth-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
        tab.classList.add('active');
        const target = tab.dataset.tab;
        if (target === 'login') {
            document.getElementById('loginForm').classList.add('active');
        } else {
            document.getElementById('registerForm').classList.add('active');
        }
        // Clear messages
        document.querySelectorAll('.auth-message').forEach(m => m.remove());
    });
});

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>

</body>
</html>
