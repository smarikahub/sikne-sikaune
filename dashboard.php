<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/config/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'there';

$user = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare('SELECT full_name, email, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    } catch (PDOException $ex) {
        error_log('dashboard: ' . $ex->getMessage());
    }
}

$activePage = 'dashboard';
$pageTitle  = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="welcome">
        <p class="kicker">Dashboard</p>
        <h1>Welcome, <?= e($userName) ?>.</h1>
        <p class="lede">Here is your skill exchange home.</p>
    </section>

    <div class="stat-grid">
        <div class="stat">
            <span class="stat-value">0</span>
            <span class="stat-label">Skills offered</span>
        </div>
        <div class="stat">
            <span class="stat-value">0</span>
            <span class="stat-label">Skills wanted</span>
        </div>
        <div class="stat">
            <span class="stat-value">0</span>
            <span class="stat-label">Matches</span>
        </div>
    </div>

    <section class="section">
        <h2>Your account</h2>
        <div class="card">
            <?php if ($user): ?>
                <p><strong>Name:</strong> <?= e($user['full_name']) ?></p>
                <p><strong>Email:</strong> <?= e($user['email']) ?></p>
                <p class="meta"><strong>Joined:</strong> <?= e($user['created_at']) ?></p>
            <?php else: ?>
                <p class="meta">Could not load account details.</p>
            <?php endif; ?>
            <div style="margin-top: var(--space-4);">
                <a class="btn btn-secondary" href="logout.php">Log out</a>
            </div>
        </div>
    </section>

    <section class="section">
        <h2>Skills you offer</h2>
        <div class="empty-state">
            <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <p>You haven’t added any skills to teach yet.</p>
        </div>
    </section>

    <section class="section">
        <h2>Skills you want</h2>
        <div class="empty-state">
            <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <p>You haven’t added any skills to learn yet.</p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>