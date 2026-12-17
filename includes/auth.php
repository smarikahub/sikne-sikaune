<?php
require_once __DIR__ . '/session.php';
ss_start_session();

// Only logged-in users can access pages that include this file.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/../config/db.php';

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'there';

// Suspended accounts cannot use protected pages, even with an existing session.
try {
    $stmt = $pdo->prepare(
        'SELECT suspended_until,
                (suspended_until IS NOT NULL AND suspended_until > NOW()) AS is_suspended
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    $freshUser = $stmt->fetch();

    if ($freshUser && !empty($freshUser['is_suspended'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?suspended=1');
        exit;
    }

    if ($freshUser && !empty($freshUser['suspended_until'])) {
        $clear = $pdo->prepare(
            'UPDATE users SET suspended_until = NULL, suspension_reason = NULL
             WHERE id = ? AND suspended_until IS NOT NULL AND suspended_until <= NOW()'
        );
        $clear->execute([$userId]);
    }
} catch (PDOException $ex) {
    error_log('auth suspension check: ' . $ex->getMessage());
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}