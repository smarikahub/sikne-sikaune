<?php
require __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$errors   = [];
$name     = '';
$category = '';

// Load the skill being edited.
$skill = null;
try {
    $stmt = $pdo->prepare('SELECT id, name, category FROM skills WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $skill = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('skill edit load: ' . $ex->getMessage());
}

if (!$skill) {
    $_SESSION['flash'] = [
        'type'    => 'warning',
        'message' => 'That skill was not found.',
    ];
    header('Location: skills.php');
    exit;
}

$name     = $skill['name'];
$category = $skill['category'];

$categories = [];
try {
    $categories = $pdo->query(
        'SELECT DISTINCT category FROM skills ORDER BY category'
    )->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $ex) {
    error_log('skill edit categories: ' . $ex->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $token    = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $errors[] = 'The skill name must be 2 to 60 characters.';
    }

    if (mb_strlen($category) < 2 || mb_strlen($category) > 40) {
        $errors[] = 'The category must be 2 to 40 characters.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE skills SET name = ?, category = ? WHERE id = ?');
            $stmt->execute([$name, $category, $id]);

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'The skill was updated.',
            ];

            header('Location: skills.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'Another skill already uses that name.';
            } else {
                error_log('skill edit: ' . $ex->getMessage());
                $errors[] = 'Could not update the skill. Please try again.';
            }
        }
    }
}

$activePage = 'skills';
$pageTitle  = 'Edit skill';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit skill</h1>
        <p class="text-secondary mb-0">Change the name or category of this skill.</p>
    </div>
    <a class="btn btn-outline-secondary" href="skills.php">Back to skills</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="skill-edit.php?id=<?= (int) $skill['id'] ?>" class="row g-3" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">

            <div class="col-md-6">
                <label for="name" class="form-label">Skill name</label>
                <input class="form-control" id="name" name="name" type="text"
                       maxlength="60" value="<?= e($name) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="category" class="form-label">Category</label>
                <input class="form-control" id="category" name="category" type="text"
                       maxlength="40" list="categoryList" value="<?= e($category) ?>" required>
                <datalist id="categoryList">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <div class="form-text">Pick an existing category or type a new one.</div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-burgundy" type="submit">Save changes</button>
                <a class="btn btn-outline-secondary" href="skills.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>