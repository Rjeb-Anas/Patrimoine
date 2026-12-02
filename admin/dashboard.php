<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

// Récupération des statistiques
function obtenirNombre($conn, $sql) {
    $resultat = mysqli_query($conn, $sql);

    if (!$resultat) {
        return 0;
    }

    $ligne = mysqli_fetch_assoc($resultat);
    mysqli_free_result($resultat);

    return (int)($ligne['total'] ?? 0);
}

$totalMonuments = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM monument");
$totalCategories = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM categorie");
$totalPays = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM pays");
$totalVilles = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM ville");
$totalImages = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM image");
$totalMessages = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM message");
$messagesNonLus = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM message WHERE lu = 0");

// Monuments sans aucune image
$sansImage = obtenirNombre(
    $conn,
    "SELECT COUNT(*) AS total FROM monument m
     WHERE NOT EXISTS (SELECT 1 FROM image i WHERE i.monument_id = m.id)"
);

// Répartition par catégorie
$categories = mysqli_query(
    $conn,
    "SELECT c.nom, COUNT(m.id) AS total
     FROM categorie c
     LEFT JOIN monument m ON m.categorie_id = c.id
     GROUP BY c.id, c.nom
     ORDER BY total DESC
     LIMIT 5"
);

// Derniers monuments
$monuments = mysqli_query(
    $conn,
    "SELECT
        m.id,
        m.titre,
        c.nom AS categorie,
        v.nom AS ville,
        (
            SELECT i.chemin
            FROM image i
            WHERE i.monument_id = m.id
            ORDER BY i.id DESC
            LIMIT 1
        ) AS image_principale
     FROM monument m
     LEFT JOIN categorie c ON c.id = m.categorie_id
     LEFT JOIN ville v ON v.id = m.ville_id
     ORDER BY m.id DESC
     LIMIT 5"
);

// Derniers messages
$messages = mysqli_query(
    $conn,
    "SELECT id, nom, sujet, lu, date_envoi
     FROM message
     ORDER BY date_envoi DESC
     LIMIT 5"
);

// Navigation latérale
$pageCourante = basename($_SERVER['PHP_SELF']);
$navigation = [
    ['Tableau de bord', 'dashboard.php',  'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z', 0],
    ['Monuments',       'monuments.php',  'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6', 0],
    ['Catégories',      'categories.php', 'M4 6h16M4 12h16M4 18h10', 0],
    ['Pays',            'pays.php',       'M12 3a9 9 0 100 18 9 9 0 000-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18', 0],
    ['Villes',          'villes.php',     'M4 21V8l6-3v16M10 21V11h10v10M7 11v.01M7 15v.01', 0],
    ['Images',          'images.php',     'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M9 9v.01', 0],
    ['Messages',        'messages.php',   'M4 6h16v12H4zM4 7l8 6 8-6', $messagesNonLus],
];

$cssPath = __DIR__ . '/../css/style.css';
$cssVersion = file_exists($cssPath) ? filemtime($cssPath) : time();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tableau de bord — Administration Patrimoine</title>
<script>
    // Thème appliqué avant l'affichage (évite le flash)
    (function () {
        var sombre = false;
        try {
            var t = localStorage.getItem('theme');
            sombre = t ? t === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        } catch (e) {}
        document.documentElement.classList.toggle('dark', sombre);
    })();
</script>
<link rel="icon" type="image/svg+xml" href="../images/favicon.svg">
<link rel="stylesheet" href="../css/style.css?v=<?= $cssVersion ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
</head>
<body class="theme-stone dashboard-body">

<div class="admin">

    <!-- =====================================
         BARRE LATÉRALE
    ====================================== -->
    <?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>


    <!-- =====================================
         CONTENU
    ====================================== -->
    <main class="admin-main">

        <!-- Barre supérieure -->
        <div class="admin-topbar dashboard-topbar">

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <p id="date-jour" class="admin-date"></p>
            </div>

            <a href="monuments.php" class="btn btn-sm btn-primary dashboard-cta">
                <span>Gérer les monuments</span>
                <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>
        </div>

        <div class="admin-container">

            <header class="admin-page-header dashboard-header">
                <div>
                    <h1 class="titre-serif admin-page-title dashboard-title">
                        <span>Tableau de bord</span>
                    </h1>
                    <p class="admin-page-subtitle dashboard-subtitle">
                        Suivez l'activité de la plateforme Patrimoine.
                    </p>
                </div>
                <span class="dashboard-live-pill">
                    <span class="dashboard-live-dot" aria-hidden="true"></span>
                    <span>Vue d'ensemble</span>
                </span>
            </header>

            <!-- À traiter -->
            <section class="admin-section-mb dashboard-alerts" aria-label="Éléments à traiter">
                <?php if ($messagesNonLus > 0 || $sansImage > 0): ?>
                    <div class="admin-stats-2">

                        <?php if ($messagesNonLus > 0): ?>
                            <a href="messages.php" class="alert-orange admin-card dashboard-alert-card" style="--i: 0; display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                                <div>
                                    <p style="font-weight: 600;">
                                        <?= $messagesNonLus ?> message<?= $messagesNonLus > 1 ? 's' : '' ?> non lu<?= $messagesNonLus > 1 ? 's' : '' ?>
                                    </p>
                                    <p style="font-size: 0.875rem; opacity: 0.85; margin-top: 0.125rem;">
                                        Des visiteurs attendent une réponse.
                                    </p>
                                </div>
                                <span class="dashboard-action-arrow" style="font-size: 0.875rem; font-weight: 600;">Consulter &rarr;</span>
                            </a>
                        <?php endif; ?>

                        <?php if ($sansImage > 0): ?>
                            <a href="images.php" class="stat-card-link dashboard-alert-card" style="--i: <?= $messagesNonLus > 0 ? 1 : 0 ?>; display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                                <div>
                                    <p style="font-weight: 600; color: var(--text-strong);">
                                        <?= $sansImage ?> monument<?= $sansImage > 1 ? 's' : '' ?> sans image
                                    </p>
                                    <p class="admin-muted-sm" style="margin-top: 0.125rem;">
                                        Ajoutez un visuel pour améliorer les fiches.
                                    </p>
                                </div>
                                <span class="admin-link dashboard-action-arrow" style="font-size: 0.875rem; font-weight: 600;">Ajouter &rarr;</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="admin-card admin-muted-sm dashboard-alert-card" style="--i: 0;">
                        Tout est à jour : aucun message en attente et chaque monument a une image.
                    </div>
                <?php endif; ?>
            </section>

            <!-- Statistiques -->
            <?php
            $statistiques = [
                ['label' => 'Monuments', 'total' => $totalMonuments, 'lien' => 'monuments.php'],
                ['label' => 'Catégories', 'total' => $totalCategories, 'lien' => 'categories.php'],
                ['label' => 'Pays', 'total' => $totalPays, 'lien' => 'pays.php'],
                ['label' => 'Villes', 'total' => $totalVilles, 'lien' => 'villes.php'],
                ['label' => 'Images', 'total' => $totalImages, 'lien' => 'images.php'],
                ['label' => 'Messages', 'total' => $totalMessages, 'lien' => 'messages.php']
            ];
            ?>

            <section class="admin-section-mb" aria-label="Chiffres clés">
                <div class="admin-stats-dashboard">
                    <?php foreach ($statistiques as $indexStat => $stat): ?>
                        <a href="<?= h($stat['lien']) ?>" class="stat-card-link dashboard-stat-card" style="--i: <?= $indexStat ?>;">
                            <p class="admin-muted-sm">
                                <?= h($stat['label']) ?>
                            </p>
                            <p class="titre-serif stat-card-value tabular-nums"
                               data-compteur="<?= (int)$stat['total'] ?>">
                                <?= (int)$stat['total'] ?>
                            </p>
                            <p class="stat-card-hint">
                                Ouvrir la liste <span class="dashboard-hint-arrow" aria-hidden="true">&rarr;</span>
                            </p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Activité récente -->
            <section class="admin-two-col dashboard-activity">

                <!-- Monuments -->
                <div class="admin-card admin-card-flush dashboard-panel" style="--panel-i: 0;">

                    <div class="admin-card-head">
                        <div>
                            <h2 class="titre-serif admin-card-title">Monuments récents</h2>
                            <p class="admin-muted-xs" style="margin-top: 0.125rem;">Les dernières fiches ajoutées.</p>
                        </div>
                        <a href="monuments.php" class="admin-link dashboard-action-arrow" style="font-size: 0.875rem; font-weight: 600;">
                            Tout voir
                        </a>
                    </div>

                    <div style="padding-inline: 1.25rem;">
                        <?php if ($monuments && mysqli_num_rows($monuments) > 0): ?>
                            <ul class="admin-list-divide dashboard-list">
                                <?php $idxMon = 0; while ($monument = mysqli_fetch_assoc($monuments)): ?>
                                    <li class="dashboard-list-item" style="--item-i: <?= $idxMon++ ?>; display: flex; align-items: center; gap: 1rem;">

                                        <div class="admin-thumb-sm">
                                            <?php if (!empty($monument['image_principale'])): ?>
                                                <img src="../<?= h($monument['image_principale']) ?>"
                                                     alt="<?= h($monument['titre']) ?>" loading="lazy">
                                            <?php else: ?>
                                                <span style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 10px; color: var(--text-faint); text-align: center; line-height: 1.2;">
                                                    Sans image
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div style="min-width: 0; flex: 1;">
                                            <p class="truncate" style="font-size: 0.875rem; font-weight: 600; color: var(--text-strong);">
                                                <?= h($monument['titre']) ?>
                                            </p>
                                            <p class="admin-muted-xs truncate" style="margin-top: 0.25rem;">
                                                <?= h($monument['categorie'] ?? 'Sans catégorie') ?>
                                                ·
                                                <?= h($monument['ville'] ?? 'Ville inconnue') ?>
                                            </p>
                                        </div>

                                        <a href="monuments.php?modifier=<?= (int)$monument['id'] ?>"
                                           class="admin-link dashboard-row-action" style="font-size: 0.875rem;">
                                            Modifier
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else: ?>
                            <p class="admin-muted-sm" style="padding-block: 1.5rem;">
                                Aucun monument enregistré.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Messages -->
                <div class="admin-card admin-card-flush dashboard-panel" style="--panel-i: 1;">

                    <div class="admin-card-head">
                        <div>
                            <h2 class="titre-serif admin-card-title">Messages récents</h2>
                            <p class="admin-muted-xs" style="margin-top: 0.125rem;">Les derniers messages des visiteurs.</p>
                        </div>
                        <a href="messages.php" class="admin-link dashboard-action-arrow" style="font-size: 0.875rem; font-weight: 600;">
                            Tout voir
                        </a>
                    </div>

                    <div style="padding-inline: 1.25rem;">
                        <?php if ($messages && mysqli_num_rows($messages) > 0): ?>
                            <ul class="admin-list-divide dashboard-list">
                                <?php $idxMsg = 0; while ($message = mysqli_fetch_assoc($messages)): ?>
                                    <?php $nonLu = ((int)$message['lu'] === 0); ?>
                                    <li class="dashboard-list-item" style="--item-i: <?= $idxMsg++ ?>;">
                                        <a href="messages.php?voir=<?= (int)$message['id'] ?>"
                                           class="dashboard-msg-link"
                                           style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">

                                            <div style="min-width: 0;">
                                                <p class="truncate" style="font-size: 0.875rem; <?= $nonLu ? 'font-weight: 600; color: var(--text-strong);' : 'color: var(--text-body);' ?>">
                                                    <?= h($message['sujet']) ?>
                                                </p>
                                                <p class="admin-muted-xs" style="margin-top: 0.25rem;">
                                                    <?= h($message['nom']) ?>
                                                    ·
                                                    <?= h(date('d/m/Y à H:i', strtotime($message['date_envoi']))) ?>
                                                </p>
                                            </div>

                                            <?php if ($nonLu): ?>
                                                <span class="pill-badge pill-orange dashboard-unread-pill" style="flex-shrink: 0; border-radius: var(--radius-sm);">
                                                    Non lu
                                                </span>
                                            <?php else: ?>
                                                <span class="pill-badge pill-muted" style="flex-shrink: 0; border-radius: var(--radius-sm);">
                                                    Lu
                                                </span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else: ?>
                            <p class="admin-muted-sm" style="padding-block: 1.5rem;">
                                Aucun message reçu.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Répartition -->
            <section class="admin-card dashboard-panel dashboard-distribution" style="--panel-i: 2;">

                <div style="margin-bottom: 1.5rem;">
                    <h2 class="titre-serif admin-card-title">
                        Répartition par catégorie
                    </h2>
                    <p class="admin-muted-xs" style="margin-top: 0.125rem;">
                        Nombre de monuments associés à chaque catégorie (top 5).
                    </p>
                </div>

                <?php if ($categories && mysqli_num_rows($categories) > 0): ?>

                    <?php
                    $lignesCategories = [];
                    $maxCategorie = 0;

                    while ($cat = mysqli_fetch_assoc($categories)) {
                        $lignesCategories[] = $cat;
                        $maxCategorie = max($maxCategorie, (int)$cat['total']);
                    }
                    ?>

                    <div class="contact-form-stack">
                        <?php foreach ($lignesCategories as $idxCat => $cat): ?>
                            <?php
                            $nombre = (int)$cat['total'];
                            $largeur = $maxCategorie > 0
                                ? round(($nombre / $maxCategorie) * 100, 1)
                                : 0;
                            $part = $totalMonuments > 0
                                ? round(($nombre / $totalMonuments) * 100)
                                : 0;
                            ?>
                            <div class="dashboard-bar-row" style="--bar-i: <?= $idxCat ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.5rem; gap: 0.75rem;">
                                    <span style="font-size: 0.875rem; color: var(--text-body);">
                                        <?= h($cat['nom']) ?>
                                    </span>
                                    <span class="tabular-nums" style="font-size: 0.875rem; color: var(--text-strong);">
                                        <span style="font-weight: 600;"><?= $nombre ?></span>
                                        <span style="font-size: 0.75rem; color: var(--text-faint); margin-left: 0.25rem;"><?= $part ?> %</span>
                                    </span>
                                </div>
                                <div class="progress-track"
                                     role="img" aria-label="<?= h($cat['nom']) ?> : <?= $nombre ?> monument(s)">
                                    <div class="barre"
                                         style="width: <?= $largeur ?>%; --bar-delay: <?= 120 + ($idxCat * 90) ?>ms;"
                                         data-largeur="<?= $largeur ?>"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <p class="admin-muted-sm">
                        Aucune catégorie disponible.
                    </p>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>

<script>
    (function () {
        var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Date du jour
        var d = document.getElementById('date-jour');
        if (d) {
            d.textContent = new Date().toLocaleDateString('fr-FR', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
            });
        }

        // Bascule du thème clair / sombre
        var btnTheme = document.getElementById('theme');
        if (btnTheme) {
            btnTheme.addEventListener('click', function () {
                var sombre = document.documentElement.classList.toggle('dark');
                try { localStorage.setItem('theme', sombre ? 'dark' : 'light'); } catch (e) {}
            });
        }

        if (reduit) return;

        // Compteurs animés synchronisés avec l'entrée en cascade des cartes
        var compteurs = document.querySelectorAll('[data-compteur]');
        compteurs.forEach(function (el, idx) {
            var cible = parseInt(el.getAttribute('data-compteur'), 10) || 0;
            if (cible === 0) {
                el.textContent = '0';
                return;
            }
            el.textContent = '0';
            var delai = 170 + (idx * 55);
            var debut = null;
            var duree = 880;

            setTimeout(function () {
                function pas(t) {
                    if (debut === null) debut = t;
                    var p = Math.min((t - debut) / duree, 1);
                    var ease = 1 - Math.pow(1 - p, 4);
                    el.textContent = Math.round(cible * ease).toLocaleString('fr-FR');
                    if (p < 1) {
                        requestAnimationFrame(pas);
                    } else {
                        el.textContent = cible.toLocaleString('fr-FR');
                    }
                }
                requestAnimationFrame(pas);
            }, delai);
        });

        // Barres de répartition : animation fluide à l'apparition dans le viewport
        var sectionRepartition = document.querySelector('.dashboard-distribution');
        var barres = document.querySelectorAll('.barre');
        barres.forEach(function (b) { b.style.width = '0%'; });

        function animerBarres() {
            if (sectionRepartition) {
                sectionRepartition.classList.add('is-bars-ready');
            }
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    barres.forEach(function (b) {
                        b.style.width = (b.getAttribute('data-largeur') || '0') + '%';
                    });
                });
            });
        }

        if (sectionRepartition && 'IntersectionObserver' in window) {
            var obs = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animerBarres();
                        obs.disconnect();
                    }
                });
            }, { threshold: 0.08 });
            obs.observe(sectionRepartition);
        } else {
            animerBarres();
        }
    })();
</script>

<?php
if ($categories) {
    mysqli_free_result($categories);
}

if ($monuments) {
    mysqli_free_result($monuments);
}

if ($messages) {
    mysqli_free_result($messages);
}

?>
</body>
</html>
