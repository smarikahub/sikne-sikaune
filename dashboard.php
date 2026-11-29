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

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'there';
$errors = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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
            <span class="stat-value"><?= count($teachSkills) ?></span>
            <span class="stat-label">Skills offered</span>
        </div>
        <div class="stat">
            <span class="stat-value"><?= count($wantSkills) ?></span>
            <span class="stat-label">Skills wanted</span>
        </div>
        <div class="stat">
            <span class="stat-value">0</span>
            <span class="stat-label">Matches</span>
        </div>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <!-- TEACH -->
    <section class="section">
        <h2>Skills I can teach</h2>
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
                <button class="btn btn-primary" type="submit">Add</button>
            </div>
        </form>
    </section>

    <!-- WANT -->
    <section class="section">
        <h2>Skills I want to learn</h2>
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
                <button class="btn btn-primary" type="submit">Add</button>
            </div>
        </form>
    </section>

    <!-- ACCOUNT -->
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
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>