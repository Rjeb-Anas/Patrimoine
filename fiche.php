<?php
require_once __DIR__ . '/includes/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: catalogue.php");
    exit;
}

$sql = "
    SELECT m.id, m.titre, m.description, m.categorie_id,
           c.nom AS categorie_nom,
           v.nom AS ville_nom, v.description AS ville_description,
           p.nom AS pays_nom, p.code_iso AS pays_code
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE m.id = ?
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$monument = mysqli_fetch_array(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

if (!$monument) {
    $pageTitle = "Monument introuvable | Patrimoine";
    require_once __DIR__ . '/includes/header.php';
    echo '<main class="main-content main-stone"><section class="container-xl" style="padding: 60px 0;">';
    echo '<div class="empty-panel"><h1 class="titre-serif empty-title">Monument introuvable</h1><a href="catalogue.php" class="btn btn-sm btn-primary">Retour au catalogue</a></div>';
    echo '</section></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$stmtImg = mysqli_prepare($conn, "SELECT id, chemin, legende FROM image WHERE monument_id = ? ORDER BY id ASC");
mysqli_stmt_bind_param($stmtImg, "i", $id);
mysqli_stmt_execute($stmtImg);
$resImg = mysqli_stmt_get_result($stmtImg);

$images = [];
while ($img = mysqli_fetch_array($resImg, MYSQLI_ASSOC)) {
    $images[] = $img;
}
mysqli_stmt_close($stmtImg);

$stmtSim = mysqli_prepare($conn, "
    SELECT m.id, m.titre, v.nom AS ville,
           (SELECT i.chemin FROM image i WHERE i.monument_id = m.id ORDER BY i.id ASC LIMIT 1) AS image
    FROM monument m
    INNER JOIN ville v ON v.id = m.ville_id
    WHERE m.categorie_id = ? AND m.id != ?
    ORDER BY m.id DESC
    LIMIT 3
");
mysqli_stmt_bind_param($stmtSim, "ii", $monument['categorie_id'], $id);
mysqli_stmt_execute($stmtSim);
$resSim = mysqli_stmt_get_result($stmtSim);

$similaires = [];
while ($sim = mysqli_fetch_array($resSim, MYSQLI_ASSOC)) {
    $similaires[] = $sim;
}
mysqli_stmt_close($stmtSim);

$pageTitle = $monument['titre'] . " | Patrimoine";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <section class="fiche-hero">
        <div class="container-xl fiche-hero-inner">
            <nav class="catalog-breadcrumb">
                <a href="index.php">Accueil</a> /
                <a href="catalogue.php">Catalogue</a> /
                <span><?= htmlspecialchars($monument['titre']) ?></span>
            </nav>

            <span class="home-monument-badge" style="position: static; display: inline-block; margin-bottom: 10px;">
                <?= htmlspecialchars($monument['categorie_nom']) ?>
            </span>
            <h1 class="titre-serif catalog-hero-title"><?= htmlspecialchars($monument['titre']) ?></h1>
            <p class="catalog-hero-desc">
                <?= htmlspecialchars($monument['ville_nom']) ?>, <?= htmlspecialchars($monument['pays_nom']) ?>
                (<?= htmlspecialchars($monument['pays_code']) ?>)
            </p>
        </div>
    </section>

    <section class="container-xl catalog-section">

        <?php if (count($images) > 0): ?>
            <div class="filter-panel" style="margin-bottom: 24px;">
                <a href="<?= htmlspecialchars($images[0]['chemin']) ?>"
                   data-lightbox="fiche"
                   data-title="<?= htmlspecialchars($monument['titre']) ?>"
                   data-meta="<?= htmlspecialchars($images[0]['legende']) ?>">
                    <img src="<?= htmlspecialchars($images[0]['chemin']) ?>"
                         alt="<?= htmlspecialchars($monument['titre']) ?>"
                         style="width: 100%; max-height: 460px; object-fit: cover; border-radius: 10px;">
                </a>

                <?php if (count($images) > 1): ?>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 14px;">
                        <?php foreach ($images as $idx => $img): ?>
                            <?php if ($idx === 0) continue; ?>
                            <a href="<?= htmlspecialchars($img['chemin']) ?>"
                               data-lightbox="fiche"
                               data-title="<?= htmlspecialchars($monument['titre']) ?>"
                               data-meta="<?= htmlspecialchars($img['legende']) ?>">
                                <img src="<?= htmlspecialchars($img['chemin']) ?>"
                                     alt="<?= htmlspecialchars($img['legende']) ?>"
                                     style="width: 120px; height: 85px; object-fit: cover; border-radius: 8px;">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="filter-panel" style="margin-bottom: 32px;">
            <h2 class="titre-serif" style="margin-top: 0;">Présentation du monument</h2>
            <p style="line-height: 1.7;"><?= nl2br(htmlspecialchars($monument['description'])) ?></p>

            <?php if (!empty($monument['ville_description'])): ?>
                <hr style="margin: 20px 0;">
                <h3 class="titre-serif">À propos de <?= htmlspecialchars($monument['ville_nom']) ?></h3>
                <p><?= htmlspecialchars($monument['ville_description']) ?></p>
            <?php endif; ?>

            <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="catalogue.php" class="btn btn-sm btn-outline">&larr; Retour au catalogue</a>
                <a href="export.php?id=<?= $monument['id'] ?>&download=1" class="btn btn-sm btn-primary">Télécharger la fiche (XML)</a>
            </div>
        </div>

        <?php if (count($similaires) > 0): ?>
            <h2 class="titre-serif section-heading" style="margin-bottom: 20px;">Monuments similaires</h2>
            <div class="cards-grid-3">
                <?php foreach ($similaires as $sim): ?>
                    <article class="home-monument-card">
                        <a href="fiche.php?id=<?= $sim['id'] ?>" class="home-monument-thumb">
                            <?php if (!empty($sim['image'])): ?>
                                <img src="<?= htmlspecialchars($sim['image']) ?>" alt="<?= htmlspecialchars($sim['titre']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="home-monument-empty">Image indisponible</span>
                            <?php endif; ?>
                        </a>
                        <div class="home-monument-body">
                            <p class="home-monument-meta"><?= htmlspecialchars($sim['ville']) ?></p>
                            <h3 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= $sim['id'] ?>"><?= htmlspecialchars($sim['titre']) ?></a>
                            </h3>
                            <a href="fiche.php?id=<?= $sim['id'] ?>" class="home-monument-link">Voir la fiche &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </section>

    <div id="lightboxModal" class="lightbox-modal hidden" role="dialog" aria-modal="true" aria-label="Visionneuse d'images">
        <span id="lightboxCounter" class="lightbox-counter">1 / 1</span>
        <button type="button" id="lightboxClose" class="lightbox-close" aria-label="Fermer">&times;</button>
        <button type="button" id="lightboxPrev" class="lightbox-nav lightbox-prev" aria-label="Image précédente">&#10094;</button>
        <figure class="lightbox-figure">
            <img id="lightboxImg" src="" alt="" class="lightbox-img">
            <figcaption class="lightbox-caption">
                <div>
                    <div id="lightboxTitle" class="titre-serif lightbox-caption-title"></div>
                    <div id="lightboxMeta" class="lightbox-caption-meta"></div>
                </div>
            </figcaption>
        </figure>
        <button type="button" id="lightboxNext" class="lightbox-nav lightbox-next" aria-label="Image suivante">&#10095;</button>
    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
