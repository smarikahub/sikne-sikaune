<?php
require __DIR__ . '/includes/session.php';
ss_start_session();

require __DIR__ . '/config/db.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$allSkills = [];
try {
    $stmt = $pdo->query('SELECT name, category FROM skills ORDER BY category, name');
    foreach ($stmt->fetchAll() as $row) {
        $allSkills[$row['category']][] = $row['name'];
    }
} catch (PDOException $ex) {
    error_log('explore: ' . $ex->getMessage());
}

$userCount = 0;
try {
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (PDOException $ex) {
    error_log('explore count: ' . $ex->getMessage());
}

// --- My potential matches (logged-in users only, shared algorithm) ---
$matchCount = null;
if (!empty($_SESSION['user_id'])) {
    require_once __DIR__ . '/includes/matching.php';
    try {
        $matchCount = ss_reciprocal_match_count($pdo, (int) $_SESSION['user_id']);
    } catch (PDOException $ex) {
        error_log('explore match count: ' . $ex->getMessage());
        $matchCount = 0;
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    foreach ($allSkills as $category => $names) {
        $allSkills[$category] = array_values(array_filter(
            $names,
            static fn ($name) => stripos($name, $q) !== false
        ));
        if ($allSkills[$category] === []) {
            unset($allSkills[$category]);
        }
    }
}

$activePage = 'explore';
$pageTitle  = 'Explore';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="hero" style="padding-bottom: var(--space-5);">
        <p class="kicker">Explore</p>
        <h1>Skills people are sharing.</h1>
        <p class="lede">
            Browse the skills available on Sikne Sikaune.
        </p>
        <?php if ($q !== ''): ?>
            <p class="meta">
                Showing results for &ldquo;<?= e($q) ?>&rdquo; &middot;
                <a href="explore.php">clear search</a>
            </p>
        <?php endif; ?>

        <?php if ($matchCount === null): ?>
            <div class="alert alert-info" style="margin-top: var(--space-4);">
                Log in to see your potential skill matches. <a href="login.php">Log in</a>
            </div>
        <?php elseif ($matchCount > 0): ?>
            <div class="alert alert-success" style="margin-top: var(--space-4);">
                You have <strong><?= $matchCount ?> potential match<?= $matchCount === 1 ? '' : 'es' ?></strong> waiting.
                <a href="matches.php">View matches</a>
            </div>
        <?php else: ?>
            <div class="alert alert-info" style="margin-top: var(--space-4);">
                No potential matches yet. Add <a href="teach.php">teaching skills</a> and
                <a href="learn.php">learning goals</a>, and keep your availability set to Available.
            </div>
        <?php endif; ?>
    </section>

    <section class="section">
        <h2>Available skills</h2>
        <p class="meta" style="margin-bottom: var(--space-4);">
            <?= $userCount ?> member<?= $userCount === 1 ? '' : 's' ?> · <?= array_sum(array_map('count', $allSkills)) ?> skills in the catalogue
        </p>
        <?php foreach ($allSkills as $category => $names): ?>
            <div style="margin-bottom: var(--space-5);">
                <p class="kicker" style="margin-bottom: var(--space-2);"><?= e($category) ?></p>
                <div class="skill-list">
                    <?php foreach ($names as $name): ?>
                        <span class="skill-chip"><?= e($name) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>