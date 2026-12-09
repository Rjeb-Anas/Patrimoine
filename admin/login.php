<?php
session_start();
require_once __DIR__ . '/../includes/logo.php';

if (isset($_SESSION['id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: dashboard.php");
    exit;
}

$erreur = "";
if (isset($_SESSION['erreur'])) {
    $erreur = $_SESSION['erreur'];
    unset($_SESSION['erreur']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion administrateur | Patrimoine</title>
    <link rel="icon" type="image/svg+xml" href="../images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="login-body">

<div class="login-split">

    <!-- PANNEAU GAUCHE (Présentation) -->
    <aside class="login-showcase">
        <div class="login-showcase-pattern"></div>

        <div class="login-showcase-inner">
            <a href="../index.php" class="login-showcase-brand">
                <span class="brand-mark brand-mark-emblem brand-mark-light">
                    <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                </span>
                <span class="brand-wordmark login-showcase-wordmark">Patrimoine</span>
            </a>

            <div class="login-showcase-copy">
                <div class="login-showcase-crest">
                    <?php renderPatrimoineLogoMark('login-crest-svg'); ?>
                </div>
                <p class="login-showcase-kicker">Portail de conservation numérique</p>
                <h2 class="titre-serif login-showcase-title">
                    <span class="login-title-line"><span>Préserver et valoriser</span></span>
                    <span class="login-title-line"><span>la mémoire architecturale.</span></span>
                </h2>
                <p class="login-showcase-desc">
                    Gérez l'inventaire des monuments historiques, enrichissez la galerie photo et consultez les messages des visiteurs.
                </p>

                <ul class="login-showcase-features">
                    <li>
                        <span class="login-feature-dot"></span>
                        <span>Gestion des monuments, catégories, villes et pays</span>
                    </li>
                    <li>
                        <span class="login-feature-dot"></span>
                        <span>Ajout et suppression des images</span>
                    </li>
                    <li>
                        <span class="login-feature-dot"></span>
                        <span>Suivi des messages de contact</span>
                    </li>
                </ul>
            </div>

            <div class="login-showcase-foot">
                <span>Monuments historiques du Maroc et d'Afrique</span>
                <span>&copy; <?= date('Y') ?> Patrimoine</span>
            </div>
        </div>
    </aside>

    <!-- PANNEAU DROIT (Formulaire) -->
    <div class="login-workspace">

        <header class="login-topbar">
            <a href="../index.php" class="brand-link login-mobile-brand">
                <span class="brand-mark brand-mark-emblem">
                    <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                </span>
                <span class="brand-title brand-wordmark">Patrimoine</span>
            </a>

            <div class="login-topbar-actions">
                <a href="../index.php" class="login-back-link">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m6-6-6 6 6 6"/>
                    </svg>
                    <span>Retour au site</span>
                </a>
            </div>
        </header>

        <main class="login-main">
            <div class="login-wrap">

                <div class="login-hero">
                    <span class="login-role-pill">
                        <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2Zm10-10V7a4 4 0 0 0-8 0v4"/>
                        </svg>
                        Espace d'administration
                    </span>
                    <h1 class="titre-serif login-heading">Connexion</h1>
                    <p class="login-subheading">
                        Authentifiez-vous pour accéder au tableau de bord et gérer le catalogue.
                    </p>
                </div>

                <div class="login-card">

                    <?php if ($erreur != ""): ?>
                        <div class="login-alert">
                            <span><?= htmlspecialchars($erreur) ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="traitement.php" class="login-form">
                        <div class="login-field">
                            <label for="login" class="form-label">Identifiant</label>
                            <div class="login-input-wrap">
                                <svg class="icon-sm login-input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                                </svg>
                                <input type="text" id="login" name="login" required autofocus
                                       placeholder="Nom d'utilisateur" class="admin-control login-input">
                            </div>
                        </div>

                        <div class="login-field">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="login-input-wrap">
                                <svg class="icon-sm login-input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect x="3" y="11" width="18" height="10" rx="2" stroke-width="2"/>
                                    <path stroke-linecap="round" stroke-width="2" d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                                <input type="password" id="password" name="password" required
                                       placeholder="Votre mot de passe" class="admin-control login-input">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary login-submit">
                            Se connecter &rarr;
                        </button>
                    </form>

                </div>

            </div>
        </main>

    </div>

</div>

</body>
</html>
