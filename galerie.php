<?php
require_once __DIR__ . '/includes/config.php';

// Récupération des catégories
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

// Filtres
$categorieId = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT) ?: 0;
$recherche = trim($_GET['recherche'] ?? '');

if (mb_strlen($recherche) > 100) {
    $recherche = mb_substr($recherche, 0, 100);
}

$triOptions = [
    'recent' => 'i.id DESC',
    'ancien' => 'i.id ASC',
    'az'     => 'm.titre ASC, i.id DESC',
];
$tri = $_GET['tri'] ?? 'recent';
if (!isset($triOptions[$tri])) {
    $tri = 'recent';
}
$orderBy = $triOptions[$tri];

// Requête des images
$sql = "
    SELECT
        i.id AS image_id,
        i.chemin,
        i.legende,
        m.id AS monument_id,
        m.titre,
        m.description,
        c.id AS categorie_id,
        c.nom AS categorie,
        v.nom AS ville,
        p.nom AS pays
    FROM image i
    INNER JOIN monument m ON m.id = i.monument_id
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE 1 = 1
";

$types = '';
$params = [];

if ($categorieId > 0) {
    $sql .= " AND c.id = ?";
    $types .= 'i';
    $params[] = $categorieId;
}

if ($recherche !== '') {
    $sql .= " AND (
        m.titre LIKE ?
        OR v.nom LIKE ?
        OR p.nom LIKE ?
        OR c.nom LIKE ?
    )";

    $motCle = "%$recherche%";

    $types .= 'ssss';
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
}

$sql .= " ORDER BY {$orderBy}";

$stmt = mysqli_prepare($conn, $sql);
$images = [];

if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $images[] = $row;
    }

    mysqli_stmt_close($stmt);
}

$totalImages = count($images);

// Puces de filtres actifs
$baseParams = array_filter([
    'recherche' => $recherche !== '' ? $recherche : null,
    'categorie' => $categorieId > 0 ? $categorieId : null,
    'tri'       => $tri !== 'recent' ? $tri : null,
], static fn($v) => $v !== null);

$buildRemoveUrl = static function (string $key) use ($baseParams): string {
    $copy = $baseParams;
    unset($copy[$key]);
    return 'galerie.php' . ($copy ? '?' . http_build_query($copy) : '');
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
$hasActiveFilters = !empty($activeFilters) || $tri !== 'recent';

$pageTitle = "Galerie | Patrimoine";

include __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <!-- INTRODUCTION -->

    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb" aria-label="Fil d'Ariane">
                <a href="index.php">Accueil</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Galerie</span>
            </nav>

            <div class="catalog-hero-row">
                <div>
                    <p class="section-kicker">Collection photographique</p>
                    <h1 class="titre-serif catalog-hero-title">
                        Galerie du patrimoine
                    </h1>
                    <p class="catalog-hero-desc">
                        Découvrez la richesse architecturale et culturelle du Maroc
                        et de l'Afrique à travers une collection de photographies
                        consacrées aux monuments historiques.
                    </p>
                </div>

                <div class="catalog-stat-pill">
                    <span class="titre-serif catalog-stat-num tabular-nums"><?= $totalImages ?></span>
                    <span class="catalog-stat-label">
                        photographie<?= $totalImages > 1 ? 's' : '' ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- GALERIE -->

    <section id="galerie" class="container-xl catalog-section">

        <!-- RECHERCHE ET FILTRE -->

        <form method="GET" action="galerie.php" class="filter-panel catalog-filter-panel">

            <div class="galerie-filter-grid">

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
                            placeholder="Nom du monument, ville ou pays…"
                            class="form-control catalog-search-input"
                        >
                    </div>
                </div>

                <!-- CATEGORIE -->

                <div>
                    <label for="categorie" class="form-label-sm">
                        Catégorie
                    </label>
                    <select name="categorie" id="categorie" class="form-control">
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

                <!-- TRI -->

                <div>
                    <label for="tri" class="form-label-sm">
                        Trier par
                    </label>
                    <select name="tri" id="tri" class="form-control" onchange="this.form.submit()">
                        <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
                        <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
                        <option value="az" <?= $tri === 'az' ? 'selected' : '' ?>>Monument (A → Z)</option>
                    </select>
                </div>

            </div>

            <div class="catalog-filter-foot">
                <div class="filter-actions" style="margin-top: 0;">
                    <button type="submit" class="btn btn-sm btn-primary">
                        Appliquer les filtres
                    </button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="galerie.php" class="btn btn-sm btn-outline">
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

        <!-- RESULTATS -->

        <?php if ($totalImages > 0): ?>

            <div class="cards-grid-3">

                <?php foreach ($images as $idx => $image): ?>

                    <article class="home-monument-card">

                        <div class="home-monument-thumb">

                            <img
                                src="<?= e($image['chemin']) ?>"
                                alt="<?= e($image['legende'] ?: $image['titre']) ?>"
                                loading="lazy"
                                style="cursor: pointer;"
                                data-index="<?= $idx ?>"
                                data-title="<?= e($image['titre']) ?>"
                                data-place="<?= e($image['ville']) ?>, <?= e($image['pays']) ?>"
                                data-legend="<?= e($image['legende'] ?: '') ?>"
                                data-fiche="fiche.php?id=<?= (int)$image['monument_id'] ?>"
                                onclick="ouvrirImage(this)"
                                onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                            >

                            <div class="hidden home-monument-empty" style="position: absolute; inset: 0;">
                                Image indisponible
                            </div>

                            <span class="home-monument-badge">
                                <?= e($image['categorie']) ?>
                            </span>

                            <button
                                type="button"
                                onclick="ouvrirImageDepuisCarte(this)"
                                class="zoom-btn"
                                aria-label="Agrandir <?= e($image['titre']) ?>"
                            >
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"
                                          stroke-width="2"
                                          stroke-linecap="round"
                                          stroke-linejoin="round"/>
                                </svg>
                            </button>

                        </div>

                        <div class="home-monument-body">

                            <p class="home-monument-meta catalog-card-location">
                                <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="1.8"/>
                                    <circle cx="12" cy="10" r="2.5" stroke-width="1.8"/>
                                </svg>
                                <span><?= e($image['ville']) ?>, <?= e($image['pays']) ?></span>
                            </p>

                            <h2 class="titre-serif home-monument-title">
                                <a href="fiche.php?id=<?= (int)$image['monument_id'] ?>">
                                    <?= e($image['titre']) ?>
                                </a>
                            </h2>

                            <p class="home-monument-desc line-clamp-2">
                                <?= e($image['legende'] ?: strip_tags($image['description'] ?? '')) ?>
                            </p>

                            <a href="fiche.php?id=<?= (int)$image['monument_id'] ?>" class="home-monument-link">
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
                        <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="1.8"/>
                        <circle cx="8.5" cy="8.5" r="1.5" stroke-width="1.8"/>
                        <path d="m21 15-5-5L5 21" stroke-width="1.8"/>
                    </svg>
                </div>

                <h2 class="titre-serif empty-title">
                    Aucune photographie trouvée
                </h2>

                <p class="empty-desc">
                    Aucune image ne correspond à votre recherche actuelle.
                </p>

                <a href="galerie.php" class="btn btn-primary">
                    Voir toutes les photographies
                </a>

            </div>

        <?php endif; ?>

    </section>

    <!-- BANDEAU FINAL -->

    <section class="container-xl cta-wrapper">
        <div class="cta-dark-card">
            <div class="cta-dark-copy">
                <p class="cta-dark-kicker">Explorer davantage</p>
                <h2 class="titre-serif cta-dark-title">
                    Le patrimoine, une richesse à préserver
                </h2>
                <p class="cta-dark-text">
                    Chaque monument raconte une partie de notre histoire.
                    Découvrez notre catalogue complet pour approfondir vos connaissances.
                </p>
            </div>

            <div class="cta-dark-actions">
                <a href="catalogue.php" class="btn btn-white">
                    Explorer le catalogue
                </a>
                <a href="contact.php" class="btn cta-btn-ghost">
                    Nous contacter
                </a>
            </div>
        </div>
    </section>

</main>

<!-- MODALE IMAGE -->

<div
    id="imageModal"
    class="lightbox-modal hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Visionneuse d'image"
    onclick="fermerImage(event)"
>

    <button
        type="button"
        onclick="fermerImage()"
        class="lightbox-close"
        aria-label="Fermer"
    >
        &times;
    </button>

    <button
        type="button"
        id="lightboxPrev"
        onclick="naviguerImage(-1)"
        class="lightbox-nav lightbox-prev"
        aria-label="Image précédente"
    >
        &#8249;
    </button>

    <figure class="lightbox-figure" onclick="event.stopPropagation()">
        <img
            id="imageAgrandie"
            src=""
            alt="Photographie agrandie"
            class="lightbox-img"
        >
        <figcaption class="lightbox-caption">
            <div>
                <p id="lightboxTitle" class="titre-serif lightbox-caption-title"></p>
                <p id="lightboxMeta" class="lightbox-caption-meta"></p>
            </div>
            <a id="lightboxFiche" href="#" class="btn btn-sm btn-white">
                Voir la fiche
            </a>
        </figcaption>
    </figure>

    <button
        type="button"
        id="lightboxNext"
        onclick="naviguerImage(1)"
        class="lightbox-nav lightbox-next"
        aria-label="Image suivante"
    >
        &#8250;
    </button>

</div>

<script>
    (function () {
        const galleryImages = Array.from(document.querySelectorAll('#galerie img[data-index]'));
        let currentIndex = -1;

        function renderLightbox(idx) {
            const visibleImages = galleryImages.filter(img => img.style.display !== 'none');
            if (!visibleImages.length) return;

            currentIndex = (idx + visibleImages.length) % visibleImages.length;
            const img = visibleImages[currentIndex];

            const modal = document.getElementById('imageModal');
            const imageAgrandie = document.getElementById('imageAgrandie');
            const titleEl = document.getElementById('lightboxTitle');
            const metaEl = document.getElementById('lightboxMeta');
            const ficheEl = document.getElementById('lightboxFiche');
            const prevBtn = document.getElementById('lightboxPrev');
            const nextBtn = document.getElementById('lightboxNext');

            imageAgrandie.src = img.src;
            imageAgrandie.alt = img.alt;
            titleEl.textContent = img.dataset.title || '';

            const parts = [img.dataset.place, img.dataset.legend].filter(Boolean);
            metaEl.textContent = parts.join(' — ');
            ficheEl.href = img.dataset.fiche || '#';

            const showNav = visibleImages.length > 1;
            prevBtn?.classList.toggle('hidden', !showNav);
            nextBtn?.classList.toggle('hidden', !showNav);

            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        window.ouvrirImage = function (img) {
            const visibleImages = galleryImages.filter(el => el.style.display !== 'none');
            const idx = visibleImages.indexOf(img);
            renderLightbox(idx >= 0 ? idx : 0);
        };

        window.ouvrirImageDepuisCarte = function (button) {
            const img = button.closest('article')?.querySelector('img[data-index]');
            if (img && img.style.display !== 'none') {
                window.ouvrirImage(img);
            }
        };

        window.naviguerImage = function (delta) {
            if (currentIndex < 0) return;
            renderLightbox(currentIndex + delta);
        };

        window.fermerImage = function (event) {
            if (event && event.target.id !== 'imageModal') {
                return;
            }
            const modal = document.getElementById('imageModal');
            const imageAgrandie = document.getElementById('imageAgrandie');

            modal.classList.add('hidden');
            imageAgrandie.src = '';
            document.body.style.overflow = '';
            currentIndex = -1;
        };

        document.addEventListener('keydown', function (event) {
            const modal = document.getElementById('imageModal');
            if (!modal || modal.classList.contains('hidden')) return;

            if (event.key === 'Escape') {
                window.fermerImage();
            } else if (event.key === 'ArrowLeft') {
                window.naviguerImage(-1);
            } else if (event.key === 'ArrowRight') {
                window.naviguerImage(1);
            }
        });
    })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
