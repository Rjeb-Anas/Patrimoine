<?php
require_once __DIR__ . '/logo.php';
$pageCourante = basename($_SERVER['PHP_SELF']);

// Compter les messages non lus
$resMsg = mysqli_query($conn, "SELECT COUNT(*) AS total FROM message WHERE lu = 0");
$ligneMsg = mysqli_fetch_array($resMsg, MYSQLI_ASSOC);
$messagesNonLus = $ligneMsg ? $ligneMsg['total'] : 0;
?>

<aside id="menu" class="admin-sidebar">
    <div class="admin-sidebar-head">
        <a href="../index.php" class="admin-sidebar-brand">
            <span class="admin-logo-mark" aria-hidden="true">
                <?php renderPatrimoineLogoMark('admin-logo-svg'); ?>
            </span>
            <span class="admin-brand-text">
                <span class="admin-logo-full brand-wordmark">Patrimoine</span>
                <span class="admin-sidebar-sub">Administration</span>
            </span>
        </a>
    </div>

    <nav class="admin-nav">
        <p class="admin-nav-heading">Navigation</p>
        <a href="dashboard.php" class="admin-nav-link <?= ($pageCourante == 'dashboard.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Tableau de bord</span>
        </a>
        <a href="monuments.php" class="admin-nav-link <?= ($pageCourante == 'monuments.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Monuments</span>
        </a>
        <a href="categories.php" class="admin-nav-link <?= ($pageCourante == 'categories.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Catégories</span>
        </a>
        <a href="pays.php" class="admin-nav-link <?= ($pageCourante == 'pays.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Pays</span>
        </a>
        <a href="villes.php" class="admin-nav-link <?= ($pageCourante == 'villes.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Villes</span>
        </a>
        <a href="images.php" class="admin-nav-link <?= ($pageCourante == 'images.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Images</span>
        </a>
        <a href="messages.php" class="admin-nav-link <?= ($pageCourante == 'messages.php') ? 'is-active' : '' ?>">
            <span class="admin-nav-label">Messages (<?= $messagesNonLus ?>)</span>
        </a>
    </nav>

    <div class="admin-sidebar-foot">
        <a href="../index.php" class="admin-nav-link admin-nav-external">
            <span class="admin-nav-label">Voir le site</span>
        </a>
        <a href="logout.php" class="admin-nav-link admin-nav-logout">
            <span class="admin-nav-label">Déconnexion</span>
        </a>
    </div>
</aside>
