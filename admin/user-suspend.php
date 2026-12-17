<?php
require __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$errors = [];
$user   = null;
$reason = '';

try {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, suspended_until, suspension_reason
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('user suspend load: ' . $ex->getMessage());
}

if (!$user) {
    $_SESSION['flash'] = [
        'type'    => 'warning',
        'message' => 'That user was not found.',
    ];
    header('Location: users.php');
    exit;
}

$isSelf      = ((int) $user['id'] === (int) $_SESSION['user_id']);
$isSuspended = !empty($user['suspended_until']) && strtotime($user['suspended_until']) > time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $token  = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if ($action === 'suspend') {
        if ($isSelf || ($user['role'] ?? '') === 'admin') {
            $errors[] = 'Admin accounts cannot be suspended.';
        }
        if (mb_strlen($reason) > 255) {
            $errors[] = 'The reason must be 255 characters or less.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET suspended_until = DATE_ADD(NOW(), INTERVAL 10 DAY),
                         suspension_reason = ?
                     WHERE id = ? AND role = 'user'"
                );
                $stmt->execute([$reason !== '' ? $reason : null, $id]);

                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->prepare('SELECT suspended_until FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $until = $stmt->fetchColumn();
                    $_SESSION['flash'] = [
                        'type'    => 'success',
                        'message' => 'User suspended for 10 days (until ' . date('j M Y, H:i', strtotime((string) $until)) . ').',
                    ];
                } else {
                    $_SESSION['flash'] = [
                        'type'    => 'warning',
                        'message' => 'That user could not be suspended.',
                    ];
                }
                header('Location: users.php');
                exit;
            } catch (PDOException $ex) {
                error_log('user suspend: ' . $ex->getMessage());
                $errors[] = 'Could not suspend the user. Please try again.';
            }
        }
    } elseif ($action === 'reactivate') {
        try {
            $stmt = $pdo->prepare(
                'UPDATE users SET suspended_until = NULL, suspension_reason = NULL WHERE id = ?'
            );
            $stmt->execute([$id]);

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'The user account is active again.',
            ];
            header('Location: users.php');
            exit;
        } catch (PDOException $ex) {
            error_log('user reactivate: ' . $ex->getMessage());
            $errors[] = 'Could not reactivate the user. Please try again.';
        }
    } else {
        $errors[] = 'Invalid request.';
    }
}

$activePage = 'users';
$pageTitle  = 'Suspend user';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1"><?= $isSuspended ? 'Reactivate user' : 'Suspend user' ?></h1>
        <p class="text-secondary mb-0">Temporary suspension blocks login until the suspension ends.</p>
    </div>
    <a class="btn btn-outline-secondary" href="users.php">Back to users</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <p class="mb-1"><strong><?= e($user['full_name']) ?></strong> &middot; <?= e($user['email']) ?></p>
        <p class="text-secondary mb-4">
            Role: <?= e($user['role']) ?>
            &middot;
            <?php if ($isSuspended): ?>
                <span class="badge text-bg-danger">Suspended until <?= e(date('j M Y, H:i', strtotime($user['suspended_until']))) ?></span>
                <?php if (!empty($user['suspension_reason'])): ?>
                    <span class="d-block mt-1">Reason: <?= e($user['suspension_reason']) ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge text-bg-success">Active</span>
            <?php endif; ?>
        </p>

        <?php if ($isSuspended): ?>
            <form method="post" action="user-suspend.php?id=<?= (int) $user['id'] ?>"
                  onsubmit="return confirm('Reactivate this account now?');">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                <input type="hidden" name="action" value="reactivate">
                <button class="btn btn-success" type="submit">Reactivate now</button>
                <a class="btn btn-outline-secondary" href="users.php">Cancel</a>
            </form>
        <?php elseif ($isSelf || ($user['role'] ?? '') === 'admin'): ?>
            <div class="alert alert-warning mb-0">Admin accounts cannot be suspended.</div>
        <?php else: ?>
            <form method="post" action="user-suspend.php?id=<?= (int) $user['id'] ?>" class="row g-3" novalidate
                  onsubmit="return confirm('Suspend this user for 10 days? They will not be able to log in during the suspension.');">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                <input type="hidden" name="action" value="suspend">

                <div class="col-12">
                    <label for="reason" class="form-label">Reason (optional)</label>
                    <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="255"
                              placeholder="e.g. Suspicious activity reported by multiple users"><?= e($reason) ?></textarea>
                    <div class="form-text">The account will be suspended for 10 days from now.</div>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-warning" type="submit">Suspend for 10 days</button>
                    <a class="btn btn-outline-secondary" href="users.php">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
