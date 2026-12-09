<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/logo.php';

$pageCourante = basename($_SERVER['PHP_SELF']);
$estConnecte = isset($_SESSION['id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!isset($pageTitle)) {
    $pageTitle = "Patrimoine | Monuments historiques";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header id="siteHeader" class="site-header">
    <div class="container-xl header-inner">

        <a href="index.php" class="brand-link">
            <div class="brand-mark brand-mark-emblem" aria-hidden="true">
                <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
            </div>
            <span class="brand-title brand-wordmark">Patrimoine</span>
        </a>

        <nav class="nav-desktop" aria-label="Navigation principale">
            <a href="index.php" class="nav-link <?= ($pageCourante == 'index.php') ? 'is-active' : '' ?>">Accueil</a>
            <a href="catalogue.php" class="nav-link <?= ($pageCourante == 'catalogue.php' || $pageCourante == 'fiche.php') ? 'is-active' : '' ?>">Catalogue</a>
            <a href="galerie.php" class="nav-link <?= ($pageCourante == 'galerie.php') ? 'is-active' : '' ?>">Galerie</a>
            <a href="contact.php" class="nav-link <?= ($pageCourante == 'contact.php') ? 'is-active' : '' ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <?php if ($estConnecte): ?>
                <a href="admin/dashboard.php" class="btn btn-sm btn-outline">Administration</a>
                <a href="admin/logout.php" class="btn btn-sm btn-danger-ghost">Déconnexion</a>
            <?php else: ?>
                <a href="admin/login.php" class="btn btn-sm btn-primary header-login-btn">Connexion</a>
            <?php endif; ?>
        </div>

        <!-- Bouton menu téléphone -->
        <button type="button" id="menuButton" class="menu-toggle-btn" onclick="ouvrirMenuMobile()" aria-label="Ouvrir le menu">
            <svg id="menuIcon" class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
            <svg id="menuCloseIcon" class="hidden icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6 6 18"/>
            </svg>
        </button>

    </div>

    <!-- Menu téléphone -->
    <div id="mobileMenu" class="hidden mobile-menu">
        <div class="container-xl">
            <form action="catalogue.php" method="get" class="mobile-search-form">
                <input type="search" name="recherche" placeholder="Rechercher un monument..." class="mobile-search-input">
                <button type="submit" class="mobile-search-btn" aria-label="Rechercher">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                    </svg>
                </button>
            </form>

            <div class="mobile-menu-list">
                <a href="index.php" class="mobile-link <?= ($pageCourante == 'index.php') ? 'is-active' : '' ?>">Accueil</a>
                <a href="catalogue.php" class="mobile-link <?= ($pageCourante == 'catalogue.php' || $pageCourante == 'fiche.php') ? 'is-active' : '' ?>">Catalogue</a>
                <a href="galerie.php" class="mobile-link <?= ($pageCourante == 'galerie.php') ? 'is-active' : '' ?>">Galerie</a>
                <a href="contact.php" class="mobile-link <?= ($pageCourante == 'contact.php') ? 'is-active' : '' ?>">Contact</a>

                <div class="mobile-divider"></div>

                <?php if ($estConnecte): ?>
                    <a href="admin/dashboard.php" class="mobile-link">Administration</a>
                    <a href="admin/logout.php" class="mobile-link mobile-logout">Déconnexion</a>
                <?php else: ?>
                    <a href="admin/login.php" class="mobile-cta">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<script>
function ouvrirMenuMobile() {
    var menu = document.getElementById("mobileMenu");
    var iconOuvrir = document.getElementById("menuIcon");
    var iconFermer = document.getElementById("menuCloseIcon");

    menu.classList.toggle("hidden");
    iconOuvrir.classList.toggle("hidden");
    iconFermer.classList.toggle("hidden");
}
</script>
