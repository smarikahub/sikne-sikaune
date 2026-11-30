<?php
$activePage = 'about';
$pageTitle  = 'About';
require __DIR__ . '/includes/header.php';
?>
<main class="page page-narrow">
    <section class="hero" style="padding-bottom: var(--space-5);">
        <p class="kicker">About</p>
        <h1>Sikne Sikaune</h1>
        <p class="lede">
            A small platform where students teach what they know and learn something
            new in return.
        </p>
    </section>

    <section class="section">
        <h2>The idea</h2>
        <p>
            Students have different skills, interests and experiences. Some know things that
            others want to learn. Sikne Sikaune provides a space where students can connect
            and exchange those skills without paying for classes.
        </p>
        <p>
            You don't need to be an expert to have something worth teaching. A skill you have
            already learned might be exactly what another student wants to learn.
        </p>
    </section>

    <section class="section">
        <h2>Built with</h2>
        <p class="meta">PHP 8.2 · MySQL 8.4 · Apache · XAMPP · DM Sans</p>
    </section>

    <section class="section">
        <a class="btn btn-secondary" href="index.php">← Back to home</a>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>