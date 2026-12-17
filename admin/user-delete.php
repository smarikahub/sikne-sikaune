<?php
require __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
$id    = (int) ($_POST['id'] ?? 0);

if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token) || $id <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Invalid request.',
    ];
    header('Location: users.php');
    exit;
}

if ($id === (int) $_SESSION['user_id']) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'You cannot delete your own account.',
    ];
    header('Location: users.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => 'The user was deleted.',
        ];
    } else {
        $_SESSION['flash'] = [
            'type'    => 'warning',
            'message' => 'That user was not found.',
        ];
    }
} catch (PDOException $ex) {
    error_log('user delete: ' . $ex->getMessage());

    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Could not delete the user.',
    ];
}

header('Location: users.php');
exit;