<?php
require_once __DIR__ . '/includes/config.php';

$resCat   = mysqli_query($conn, "SELECT id, nom FROM categorie ORDER BY nom ASC");
$resPays  = mysqli_query($conn, "SELECT id, nom FROM pays ORDER BY nom ASC");
$resVille = mysqli_query($conn, "SELECT v.id, v.nom, v.pays_id, p.nom AS pays FROM ville v INNER JOIN pays p ON p.id = v.pays_id ORDER BY v.nom ASC");

$recherche   = isset($_GET['recherche']) ? trim($_GET['recherche']) : "";
$categorieId = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;
$paysId      = isset($_GET['pays']) ? (int)$_GET['pays'] : 0;
$villeId     = isset($_GET['ville']) ? (int)$_GET['ville'] : 0;
$tri         = isset($_GET['tri']) ? $_GET['tri'] : "recent";

if ($tri == "az") {
    $orderBy = "m.titre ASC";
} elseif ($tri == "za") {
    $orderBy = "m.titre DESC";
} elseif ($tri == "ancien") {
    $orderBy = "m.id ASC";
} else {
    $orderBy = "m.id DESC";
}

$motCle = "%" . $recherche . "%";

$sql = "
    SELECT m.id, m.titre, m.description,
           c.nom AS categorie, v.nom AS ville, p.nom AS pays,
           (SELECT i.chemin FROM image i WHERE i.monument_id = m.id ORDER BY i.id ASC LIMIT 1) AS image
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE (? = '' OR m.titre LIKE ? OR m.description LIKE ? OR v.nom LIKE ? OR p.nom LIKE ?)
      AND (? = 0 OR c.id = ?)
      AND (? = 0 OR p.id = ?)
      AND (? = 0 OR v.id = ?)
    ORDER BY $orderBy
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "sssssiiiiii",
    $recherche, $motCle, $motCle, $motCle, $motCle,
    $categorieId, $categorieId,
    $paysId, $paysId,
    $villeId, $villeId
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$monuments = [];
while ($ligne = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    $monuments[] = $ligne;
}
mysqli_stmt_close($stmt);

$totalMonuments = count($monuments);
$parPage = 8;
$totalPages = max(1, (int)ceil($totalMonuments / $parPage));
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
} elseif ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $parPage;
$monumentsPage = array_slice($monuments, $offset, $parPage);

$pageTitle = "Catalogue | Patrimoine";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb">
                <a href="index.php">Accueil</a> / <span>Catalogue</span>
            </nav>

            <div class="catalog-hero-row">
                <div>
                    <p class="section-kicker">Collection documentée</p>
                    <h1 class="titre-serif catalog-hero-title">Catalogue des monuments</h1>
                    <p class="catalog-hero-desc">
                        Filtrez par thématique, pays ou ville pour explorer chaque fiche.
                    </p>
                </div>

                <div class="catalog-stat-pill">
                    <span class="titre-serif catalog-stat-num tabular-nums"><?= $totalMonuments ?></span>
                    <span class="catalog-stat-label">monument(s) trouvé(s)</span>
                </div>
            </div>
        </div>
    </section>

    <section class="container-xl catalog-section">

        <form method="GET" action="catalogue.php" class="filter-panel catalog-filter-panel">
            <div class="catalog-filter-grid">

                <div>
                    <label for="recherche" class="form-label-sm">Rechercher</label>
                    <input type="search" id="recherche" name="recherche"
                           value="<?= htmlspecialchars($recherche) ?>"
                           placeholder="Nom, ville, mot-clé..." class="form-control">
                </div>

                <div>
                    <label for="categorie" class="form-label-sm">Catégorie</label>
                    <select id="categorie" name="categorie" class="form-control">
                        <option value="0">Toutes les catégories</option>
                        <?php while ($cat = mysqli_fetch_array($resCat, MYSQLI_ASSOC)): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($categorieId == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nom']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="pays" class="form-label-sm">Pays</label>
                    <select id="pays" name="pays" class="form-control">
                        <option value="0">Tous les pays</option>
                        <?php while ($p = mysqli_fetch_array($resPays, MYSQLI_ASSOC)): ?>
                            <option value="<?= $p['id'] ?>" <?= ($paysId == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nom']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="ville" class="form-label-sm">Ville</label>
                    <select id="ville" name="ville" class="form-control">
                        <option value="0">Toutes les villes</option>
                        <?php while ($v = mysqli_fetch_array($resVille, MYSQLI_ASSOC)): ?>
                            <option value="<?= $v['id'] ?>" data-pays-id="<?= $v['pays_id'] ?>" <?= ($villeId == $v['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['nom']) ?> (<?= htmlspecialchars($v['pays']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="tri" class="form-label-sm">Trier par</label>
                    <select id="tri" name="tri" class="form-control">
                        <option value="recent" <?= ($tri == 'recent') ? 'selected' : '' ?>>Plus récents</option>
                        <option value="ancien" <?= ($tri == 'ancien') ? 'selected' : '' ?>>Plus anciens</option>
                        <option value="az" <?= ($tri == 'az') ? 'selected' : '' ?>>Titre (A - Z)</option>
                        <option value="za" <?= ($tri == 'za') ? 'selected' : '' ?>>Titre (Z - A)</option>
                    </select>
                </div>

            </div>

            <div class="catalog-filter-foot">
                <div class="filter-actions" style="margin-top: 0;">
                    <button type="submit" class="btn btn-sm btn-primary">Appliquer les filtres</button>
                    <a href="catalogue.php" class="btn btn-sm btn-outline">Réinitialiser</a>
                    <a href="export.php?recherche=<?= urlencode($recherche) ?>&categorie=<?= $categorieId ?>&pays=<?= $paysId ?>&ville=<?= $villeId ?>&download=1" class="btn btn-sm btn-outline">
                        Exporter en XML
                    </a>
                </div>
            </div>
        </form>

        <?php if ($totalMonuments == 0): ?>
            <div class="empty-panel">
                <h2 class="titre-serif empty-title">Aucun monument trouvé</h2>
                <p>Essayez de modifier vos critères de recherche.</p>
                <a href="catalogue.php" class="btn btn-sm btn-primary">Voir tout le catalogue</a>
            </div>
        <?php else: ?>
            <div class="cards-grid-3">
                <?php foreach ($monumentsPage as $monument): ?>
                    <article class="home-monument-card">
                        <a href="fiche.php?id=<?= $monument['id'] ?>" class="home-monument-thumb">
                            <?php if (!empty($monument['image'])): ?>
                                <img src="<?= htmlspecialchars($monument['image']) ?>" alt="<?= htmlspecialchars($monument['titre']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="home-monument-empty">Image indisponible</span>
                            <?php endif; ?>
                            <span class="home-monument-badge"><?= htmlspecialchars($monument['categorie']) ?></span>
                        </a>
                        <div class="home-monument-body">
                            <p class="home-monument-meta catalog-card-location">
                                <?= htmlspecialchars($monument['ville']) ?>, <?= htmlspecialchars($monument['pays']) ?>
                            </p>
                            <h2 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= $monument['id'] ?>"><?= htmlspecialchars($monument['titre']) ?></a>
                            </h2>
                            <p class="home-monument-desc line-clamp-3">
                                <?= htmlspecialchars(strip_tags($monument['description'])) ?>
                            </p>
                            <a href="fiche.php?id=<?= $monument['id'] ?>" class="home-monument-link">
                                Découvrir la fiche &rarr;
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $queryBase = [
                    'recherche' => $recherche,
                    'categorie' => $categorieId,
                    'pays'      => $paysId,
                    'ville'     => $villeId,
                    'tri'       => $tri
                ];
                ?>
                <nav aria-label="Pagination du catalogue" style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; margin-top: 32px;">
                    <?php if ($page > 1): ?>
                        <a href="catalogue.php?<?= http_build_query(array_merge($queryBase, ['page' => $page - 1])) ?>" class="btn btn-sm btn-outline">&larr; Précédent</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="catalogue.php?<?= http_build_query(array_merge($queryBase, ['page' => $i])) ?>"
                           class="btn btn-sm <?= ($i == $page) ? 'btn-primary' : 'btn-outline' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="catalogue.php?<?= http_build_query(array_merge($queryBase, ['page' => $page + 1])) ?>" class="btn btn-sm btn-outline">Suivant &rarr;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
