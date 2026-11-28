<?php
$registered = isset($_GET['registered']);
$activePage = 'home';
$pageTitle  = 'Skill exchange';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <?php if ($registered): ?>
        <div class="alert alert-success">Your account has been created. Pin your first skill.</div>
    <?php endif; ?>

    <section class="hero">
        <p class="kicker">01 / The idea</p>
        <h1>Teach what you know.<br>Learn what you need.</h1>
        <p class="lede">
            A noticeboard for students. Pin a skill you can teach, pin a skill you want to learn,
            and swap an hour for an hour. No money.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="register.php">Create your account</a>
        </div>
        <p class="margin-note">Example: Canva for Excel. Guitar for Python. Nepali for statistics.</p>
    </section>

    <section class="section">
        <p class="kicker">02 / How it works</p>
        <h2>Three steps</h2>
        <ol class="steps">
            <li class="step">
                <span class="step-num">1</span>
                <div>
                    <strong>Pin your skills.</strong>
                    <span>Add what you can teach and what you want to learn, with a level.</span>
                </div>
            </li>
            <li class="step">
                <span class="step-num">2</span>
                <div>
                    <strong>Mark your free time.</strong>
                    <span>The board only shows people who share a slot.</span>
                </div>
            </li>
            <li class="step">
                <span class="step-num">3</span>
                <div>
                    <strong>Swap.</strong>
                    <span>Both sides gain something, so the exchange is fair.</span>
                </div>
            </li>
        </ol>
    </section>

    <section class="section">
        <p class="kicker">03 / Why exchange</p>
        <h2>Students already know things</h2>
        <p>
            Most students already know something another student needs. A designer wants Excel.
            An Excel user wants design. If they can find each other, both learn without paying for a class.
        </p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>