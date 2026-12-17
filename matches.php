<?php
require __DIR__ . '/includes/auth.php';

$errors = [];

require_once __DIR__ . '/includes/matching.php';

// --- My account row (topbar + my availability status) ---
$user = null;
try {
    $stmt = $pdo->prepare('SELECT full_name, email, teaching_status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('matches account: ' . $ex->getMessage());
}
$iAmAvailable = (($user['teaching_status'] ?? 'available') === 'available');

// --- Direct reciprocal matches (shared algorithm) ---
$matches = [];
if ($iAmAvailable) {
    try {
        $matches = ss_reciprocal_matches($pdo, $userId);
    } catch (PDOException $ex) {
        error_log('matches algorithm: ' . $ex->getMessage());
        $errors[] = 'Could not load your matches. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matches &middot; Sikne Sikaune</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=2">
    <style>
        [hidden] { display: none !important; }
        .mtc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
        }
        .mtc-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
        }
        .mtc-card h3 { margin-bottom: 8px; }
        .mtc-row-label {
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
            margin: 12px 0 6px;
        }
        .mtc-count { font-weight: 600; color: var(--burgundy); }
        .mtc-priority {
            display: inline-block;
            padding: 3px 10px;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            font-weight: 600;
            margin-right: var(--space-1);
            margin-bottom: var(--space-1);
            border: 1px solid transparent;
        }
        .mtc-priority-high { background: var(--burgundy); color: var(--cream); }
        .mtc-priority-medium { background: var(--pink); color: var(--cream); }
        .mtc-priority-low { background: #F3EEEB; color: #6A5654; border-color: #E8E0DB; }
    </style>
</head>
<body class="dashapp-body">
<div class="dashapp">

    <!-- LEFT SIDEBAR -->
    <aside class="dashapp-side">
        <a class="brand" href="about.php">
            <img class="brand-mark" src="assets/logo.svg?v=2" alt="Sikne Sikaune logo" width="46" height="46">
            <span>
                <span class="brand-name">Sikne Sikaune</span>
                <span class="brand-sub">Skill exchange</span>
            </span>
        </a>

        <nav class="dashapp-nav" aria-label="Dashboard">
            <span class="dashapp-nav-label">Menu</span>
            <a href="dashboard.php">Overview</a>
            <a href="teach.php">Skills I teach</a>
            <a href="learn.php">Skills I want to learn</a>
            <a class="active" href="matches.php">Matches</a>
            <a href="dashboard.php#account">Your account</a>
            <span class="dashapp-nav-label">Discover</span>
            <a href="explore.php">Explore skills</a>
            <a href="about.php">About us</a>
        </nav>

        <div class="dashapp-spacer"></div>

        <div class="dashapp-promo">
            <h3>Find a skill to learn</h3>
            <p>See what other students are offering on Sikne Sikaune.</p>
            <a class="btn btn-pill" href="explore.php">Explore skills</a>
        </div>
    </aside>

    <!-- RIGHT SIDE: topbar + content -->
    <div class="dashapp-main">
        <header class="dashapp-top">
            <form class="hero-search dashapp-search" action="explore.php" method="get" role="search">
                <input type="search" name="q" placeholder="Search a skill..." aria-label="Search skills">
                <button class="btn btn-primary btn-pill" type="submit">Search</button>
            </form>
            <div class="dashapp-user">
                <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($userName ?? '?', 0, 1))) ?></span>
                <span class="dashapp-user-meta">
                    <strong><?= e($userName) ?></strong>
                    <?php if ($user): ?>
                        <span><?= e($user['email']) ?></span>
                    <?php endif; ?>
                </span>
                <a class="dashapp-logout" href="logout.php">Log out</a>
            </div>
        </header>

        <p class="kicker">Exchange</p>
        <h1>Matches</h1>
        <p class="lede">People you can swap skills with directly: they want something you teach, and they teach something you want to learn.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error" style="margin-top: var(--space-4);"><?= e($error) ?></div>
        <?php endforeach; ?>

        <?php if (!$iAmAvailable): ?>
            <div class="alert alert-info" style="margin-top: var(--space-4);">
                You are currently marked **Not Currently Available**, so no matches are shown.
                Update your status on the <a href="teach.php">Skills I Teach</a> page.
            </div>
        <?php else: ?>
            <p style="margin-top: var(--space-4);"><span class="mtc-count"><?= count($matches) ?></span> potential direct match<?= count($matches) === 1 ? '' : 'es' ?></p>

            <?php if (empty($matches)): ?>
                <div class="empty-state" style="margin-top: var(--space-4);">
                    <h3>No direct matches yet</h3>
                    <p>Matches appear when another available student both wants a skill you teach and teaches a skill you want. Add skills on the Teach and Learn pages, and keep your availability status set to Available.</p>
                    <a class="btn btn-primary btn-pill" href="teach.php">Add a teaching skill</a>
                    <a class="btn btn-secondary btn-pill" href="learn.php">Add a learning goal</a>
                </div>
            <?php else: ?>
                <div class="mtc-grid" style="margin-top: var(--space-4);">
                    <?php foreach ($matches as $m): ?>
                        <article class="mtc-card">
                            <h3><?= e($m['name']) ?></h3>
                            <span class="tag tag-offer">Direct reciprocal match</span>

                            <p class="mtc-row-label">They can teach you</p>
                            <p>
                                <?php foreach ($m['teach_me_details'] as $d): ?>
                                    <span class="tag tag-want"><?= e($d['name']) ?> &middot; <?= e(ucfirst($d['level'])) ?><?php if (!empty($d['target_level'])): ?> &rarr; <?= e(ucfirst($d['target_level'])) ?><?php endif; ?></span>
                                    <?php if (!empty($d['priority'])): ?>
                                        <span class="mtc-priority mtc-priority-<?= e($d['priority']) ?>"><?= e(ucfirst($d['priority'])) ?> priority</span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </p>

                            <p class="mtc-row-label">You can teach them</p>
                            <p>
                                <?php foreach ($m['teach_them_details'] as $d): ?>
                                    <span class="tag tag-offer"><?= e($d['name']) ?> &middot; <?= e(ucfirst($d['level'])) ?></span>
                                    <?php if (!empty($d['their_priority'])): ?>
                                        <span class="mtc-priority mtc-priority-<?= e($d['their_priority']) ?>"><?= e(ucfirst($d['their_priority'])) ?> priority</span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>