<?php

// ============================================
// INITIALISATION
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/logo.php';

$currentPage = basename($_SERVER['PHP_SELF']);

$isLoggedIn = isset($_SESSION['id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';

$userName = $_SESSION['login'] ?? 'Utilisateur';

// Détection automatique du dossier racine du projet (fonctionne aussi dans /admin).
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl = preg_replace('~/admin$~', '', $scriptDir);
if ($baseUrl === '' || $baseUrl === '.') { $baseUrl = ''; }

$pageTitle = $pageTitle ?? 'Patrimoine | Monuments historiques';

$cssPath = __DIR__ . '/../css/style.css';
$cssVersion = file_exists($cssPath) ? filemtime($cssPath) : time();
?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= $baseUrl ?>/images/favicon.svg">

    <!-- Polices -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">

    <!-- Appliquer le thème avant le chargement de la page -->
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('theme');

                const theme = savedTheme === 'dark' || savedTheme === 'light'
                    ? savedTheme
                    : 'light';

                document.documentElement.classList.toggle(
                    'dark',
                    theme === 'dark'
                );
            } catch (error) {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- CSS Pure -->
    <link
        rel="stylesheet"
        href="<?= $baseUrl ?>/css/style.css?v=<?= $cssVersion ?>"
    >

</head>

<body>

<!-- ============================================ -->
<!-- HEADER -->
<!-- ============================================ -->

<header id="siteHeader" class="site-header">
    <div class="container-xl header-inner">

        <!-- Logo -->
        <a href="<?= $baseUrl ?>/index.php" class="brand-link">
            <div class="brand-mark brand-mark-emblem" aria-hidden="true">
                <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
            </div>
            <span class="brand-title brand-wordmark">Patrimoine</span>
        </a>

        <!-- Navigation desktop -->
        <nav class="nav-desktop" aria-label="Navigation principale">
            <a href="<?= $baseUrl ?>/index.php"    class="nav-link <?= $currentPage === 'index.php' ? 'is-active' : '' ?>" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Accueil</a>
            <a href="<?= $baseUrl ?>/catalogue.php" class="nav-link <?= ($currentPage === 'catalogue.php' || $currentPage === 'fiche.php') ? 'is-active' : '' ?>" <?= $currentPage === 'catalogue.php' ? 'aria-current="page"' : '' ?>>Catalogue</a>
            <a href="<?= $baseUrl ?>/galerie.php"  class="nav-link <?= $currentPage === 'galerie.php'  ? 'is-active' : '' ?>" <?= $currentPage === 'galerie.php'  ? 'aria-current="page"' : '' ?>>Galerie</a>
            <a href="<?= $baseUrl ?>/contact.php"  class="nav-link <?= $currentPage === 'contact.php'  ? 'is-active' : '' ?>" <?= $currentPage === 'contact.php'  ? 'aria-current="page"' : '' ?>>Contact</a>
        </nav>

        <!-- Actions desktop -->
        <div class="header-actions">

            <!-- Recherche -->
            <button type="button" id="headerSearchToggle" class="icon-btn" aria-label="Rechercher" aria-expanded="false" aria-controls="headerSearchBar">
                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" stroke-width="2"/>
                    <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                </svg>
            </button>

            <!-- Thème -->
            <button type="button" id="themeToggle" class="icon-btn" aria-label="Changer le thème">
                <svg id="sunIcon" class="hidden icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="4" stroke-width="2"/>
                    <path stroke-width="2" stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
                </svg>
                <svg id="moonIcon" class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
                </svg>
            </button>

            <span class="header-sep" aria-hidden="true"></span>

            <!-- Compte -->
            <?php if ($isAdmin): ?>
                <a href="<?= $baseUrl ?>/admin/dashboard.php" class="admin-pill" title="Administration">
                    <div class="admin-avatar"><?= e(strtoupper(substr($userName, 0, 1))) ?></div>
                    <div class="admin-pill-meta">
                        <span class="admin-username"><?= e($userName) ?></span>
                        <span class="admin-role-tag">Admin</span>
                    </div>
                </a>
                <a href="<?= $baseUrl ?>/admin/logout.php" class="btn btn-sm btn-danger-ghost header-logout-btn" title="Déconnexion">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>
                    </svg>
                    <span>Déconnexion</span>
                </a>
            <?php else: ?>
                <a href="<?= $baseUrl ?>/admin/login.php" class="btn btn-sm btn-primary header-login-btn">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5m5 5H3"/>
                    </svg>
                    <span>Connexion</span>
                </a>
            <?php endif; ?>

        </div>

        <!-- Menu mobile toggle -->
        <button type="button" id="menuButton" class="menu-toggle-btn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobileMenu">
            <svg id="menuIcon" class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
            <svg id="menuCloseIcon" class="hidden icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6 6 18"/>
            </svg>
        </button>

    </div>

    <!-- Barre de recherche -->
    <div id="headerSearchBar" class="hidden header-search-bar">
        <div class="container-xl">
            <form action="<?= $baseUrl ?>/catalogue.php" method="get" role="search" class="header-search-form">
                <label for="headerSearchInput" class="sr-only">Rechercher un monument</label>
                <svg class="icon-md header-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke-width="2"/>
                    <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                </svg>
                <input id="headerSearchInput" type="search" name="recherche" placeholder="Rechercher un monument, une ville…" class="header-search-input">
                <button type="submit" class="btn btn-sm btn-primary">Rechercher</button>
                <button type="button" id="headerSearchClose" class="icon-btn" aria-label="Fermer">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <!-- Menu mobile -->
    <div id="mobileMenu" class="hidden mobile-menu">
        <div class="container-xl">
            <form action="<?= $baseUrl ?>/catalogue.php" method="get" role="search" class="mobile-search-form">
                <label for="mobileSearchInput" class="sr-only">Rechercher</label>
                <input id="mobileSearchInput" type="search" name="recherche" placeholder="Rechercher un monument…" class="mobile-search-input">
                <button type="submit" class="mobile-search-btn" aria-label="Rechercher">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                    </svg>
                </button>
            </form>

            <div class="mobile-menu-list">
                <a href="<?= $baseUrl ?>/index.php"    class="mobile-link <?= $currentPage === 'index.php' ? 'is-active' : '' ?>" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Accueil</a>
                <a href="<?= $baseUrl ?>/catalogue.php" class="mobile-link <?= ($currentPage === 'catalogue.php' || $currentPage === 'fiche.php') ? 'is-active' : '' ?>">Catalogue</a>
                <a href="<?= $baseUrl ?>/galerie.php"  class="mobile-link <?= $currentPage === 'galerie.php'  ? 'is-active' : '' ?>">Galerie</a>
                <a href="<?= $baseUrl ?>/contact.php"  class="mobile-link <?= $currentPage === 'contact.php'  ? 'is-active' : '' ?>">Contact</a>

                <div class="mobile-divider"></div>

                <button type="button" id="themeToggleMobile" class="mobile-link mobile-theme-btn">
                    <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
                    </svg>
                    <span id="mobileThemeLabel">Passer au mode sombre</span>
                </button>

                <?php if ($isAdmin): ?>
                    <a href="<?= $baseUrl ?>/admin/dashboard.php" class="mobile-link mobile-admin-link">
                        <span class="admin-avatar admin-avatar-sm"><?= e(strtoupper(substr($userName, 0, 1))) ?></span>
                        <span>Administration : <?= e($userName) ?></span>
                    </a>
                    <a href="<?= $baseUrl ?>/admin/logout.php" class="mobile-link mobile-logout">Déconnexion</a>
                <?php else: ?>
                    <a href="<?= $baseUrl ?>/admin/login.php" class="mobile-cta">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

</header>

<!-- CONTENU -->
