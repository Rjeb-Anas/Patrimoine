<?php

session_start();

require_once __DIR__ . '/../includes/logo.php';

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl = preg_replace('~/admin$~', '', $scriptDir);
if ($baseUrl === '' || $baseUrl === '.') { $baseUrl = ''; }

$login = '';

$erreur = $_SESSION['erreur'] ?? '';
unset($_SESSION['erreur']);

// Redirection si administrateur déjà connecté
if (
    isset($_SESSION['id']) &&
    ($_SESSION['role'] ?? '') === 'admin'
) {
    header('Location: dashboard.php');
    exit;
}

// Version du fichier CSS
$cssPath = __DIR__ . '/../css/style.css';
$cssVersion = file_exists($cssPath) ? filemtime($cssPath) : time();

?>
<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion administrateur | Patrimoine</title>

    <link rel="icon" type="image/svg+xml" href="<?= $baseUrl ?>/images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">

    <!-- DARK MODE -->
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('theme');
                const theme = savedTheme === 'dark' || savedTheme === 'light'
                    ? savedTheme
                    : 'light';
                document.documentElement.classList.toggle('dark', theme === 'dark');
            } catch (error) {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- CSS Pure -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/css/style.css?v=<?= $cssVersion ?>">

</head>

<body class="login-body<?= $erreur !== '' ? ' login-has-error' : '' ?>">

    <div class="login-split">

        <!-- PANNEAU ÉDITORIAL GAUCHE (Desktop) -->
        <aside class="login-showcase" aria-label="Présentation de la plateforme Patrimoine">

            <div class="login-showcase-pattern" aria-hidden="true"></div>
            <div class="login-showcase-beam" aria-hidden="true"></div>

            <div class="login-showcase-inner">

                <!-- Marque -->
                <a href="<?= $baseUrl ?>/index.php" class="login-showcase-brand">
                    <span class="brand-mark brand-mark-emblem brand-mark-light" aria-hidden="true">
                        <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                    </span>
                    <span class="brand-wordmark login-showcase-wordmark">Patrimoine</span>
                </a>

                <!-- Message principal -->
                <div class="login-showcase-copy">
                    <div class="login-showcase-crest" aria-hidden="true">
                        <?php renderPatrimoineLogoMark('login-crest-svg'); ?>
                    </div>
                    <p class="login-showcase-kicker">Portail de conservation numérique</p>
                    <h2 class="titre-serif login-showcase-title">
                        <span class="login-title-line"><span>Préserver et valoriser</span></span>
                        <span class="login-title-line"><span>la mémoire architecturale.</span></span>
                    </h2>
                    <p class="login-showcase-desc">
                        Pilotez l'inventaire des monuments historiques, enrichissez les galeries photographiques et répondez aux visiteurs depuis un espace centralisé.
                    </p>

                    <ul class="login-showcase-features">
                        <li>
                            <span class="login-feature-dot" aria-hidden="true"></span>
                            <span>Gestion complète des monuments, villes et pays</span>
                        </li>
                        <li>
                            <span class="login-feature-dot" aria-hidden="true"></span>
                            <span>Modération des galeries et fiches détaillées</span>
                        </li>
                        <li>
                            <span class="login-feature-dot" aria-hidden="true"></span>
                            <span>Suivi centralisé des messages de contact</span>
                        </li>
                    </ul>
                </div>

                <!-- Pied du panneau -->
                <div class="login-showcase-foot">
                    <span>Monuments historiques du Maroc et d'Afrique</span>
                    <span>&copy; <?= date('Y') ?> Patrimoine</span>
                </div>

            </div>

        </aside>

        <!-- PANNEAU DE CONNEXION DROIT -->
        <div class="login-workspace">

            <!-- Barre supérieure -->
            <header class="login-topbar">

                <a href="<?= $baseUrl ?>/index.php" class="brand-link login-mobile-brand">
                    <span class="brand-mark brand-mark-emblem" aria-hidden="true">
                        <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                    </span>
                    <span class="brand-title brand-wordmark">Patrimoine</span>
                </a>

                <div class="login-topbar-actions">
                    <a href="<?= $baseUrl ?>/index.php" class="login-back-link">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m6-6-6 6 6 6"/>
                        </svg>
                        <span>Retour au site</span>
                    </a>

                    <button
                        id="themeToggle"
                        type="button"
                        class="icon-btn"
                        aria-label="Changer le thème">
                        <svg id="sunIcon" class="hidden icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="4" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
                        </svg>
                        <svg id="moonIcon" class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
                        </svg>
                    </button>
                </div>

            </header>

            <!-- Formulaire centré -->
            <main class="login-main">

                <div class="login-wrap">

                    <div class="login-hero">
                        <span class="login-role-pill">
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2Zm10-10V7a4 4 0 0 0-8 0v4"/>
                            </svg>
                            Espace d'administration
                        </span>

                        <h1 class="titre-serif login-heading">
                            Connexion
                        </h1>

                        <p class="login-subheading">
                            Authentifiez-vous pour accéder au tableau de bord et gérer le catalogue.
                        </p>
                    </div>

                    <div class="login-card">
                        <div class="login-card-beam" aria-hidden="true"></div>

                        <?php if ($erreur !== ''): ?>
                            <div class="login-alert" role="alert">
                                <svg class="icon-md login-alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke-width="2"/>
                                    <path stroke-linecap="round" stroke-width="2" d="M12 8v5m0 3.5h.01"/>
                                </svg>
                                <span><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="traitement.php" id="loginForm" class="login-form">

                            <!-- IDENTIFIANT -->
                            <div class="login-field">
                                <label for="login" class="form-label">Identifiant</label>
                                <div class="login-input-wrap">
                                    <svg class="icon-sm login-input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                                    </svg>
                                    <input
                                        type="text"
                                        id="login"
                                        name="login"
                                        value="<?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="Nom d'utilisateur"
                                        autocomplete="username"
                                        required
                                        autofocus
                                        class="admin-control login-input"
                                    >
                                </div>
                            </div>

                            <!-- MOT DE PASSE -->
                            <div class="login-field">
                                <label for="password" class="form-label">Mot de passe</label>
                                <div class="login-input-wrap password-field-wrap">
                                    <svg class="icon-sm login-input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3" y="11" width="18" height="10" rx="2" stroke-width="2"/>
                                        <path stroke-linecap="round" stroke-width="2" d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="••••••••••••"
                                        autocomplete="current-password"
                                        required
                                        class="admin-control login-input password-input"
                                    >
                                    <button
                                        type="button"
                                        id="togglePassword"
                                        class="password-toggle-btn"
                                        aria-label="Afficher le mot de passe"
                                        aria-pressed="false">
                                        <svg id="eyeOpenIcon" class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z"/>
                                        </svg>
                                        <svg id="eyeClosedIcon" class="hidden icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.58 10.58a2 2 0 0 0 2.83 2.83M9.88 5.09A9.77 9.77 0 0 1 12 5c6 0 9.5 7 9.5 7a16.8 16.8 0 0 1-3.36 4.35M6.61 6.61A16.7 16.7 0 0 0 2.5 12s3.5 7 9.5 7a9.7 9.7 0 0 0 4.39-1.05"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- BOUTON CONNEXION -->
                            <button type="submit" id="loginSubmitBtn" class="btn btn-primary btn-block login-submit-btn">
                                <span>Se connecter</span>
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                </svg>
                            </button>

                        </form>

                    </div>

                    <p class="login-security-note">
                        <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>
                        </svg>
                        <span>Accès réservé aux administrateurs autorisés.</span>
                    </p>

                </div>

            </main>

            <footer class="login-mobile-copy">
                &copy; <?= date('Y') ?> Patrimoine. Tous droits réservés.
            </footer>

        </div>

    </div>

    <!-- JAVASCRIPT -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const html = document.documentElement;
            const themeToggle = document.getElementById('themeToggle');
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');

            function updateThemeIcon() {
                const isDark = html.classList.contains('dark');
                sunIcon?.classList.toggle('hidden', !isDark);
                moonIcon?.classList.toggle('hidden', isDark);
                themeToggle?.setAttribute('aria-label', isDark ? 'Passer au mode clair' : 'Activer le mode sombre');
            }

            themeToggle?.addEventListener('click', function () {
                const isDark = html.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
                updateThemeIcon();
            });
            updateThemeIcon();

            // Afficher / masquer le mot de passe
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeOpenIcon = document.getElementById('eyeOpenIcon');
            const eyeClosedIcon = document.getElementById('eyeClosedIcon');

            togglePassword?.addEventListener('click', function () {
                if (!passwordInput) return;
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeOpenIcon?.classList.toggle('hidden', isHidden);
                eyeClosedIcon?.classList.toggle('hidden', !isHidden);
                togglePassword.setAttribute('aria-pressed', String(isHidden));
                togglePassword.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            });

            // Retour visuel lors de l'envoi
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('loginSubmitBtn');
            loginForm?.addEventListener('submit', function () {
                if (!submitBtn) return;
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                const label = submitBtn.querySelector('span');
                if (label) label.textContent = 'Connexion en cours…';
            });
        });
    </script>

</body>
</html>
