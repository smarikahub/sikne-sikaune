<?php
require_once __DIR__ . '/../../includes/session.php';
ss_start_session();

require __DIR__ . '/../../config/db.php';

// Not logged in? Go to the normal login page.
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Logged in but not an admin? Send them back to their dashboard.
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}