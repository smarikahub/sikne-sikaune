<?php
$activePage = $activePage ?? '';
$pageTitle  = $pageTitle ?? 'Admin';
$flash      = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; Admin &middot; Sikne Sikaune</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --ss-burgundy: #814F54;
            --ss-dark: #44383A;
        }
        body {
            background: #f7f3f1;
        }
        .admin-navbar {
            background: var(--ss-dark);
        }
        .admin-navbar .navbar-brand {
            font-family: Georgia, "Times New Roman", serif;
            letter-spacing: 0.02em;
        }
        .admin-navbar .nav-link {
            color: #e9dedb;
        }
        .admin-navbar .nav-link:hover,
        .admin-navbar .nav-link.active {
            color: #ffffff;
        }
        .btn-burgundy {
            background: var(--ss-burgundy);
            border-color: var(--ss-burgundy);
            color: #fff;
        }
        .btn-burgundy:hover,
        .btn-burgundy:focus {
            background: #6b4045;
            border-color: #6b4045;
            color: #fff;
        }
        .card {
            border: 1px solid #eadfdb;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 600;
            color: var(--ss-dark);
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg admin-navbar" data-bs-theme="dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            Sikne Sikaune <span class="badge text-bg-light align-middle">Admin</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
                aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'skills' ? 'active' : '' ?>" href="skills.php">Skills</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>" href="users.php">Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../index.php" target="_blank" rel="noopener">View site</a>
                </li>
            </ul>
            <span class="navbar-text me-3"><?= e($_SESSION['user_name'] ?? 'Admin') ?></span>
            <a class="btn btn-sm btn-outline-light" href="logout.php">Log out</a>
        </div>
    </div>
    </nav>

<main class="container py-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>