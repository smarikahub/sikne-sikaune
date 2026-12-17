<?php
require __DIR__ . '/includes/auth.php';

$users = [];
try {
    $users = $pdo->query(
        "SELECT u.id, u.full_name, u.email, u.role, u.created_at, u.suspended_until, u.suspension_reason,
                (u.suspended_until IS NOT NULL AND u.suspended_until > NOW()) AS is_suspended,
                (SELECT COUNT(*) FROM user_skills us WHERE us.user_id = u.id AND us.type = 'teach') AS teach_count,
                (SELECT COUNT(*) FROM user_skills us WHERE us.user_id = u.id AND us.type = 'want')  AS want_count
         FROM users u
         ORDER BY u.id DESC"
    )->fetchAll();
} catch (PDOException $ex) {
    error_log('admin users: ' . $ex->getMessage());
}

$activePage = 'users';
$pageTitle  = 'Users';
require __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1">Users</h1>
    <p class="text-secondary mb-0">All registered accounts. Change roles, suspend accounts for 10 days, or remove accounts.</p>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px;">ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th style="width:100px;">Role</th>
                    <th style="width:190px;">Status</th>
                    <th style="width:140px;">Skills</th>
                    <th>Joined</th>
                    <th style="width:300px;" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-4">No users yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="text-secondary"><?= (int) $user['id'] ?></td>
                            <td class="fw-semibold"><?= e($user['full_name']) ?></td>
                            <td><?= e($user['email']) ?></td>
                            <td>
                                <span class="badge <?= $user['role'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>">
                                    <?= e($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($user['is_suspended'])): ?>
                                    <span class="badge text-bg-danger">Suspended</span>
                                    <div class="small text-danger">
                                        Until <?= e(date('j M Y, H:i', strtotime($user['suspended_until']))) ?>
                                    </div>
                                    <?php if (!empty($user['suspension_reason'])): ?>
                                        <div class="small text-secondary"><?= e($user['suspension_reason']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary small">
                                <?= (int) $user['teach_count'] ?> teach · <?= (int) $user['want_count'] ?> learn
                            </td>
                            <td class="text-secondary small"><?= e($user['created_at']) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="user-edit.php?id=<?= (int) $user['id'] ?>">Edit</a>

                                <?php if (($user['role'] ?? '') === 'admin'): ?>
                                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled
                                            title="Admin accounts cannot be suspended">Suspend</button>
                                <?php elseif (!empty($user['is_suspended'])): ?>
                                    <form method="post" action="user-suspend.php" class="d-inline"
                                          onsubmit="return confirm('Reactivate this account now?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <input type="hidden" name="action" value="reactivate">
                                        <button class="btn btn-sm btn-outline-success" type="submit">Reactivate</button>
                                    </form>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-outline-warning"
                                       href="user-suspend.php?id=<?= (int) $user['id'] ?>">Suspend</a>
                                <?php endif; ?>

                                <?php if ((int) $user['id'] === (int) $_SESSION['user_id']): ?>
                                    <button class="btn btn-sm btn-outline-danger" type="button" disabled
                                            title="You cannot delete your own account">Delete</button>
                                <?php else: ?>
                                    <form method="post" action="user-delete.php" class="d-inline"
                                          onsubmit="return confirm('Delete this user? Their skills will also be removed.');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>