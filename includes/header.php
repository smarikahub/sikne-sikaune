<?php
require_once __DIR__ . '/session.php';
ss_start_session();

$activePage = $activePage ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' &middot; ' : '' ?>Sikne Sikaune</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="navbar-inner">
            <a class="brand" href="about.php">
                <img class="brand-mark" src="assets/logo.svg?v=2" alt="Sikne Sikaune logo" width="46" height="46">
                <span>
                    <span class="brand-name">Sikne Sikaune</span>
                    <span class="brand-sub">Skill exchange</span>
                </span>
            </a>

            <ul class="nav-links">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li><a class="nav-link <?= $activePage === 'explore' ? 'active' : '' ?>" href="explore.php">Explore</a></li>
                    <li><a class="nav-link <?= $activePage === 'matches' ? 'active' : '' ?>" href="matches.php">Matches</a></li>
                    <li><a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a></li>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <li><a class="nav-link" href="admin/index.php">Admin</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="index.php">Home</a></li>
                    <li><a class="nav-link <?= $activePage === 'explore' ? 'active' : '' ?>" href="explore.php">Explore</a></li>
                    <li><a class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>" href="about.php">About</a></li>
                    <li><a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="login.php">Log in</a></li>
                <?php endif; ?>
            </ul>

            <div class="nav-right">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a class="avatar" href="dashboard.php" aria-label="Profile"><?= strtoupper(substr($_SESSION['user_name'] ?? '?', 0, 1)) ?></a>
                <?php else: ?>
                    <a class="avatar" href="login.php" aria-label="Log in">?</a>
                <?php endif; ?>
            </div>
        </div>
    </header>