<?php
require __DIR__ . '/includes/auth.php';

$errors = [];

$doneMessages = [
    'added'   => 'Learning goal added to your wishlist.',
    'updated' => 'Learning goal updated.',
    'removed' => 'Learning goal removed.',
];
$done = $_GET['done'] ?? '';

$postAction       = '';
$addSkillId       = '';
$formLevel        = 'beginner';
$formTargetLevel  = 'beginner';
$formDescription  = '';
$formPriority     = '';
$editPostId       = 0;

// --- Handle POST actions (add / edit / remove) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $postAction  = $_POST['action'] ?? '';
        $level       = $_POST['level'] ?? '';
        $targetLevel = $_POST['target_level'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $priority    = trim($_POST['priority'] ?? '');
        if ($level !== '') {
            $formLevel = $level;
        }
        if ($targetLevel !== '') {
            $formTargetLevel = $targetLevel;
        }
        $formDescription = $description;
        $formPriority    = $priority;

        if ($postAction === 'add' || $postAction === 'edit') {
            if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
                $errors[] = 'Invalid current level.';
            }
            if (!in_array($targetLevel, ['beginner', 'intermediate', 'advanced'], true)) {
                $errors[] = 'Invalid target level.';
            }
            if (mb_strlen($description, 'UTF-8') > 250) {
                $errors[] = 'Learning goal must be 250 characters or less.';
            }
            if ($priority !== '' && !in_array($priority, ['low', 'medium', 'high'], true)) {
                $errors[] = 'Invalid priority.';
            }
        }

        if ($postAction === 'add') {
            $addSkillId = $_POST['skill_id'] ?? '';
            $skillId    = (int) $addSkillId;
            if ($skillId <= 0) {
                $errors[] = 'Please choose a skill.';
            }
            if (!$errors) {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO user_skills (user_id, skill_id, type, level, target_level, description, priority)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
                    $stmt->bindValue(2, $skillId, PDO::PARAM_INT);
                    $stmt->bindValue(3, 'want', PDO::PARAM_STR);
                    $stmt->bindValue(4, $level, PDO::PARAM_STR);
                    $stmt->bindValue(5, $targetLevel, PDO::PARAM_STR);
                    $stmt->bindValue(6, $description, PDO::PARAM_STR);
                    $stmt->bindValue(7, $priority === '' ? null : $priority, $priority === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
                    $stmt->execute();
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23000') {
                        $errors[] = 'You already added this skill.';
                    } else {
                        error_log('learn add: ' . $ex->getMessage());
                        $errors[] = 'Could not add the skill. Please try again.';
                    }
                }
            }
        } elseif ($postAction === 'edit') {
            $editPostId = (int) ($_POST['id'] ?? 0);
            if ($editPostId <= 0) {
                $errors[] = 'Invalid skill.';
            }
            if (!$errors) {
                $stmt = $pdo->prepare(
                    'UPDATE user_skills
                     SET level = ?, target_level = ?, description = ?, priority = ?
                     WHERE id = ? AND user_id = ? AND type = ?'
                );
                $stmt->bindValue(1, $level, PDO::PARAM_STR);
                $stmt->bindValue(2, $targetLevel, PDO::PARAM_STR);
                $stmt->bindValue(3, $description, PDO::PARAM_STR);
                $stmt->bindValue(4, $priority === '' ? null : $priority, $priority === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $stmt->bindValue(5, $editPostId, PDO::PARAM_INT);
                $stmt->bindValue(6, $userId, PDO::PARAM_INT);
                $stmt->bindValue(7, 'want', PDO::PARAM_STR);
                $stmt->execute();
                if ($stmt->rowCount() === 0) {
                    $errors[] = 'That skill was not found.';
                }
            }
        } elseif ($postAction === 'remove') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'DELETE FROM user_skills WHERE id = ? AND user_id = ? AND type = ?'
                );
                $stmt->execute([$id, $userId, 'want']);
            }
        }

        if (!$errors) {
            $doneMap = ['add' => 'added', 'edit' => 'updated', 'remove' => 'removed'];
            header('Location: learn.php?done=' . ($doneMap[$postAction] ?? ''));
            exit;
        }
    }
}

// --- Fetch catalogue (admin-managed skills) + category map for the JS ---
$allSkills = [];
$skillMeta = [];
try {
    $stmt = $pdo->query('SELECT id, name, category FROM skills ORDER BY category, name');
    foreach ($stmt->fetchAll() as $row) {
        $allSkills[$row['category']][] = $row;
        $skillMeta[(int) $row['id']] = ['name' => $row['name'], 'category' => $row['category']];
    }
} catch (PDOException $ex) {
    error_log('learn catalogue: ' . $ex->getMessage());
    $errors[] = 'Could not load skills.';
}

// --- Fetch ALL my learning goals (for summary counts + display) ---
$allWantSkills = [];
try {
    $stmt = $pdo->prepare(
        'SELECT us.id, us.level, us.target_level, us.description, us.priority, s.name, s.category
         FROM user_skills us
         JOIN skills s ON s.id = us.skill_id
         WHERE us.user_id = ? AND us.type = ?
         ORDER BY s.name'
    );
    $stmt->execute([$userId, 'want']);
    $allWantSkills = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('learn list: ' . $ex->getMessage());
    $errors[] = 'Could not load your learning goals.';
}

// --- Summary numbers (from all my goals, before filtering) ---
$totalSkills     = count($allWantSkills);
$beginnerGoals   = 0;
foreach ($allWantSkills as $s) {
    if ($s['level'] === 'beginner') {
        $beginnerGoals++;
    }
}
$categoryList = array_values(array_unique(array_column($allWantSkills, 'category')));
sort($categoryList);
$categoryCount = count($categoryList);

// --- Search + category filter (affects display only) ---
$q          = trim($_GET['q'] ?? '');
$catFilter  = trim($_GET['category'] ?? '');
$displaySkills = array_values(array_filter($allWantSkills, static function ($s) use ($q, $catFilter) {
    if ($catFilter !== '' && $s['category'] !== $catFilter) {
        return false;
    }
    if ($q !== ''
        && stripos($s['name'], $q) === false
        && stripos($s['description'] ?? '', $q) === false) {
        return false;
    }
    return true;
}));

// --- Fetch the goal being edited (only if it belongs to this user) ---
$editSkill = null;
$editId = $postAction === 'edit' ? $editPostId : (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT us.id, us.level, us.target_level, us.description, us.priority, s.name, s.category
         FROM user_skills us
         JOIN skills s ON s.id = us.skill_id
         WHERE us.id = ? AND us.user_id = ? AND us.type = ?'
    );
    $stmt->execute([$editId, $userId, 'want']);
    $editSkill = $stmt->fetch() ?: null;
    if ($editSkill === null && $postAction !== 'edit') {
        $errors[] = 'That skill was not found.';
    }
}

// --- Form values for add / edit (repopulated after errors) ---
$addLevelVal  = $postAction === 'add' ? $formLevel : 'beginner';
$addTargetVal = $postAction === 'add' ? $formTargetLevel : 'beginner';
$addDescVal   = $postAction === 'add' ? $formDescription : '';
$addPrioVal   = $postAction === 'add' ? $formPriority : '';
$addCatLabel  = isset($skillMeta[(int) $addSkillId])
    ? 'Category: ' . $skillMeta[(int) $addSkillId]['category']
    : 'Select a skill to see its category.';

$editLevelVal  = $postAction === 'edit' ? $formLevel : ($editSkill['level'] ?? 'beginner');
$editTargetVal = $postAction === 'edit' ? $formTargetLevel : ($editSkill['target_level'] ?? 'beginner');
$editDescVal   = $postAction === 'edit' ? $formDescription : ($editSkill['description'] ?? '');
$editPrioVal   = $postAction === 'edit' ? $formPriority : ($editSkill['priority'] ?? '');

// --- Fetch account info (topbar + preview) ---
$user = null;
try {
    $stmt = $pdo->prepare('SELECT full_name, email, created_at, teaching_status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('learn account: ' . $ex->getMessage());
}
$userStatus = $user['teaching_status'] ?? 'available';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Skills I Want to Learn &middot; Sikne Sikaune</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=2">
    <style>
        [hidden] { display: none !important; }
        .lrn-actions-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: var(--space-4);
        }
        .lrn-filter {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: flex-end;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px 20px;
            margin-top: var(--space-5);
        }
        .lrn-filter .form-group { margin-bottom: 0; flex: 1 1 220px; }
        .lrn-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 16px;
        }
        .lrn-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 18px;
        }
        .lrn-card h3 { margin-bottom: 6px; }
        .lrn-card p { margin-bottom: 8px; }
        .lrn-empty { color: var(--muted); font-style: italic; font-size: 0.92rem; }
        .lrn-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 14px;
        }
        .lrn-actions .btn { padding: 8px 18px; font-size: 0.9rem; }
        .lrn-count { margin-top: 4px; }
        .lrn-priority {
            display: inline-block;
            padding: 3px 10px;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            font-weight: 600;
            margin-right: var(--space-1);
            margin-bottom: var(--space-1);
            border: 1px solid transparent;
        }
        .lrn-priority-high { background: var(--burgundy); color: var(--cream); }
        .lrn-priority-medium { background: var(--pink); color: var(--cream); }
        .lrn-priority-low { background: #F3EEEB; color: #6A5654; border-color: #E8E0DB; }
        .lrn-preview-head {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: var(--space-4);
        }
        .lrn-preview-avatar {
            width: 52px;
            height: 52px;
            font-size: 1.2rem;
        }
        .lrn-cat-label { margin-top: 6px; }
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
            <a class="active" href="learn.php">Skills I want to learn</a>
            <a href="matches.php">Matches</a>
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

        <p class="kicker">Learning</p>
        <h1>Skills I Want to Learn</h1>
        <p class="lede">Every expert was once a beginner. Start learning something new.</p>

        <div class="lrn-actions-row">
            <button class="btn btn-primary btn-pill lrn-add-toggle" type="button">Add Learning Goal</button>
            <button class="btn btn-secondary btn-pill lrn-preview-toggle" type="button">Preview My Learning Profile</button>
        </div>

        <?php if (isset($doneMessages[$done])): ?>
            <div class="alert alert-success" style="margin-top: var(--space-4);"><?= e($doneMessages[$done]) ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error" style="margin-top: var(--space-4);"><?= e($error) ?></div>
        <?php endforeach; ?>

        <!-- SUMMARY -->
        <div class="dashapp-stats">
            <div class="dashapp-stat">
                <strong><?= $totalSkills ?></strong>
                <span>Total Skills Wanted</span>
            </div>
            <div class="dashapp-stat">
                <strong><?= $beginnerGoals ?></strong>
                <span>Beginner Goals</span>
            </div>
            <div class="dashapp-stat">
                <strong><?= $categoryCount ?></strong>
                <span>Skill Categories</span>
            </div>
        </div>

        <!-- SEARCH + FILTER -->
        <form class="lrn-filter" method="get" action="learn.php">
            <div class="form-group">
                <label for="filter-q">Search my goals</label>
                <input id="filter-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by skill name or goal...">
            </div>
            <div class="form-group">
                <label for="filter-category">Category</label>
                <select id="filter-category" name="category">
                    <option value="" <?= $catFilter === '' ? 'selected' : '' ?>>All categories</option>
                    <?php foreach ($categoryList as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-pill" type="submit">Filter</button>
            <?php if ($q !== '' || $catFilter !== ''): ?>
                <a class="btn btn-secondary btn-pill" href="learn.php">Clear</a>
            <?php endif; ?>
        </form>

        <!-- MY LEARNING WISHLIST -->
        <section class="dashapp-panel" style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>My Learning Wishlist</h2>
                <span class="dashapp-badge"><?= $totalSkills ?></span>
            </div>
            <div class="dashapp-panel-body">
                <?php if ($totalSkills === 0): ?>
                    <div class="empty-state">
                        <h3>Your learning journey starts here!</h3>
                        <p>Add a skill you want to learn and discover someone who can help you grow.</p>
                        <button class="btn btn-primary btn-pill lrn-add-toggle" type="button">Add Your First Learning Goal</button>
                    </div>
                <?php elseif (empty($displaySkills)): ?>
                    <div class="empty-state">
                        <p>No matching learning goals found. Try a different search or category.</p>
                        <a class="btn btn-secondary btn-pill" href="learn.php">Clear search and filter</a>
                    </div>
                <?php else: ?>
                    <?php if ($q !== '' || $catFilter !== ''): ?>
                        <p class="meta">Showing <?= count($displaySkills) ?> of <?= $totalSkills ?> goals</p>
                    <?php endif; ?>
                    <div class="lrn-grid">
                        <?php foreach ($displaySkills as $s): ?>
                            <article class="lrn-card">
                                <h3><?= e($s['name']) ?></h3>
                                <p>
                                    <span class="tag tag-offer"><?= e($s['category']) ?></span>
                                    <span class="tag">Now: <?= e(ucfirst($s['level'])) ?></span>
                                    <?php if (!empty($s['target_level'])): ?>
                                        <span class="tag tag-want">Target: <?= e(ucfirst($s['target_level'])) ?></span>
                                    <?php else: ?>
                                        <span class="tag">Target not set</span>
                                    <?php endif; ?>
                                    <?php if (!empty($s['priority'])): ?>
                                        <span class="lrn-priority lrn-priority-<?= e($s['priority']) ?>"><?= e(ucfirst($s['priority'])) ?> priority</span>
                                    <?php endif; ?>
                                </p>
                                <?php if (!empty($s['description'])): ?>
                                    <p><?= e($s['description']) ?></p>
                                <?php else: ?>
                                    <p class="lrn-empty">No learning goal written yet. Click Edit to add one.</p>
                                <?php endif; ?>
                                <div class="lrn-actions">
                                    <a class="btn btn-secondary btn-pill" href="learn.php?edit=<?= (int) $s['id'] ?>#edit">Edit</a>
                                    <form method="post" action="learn.php" onsubmit="return confirm('Remove <?= e(addslashes($s['name'])) ?> from your wishlist? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                        <button class="btn btn-secondary btn-pill" type="submit">Remove</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- PREVIEW (read-only, as other users would see it) -->
        <section class="dashapp-panel" id="preview" hidden style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>Preview My Learning Profile</h2>
                <button class="btn btn-pill lrn-close" type="button" data-close="preview" style="background: var(--cream); border-color: transparent; color: var(--burgundy);">Close</button>
            </div>
            <div class="dashapp-panel-body">
                <div class="lrn-preview-head">
                    <span class="avatar lrn-preview-avatar" aria-hidden="true"><?= e(strtoupper(substr($userName ?? '?', 0, 1))) ?></span>
                    <div>
                        <h3 style="margin-bottom: 2px;"><?= e($userName) ?></h3>
                        <p class="meta" style="margin-bottom: 0;">
                            <?php if ($userStatus === 'available'): ?>
                                <span class="tag tag-offer">Available for Skill Exchange</span>
                            <?php else: ?>
                                <span class="tag">Not Currently Available</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php if ($totalSkills === 0): ?>
                    <div class="empty-state">
                        <p>No learning goals yet. Add your first goal to complete your profile.</p>
                    </div>
                <?php else: ?>
                    <div class="lrn-grid">
                        <?php foreach ($allWantSkills as $s): ?>
                            <article class="lrn-card">
                                <h3><?= e($s['name']) ?></h3>
                                <p>
                                    <span class="tag tag-offer"><?= e($s['category']) ?></span>
                                    <span class="tag">Now: <?= e(ucfirst($s['level'])) ?></span>
                                    <?php if (!empty($s['target_level'])): ?>
                                        <span class="tag tag-want">Target: <?= e(ucfirst($s['target_level'])) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($s['priority'])): ?>
                                        <span class="lrn-priority lrn-priority-<?= e($s['priority']) ?>"><?= e(ucfirst($s['priority'])) ?> priority</span>
                                    <?php endif; ?>
                                </p>
                                <?php if (!empty($s['description'])): ?>
                                    <p><?= e($s['description']) ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($editSkill !== null): ?>
        <!-- EDIT LEARNING GOAL -->
        <section class="dashapp-panel" id="edit" style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>Edit: <?= e($editSkill['name']) ?></h2>
            </div>
            <div class="dashapp-panel-body">
                <form method="post" action="learn.php">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int) $editSkill['id'] ?>">

                    <div class="form-group">
                        <label for="edit-level">Current proficiency level</label>
                        <select id="edit-level" name="level" required>
                            <option value="beginner" <?= $editLevelVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $editLevelVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $editLevelVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit-target">Target proficiency level</label>
                        <select id="edit-target" name="target_level" required>
                            <option value="beginner" <?= $editTargetVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $editTargetVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $editTargetVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit-description">Learning goal (optional, max 250 characters)</label>
                        <textarea class="lrn-desc" id="edit-description" name="description" rows="3" maxlength="250" placeholder="Why do you want to learn this?"><?= e($editDescVal) ?></textarea>
                        <p class="lrn-count form-hint">0 / 250 characters</p>
                    </div>

                    <div class="form-group">
                        <label for="edit-priority">Learning priority (optional)</label>
                        <select id="edit-priority" name="priority">
                            <option value="" <?= $editPrioVal === '' ? 'selected' : '' ?>>No priority</option>
                            <option value="low" <?= $editPrioVal === 'low' ? 'selected' : '' ?>>Low</option>
                            <option value="medium" <?= $editPrioVal === 'medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="high" <?= $editPrioVal === 'high' ? 'selected' : '' ?>>High</option>
                        </select>
                    </div>

                    <p class="form-hint">The skill itself cannot be changed here. To want a different skill, remove this one and add the new skill.</p>

                    <div class="lrn-actions">
                        <button class="btn btn-primary btn-pill" type="submit">Update goal</button>
                        <a class="btn btn-secondary btn-pill" href="learn.php">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <!-- ADD LEARNING GOAL -->
        <section class="dashapp-panel" id="add" <?= $postAction === 'add' ? '' : 'hidden' ?> style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>Add a Learning Goal</h2>
            </div>
            <div class="dashapp-panel-body">
                <form method="post" action="learn.php">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add">

                    <div class="form-group">
                        <label for="add-skill">Skill from the catalogue</label>
                        <select id="add-skill" name="skill_id" required>
                            <option value="">Choose a skill…</option>
                            <?php foreach ($allSkills as $cat => $list): ?>
                                <optgroup label="<?= e($cat) ?>">
                                    <?php foreach ($list as $sk): ?>
                                        <option value="<?= (int) $sk['id'] ?>" <?= (string) $sk['id'] === (string) $addSkillId ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <p class="lrn-cat-label form-hint" id="add-category"><?= e($addCatLabel) ?></p>
                    </div>

                    <div class="form-group">
                        <label for="add-level">Current proficiency level</label>
                        <select id="add-level" name="level" required>
                            <option value="beginner" <?= $addLevelVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $addLevelVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $addLevelVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="add-target">Target proficiency level</label>
                        <select id="add-target" name="target_level" required>
                            <option value="beginner" <?= $addTargetVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $addTargetVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $addTargetVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="add-description">Learning goal (optional, max 250 characters)</label>
                        <textarea class="lrn-desc" id="add-description" name="description" rows="3" maxlength="250" placeholder="Why do you want to learn this?"></textarea>
                        <p class="lrn-count form-hint">0 / 250 characters</p>
                    </div>

                    <div class="form-group">
                        <label for="add-priority">Learning priority (optional)</label>
                        <select id="add-priority" name="priority">
                            <option value="" <?= $addPrioVal === '' ? 'selected' : '' ?>>No priority</option>
                            <option value="low" <?= $addPrioVal === 'low' ? 'selected' : '' ?>>Low</option>
                            <option value="medium" <?= $addPrioVal === 'medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="high" <?= $addPrioVal === 'high' ? 'selected' : '' ?>>High</option>
                        </select>
                    </div>

                    <div class="lrn-actions">
                        <button class="btn btn-primary btn-pill" type="submit">Save Skill</button>
                        <button class="btn btn-secondary btn-pill lrn-close" type="button" data-close="add">Cancel</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>

<script>
    function showPanel(id) {
        var panel = document.getElementById(id);
        if (panel) {
            panel.hidden = false;
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    document.querySelectorAll('.lrn-add-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () { showPanel('add'); });
    });
    document.querySelectorAll('.lrn-preview-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () { showPanel('preview'); });
    });
    document.querySelectorAll('[data-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById(btn.dataset.close).hidden = true;
        });
    });
    if (window.location.hash === '#add') {
        showPanel('add');
    }

    document.querySelectorAll('.lrn-desc').forEach(function (input) {
        var counter = input.closest('.form-group').querySelector('.lrn-count');
        function update() {
            counter.textContent = input.value.length + ' / 250 characters';
        }
        input.addEventListener('input', update);
        update();
    });

    var skillMeta = <?= json_encode($skillMeta) ?>;
    var addSkillSelect = document.getElementById('add-skill');
    var addCategoryLabel = document.getElementById('add-category');
    addSkillSelect.addEventListener('change', function () {
        var meta = skillMeta[addSkillSelect.value];
        addCategoryLabel.textContent = meta ? 'Category: ' + meta.category : 'Select a skill to see its category.';
    });
</script>
</body>
</html>