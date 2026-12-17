<?php
require_once __DIR__ . '/includes/config.php';

$resCat = mysqli_query($conn, "SELECT id, nom FROM categorie ORDER BY nom ASC");
$categorieId = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;

$sql = "
    SELECT i.id, i.chemin, i.legende,
           m.id AS monument_id, m.titre AS monument_titre,
           c.nom AS categorie_nom, v.nom AS ville_nom
    FROM image i
    INNER JOIN monument m ON m.id = i.monument_id
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    WHERE (? = 0 OR c.id = ?)
    ORDER BY i.id DESC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $categorieId, $categorieId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$images = [];

while ($ligne = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    $images[] = $ligne;
}

mysqli_stmt_close($stmt);

$pageTitle = "Galerie | Patrimoine";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb">
                <a href="index.php">Accueil</a> / <span>Galerie</span>
            </nav>

            <div class="catalog-hero-row">
                <div>
                    <p class="section-kicker">Photothèque</p>
                    <h1 class="titre-serif catalog-hero-title">Galerie des monuments</h1>
                    <p class="catalog-hero-desc">Découvrez en images les monuments historiques du catalogue.</p>
                </div>

                <div class="catalog-stat-pill">
                    <span class="titre-serif catalog-stat-num tabular-nums"><?= count($images) ?></span>
                    <span class="catalog-stat-label">photo(s)</span>
                </div>
            </div>
        </div>
    </section>

    <section class="container-xl catalog-section">

        <form method="GET" action="galerie.php" class="filter-panel catalog-filter-panel">
            <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                <div>
                    <label for="categorie" class="form-label-sm">Filtrer par catégorie</label>
                    <select name="categorie" id="categorie" class="form-control">
                        <option value="0">Toutes les catégories</option>
                        <?php while ($cat = mysqli_fetch_array($resCat, MYSQLI_ASSOC)): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($categorieId == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nom']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-primary">Filtrer</button>
                <a href="galerie.php" class="btn btn-sm btn-outline">Réinitialiser</a>
            </div>
        </form>

        <?php if (count($images) == 0): ?>
            <div class="empty-panel">
                <h2 class="titre-serif empty-title">Aucune image disponible</h2>
                <a href="galerie.php" class="btn btn-sm btn-primary">Afficher toutes les images</a>
            </div>
        <?php else: ?>
            <div class="cards-grid-3">
                <?php foreach ($images as $img): ?>
                    <article class="home-monument-card">
                        <a href="<?= htmlspecialchars($img['chemin']) ?>"
                           data-lightbox="galerie"
                           data-title="<?= htmlspecialchars($img['monument_titre']) ?>"
                           data-meta="<?= htmlspecialchars($img['ville_nom']) ?> — <?= htmlspecialchars($img['legende']) ?>"
                           class="home-monument-thumb">
                            <img src="<?= htmlspecialchars($img['chemin']) ?>" alt="<?= htmlspecialchars($img['monument_titre']) ?>" loading="lazy">
                            <span class="home-monument-badge"><?= htmlspecialchars($img['categorie_nom']) ?></span>
                        </a>
                        <div class="home-monument-body">
                            <p class="home-monument-meta"><?= htmlspecialchars($img['ville_nom']) ?></p>
                            <h2 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= $img['monument_id'] ?>"><?= htmlspecialchars($img['monument_titre']) ?></a>
                            </h2>
                            <?php if (!empty($img['legende'])): ?>
                                <p class="home-monument-desc"><?= htmlspecialchars($img['legende']) ?></p>
                            <?php endif; ?>
                            <a href="fiche.php?id=<?= $img['monument_id'] ?>" class="home-monument-link">Voir le monument &rarr;</a>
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
