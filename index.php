<?php
require_once __DIR__ . '/includes/config.php';

function compter($conn, $table) {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM " . $table);
    $ligne = mysqli_fetch_array($res, MYSQLI_ASSOC);
    return $ligne['total'];
}

$nbMonuments  = compter($conn, "monument");
$nbCategories = compter($conn, "categorie");
$nbVilles     = compter($conn, "ville");
$nbPays       = compter($conn, "pays");

$sqlMonuments = "
    SELECT m.id, m.titre, m.description, c.nom AS categorie, v.nom AS ville, p.nom AS pays,
           (SELECT i.chemin FROM image i WHERE i.monument_id = m.id ORDER BY i.id ASC LIMIT 1) AS image
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    ORDER BY m.id DESC
    LIMIT 6
";

$resMonuments = mysqli_query($conn, $sqlMonuments);

$sqlVilles = "
    SELECT v.id, v.nom, p.nom AS pays, COUNT(m.id) AS total
    FROM ville v
    INNER JOIN pays p ON p.id = v.pays_id
    LEFT JOIN monument m ON m.ville_id = v.id
    GROUP BY v.id, v.nom, p.nom
    ORDER BY total DESC, v.nom ASC
    LIMIT 6
";

$resVilles = mysqli_query($conn, $sqlVilles);

$pageTitle = "Patrimoine | Monuments historiques";

require_once __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <!-- HERO -->
    <section class="hero-section">
        <div class="container-xl hero-grid">
            <div class="hero-col">
                <p class="hero-eyebrow">
                    <span class="hero-eyebrow-dot" aria-hidden="true"></span>
                    Catalogue du patrimoine historique
                </p>

                <h1 class="titre-serif hero-title">
                    Les monuments qui racontent notre histoire
                </h1>

                <p class="hero-lead">
                    Parcourez des fiches documentées sur les lieux historiques et les trésors architecturaux,
                    classés par catégorie, ville et pays.
                </p>

                <form action="catalogue.php" method="get" class="hero-search">
                    <input type="search" name="recherche" placeholder="Rechercher un monument, une ville, un pays..." class="hero-search-input">
                    <button type="submit" class="hero-search-btn">Rechercher</button>
                </form>

                <div class="hero-actions">
                    <a href="catalogue.php" class="btn btn-primary">Parcourir le catalogue &rarr;</a>
                    <a href="galerie.php" class="btn btn-surface">Voir la galerie</a>
                </div>
            </div>

            <div class="hero-col">
                <div class="presentation">
                    <video id="presentation" controls playsinline preload="metadata"
                           width="1152" height="864" poster="images/video-poster.jpg"
                           aria-label="Présentation de Patrimoine">
                        <source src="patrimoine-presentation.mp4" type="video/mp4">
                        <track kind="captions" src="patrimoine-presentation.vtt" srclang="fr" label="Français">
                        <a href="patrimoine-presentation.mp4">Télécharger la présentation</a>
                    </video>
                    <button class="presentation-play" type="button" aria-controls="presentation"
                            aria-label="Lire la présentation de Patrimoine" hidden></button>
                </div>
            </div>
        </div>
    </section>

    <!-- STATISTIQUES -->
    <section class="stats-band" aria-label="Chiffres clés">
        <dl class="container-xl stats-band-grid">
            <div class="stats-band-item">
                <dd class="titre-serif stats-band-value tabular-nums"><?= $nbMonuments ?></dd>
                <dt class="stats-band-label">Monuments référencés</dt>
            </div>
            <div class="stats-band-item">
                <dd class="titre-serif stats-band-value tabular-nums"><?= $nbCategories ?></dd>
                <dt class="stats-band-label">Catégories</dt>
            </div>
            <div class="stats-band-item">
                <dd class="titre-serif stats-band-value tabular-nums"><?= $nbVilles ?></dd>
                <dt class="stats-band-label">Villes</dt>
            </div>
            <div class="stats-band-item">
                <dd class="titre-serif stats-band-value tabular-nums"><?= $nbPays ?></dd>
                <dt class="stats-band-label">Pays</dt>
            </div>
        </dl>
    </section>

    <!-- MONUMENTS RÉCENTS -->
    <section class="container-xl home-section">
        <div class="section-header-row" style="margin-bottom: 24px;">
            <div>
                <p class="section-kicker">Sélection</p>
                <h2 class="titre-serif section-heading">Monuments à la une</h2>
            </div>
            <a href="catalogue.php" class="btn btn-sm btn-outline">Tout voir &rarr;</a>
        </div>

        <div class="cards-grid-3">
            <?php while ($m = mysqli_fetch_array($resMonuments, MYSQLI_ASSOC)): ?>
                <article class="home-monument-card">
                    <a href="fiche.php?id=<?= $m['id'] ?>" class="home-monument-thumb">
                        <?php if (!empty($m['image'])): ?>
                            <img src="<?= htmlspecialchars($m['image']) ?>" alt="<?= htmlspecialchars($m['titre']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="home-monument-empty">Image indisponible</span>
                        <?php endif; ?>
                        <span class="home-monument-badge"><?= htmlspecialchars($m['categorie']) ?></span>
                    </a>
                    <div class="home-monument-body">
                        <p class="home-monument-meta">
                            <?= htmlspecialchars($m['ville']) ?>, <?= htmlspecialchars($m['pays']) ?>
                        </p>
                        <h3 class="titre-serif home-monument-title">
                            <a href="fiche.php?id=<?= $m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></a>
                        </h3>
                        <p class="home-monument-desc line-clamp-3">
                            <?= htmlspecialchars(strip_tags($m['description'])) ?>
                        </p>
                        <a href="fiche.php?id=<?= $m['id'] ?>" class="home-monument-link">
                            Découvrir la fiche &rarr;
                        </a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    </section>

    <!-- VILLES PHARES -->
    <section class="stats-band" aria-label="Villes historiques">
        <div class="container-xl" style="padding-block: 16px;">
            <p class="section-kicker" style="text-align: center;">Destinations</p>
            <h2 class="titre-serif section-heading" style="text-align: center; margin-bottom: 20px;">Villes historiques</h2>
            <div class="stats-band-grid">
                <?php while ($v = mysqli_fetch_array($resVilles, MYSQLI_ASSOC)): ?>
                    <a href="catalogue.php?ville=<?= $v['id'] ?>" class="stats-band-item" style="text-decoration: none;">
                        <span class="titre-serif stats-band-value tabular-nums"><?= $v['total'] ?></span>
                        <span class="stats-band-label"><?= htmlspecialchars($v['nom']) ?> (<?= htmlspecialchars($v['pays']) ?>)</span>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
