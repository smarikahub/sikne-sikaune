<?php
require __DIR__ . '/includes/auth.php';

$skills = [];
try {
    $skills = $pdo->query(
        "SELECT s.id, s.name, s.category,
                COUNT(us.id) AS uses
         FROM skills s
         LEFT JOIN user_skills us ON us.skill_id = s.id
         GROUP BY s.id, s.name, s.category
         ORDER BY s.category, s.name"
    )->fetchAll();
} catch (PDOException $ex) {
    error_log('admin skills: ' . $ex->getMessage());
}

$activePage = 'skills';
$pageTitle  = 'Skills';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Skills</h1>
        <p class="text-secondary mb-0">Manage the skill catalogue used across the platform.</p>
    </div>
    <a class="btn btn-burgundy" href="skill-create.php">Add skill</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px;">ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th style="width:110px;">In use</th>
                    <th style="width:170px;" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($skills)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            No skills yet. Click “Add skill” to create the first one.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td class="text-secondary"><?= (int) $skill['id'] ?></td>
                            <td class="fw-semibold"><?= e($skill['name']) ?></td>
                            <td><span class="badge text-bg-light border"><?= e($skill['category']) ?></span></td>
                            <td><?= (int) $skill['uses'] ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="skill-edit.php?id=<?= (int) $skill['id'] ?>">Edit</a>

                                <form method="post" action="skill-delete.php" class="d-inline"
                                      onsubmit="return confirm('Delete this skill? It will also be removed from every user who has it.');">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>