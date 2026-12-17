<?php
require __DIR__ . '/includes/auth.php';

$counts = [
    'users'  => 0,
    'skills' => 0,
    'teach'  => 0,
    'want'   => 0,
];

try {
    $counts['users']  = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $counts['skills'] = (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn();
    $counts['teach']  = (int) $pdo->query("SELECT COUNT(*) FROM user_skills WHERE type = 'teach'")->fetchColumn();
    $counts['want']   = (int) $pdo->query("SELECT COUNT(*) FROM user_skills WHERE type = 'want'")->fetchColumn();
} catch (PDOException $ex) {
    error_log('admin dashboard: ' . $ex->getMessage());
}

$recentUsers = [];
try {
    $recentUsers = $pdo->query(
        'SELECT id, full_name, email, role, created_at
         FROM users
         ORDER BY id DESC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $ex) {
    error_log('admin recent users: ' . $ex->getMessage());
}

$activePage = 'dashboard';
$pageTitle  = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1">Dashboard</h1>
    <p class="text-secondary mb-0">Overview of the Sikne Sikaune platform.</p>
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-secondary small text-uppercase mb-1">Users</p>
                <p class="stat-number mb-0"><?= $counts['users'] ?></p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-secondary small text-uppercase mb-1">Skills</p>
                <p class="stat-number mb-0"><?= $counts['skills'] ?></p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-secondary small text-uppercase mb-1">Teach offers</p>
                <p class="stat-number mb-0"><?= $counts['teach'] ?></p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-secondary small text-uppercase mb-1">Learn requests</p>
                <p class="stat-number mb-0"><?= $counts['want'] ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Newest users</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentUsers)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-secondary py-4">No users yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentUsers as $u): ?>
                        <tr>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>">
                                    <?= e($u['role']) ?>
                                </span>
                            </td>
                            <td><?= e($u['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>