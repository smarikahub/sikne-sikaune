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

$errors     = [];
$fullName   = '';
$email      = '';
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = mb_strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 80) {
        $errors[] = 'Please write your full name (2 to 80 characters).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Your password needs at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors && $dbError !== null) {
        $errors[] = 'The database is not reachable. Please tell the developer.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $errors[] = 'That email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([$fullName, $email, $hash]);

                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $ex) {
            error_log('register: ' . $ex->getMessage());

            if ($ex->getCode() === '23000') {
                $errors[] = 'That email is already registered.';
            } else {
                $errors[] = 'Something went wrong while saving your account.';
            }
        }
    }
}
?>
<?php
$activePage = 'register';
$pageTitle  = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<main class="page page-narrow">
    <div class="card">
        <h2>Join Sikne Sikaune</h2>
        <p class="hint">One account. You can both teach and learn.</p>

        <?php if ($registered): ?>
            <div class="alert alert-success">
                Your account has been created successfully.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form class="form" method="post" action="register.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="full_name">Full name</label>
                <input id="full_name" name="full_name" type="text" maxlength="80"
                       autocomplete="name" value="<?= e($fullName) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="120"
                       autocomplete="email" value="<?= e($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="8"
                       autocomplete="new-password" required>
                <p class="form-hint">At least 8 characters. We store only a hash, never the password itself.</p>
            </div>

            <div class="form-group">
                <label for="password_confirm">Password again</label>
                <input id="password_confirm" name="password_confirm" type="password"
                       minlength="8" autocomplete="new-password" required>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Create account</button>
        </form>

        <p style="text-align:center; margin-top:16px; font-size:0.9rem; color:var(--muted);">
            Already have an account? <a href="login.php">Log in</a>
        </p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>