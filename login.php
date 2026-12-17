<?php
require __DIR__ . '/includes/session.php';
ss_start_session();

require __DIR__ . '/config/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$email  = '';
$registered = isset($_GET['registered']);
$suspendedNotice = isset($_GET['suspended']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mb_strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors && $dbError !== null) {
        $errors[] = 'The database is not reachable. Please tell the developer.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('SELECT id, full_name, password_hash, role, suspended_until, (suspended_until IS NOT NULL AND suspended_until > NOW()) AS is_suspended FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if (!empty($user['is_suspended'])) {
                    $errors[] = 'This account is temporarily suspended until '
                        . date('j M Y, H:i', strtotime($user['suspended_until'] ?? ''))
                        . '. Please contact the admin.';
                } else {
                    if (!empty($user['suspended_until'])) {
                        try {
                            $clear = $pdo->prepare('UPDATE users SET suspended_until = NULL, suspension_reason = NULL WHERE id = ?');
                            $clear->execute([(int) $user['id']]);
                        } catch (PDOException $ex) {
                            error_log('login suspension clear: ' . $ex->getMessage());
                        }
                    }

                    // Give this logged-in user a fresh session ID.
                    session_regenerate_id(true);

                    $_SESSION['user_id']   = (int) $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['role']      = $user['role'] ?? 'user';

                    if ($_SESSION['role'] === 'admin') {
                        header('Location: admin/index.php');
                    } else {
                        header('Location: dashboard.php');
                    }
                    exit;
                }
            } else {
                $errors[] = 'Email or password is incorrect.';
            }
        } catch (PDOException $ex) {
            error_log('login: ' . $ex->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}
?>
<?php
$activePage = 'login';
$pageTitle  = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<main class="page page-narrow">
    <div class="card">
        <h2>Welcome back</h2>
        <p class="hint">Log in to continue to your skill exchange.</p>

        <?php if ($registered): ?>
            <div class="alert alert-success">
                Your account has been created. Please log in.
            </div>
        <?php endif; ?>

        <?php if ($suspendedNotice): ?>
            <div class="alert alert-error">
                Your account is temporarily suspended. Please try again after the suspension ends, or contact the admin.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form class="form" method="post" action="login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="120"
                       autocomplete="email" value="<?= e($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Log in</button>
        </form>

        <p style="text-align:center; margin-top:16px; font-size:0.9rem; color:var(--muted);">
            Don’t have an account? <a href="register.php">Create one</a>
        </p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>