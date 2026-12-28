<?php
$registered = isset($_GET['registered']);
$activePage = 'home';
$pageTitle  = 'Skill exchange';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <?php if ($registered): ?>
        <div class="alert alert-success">Your account has been created. Please log in below.</div>
    <?php endif; ?>

    <!-- 01 / HERO -->
    <section class="hero hero-split">
        <div class="hero-copy">
            <p class="brand-eyebrow">Sikne Sikaune</p>
            <p class="kicker">01 / A place to exchange skills</p>
            <h1>You know something.<br><span class="accent">Someone else wants to learn it.</span></h1>
            <p class="supporting">Why not learn from each other?</p>
            <p class="lede">
                Sikne Sikaune brings students together to teach what they know and learn something
                new in return. Find people with skills that match your interests and explore
                opportunities to exchange knowledge.
            </p>

            <div class="hero-actions">
                <a class="btn btn-primary btn-pill" href="login.php">Log in</a>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <span class="exchange-tag offer">Canva</span>
                <span class="exchange-arrow">↔</span>
                <span class="exchange-tag want">Excel</span>
            </div>
            <p class="exchange-caption">Two students, swapping an hour.</p>
        </div>

        <div class="hero-media">
            <img src="assets/hero-user.jpg" alt="A student learning with another student over a video call on a laptop" width="1000" height="667">
        </div>
    </section>

    <!-- 02 / ABOUT -->
    <section class="section">
        <p class="kicker">02 / The idea</p>
        <h2>Learning doesn't always have to happen in a classroom.</h2>
        <p class="lede">
            Students have different skills, interests and experiences. Some know things that
            others want to learn. Sikne Sikaune provides a space where students can connect
            and exchange those skills without paying for classes.
        </p>
    </section>

    <!-- 03 / HOW IT WORKS -->
    <section class="section">
        <p class="kicker">03 / How it works</p>
        <h2>A simple way to learn from each other.</h2>
        <ol class="steps">
            <li class="step">
                <span class="step-num">01</span>
                <div>
                    <strong>Add your skills.</strong>
                    <span>List the skills you can teach and the skills you want to learn.</span>
                </div>
            </li>
            <li class="step">
                <span class="step-num">02</span>
                <div>
                    <strong>Choose your levels.</strong>
                    <span>Select your current skill level and your target learning level.</span>
                </div>
            </li>
            <li class="step">
                <span class="step-num">03</span>
                <div>
                    <strong>Set your availability.</strong>
                    <span>Mark yourself as available or not currently available for skill exchange.</span>
                </div>
            </li>
            <li class="step">
                <span class="step-num">04</span>
                <div>
                    <strong>Explore matches.</strong>
                    <span>View people who want a skill you teach and can teach a skill you want.</span>
                </div>
            </li>
        </ol>
    </section>

    <!-- 04 / WHY EXCHANGE -->
    <section class="section">
        <p class="kicker">04 / Why it matters</p>
        <h2>Everyone has something worth sharing.</h2>
        <p class="lede">
            You don't need to be an expert to have something useful to teach. A skill you have
            already learned might be exactly what another student wants to learn. Through skill
            exchange, students get an opportunity to share knowledge and learn from one another.
        </p>
        <div class="example-cards">
            <p class="example-card"><strong>Canva</strong> for Excel</p>
            <p class="example-card"><strong>English</strong> for Python</p>
            <p class="example-card"><strong>Photography</strong> for public speaking</p>
            <p class="example-card"><strong>Mathematics</strong> for video editing</p>
        </div>
    </section>

    <!-- 05 / FINAL -->
    <section class="section final">
        <h2>Start with what you know.</h2>
        <p class="lede">
            Explore a different way of learning, where students help students and knowledge
            goes both ways.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-pill" href="login.php">Log in</a>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>