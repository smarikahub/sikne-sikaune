<?php
// Home page for Sikne Sikaune - a skill exchange platform.
require_once __DIR__ . '/config/db.php';

// Small test query so we know PHP + MySQL are talking to each other.
$dbStatus = 'not connected';
if ($pdo instanceof PDO) {
    try {
        $pdo->query('SELECT 1');
        $dbStatus = 'connected';
    } catch (Exception $e) {
        $dbStatus = 'not connected';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sikne Sikaune | Skill Exchange Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <h1>Sikne Sikaune</h1>
        <p class="tagline">Learn a skill. Teach a skill.</p>
    </header>

    <main class="container">
        <section class="card">
            <h2>Welcome</h2>
            <p>
                Sikne Sikaune is a platform where people exchange skills instead of money.
                Teach what you know, learn what you don't.
            </p>
            <p id="greeting" class="greeting"></p>
        </section>

        <section class="card">
            <h2>Project status</h2>
            <ul class="status-list">
                <li>PHP: <strong>working</strong> (version <?php echo PHP_VERSION; ?>)</li>
                <li>Database: <strong><?php echo htmlspecialchars($dbStatus); ?></strong></li>
                <li>Server: <strong>Apache via XAMPP</strong></li>
            </ul>
            <?php if ($dbError): ?>
                <p class="hint">Setup note: <?php echo htmlspecialchars($dbError); ?></p>
            <?php endif; ?>
        </section>
    </main>

    <footer class="site-footer">
        <p>Beginner project &mdash; <?php echo date('Y'); ?></p>
    </footer>

    <script src="js/app.js"></script>
</body>
</html>
