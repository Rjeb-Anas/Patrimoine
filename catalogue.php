<?php
require_once __DIR__ . '/includes/config.php';

// =====================================
// 1. RECUPERATION DES CATEGORIES
// =====================================

$categories = [];

$resultCategories = mysqli_query(
    $conn,
    "SELECT id, nom FROM categorie ORDER BY nom ASC"
);

if ($resultCategories) {
    while ($row = mysqli_fetch_assoc($resultCategories)) {
        $categories[] = $row;
    }
}

// =====================================
// 2. RECUPERATION DES PAYS
// =====================================

$paysListe = [];

$resultPays = mysqli_query(
    $conn,
    "SELECT id, nom FROM pays ORDER BY nom ASC"
);

if ($resultPays) {
    while ($row = mysqli_fetch_assoc($resultPays)) {
        $paysListe[] = $row;
    }
}

// =====================================
// 2b. RECUPERATION DES VILLES
// =====================================

$villesListe = [];

$resultVilles = mysqli_query(
    $conn,
    "SELECT v.id, v.nom, p.nom AS pays
     FROM ville v
     INNER JOIN pays p ON p.id = v.pays_id
     ORDER BY v.nom ASC"
);

if ($resultVilles) {
    while ($row = mysqli_fetch_assoc($resultVilles)) {
        $villesListe[] = $row;
    }
}

// =====================================
// 3. FILTRES
// =====================================

$recherche = trim($_GET['recherche'] ?? '');

if (mb_strlen($recherche) > 100) {
    $recherche = mb_substr($recherche, 0, 100);
}

$categorieId = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT) ?: 0;
$paysId = filter_input(INPUT_GET, 'pays', FILTER_VALIDATE_INT) ?: 0;
$villeId = filter_input(INPUT_GET, 'ville', FILTER_VALIDATE_INT) ?: 0;

$triOptions = [
    'recent' => 'm.id DESC',
    'ancien' => 'm.id ASC',
    'az'     => 'm.titre ASC',
    'za'     => 'm.titre DESC',
];
$tri = $_GET['tri'] ?? 'recent';
if (!isset($triOptions[$tri])) {
    $tri = 'recent';
}
$orderBy = $triOptions[$tri];

// =====================================
// 4. REQUETE DES MONUMENTS
// =====================================

$sql = "
    SELECT
        m.id,
        m.titre,
        m.description,
        c.nom AS categorie,
        c.id AS categorie_id,
        v.nom AS ville,
        p.nom AS pays,
        p.id AS pays_id,
        (
            SELECT i.chemin
            FROM image i
            WHERE i.monument_id = m.id
            ORDER BY i.id ASC
            LIMIT 1
        ) AS image_path
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE 1 = 1
";

$types = '';
$params = [];

// Filtre catégorie
if ($categorieId > 0) {
    $sql .= " AND c.id = ?";
    $types .= 'i';
    $params[] = $categorieId;
}

// Filtre pays
if ($paysId > 0) {
    $sql .= " AND p.id = ?";
    $types .= 'i';
    $params[] = $paysId;
}

// Filtre ville
if ($villeId > 0) {
    $sql .= " AND v.id = ?";
    $types .= 'i';
    $params[] = $villeId;
}

// Recherche
if ($recherche !== '') {
    $sql .= "
        AND (
            m.titre LIKE ?
            OR m.description LIKE ?
            OR v.nom LIKE ?
            OR p.nom LIKE ?
            OR c.nom LIKE ?
        )
    ";

    $motCle = "%{$recherche}%";

    $types .= 'sssss';

    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
}

$sql .= " ORDER BY {$orderBy}";

$stmt = mysqli_prepare($conn, $sql);
$monuments = [];

if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $monuments[] = $row;
    }

    mysqli_stmt_close($stmt);
}

$totalMonuments = count($monuments);

// Puces de filtres actifs (avec URL pour retirer chaque filtre individuellement)
$baseParams = array_filter([
    'recherche' => $recherche !== '' ? $recherche : null,
    'categorie' => $categorieId > 0 ? $categorieId : null,
    'pays'      => $paysId > 0 ? $paysId : null,
    'ville'     => $villeId > 0 ? $villeId : null,
    'tri'       => $tri !== 'recent' ? $tri : null,
], static fn($v) => $v !== null);

$buildRemoveUrl = static function (string $key) use ($baseParams): string {
    $copy = $baseParams;
    unset($copy[$key]);
    return 'catalogue.php' . ($copy ? '?' . http_build_query($copy) : '');
};

$activeFilters = [];
if ($recherche !== '') {
    $activeFilters[] = ['label' => 'Recherche : « ' . $recherche . ' »', 'url' => $buildRemoveUrl('recherche')];
}
if ($categorieId > 0) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $categorieId) {
            $activeFilters[] = ['label' => 'Catégorie : ' . $cat['nom'], 'url' => $buildRemoveUrl('categorie')];
            break;
        }
    }
}
if ($paysId > 0) {
    foreach ($paysListe as $p) {
        if ((int)$p['id'] === $paysId) {
            $activeFilters[] = ['label' => 'Pays : ' . $p['nom'], 'url' => $buildRemoveUrl('pays')];
            break;
        }
    }
}
if ($villeId > 0) {
    foreach ($villesListe as $v) {
        if ((int)$v['id'] === $villeId) {
            $activeFilters[] = ['label' => 'Ville : ' . $v['nom'], 'url' => $buildRemoveUrl('ville')];
            break;
        }
    }
}

$hasActiveFilters = !empty($activeFilters) || $tri !== 'recent';

$pageTitle = "Catalogue | Patrimoine";

include __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <!-- INTRODUCTION -->

    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb" aria-label="Fil d'Ariane">
                <a href="index.php">Accueil</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Catalogue</span>
            </nav>

            <div class="catalog-hero-row">
                <div>
                    <p class="section-kicker">Collection documentée</p>
                    <h1 class="titre-serif catalog-hero-title">
                        Catalogue des monuments
                    </h1>
                    <p class="catalog-hero-desc">
                        Partez à la découverte des monuments historiques du Maroc et d'Afrique.
                        Filtrez par thématique, pays ou ville pour explorer chaque fiche.
                    </p>
                </div>

                <div class="catalog-stat-pill">
                    <span class="titre-serif catalog-stat-num tabular-nums"><?= $totalMonuments ?></span>
                    <span class="catalog-stat-label">
                        monument<?= $totalMonuments > 1 ? 's' : '' ?> trouvé<?= $totalMonuments > 1 ? 's' : '' ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- CATALOGUE -->

    <section class="container-xl catalog-section">

        <!-- RECHERCHE ET FILTRES -->

        <form method="GET" action="catalogue.php" class="filter-panel catalog-filter-panel">

            <div class="catalog-filter-grid">

                <!-- RECHERCHE -->

                <div>
                    <label for="recherche" class="form-label-sm">
                        Rechercher
                    </label>
                    <div class="catalog-search-wrap">
                        <svg class="icon-sm catalog-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="m20 20-3.5-3.5"/>
                        </svg>
                        <input
                            type="search"
                            id="recherche"
                            name="recherche"
                            value="<?= e($recherche) ?>"
                            placeholder="Nom, ville, mot-clé…"
                            class="form-control catalog-search-input"
                        >
                    </div>
                </div>

                <!-- CATEGORIE -->

                <div>
                    <label for="categorie" class="form-label-sm">
                        Catégorie
                    </label>
                    <select id="categorie" name="categorie" class="form-control">
                        <option value="0">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option
                                value="<?= (int)$cat['id'] ?>"
                                <?= $categorieId === (int)$cat['id'] ? 'selected' : '' ?>
                            >
                                <?= e($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- PAYS -->

                <div>
                    <label for="pays" class="form-label-sm">
                        Pays
                    </label>
                    <select id="pays" name="pays" class="form-control">
                        <option value="0">Tous les pays</option>
                        <?php foreach ($paysListe as $p): ?>
                            <option
                                value="<?= (int)$p['id'] ?>"
                                <?= $paysId === (int)$p['id'] ? 'selected' : '' ?>
                            >
                                <?= e($p['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- VILLE -->

                <div>
                    <label for="ville" class="form-label-sm">
                        Ville
                    </label>
                    <select id="ville" name="ville" class="form-control">
                        <option value="0">Toutes les villes</option>
                        <?php foreach ($villesListe as $v): ?>
                            <option
                                value="<?= (int)$v['id'] ?>"
                                <?= $villeId === (int)$v['id'] ? 'selected' : '' ?>
                            >
                                <?= e($v['nom']) ?> (<?= e($v['pays']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- TRI -->

                <div>
                    <label for="tri" class="form-label-sm">
                        Trier par
                    </label>
                    <select id="tri" name="tri" class="form-control" onchange="this.form.submit()">
                        <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                        <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciens</option>
                        <option value="az" <?= $tri === 'az' ? 'selected' : '' ?>>Nom (A → Z)</option>
                        <option value="za" <?= $tri === 'za' ? 'selected' : '' ?>>Nom (Z → A)</option>
                    </select>
                </div>

            </div>

            <div class="catalog-filter-foot">
                <div class="filter-actions" style="margin-top: 0;">
                    <button type="submit" class="btn btn-sm btn-primary">
                        Appliquer les filtres
                    </button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="catalogue.php" class="btn btn-sm btn-outline">
                            Réinitialiser
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($activeFilters)): ?>
                    <div class="active-filters" aria-label="Filtres actifs">
                        <?php foreach ($activeFilters as $af): ?>
                            <a href="<?= e($af['url']) ?>" class="active-filter-chip" title="Retirer ce filtre">
                                <span><?= e($af['label']) ?></span>
                                <span aria-hidden="true">&times;</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </form>

        <!-- LISTE DES MONUMENTS -->

        <?php if ($totalMonuments > 0): ?>

            <div class="cards-grid-3">

                <?php foreach ($monuments as $monument): ?>

                    <article class="home-monument-card">

                        <a href="fiche.php?id=<?= (int)$monument['id'] ?>" class="home-monument-thumb">
                            <?php if (!empty($monument['image_path'])): ?>
                                <img
                                    src="<?= e($monument['image_path']) ?>"
                                    alt="<?= e($monument['titre']) ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <span class="home-monument-empty">
                                    Image indisponible
                                </span>
                            <?php endif; ?>

                            <span class="home-monument-badge">
                                <?= e($monument['categorie']) ?>
                            </span>
                        </a>

                        <div class="home-monument-body">
                            <p class="home-monument-meta catalog-card-location">
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="1.8"/>
                                    <circle cx="12" cy="10" r="2.5" stroke-width="1.8"/>
                                </svg>
                                <span><?= e($monument['ville']) ?>, <?= e($monument['pays']) ?></span>
                            </p>

                            <h2 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= (int)$monument['id'] ?>">
                                    <?= e($monument['titre']) ?>
                                </a>
                            </h2>

                            <p class="home-monument-desc line-clamp-3">
                                <?= e(strip_tags($monument['description'] ?? '')) ?>
                            </p>

                            <a href="fiche.php?id=<?= (int)$monument['id'] ?>" class="home-monument-link">
                                Découvrir la fiche <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- AUCUN RESULTAT -->

            <div class="empty-panel">

                <div class="empty-icon-circle">
                    <svg class="icon-xl" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/>
                        <path d="m16 16 4 4" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>

                <h2 class="titre-serif empty-title">
                    Aucun monument trouvé
                </h2>

                <p class="empty-desc">
                    Aucun monument ne correspond à vos critères de recherche actuels.
                </p>

                <a href="catalogue.php" class="btn btn-primary">
                    Afficher tous les monuments
                </a>

            </div>

        <?php endif; ?>

    </section>

    <!-- BANDEAU FINAL -->

    <section class="container-xl cta-wrapper">
        <div class="cta-dark-card">
            <div class="cta-dark-copy">
                <p class="cta-dark-kicker">Photographies</p>
                <h2 class="titre-serif cta-dark-title">
                    Découvrez le patrimoine en images
                </h2>
                <p class="cta-dark-text">
                    Parcourez notre galerie photographique pour explorer ces lieux historiques
                    sous un autre angle.
                </p>
            </div>

            <div class="cta-dark-actions">
                <a href="galerie.php" class="btn btn-white">
                    Voir la galerie
                </a>
                <a href="contact.php" class="btn cta-btn-ghost">
                    Nous contacter
                </a>
            </div>
        </div>
    </section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
