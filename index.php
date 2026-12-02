<?php

require_once __DIR__ . '/includes/config.php';

// =====================================
// STATISTIQUES
// =====================================

function compter($conn, $table): int
{
    $tables = ['monument', 'categorie', 'ville', 'pays'];

    if (!in_array($table, $tables, true)) {
        return 0;
    }

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM `$table`"
    );

    if (!$result) {
        return 0;
    }

    return (int) mysqli_fetch_assoc($result)['total'];
}

$totalMonuments = compter($conn, 'monument');
$totalCategories = compter($conn, 'categorie');
$totalVilles = compter($conn, 'ville');
$totalPays = compter($conn, 'pays');

// =====================================
// CATÉGORIES
// =====================================

$sqlCategories = "
    SELECT
        c.id,
        c.nom,
        c.description,
        COUNT(m.id) AS total
    FROM categorie c
    LEFT JOIN monument m ON m.categorie_id = c.id
    GROUP BY c.id, c.nom, c.description
    ORDER BY c.nom ASC
    LIMIT 4
";

$resultCategories = mysqli_query($conn, $sqlCategories);

// =====================================
// DERNIERS MONUMENTS
// =====================================

$sqlMonuments = "
    SELECT
        m.id,
        m.titre,
        m.description,
        c.nom AS categorie,
        v.nom AS ville,
        p.nom AS pays,
        (
            SELECT i.chemin
            FROM image i
            WHERE i.monument_id = m.id
            ORDER BY i.id ASC
            LIMIT 1
        ) AS image
    FROM monument m
    LEFT JOIN categorie c ON m.categorie_id = c.id
    LEFT JOIN ville v ON m.ville_id = v.id
    LEFT JOIN pays p ON v.pays_id = p.id
    ORDER BY m.id DESC
    LIMIT 6
";

$resultMonuments = mysqli_query($conn, $sqlMonuments);

// Utilisé uniquement pour l'affichage (le monument en vedette du hero + la grille)
$monuments = $resultMonuments ? mysqli_fetch_all($resultMonuments, MYSQLI_ASSOC) : [];
$vedette = $monuments[0] ?? null;
$cats = array_values(array_unique(array_filter(array_column($monuments, 'categorie'))));

// =====================================
// VILLES LES PLUS RICHES
// =====================================

$sqlVilles = "
    SELECT v.id, v.nom, p.nom AS pays, COUNT(m.id) AS total
    FROM ville v
    LEFT JOIN pays p ON v.pays_id = p.id
    LEFT JOIN monument m ON m.ville_id = v.id
    GROUP BY v.id, v.nom, p.nom
    HAVING total > 0
    ORDER BY total DESC, v.nom ASC
    LIMIT 6
";
$resultVilles = mysqli_query($conn, $sqlVilles);

// =====================================
// HEADER
// =====================================

require_once __DIR__ . '/includes/header.php';

?>

<!-- OUVERTURE MODERNE CINÉMATIQUE (index.php) -->
<div id="homeLoader" class="home-loader" aria-hidden="true">
    <div class="home-loader-inner">
        <div class="home-loader-mark">
            <?php renderPatrimoineLogoMark('home-loader-svg'); ?>
        </div>
        <div class="home-loader-brand">
            <span class="brand-wordmark home-loader-wordmark">Patrimoine</span>
            <span class="home-loader-tagline">Architecture &amp; Mémoire</span>
        </div>
        <div class="home-loader-meter">
            <div class="home-loader-track">
                <div id="homeLoaderBar" class="home-loader-bar"></div>
            </div>
            <div class="home-loader-meta">
                <span>Collection historique</span>
                <span id="homeLoaderPct" class="home-loader-pct tabular-nums">00%</span>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        var root = document.documentElement;
        var loader = document.getElementById('homeLoader');
        var pctEl = document.getElementById('homeLoaderPct');
        var barEl = document.getElementById('homeLoaderBar');
        if (!loader) return;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            loader.remove();
            return;
        }

        root.classList.add('home-intro-pending');

        var finished = false;
        function revealPage() {
            if (finished) return;
            finished = true;
            loader.classList.add('is-leaving');
            root.classList.remove('home-intro-pending');
            root.classList.add('home-intro-ready');
            setTimeout(function () {
                loader.remove();
            }, 800);
        }

        var duration = 680;
        var start = null;

        function tick(now) {
            if (start === null) start = now;
            var p = Math.min((now - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            var val = Math.round(eased * 100);
            if (pctEl) pctEl.textContent = (val < 10 ? '0' : '') + val + '%';
            if (barEl) barEl.style.transform = 'scaleX(' + eased.toFixed(4) + ')';

            if (p < 1) {
                requestAnimationFrame(tick);
            } else {
                setTimeout(revealPage, 90);
            }
        }

        requestAnimationFrame(tick);
        setTimeout(revealPage, 1600);
    })();
</script>

<main class="main-content main-stone">

    <!-- =====================================
         HERO
    ====================================== -->
    <section class="hero-section hero-section--intro">
        <div class="container-xl hero-grid">

            <div class="hero-col hero-entree">

                <p class="hero-eyebrow">
                    <span class="hero-eyebrow-dot" aria-hidden="true"></span>
                    Catalogue du patrimoine historique
                </p>

                <h1 class="titre-serif hero-title">
                    Les monuments qui racontent notre histoire
                </h1>

                <p class="hero-lead">
                    Parcourez des fiches documentées sur les lieux historiques
                    et les trésors architecturaux, classés par catégorie,
                    ville et pays.
                </p>

                <form action="catalogue.php" method="get" role="search" class="hero-search">
                    <label for="recherche" class="sr-only">Rechercher un monument</label>
                    <svg class="icon-md hero-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                    </svg>
                    <input id="recherche" type="search" name="recherche"
                           placeholder="Rechercher un monument, une ville, un pays…"
                           class="hero-search-input">
                    <button type="submit" class="hero-search-btn">
                        Rechercher
                    </button>
                </form>

                <div class="hero-actions">
                    <a href="catalogue.php" class="btn btn-primary">
                        <span>Parcourir le catalogue</span>
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </a>
                    <a href="galerie.php" class="btn btn-surface">
                        Voir la galerie
                    </a>
                </div>
            </div>

            <!-- Slider monuments en vedette -->
            <div class="hero-col hero-visual-entree">
                <?php
                $slides = array_values(array_filter($monuments, static fn($m) => !empty($m['image'])));
                if (empty($slides)) {
                    $slides = $monuments;
                }
                $totalSlides = count($slides);
                ?>
                <?php if ($totalSlides > 0): ?>
                    <div
                        id="heroSlider"
                        class="hero-slider"
                        role="region"
                        aria-roledescription="carousel"
                        aria-label="Monuments à la une"
                        tabindex="0"
                    >
                        <div id="heroSliderTrack" class="hero-slider-track">
                            <?php foreach ($slides as $idx => $slide): ?>
                                <a
                                    href="fiche.php?id=<?= (int) $slide['id'] ?>"
                                    class="featured-card hero-slide"
                                    aria-label="<?= e($slide['titre']) ?>"
                                >
                                    <?php if (!empty($slide['image'])): ?>
                                        <img src="<?= e($slide['image']) ?>"
                                             alt="<?= e($slide['titre']) ?>"
                                             <?= $idx > 0 ? 'loading="lazy"' : '' ?>>
                                    <?php endif; ?>

                                    <div class="featured-overlay"></div>

                                    <div class="featured-badge-top">
                                        <span class="featured-pill">
                                            À la une
                                            <?php if (!empty($slide['categorie'])): ?>
                                                · <?= e($slide['categorie']) ?>
                                            <?php endif; ?>
                                        </span>
                                        <?php if ($totalSlides > 1): ?>
                                            <span class="hero-slide-counter tabular-nums">
                                                <?= $idx + 1 ?> / <?= $totalSlides ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="featured-content">
                                        <h2 class="titre-serif featured-title">
                                            <?= e($slide['titre']) ?>
                                        </h2>
                                        <div class="featured-footer">
                                            <p class="featured-place">
                                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"/>
                                                    <circle cx="12" cy="11" r="2.2" stroke-width="2"/>
                                                </svg>
                                                <span><?= e($slide['ville'] ?? '') ?><?= !empty($slide['pays']) ? ', ' . e($slide['pays']) : '' ?></span>
                                            </p>
                                            <span class="featured-cta">
                                                Découvrir <span aria-hidden="true">&rarr;</span>
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($totalSlides > 1): ?>
                            <button
                                type="button"
                                id="heroSliderPrev"
                                class="hero-slider-btn hero-slider-prev"
                                aria-label="Monument précédent"
                            >
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
                                </svg>
                            </button>

                            <button
                                type="button"
                                id="heroSliderNext"
                                class="hero-slider-btn hero-slider-next"
                                aria-label="Monument suivant"
                            >
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 18 6-6-6-6"/>
                                </svg>
                            </button>

                            <div class="hero-slider-dots" role="tablist" aria-label="Choisir un monument">
                                <?php foreach ($slides as $idx => $slide): ?>
                                    <button
                                        type="button"
                                        class="hero-slider-dot <?= $idx === 0 ? 'is-active' : '' ?>"
                                        data-slide="<?= $idx ?>"
                                        role="tab"
                                        aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
                                        aria-label="Afficher <?= e($slide['titre']) ?>"
                                    ></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="featured-empty">
                        Aucun monument à afficher pour le moment.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>


    <!-- =====================================
         STATISTIQUES
    ====================================== -->
    <section class="stats-band stats-band--intro" aria-label="Chiffres clés">
        <dl class="container-xl stats-band-grid">

            <?php
            $stats = [
                ['Monuments référencés', $totalMonuments],
                ['Catégories', $totalCategories],
                ['Villes', $totalVilles],
                ['Pays', $totalPays],
            ];
            foreach ($stats as [$libelle, $valeur]):
            ?>
                <div class="stats-band-item">
                    <dd class="titre-serif stats-band-value tabular-nums"
                        data-compteur="<?= (int) $valeur ?>">
                        <?= (int) $valeur ?>
                    </dd>
                    <dt class="stats-band-label">
                        <?= e($libelle) ?>
                    </dt>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>


    <!-- =====================================
         PRÉSENTATION
    ====================================== -->
    <section class="container-xl home-section">
        <div class="presentation-grid">

            <div class="presentation-intro">
                <p class="section-kicker">Notre démarche</p>
                <h2 class="titre-serif section-heading">
                    Préserver l'histoire, la rendre accessible
                </h2>
                <p class="hero-lead">
                    Patrimoine rassemble des monuments historiques dans un
                    catalogue clair : chaque fiche présente le lieu, son
                    contexte et sa valeur culturelle.
                </p>
            </div>

            <div class="presentation-values valeurs-grid">
                <?php
                $valeurs = [
                    ['01', 'Histoire', 'Des siècles de mémoire, documentés fiche par fiche.'],
                    ['02', 'Culture', 'Des traditions et savoir-faire à transmettre.'],
                    ['03', 'Architecture', 'Un héritage bâti à observer de près.'],
                    ['04', 'Découverte', 'Filtrez par catégorie, ville ou pays.'],
                ];
                foreach ($valeurs as [$num, $titre, $texte]):
                ?>
                    <div class="valeur-item">
                        <span class="valeur-num tabular-nums"><?= e($num) ?></span>
                        <h3 class="valeur-title">
                            <?= e($titre) ?>
                        </h3>
                        <p class="valeur-text">
                            <?= e($texte) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <!-- =====================================
         CATÉGORIES
    ====================================== -->
    <section class="home-surface-band">
        <div class="container-xl home-section">

            <div class="section-header-row">
                <div>
                    <p class="section-kicker">Thématiques</p>
                    <h2 class="titre-serif section-heading">
                        Parcourir par catégorie
                    </h2>
                    <p class="section-sub">
                        Explorez le patrimoine selon différents thèmes.
                    </p>
                </div>
                <a href="catalogue.php" class="section-link">
                    Toutes les catégories <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="categories-box">

                <?php if ($resultCategories && mysqli_num_rows($resultCategories) > 0): ?>
                    <?php while ($categorie = mysqli_fetch_assoc($resultCategories)): ?>

                        <a href="catalogue.php?categorie=<?= (int) $categorie['id'] ?>" class="category-tile">

                            <h3 class="titre-serif category-tile-title">
                                <?= e($categorie['nom']) ?>
                            </h3>

                            <p class="category-tile-desc">
                                <?= e(mb_strimwidth(
                                    $categorie['description'] ?? '',
                                    0,
                                    100,
                                    '...',
                                    'UTF-8'
                                )) ?>
                            </p>

                            <div class="category-tile-foot">
                                <span class="category-tile-count">
                                    <?= (int) $categorie['total'] ?>
                                    monument<?= (int) $categorie['total'] > 1 ? 's' : '' ?>
                                </span>
                                <span class="category-tile-arrow" aria-hidden="true">&rarr;</span>
                            </div>
                        </a>

                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="category-tile-desc">
                        Aucune catégorie disponible.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>


    <!-- =====================================
         VILLES
    ====================================== -->
    <?php if ($resultVilles && mysqli_num_rows($resultVilles) > 0): ?>
    <section class="container-xl home-section-top">
        <div class="section-header-row">
            <div>
                <p class="section-kicker">Destinations</p>
                <h2 class="titre-serif section-heading">
                    Villes à explorer
                </h2>
                <p class="section-sub">
                    Les destinations qui comptent le plus de monuments.
                </p>
            </div>
            <a href="catalogue.php" class="section-link">
                Voir le catalogue <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <ul class="cities-list">
            <?php while ($ville = mysqli_fetch_assoc($resultVilles)): ?>
                <li class="city-row">
                    <a href="catalogue.php?ville=<?= (int) $ville['id'] ?>" class="city-link">
                        <span class="city-main">
                            <span class="titre-serif city-name">
                                <?= e($ville['nom']) ?>
                            </span>
                            <?php if (!empty($ville['pays'])): ?>
                                <span class="city-country">
                                    <?= e($ville['pays']) ?>
                                </span>
                            <?php endif; ?>
                        </span>
                        <span class="city-count">
                            <?= (int) $ville['total'] ?> monument<?= (int) $ville['total'] > 1 ? 's' : '' ?>
                        </span>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
    </section>
    <?php endif; ?>


    <!-- =====================================
         DERNIERS MONUMENTS
    ====================================== -->
    <section class="container-xl home-section">

        <div class="section-header-row">
            <div>
                <p class="section-kicker">Collection récente</p>
                <h2 class="titre-serif section-heading">
                    Derniers monuments ajoutés
                </h2>
                <p class="section-sub">
                    Les fiches les plus récentes du catalogue.
                </p>
            </div>
            <a href="catalogue.php" class="section-link">
                Voir tout le catalogue <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <?php if (count($cats) > 1): ?>
            <div class="filter-pills" role="group" aria-label="Filtrer par catégorie">
                <button type="button" data-filtre="*" aria-pressed="true" class="filtre is-active">
                    Tous
                </button>
                <?php foreach ($cats as $cat): ?>
                    <button type="button" data-filtre="<?= e($cat) ?>" aria-pressed="false" class="filtre">
                        <?= e($cat) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div id="grille-monuments" class="home-monuments-grid">

            <?php if (!empty($monuments)): ?>
                <?php foreach ($monuments as $monument): ?>

                    <article class="home-monument-card" data-cat="<?= e($monument['categorie'] ?? 'Non classé') ?>">

                        <a href="fiche.php?id=<?= (int) $monument['id'] ?>" class="home-monument-thumb">
                            <?php if (!empty($monument['image'])): ?>
                                <img src="<?= e($monument['image']) ?>"
                                     alt="<?= e($monument['titre']) ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <span class="home-monument-empty">
                                    Aucune image disponible
                                </span>
                            <?php endif; ?>
                            <span class="home-monument-badge">
                                <?= e($monument['categorie'] ?? 'Non classé') ?>
                            </span>
                        </a>

                        <div class="home-monument-body">
                            <?php if (!empty($monument['ville'])): ?>
                                <p class="home-monument-meta">
                                    <?= e($monument['ville']) ?><?= !empty($monument['pays']) ? ', ' . e($monument['pays']) : '' ?>
                                </p>
                            <?php endif; ?>

                            <h3 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= (int) $monument['id'] ?>">
                                    <?= e($monument['titre']) ?>
                                </a>
                            </h3>

                            <p class="home-monument-desc">
                                <?= e(mb_strimwidth(
                                    strip_tags($monument['description'] ?? ''),
                                    0,
                                    110,
                                    '...',
                                    'UTF-8'
                                )) ?>
                            </p>

                            <a href="fiche.php?id=<?= (int) $monument['id'] ?>" class="home-monument-link">
                                Lire la fiche <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </article>

                <?php endforeach; ?>
            <?php else: ?>
                <p class="section-sub">
                    Aucun monument disponible pour le moment.
                </p>
            <?php endif; ?>
        </div>
    </section>


    <!-- =====================================
         COMMENT ÇA MARCHE
    ====================================== -->
    <section class="home-surface-band">
        <div class="container-xl home-section">
            <p class="section-kicker">Mode d'emploi</p>
            <h2 class="titre-serif section-heading">
                Comment explorer le catalogue
            </h2>

            <ol class="steps-list">
                <?php
                $etapes = [
                    ['Chercher', 'Saisissez un nom ou filtrez par catégorie, ville ou pays.'],
                    ['Consulter la fiche', 'Lisez la description, le lieu et regardez les images du monument.'],
                    ['Comparer et continuer', 'Passez d\'un monument à l\'autre et parcourez la galerie.'],
                ];
                foreach ($etapes as $i => [$titre, $texte]):
                ?>
                    <li class="step-item">
                        <span class="titre-serif step-num">
                            0<?= $i + 1 ?>
                        </span>
                        <div>
                            <h3 class="step-title"><?= e($titre) ?></h3>
                            <p class="step-desc"><?= e($texte) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>


    <!-- =====================================
         FAQ
    ====================================== -->
    <section class="container-sm home-section">
        <p class="section-kicker">Aide &amp; repères</p>
        <h2 class="titre-serif section-heading">Questions fréquentes</h2>

        <div class="faq-list">
            <?php
            $faq = [
                ['Que contient une fiche monument ?', 'Une description, la catégorie, la ville et le pays, ainsi que les images associées.'],
                ['Comment trouver un monument précis ?', 'Utilisez la barre de recherche ou le catalogue, puis filtrez par catégorie, ville ou pays.'],
                ['Où voir toutes les images ?', 'La galerie rassemble les visuels de l\'ensemble des monuments.'],
            ];
            foreach ($faq as [$q, $r]):
            ?>
                <details class="faq-item">
                    <summary>
                        <?= e($q) ?>
                        <span class="faq-icone" aria-hidden="true">+</span>
                    </summary>
                    <p class="faq-answer"><?= e($r) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </section>


    <!-- =====================================
         SECTION FINALE
    ====================================== -->
    <section class="container-xl cta-wrapper">
        <div class="cta-dark-card">

            <div class="cta-dark-copy">
                <p class="cta-dark-kicker">Explorer davantage</p>
                <h2 class="titre-serif cta-dark-title">
                    Le patrimoine mérite d'être découvert
                </h2>
                <p class="cta-dark-text">
                    Consultez le catalogue complet et trouvez les monuments
                    qui vous intéressent.
                </p>
            </div>

            <div class="cta-dark-actions">
                <a href="catalogue.php" class="btn btn-white">
                    Ouvrir le catalogue
                </a>
                <a href="contact.php" class="btn cta-btn-ghost">
                    Nous contacter
                </a>
            </div>
        </div>
    </section>

</main>

<div class="scroll-progress-wrap" aria-hidden="true">
    <div id="progression" class="scroll-progress-bar"></div>
</div>

<button id="haut" type="button" aria-label="Retour en haut de page" class="back-to-top is-hidden">
    <svg class="icon-md" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5-5 5 5"/></svg>
</button>

<script>
    // Compteurs animés (une seule fois, quand la bande de chiffres devient visible)
    (function () {
        var els = document.querySelectorAll('[data-compteur]');
        if (!els.length) return;

        var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduit || !('IntersectionObserver' in window)) return;

        function animer(el) {
            var cible = parseInt(el.getAttribute('data-compteur'), 10) || 0;
            var duree = 900;
            var debut = null;

            function pas(t) {
                if (debut === null) debut = t;
                var p = Math.min((t - debut) / duree, 1);
                var ease = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.round(cible * ease).toLocaleString('fr-FR');
                if (p < 1) requestAnimationFrame(pas);
            }
            requestAnimationFrame(pas);
        }

        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animer(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });

        els.forEach(function (el) { obs.observe(el); });
    })();

    // Filtre par catégorie (côté client)
    (function () {
        var boutons = document.querySelectorAll('.filtre');
        var cartes = document.querySelectorAll('#grille-monuments [data-cat]');
        if (!boutons.length) return;

        function style(btn, on) {
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        }

        boutons.forEach(function (btn) {
            style(btn, btn.getAttribute('data-filtre') === '*');
            btn.addEventListener('click', function () {
                var f = btn.getAttribute('data-filtre');
                boutons.forEach(function (b) { style(b, b === btn); });
                cartes.forEach(function (c) {
                    c.hidden = !(f === '*' || c.getAttribute('data-cat') === f);
                });
            });
        });
    })();

    // Barre de progression + bouton retour en haut
    (function () {
        var barre = document.getElementById('progression');
        var haut = document.getElementById('haut');
        var ticking = false;

        function maj() {
            var h = document.documentElement;
            var max = h.scrollHeight - h.clientHeight;
            var y = window.scrollY;
            barre.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';
            var visible = y > 600;
            haut.classList.toggle('is-hidden', !visible);
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) { ticking = true; requestAnimationFrame(maj); }
        }, { passive: true });

        haut.addEventListener('click', function () {
            var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduit ? 'auto' : 'smooth' });
        });
        maj();
    })();

    // FAQ : un seul élément ouvert à la fois
    document.querySelectorAll('details').forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (!d.open) return;
            document.querySelectorAll('details[open]').forEach(function (o) { if (o !== d) o.open = false; });
        });
    });

    // Slider monuments à la une
    (function () {
        var slider = document.getElementById('heroSlider');
        var track = document.getElementById('heroSliderTrack');
        if (!slider || !track) return;

        var slides = track.querySelectorAll('.hero-slide');
        var total = slides.length;
        if (total <= 1) return;

        var prevBtn = document.getElementById('heroSliderPrev');
        var nextBtn = document.getElementById('heroSliderNext');
        var dots = slider.querySelectorAll('.hero-slider-dot');
        var index = 0;
        var timer = null;
        var startX = 0;
        var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function goTo(newIndex) {
            index = (newIndex + total) % total;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
            dots.forEach(function (dot, i) {
                var active = i === index;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-selected', active ? 'true' : 'false');
            });
        }

        function startAuto() {
            if (reduit) return;
            stopAuto();
            timer = setInterval(function () {
                if (!document.hidden) goTo(index + 1);
            }, 5000);
        }

        function stopAuto() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        prevBtn?.addEventListener('click', function () {
            goTo(index - 1);
            startAuto();
        });

        nextBtn?.addEventListener('click', function () {
            goTo(index + 1);
            startAuto();
        });

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                var target = parseInt(dot.getAttribute('data-slide'), 10);
                if (!isNaN(target)) {
                    goTo(target);
                    startAuto();
                }
            });
        });

        slider.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                goTo(index - 1);
                startAuto();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                goTo(index + 1);
                startAuto();
            }
        });

        slider.addEventListener('touchstart', function (e) {
            startX = e.changedTouches[0].clientX;
            stopAuto();
        }, { passive: true });

        slider.addEventListener('touchend', function (e) {
            var diff = e.changedTouches[0].clientX - startX;
            if (Math.abs(diff) > 40) {
                goTo(diff > 0 ? index - 1 : index + 1);
            }
            startAuto();
        }, { passive: true });

        slider.addEventListener('mouseenter', stopAuto);
        slider.addEventListener('mouseleave', startAuto);
        slider.addEventListener('focusin', stopAuto);
        slider.addEventListener('focusout', startAuto);

        startAuto();
    })();
</script>

<!-- FOOTER -->
<?php require_once __DIR__ . '/includes/footer.php'; ?>
