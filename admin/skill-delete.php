<?php
require __DIR__ . '/includes/auth.php';

// Deletes must come from the form, never from a link.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: skills.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
$id    = (int) ($_POST['id'] ?? 0);

if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token) || $id <= 0) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Invalid request.',
    ];
    header('Location: skills.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM skills WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => 'The skill was deleted.',
        ];
    } else {
        $_SESSION['flash'] = [
            'type'    => 'warning',
            'message' => 'That skill was not found.',
        ];
    }
} catch (PDOException $ex) {
    error_log('skill delete: ' . $ex->getMessage());

    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Could not delete the skill.',
    ];
}

header('Location: skills.php');
exit;