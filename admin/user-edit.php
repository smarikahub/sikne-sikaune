<?php
require __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$errors = [];
$user   = null;

try {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, created_at FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('user edit load: ' . $ex->getMessage());
}

if (!$user) {
    $_SESSION['flash'] = [
        'type'    => 'warning',
        'message' => 'That user was not found.',
    ];
    header('Location: users.php');
    exit;
}

$isSelf = ((int) $user['id'] === (int) $_SESSION['user_id']);

$fullName = $user['full_name'];
$email    = $user['email'];
$role     = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = mb_strtolower(trim($_POST['email'] ?? ''));
    $role     = $_POST['role'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 80) {
        $errors[] = 'The name must be 2 to 80 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!in_array($role, ['user', 'admin'], true)) {
        $errors[] = 'Invalid role.';
    }

    if ($isSelf && $role !== 'admin') {
        $errors[] = 'You cannot remove your own admin role.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $email, $role, $id]);

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'The user was updated.',
            ];

            header('Location: users.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'That email is already used by another account.';
            } else {
                error_log('user edit: ' . $ex->getMessage());
                $errors[] = 'Could not update the user. Please try again.';
            }
        }
    }
}

$activePage = 'users';
$pageTitle  = 'Edit user';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit user</h1>
        <p class="text-secondary mb-0">Update account details and role.</p>
    </div>
    <a class="btn btn-outline-secondary" href="users.php">Back to users</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="user-edit.php?id=<?= (int) $user['id'] ?>" class="row g-3" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">

            <div class="col-md-6">
                <label for="full_name" class="form-label">Full name</label>
                <input class="form-control" id="full_name" name="full_name" type="text"
                       maxlength="80" value="<?= e($fullName) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input class="form-control" id="email" name="email" type="email"
                       maxlength="120" value="<?= e($email) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="role" class="form-label">Role</label>
                <select class="form-select" id="role" name="role">
                    <option value="user"  <?= $role === 'user'  ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                <?php if ($isSelf): ?>
                    <div class="form-text text-danger">You cannot remove your own admin role.</div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label class="form-label">Joined</label>
                <input class="form-control" type="text" value="<?= e($user['created_at']) ?>" disabled>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-burgundy" type="submit">Save changes</button>
                <a class="btn btn-outline-secondary" href="users.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>