<?php
/**
 * Shared top navigation bar for dbGENVOC pages.
 */
?>
<nav class="navbar navbar-expand-lg navbar-light fixed-top dbgenvoc-navbar">
    <a class="navbar-brand font-weight-bold dbgenvoc-brand" href="/dbgenvoc/">
        <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="dbGENVOC logo" class="dbgenvoc-logo">
    </a>

    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar" aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="collapsibleNavbar">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link font-weight-bold" href="/dbgenvoc/">Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" href="/dbgenvoc/help.php">Help</a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" href="/dbgenvoc/contact.php">Contact Us</a>
            </li>
            <?php if (!empty($_SESSION["loggedin"])): ?>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" href="/dbgenvoc/auth/logout.php"><b><?php echo htmlspecialchars($_SESSION["username"]); ?></b> log out</a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <a class="navbar-brand nibmg-brand ml-2" href="https://www.nibmg.ac.in" target="_blank" rel="noopener">
        <img src="/dbgenvoc/assets/img/nibmg.png" alt="NIBMG logo" class="nibmg-logo">
    </a>
</nav>
