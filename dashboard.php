<?php
require __DIR__ . '/includes/auth.php';

$errors = [];

// --- Handle POST actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $skillId = (int) ($_POST['skill_id'] ?? 0);
            $type    = $_POST['type'] ?? '';
            $level   = $_POST['level'] ?? '';

            if (!in_array($type, ['teach', 'want'], true)) {
                $errors[] = 'Invalid skill type.';
            }
            if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
                $errors[] = 'Invalid level.';
            }
            if ($skillId <= 0) {
                $errors[] = 'Please choose a skill.';
            }

            if (!$errors) {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO user_skills (user_id, skill_id, type, level)
                         VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$userId, $skillId, $type, $level]);
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23000') {
                        $errors[] = 'You already added this skill.';
                    } else {
                        error_log('skills add: ' . $ex->getMessage());
                        $errors[] = 'Could not add the skill. Please try again.';
                    }
                }
            }
        } elseif ($action === 'remove') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                try {
                    $stmt = $pdo->prepare(
                        'DELETE FROM user_skills WHERE id = ? AND user_id = ?'
                    );
                    $stmt->execute([$id, $userId]);
                } catch (PDOException $ex) {
                    error_log('skills remove: ' . $ex->getMessage());
                    $errors[] = 'Could not remove the skill.';
                }
            }
        }
    }
}

// --- Fetch all skills grouped by category ---
$allSkills = [];
try {
    $stmt = $pdo->query('SELECT id, name, category FROM skills ORDER BY category, name');
    foreach ($stmt->fetchAll() as $row) {
        $allSkills[$row['category']][] = $row;
    }
} catch (PDOException $ex) {
    error_log('skills fetch: ' . $ex->getMessage());
    $errors[] = 'Could not load skills.';
}

// --- Fetch this user's skills ---
$teachSkills = [];
$wantSkills  = [];
try {
    $stmt = $pdo->prepare(
        'SELECT us.id, us.level, s.name, s.category
         FROM user_skills us
         JOIN skills s ON s.id = us.skill_id
         WHERE us.user_id = ? AND us.type = ?
         ORDER BY s.name'
    );
    $stmt->execute([$userId, 'teach']);
    $teachSkills = $stmt->fetchAll();

    $stmt->execute([$userId, 'want']);
    $wantSkills = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('user_skills fetch: ' . $ex->getMessage());
    $errors[] = 'Could not load your skills.';
}

// --- Fetch account info ---
$user = null;
try {
    $stmt = $pdo->prepare('SELECT full_name, email, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('dashboard: ' . $ex->getMessage());
}

// --- Match count (shared algorithm in includes/matching.php) ---
require_once __DIR__ . '/includes/matching.php';
$matchCount = 0;
try {
    $matchCount = ss_reciprocal_match_count($pdo, $userId);
} catch (PDOException $ex) {
    error_log('dashboard match count: ' . $ex->getMessage());
    $errors[] = 'Could not load your match count.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard &middot; Sikne Sikaune</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=2">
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
            <a class="active" href="#dash-top">Overview</a>
            <a href="teach.php">Skills I teach</a>
            <a href="learn.php">Skills I want to learn</a>
            <a href="matches.php">Matches</a>
            <a href="#account">Your account</a>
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

        <div class="dashapp-grid">
            <!-- CENTER -->
            <div class="dashapp-center" id="dash-top">
                <p class="kicker">Dashboard</p>
                <h1>Welcome, <?= e($userName) ?>.</h1>
                <p class="lede">Here is your skill exchange home.</p>

                <div class="dashapp-stats">
                    <div class="dashapp-stat">
                        <strong><?= count($teachSkills) ?></strong>
                        <span>Skills offered</span>
                    </div>
                    <div class="dashapp-stat">
                        <strong><?= count($wantSkills) ?></strong>
                        <span>Skills wanted</span>
                    </div>
                    <div class="dashapp-stat">
                        <strong><?= $matchCount ?></strong>
                        <span>Matches</span>
                    </div>
                </div>

                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-error"><?= e($error) ?></div>
                <?php endforeach; ?>

                <div class="dashapp-panels">
                    <!-- TEACH -->
                    <section class="dashapp-panel" id="teach">
                        <div class="dashapp-panel-band teach">
                            <h2>Skills I can teach</h2>
                            <span class="dashapp-badge"><?= count($teachSkills) ?></span>
                        </div>
                        <div class="dashapp-panel-body">
                            <?php if (empty($teachSkills)): ?>
                                <div class="empty-state">
                                    <p>You haven't added any skills to teach yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="skill-list">
                                    <?php foreach ($teachSkills as $s): ?>
                                        <span class="skill-chip skill-chip-teach">
                                            <?= e($s['name']) ?>
                                            <span class="skill-level"><?= e($s['level']) ?></span>
                                            <form method="post" action="dashboard.php" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="skill-remove" aria-label="Remove">&times;</button>
                                            </form>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <form class="add-form" method="post" action="dashboard.php">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="type" value="teach">
                                <div class="add-form-row">
                                    <select name="skill_id" required>
                                        <option value="">Choose a skill…</option>
                                        <?php foreach ($allSkills as $cat => $list): ?>
                                            <optgroup label="<?= e($cat) ?>">
                                                <?php foreach ($list as $sk): ?>
                                                    <option value="<?= (int) $sk['id'] ?>"><?= e($sk['name']) ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="level" required>
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                    <button class="btn btn-primary" type="submit">Add skill</button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- WANT -->
                    <section class="dashapp-panel" id="want">
                        <div class="dashapp-panel-band want">
                            <h2>Skills I want to learn</h2>
                            <span class="dashapp-badge"><?= count($wantSkills) ?></span>
                        </div>
                        <div class="dashapp-panel-body">
                            <?php if (empty($wantSkills)): ?>
                                <div class="empty-state">
                                    <p>You haven't added any skills to learn yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="skill-list">
                                    <?php foreach ($wantSkills as $s): ?>
                                        <span class="skill-chip skill-chip-want">
                                            <?= e($s['name']) ?>
                                            <span class="skill-level"><?= e($s['level']) ?></span>
                                            <form method="post" action="dashboard.php" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="skill-remove" aria-label="Remove">&times;</button>
                                            </form>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <form class="add-form" method="post" action="dashboard.php">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="type" value="want">
                                <div class="add-form-row">
                                    <select name="skill_id" required>
                                        <option value="">Choose a skill…</option>
                                        <?php foreach ($allSkills as $cat => $list): ?>
                                            <optgroup label="<?= e($cat) ?>">
                                                <?php foreach ($list as $sk): ?>
                                                    <option value="<?= (int) $sk['id'] ?>"><?= e($sk['name']) ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="level" required>
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                    <button class="btn btn-primary" type="submit">Add skill</button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>

                <!-- ACCOUNT -->
                <section class="dashapp-account" id="account">
                    <h2>Your account</h2>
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
                </section>
            </div>

            <!-- RIGHT RAIL -->
            <aside class="dashapp-right">
                <div class="dashapp-card">
                    <h3>At a glance</h3>
                    <div class="dashapp-glance-row">
                        <span>Skills offered</span>
                        <strong><?= count($teachSkills) ?></strong>
                    </div>
                    <div class="dashapp-glance-row">
                        <span>Skills wanted</span>
                        <strong><?= count($wantSkills) ?></strong>
                    </div>
                    <div class="dashapp-glance-row">
                        <span>Matches</span>
                        <strong><?= $matchCount ?></strong>
                    </div>
                </div>

                <div class="dashapp-card dashapp-links">
                    <h3>Quick links</h3>
                    <a href="explore.php">Explore skills</a>
                    <a href="about.php">About Sikne Sikaune</a>
                    <a href="logout.php">Log out</a>
                </div>
            </aside>
        </div>
    </div>
</div>
</body>
</html>