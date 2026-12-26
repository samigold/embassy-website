<?php
require __DIR__ . '/_layout.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    setcookie(SESSION_NAME, '', time() - 3600, ini_get('session.cookie_path'));
}
redirect('login.php');
