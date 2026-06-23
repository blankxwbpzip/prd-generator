<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

Auth::logout();
redirect(url('login.php?msg=logged_out'));
