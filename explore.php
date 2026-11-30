<?php
session_start();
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