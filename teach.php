<?php
require __DIR__ . '/includes/auth.php';

$errors = [];

$doneMessages = [
    'added'   => 'Skill added to your teaching list.',
    'updated' => 'Skill updated.',
    'removed' => 'Skill removed.',
    'status'  => 'Availability status updated.',
];
$done = $_GET['done'] ?? '';

$postAction     = '';
$addSkillId     = '';
$formLevel      = 'beginner';
$formDescription = '';
$formExperience = '';
$editPostId     = 0;

// --- Handle POST actions (status / add / edit / remove) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $postAction  = $_POST['action'] ?? '';
        $level       = $_POST['level'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $experience  = trim($_POST['experience'] ?? '');
        if ($level !== '') {
            $formLevel = $level;
        }
        $formDescription = $description;
        $formExperience  = $experience;

        if ($postAction === 'status') {
            $newStatus = $_POST['teaching_status'] ?? '';
            if (in_array($newStatus, ['available', 'not_available'], true)) {
                $stmt = $pdo->prepare('UPDATE users SET teaching_status = ? WHERE id = ?');
                $stmt->execute([$newStatus, $userId]);
            } else {
                $errors[] = 'Invalid status.';
            }
        } elseif ($postAction === 'add') {
            $addSkillId = $_POST['skill_id'] ?? '';
            $skillId    = (int) $addSkillId;
            if ($skillId <= 0) {
                $errors[] = 'Please choose a skill.';
            }
            if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
                $errors[] = 'Invalid level.';
            }
            if (mb_strlen($description, 'UTF-8') > 250) {
                $errors[] = 'Description must be 250 characters or less.';
            }
            if (mb_strlen($experience, 'UTF-8') > 255) {
                $errors[] = 'Teaching experience is too long.';
            }
            if (!$errors) {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO user_skills (user_id, skill_id, type, level, description, experience)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$userId, $skillId, 'teach', $level, $description, $experience]);
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23000') {
                        $errors[] = 'You already added this skill.';
                    } else {
                        error_log('teach add: ' . $ex->getMessage());
                        $errors[] = 'Could not add the skill. Please try again.';
                    }
                }
            }
        } elseif ($postAction === 'edit') {
            $editPostId = (int) ($_POST['id'] ?? 0);
            if ($editPostId <= 0) {
                $errors[] = 'Invalid skill.';
            }
            if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
                $errors[] = 'Invalid level.';
            }
            if (mb_strlen($description, 'UTF-8') > 250) {
                $errors[] = 'Description must be 250 characters or less.';
            }
            if (mb_strlen($experience, 'UTF-8') > 255) {
                $errors[] = 'Teaching experience is too long.';
            }
            if (!$errors) {
                $stmt = $pdo->prepare(
                    'UPDATE user_skills
                     SET level = ?, description = ?, experience = ?
                     WHERE id = ? AND user_id = ? AND type = ?'
                );
                $stmt->execute([$level, $description, $experience, $editPostId, $userId, 'teach']);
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
                $stmt->execute([$id, $userId, 'teach']);
            }
        }

        if (!$errors) {
            $doneMap = ['add' => 'added', 'edit' => 'updated', 'remove' => 'removed', 'status' => 'status'];
            header('Location: teach.php?done=' . ($doneMap[$postAction] ?? ''));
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
    error_log('teach catalogue: ' . $ex->getMessage());
    $errors[] = 'Could not load skills.';
}

// --- Fetch ALL my teaching skills (for summary counts + display) ---
$allTeachSkills = [];
try {
    $stmt = $pdo->prepare(
        'SELECT us.id, us.level, us.description, us.experience, s.name, s.category
         FROM user_skills us
         JOIN skills s ON s.id = us.skill_id
         WHERE us.user_id = ? AND us.type = ?
         ORDER BY s.name'
    );
    $stmt->execute([$userId, 'teach']);
    $allTeachSkills = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('teach list: ' . $ex->getMessage());
    $errors[] = 'Could not load your teaching skills.';
}

// --- Summary numbers (from all my skills, before filtering) ---
$totalSkills     = count($allTeachSkills);
$advancedSkills  = 0;
foreach ($allTeachSkills as $s) {
    if ($s['level'] === 'advanced') {
        $advancedSkills++;
    }
}
$categoryList = array_values(array_unique(array_column($allTeachSkills, 'category')));
sort($categoryList);
$categoryCount = count($categoryList);

// --- Search + category filter (affects display only) ---
$q          = trim($_GET['q'] ?? '');
$catFilter  = trim($_GET['category'] ?? '');
$displaySkills = array_values(array_filter($allTeachSkills, static function ($s) use ($q, $catFilter) {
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

// --- Fetch the skill being edited (only if it belongs to this user) ---
$editSkill = null;
$editId = $postAction === 'edit' ? $editPostId : (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT us.id, us.level, us.description, us.experience, s.name, s.category
         FROM user_skills us
         JOIN skills s ON s.id = us.skill_id
         WHERE us.id = ? AND us.user_id = ? AND us.type = ?'
    );
    $stmt->execute([$editId, $userId, 'teach']);
    $editSkill = $stmt->fetch() ?: null;
    if ($editSkill === null && $postAction !== 'edit') {
        $errors[] = 'That skill was not found.';
    }
}

// --- Form values for add / edit (repopulated after errors) ---
$addLevelVal = $postAction === 'add' ? $formLevel : 'beginner';
$addDescVal  = $postAction === 'add' ? $formDescription : '';
$addExpVal   = $postAction === 'add' ? $formExperience : '';
$addCatLabel = isset($skillMeta[(int) $addSkillId])
    ? 'Category: ' . $skillMeta[(int) $addSkillId]['category']
    : 'Select a skill to see its category.';

$editLevelVal = $postAction === 'edit' ? $formLevel : ($editSkill['level'] ?? 'beginner');
$editDescVal  = $postAction === 'edit' ? $formDescription : ($editSkill['description'] ?? '');
$editExpVal   = $postAction === 'edit' ? $formExperience : ($editSkill['experience'] ?? '');

// --- Fetch account info (topbar + status + preview) ---
$user = null;
try {
    $stmt = $pdo->prepare('SELECT full_name, email, created_at, teaching_status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('teach account: ' . $ex->getMessage());
}
$userStatus = $user['teaching_status'] ?? 'available';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Skills I Teach &middot; Sikne Sikaune</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=2">
    <style>
        [hidden] { display: none !important; }
        .tsx-actions-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: var(--space-4);
        }
        .tsx-status {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: var(--space-4);
            flex-wrap: wrap;
            margin-top: var(--space-5);
        }
        .tsx-status h3 { margin-bottom: 4px; }
        .tsx-status p { margin-bottom: 0; }
        .tsx-status-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .tsx-status-form select {
            padding: 10px 12px;
            border: 1px solid #D8D0CB;
            border-radius: var(--radius-sm);
            background: #FDFCFA;
            font-family: var(--font-body);
            font-size: 0.95rem;
            color: var(--brown);
        }
        .tsx-filter {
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
        .tsx-filter .form-group { margin-bottom: 0; flex: 1 1 220px; }
        .tsx-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 16px;
        }
        .tsx-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 18px;
        }
        .tsx-card h3 { margin-bottom: 6px; }
        .tsx-card p { margin-bottom: 8px; }
        .tsx-empty { color: var(--muted); font-style: italic; font-size: 0.92rem; }
        .tsx-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 14px;
        }
        .tsx-actions .btn { padding: 8px 18px; font-size: 0.9rem; }
        .tsx-count { margin-top: 4px; }
        .tsx-preview-head {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: var(--space-4);
        }
        .tsx-preview-avatar {
            width: 52px;
            height: 52px;
            font-size: 1.2rem;
        }
        .tsx-cat-label { margin-top: 6px; }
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
            <a class="active" href="teach.php">Skills I teach</a>
            <a href="learn.php">Skills I want to learn</a>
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

        <p class="kicker">Teaching</p>
        <h1>Skills I Teach</h1>
        <p class="lede">Your knowledge can be someone else's next big achievement.</p>

        <div class="tsx-actions-row">
            <button class="btn btn-primary btn-pill tsx-add-toggle" type="button">Add New Skill</button>
            <button class="btn btn-secondary btn-pill tsx-preview-toggle" type="button">Preview My Teaching Profile</button>
        </div>

        <?php if (isset($doneMessages[$done])): ?>
            <div class="alert alert-success" style="margin-top: var(--space-4);"><?= e($doneMessages[$done]) ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error" style="margin-top: var(--space-4);"><?= e($error) ?></div>
        <?php endforeach; ?>

        <!-- AVAILABILITY STATUS -->
        <section class="dashapp-card tsx-status" style="margin-top: var(--space-5);">
            <div>
                <h3>Availability</h3>
                <p>
                    <?php if ($userStatus === 'available'): ?>
                        <span class="tag tag-offer">Available for Skill Exchange</span>
                    <?php else: ?>
                        <span class="tag">Not Currently Available</span>
                    <?php endif; ?>
                </p>
            </div>
            <form class="tsx-status-form" method="post" action="teach.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="status">
                <label for="status-select" class="meta">I am</label>
                <select id="status-select" name="teaching_status">
                    <option value="available" <?= $userStatus === 'available' ? 'selected' : '' ?>>Available for Skill Exchange</option>
                    <option value="not_available" <?= $userStatus === 'not_available' ? 'selected' : '' ?>>Not Currently Available</option>
                </select>
                <button class="btn btn-primary btn-pill" type="submit">Save status</button>
            </form>
        </section>

        <!-- SUMMARY -->
        <div class="dashapp-stats">
            <div class="dashapp-stat">
                <strong><?= $totalSkills ?></strong>
                <span>Total Skills Offered</span>
            </div>
            <div class="dashapp-stat">
                <strong><?= $advancedSkills ?></strong>
                <span>Advanced Skills</span>
            </div>
            <div class="dashapp-stat">
                <strong><?= $categoryCount ?></strong>
                <span>Skill Categories</span>
            </div>
        </div>

        <!-- SEARCH + FILTER -->
        <form class="tsx-filter" method="get" action="teach.php">
            <div class="form-group">
                <label for="filter-q">Search my skills</label>
                <input id="filter-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by skill name or description...">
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
                <a class="btn btn-secondary btn-pill" href="teach.php">Clear</a>
            <?php endif; ?>
        </form>

        <!-- MY TEACHING SKILLS -->
        <section class="dashapp-panel" style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band teach">
                <h2>My Teaching Skills</h2>
                <span class="dashapp-badge"><?= $totalSkills ?></span>
            </div>
            <div class="dashapp-panel-body">
                <?php if ($totalSkills === 0): ?>
                    <div class="empty-state">
                        <h3>Your teaching journey starts here!</h3>
                        <p>Add your first skill and share what you know with the Sikne Sikaune community.</p>
                        <button class="btn btn-primary btn-pill tsx-add-toggle" type="button">Add Your First Skill</button>
                    </div>
                <?php elseif (empty($displaySkills)): ?>
                    <div class="empty-state">
                        <p>No matching skills found. Try a different search or category.</p>
                        <a class="btn btn-secondary btn-pill" href="teach.php">Clear search and filter</a>
                    </div>
                <?php else: ?>
                    <?php if ($q !== '' || $catFilter !== ''): ?>
                        <p class="meta">Showing <?= count($displaySkills) ?> of <?= $totalSkills ?> skills</p>
                    <?php endif; ?>
                    <div class="tsx-grid">
                        <?php foreach ($displaySkills as $s): ?>
                            <article class="tsx-card">
                                <h3><?= e($s['name']) ?></h3>
                                <p>
                                    <span class="tag tag-offer"><?= e($s['category']) ?></span>
                                    <span class="tag"><?= e(ucfirst($s['level'])) ?></span>
                                </p>
                                <?php if (!empty($s['description'])): ?>
                                    <p><?= e($s['description']) ?></p>
                                <?php else: ?>
                                    <p class="tsx-empty">No description yet. Click Edit to add one.</p>
                                <?php endif; ?>
                                <?php if (!empty($s['experience'])): ?>
                                    <p class="meta"><strong>Experience:</strong> <?= e($s['experience']) ?></p>
                                <?php endif; ?>
                                <div class="tsx-actions">
                                    <a class="btn btn-secondary btn-pill" href="teach.php?edit=<?= (int) $s['id'] ?>#edit">Edit</a>
                                    <form method="post" action="teach.php" onsubmit="return confirm('Remove <?= e(addslashes($s['name'])) ?> from your teaching skills? This cannot be undone.');">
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
                <h2>Preview My Teaching Profile</h2>
                <button class="btn btn-pill tsx-close" type="button" data-close="preview" style="background: var(--cream); border-color: transparent; color: var(--burgundy);">Close</button>
            </div>
            <div class="dashapp-panel-body">
                <div class="tsx-preview-head">
                    <span class="avatar tsx-preview-avatar" aria-hidden="true"><?= e(strtoupper(substr($userName ?? '?', 0, 1))) ?></span>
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
                        <p>No teaching skills yet. Add your first skill to complete your profile.</p>
                    </div>
                <?php else: ?>
                    <div class="tsx-grid">
                        <?php foreach ($allTeachSkills as $s): ?>
                            <article class="tsx-card">
                                <h3><?= e($s['name']) ?></h3>
                                <p>
                                    <span class="tag tag-offer"><?= e($s['category']) ?></span>
                                    <span class="tag"><?= e(ucfirst($s['level'])) ?></span>
                                </p>
                                <?php if (!empty($s['description'])): ?>
                                    <p><?= e($s['description']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($s['experience'])): ?>
                                    <p class="meta"><strong>Experience:</strong> <?= e($s['experience']) ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($editSkill !== null): ?>
        <!-- EDIT SKILL -->
        <section class="dashapp-panel" id="edit" style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>Edit: <?= e($editSkill['name']) ?></h2>
            </div>
            <div class="dashapp-panel-body">
                <form method="post" action="teach.php">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int) $editSkill['id'] ?>">

                    <div class="form-group">
                        <label for="edit-level">Proficiency level</label>
                        <select id="edit-level" name="level" required>
                            <option value="beginner" <?= $editLevelVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $editLevelVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $editLevelVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit-description">Description (max 250 characters)</label>
                        <textarea class="tsx-desc" id="edit-description" name="description" rows="3" maxlength="250" placeholder="What can you teach?"><?= e($editDescVal) ?></textarea>
                        <p class="tsx-count form-hint">0 / 250 characters</p>
                    </div>

                    <div class="form-group">
                        <label for="edit-experience">Teaching experience (optional)</label>
                        <input id="edit-experience" name="experience" maxlength="255" value="<?= e($editExpVal) ?>" placeholder="e.g. Helped juniors in 3 school projects">
                    </div>

                    <p class="form-hint">The skill itself cannot be changed here. To offer a different skill, remove this one and add the new skill.</p>

                    <div class="tsx-actions">
                        <button class="btn btn-primary btn-pill" type="submit">Update skill</button>
                        <a class="btn btn-secondary btn-pill" href="teach.php">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <!-- ADD NEW SKILL -->
        <section class="dashapp-panel" id="add" <?= $postAction === 'add' ? '' : 'hidden' ?> style="margin-top: var(--space-5);">
            <div class="dashapp-panel-band want">
                <h2>Add a New Skill</h2>
            </div>
            <div class="dashapp-panel-body">
                <form method="post" action="teach.php">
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
                        <p class="tsx-cat-label form-hint" id="add-category"><?= e($addCatLabel) ?></p>
                    </div>

                    <div class="form-group">
                        <label for="add-level">Proficiency level</label>
                        <select id="add-level" name="level" required>
                            <option value="beginner" <?= $addLevelVal === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                            <option value="intermediate" <?= $addLevelVal === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                            <option value="advanced" <?= $addLevelVal === 'advanced' ? 'selected' : '' ?>>Advanced</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="add-description">Description (max 250 characters)</label>
                        <textarea class="tsx-desc" id="add-description" name="description" rows="3" maxlength="250" placeholder="What exactly can you teach?"><?= e($addDescVal) ?></textarea>
                        <p class="tsx-count form-hint">0 / 250 characters</p>
                    </div>

                    <div class="form-group">
                        <label for="add-experience">Teaching experience (optional)</label>
                        <input id="add-experience" name="experience" maxlength="255" value="<?= e($addExpVal) ?>" placeholder="e.g. Helped juniors in 3 school projects">
                    </div>

                    <div class="tsx-actions">
                        <button class="btn btn-primary btn-pill" type="submit">Save Skill</button>
                        <button class="btn btn-secondary btn-pill tsx-close" type="button" data-close="add">Cancel</button>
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
    document.querySelectorAll('.tsx-add-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () { showPanel('add'); });
    });
    document.querySelectorAll('.tsx-preview-toggle').forEach(function (btn) {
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

    document.querySelectorAll('.tsx-desc').forEach(function (input) {
        var counter = input.closest('.form-group').querySelector('.tsx-count');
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