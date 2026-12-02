<?php
require_once __DIR__ . '/includes/config.php';

// =====================================================
// 1. VÉRIFICATION DE L'IDENTIFIANT
// =====================================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: catalogue.php');
    exit;
}

// =====================================================
// 2. RÉCUPÉRATION DU MONUMENT
// =====================================================

$sql = "
    SELECT
        m.id,
        m.titre,
        m.description,
        c.nom  AS categorie,
        c.id   AS categorie_id,
        v.nom  AS ville,
        v.description AS description_ville,
        p.nom  AS pays,
        p.code_iso
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville     v ON v.id = m.ville_id
    INNER JOIN pays      p ON p.id = v.pays_id
    WHERE m.id = ?
    LIMIT 1
";

$stmt    = mysqli_prepare($conn, $sql);
$monument = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $monument = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Monument inexistant → 404
if (!$monument) {
    http_response_code(404);
    $pageTitle = 'Monument introuvable | Patrimoine';
    include __DIR__ . '/includes/header.php';
    ?>
    <main class="main-content main-stone">
        <section class="fiche-404">
            <div class="fiche-404-card">
                <div class="empty-icon-circle">
                    <svg class="icon-xl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                        <path d="M12 8v5m0 3h.01" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <h1 class="empty-title">Monument introuvable</h1>
                <p class="empty-desc">Ce monument n'existe pas ou a été supprimé.</p>
                <a href="catalogue.php" class="btn btn-primary">
                    Retour au catalogue
                </a>
            </div>
        </section>
    </main>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// =====================================================
// 3. IMAGES DU MONUMENT
// =====================================================

$images = [];

$stmtImg = mysqli_prepare($conn,
    'SELECT id, chemin, legende FROM image WHERE monument_id = ? ORDER BY id ASC'
);

if ($stmtImg) {
    mysqli_stmt_bind_param($stmtImg, 'i', $id);
    mysqli_stmt_execute($stmtImg);
    $resImg = mysqli_stmt_get_result($stmtImg);
    while ($row = mysqli_fetch_assoc($resImg)) {
        $images[] = $row;
    }
    mysqli_stmt_close($stmtImg);
}

$imgPrincipale = $images[0] ?? null;

// =====================================================
// 4. AUTRES MONUMENTS (même catégorie en priorité)
// =====================================================

$autresMonuments = [];

$sqlAutres = "
    SELECT
        m.id,
        m.titre,
        c.nom AS categorie,
        v.nom AS ville,
        p.nom AS pays,
        (
            SELECT i.chemin FROM image i
            WHERE i.monument_id = m.id
            ORDER BY i.id ASC LIMIT 1
        ) AS image_path
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville     v ON v.id = m.ville_id
    INNER JOIN pays      p ON p.id = v.pays_id
    WHERE m.id != ?
    ORDER BY (m.categorie_id = ?) DESC, m.id DESC
    LIMIT 3
";

$stmtAutres = mysqli_prepare($conn, $sqlAutres);

if ($stmtAutres) {
    mysqli_stmt_bind_param($stmtAutres, 'ii', $id, $monument['categorie_id']);
    mysqli_stmt_execute($stmtAutres);
    $resAutres = mysqli_stmt_get_result($stmtAutres);
    while ($row = mysqli_fetch_assoc($resAutres)) {
        $autresMonuments[] = $row;
    }
    mysqli_stmt_close($stmtAutres);
}

// =====================================================
// 5. COORDONNÉES & MÉTADONNÉES
// =====================================================

/**
 * Retourne les coordonnées GPS connues d'un monument (ou de sa ville en repli).
 */
function getMonumentCoordinates(array $monument): ?array
{
    $normaliser = static function (string $texte): string {
        $texte = mb_strtolower(trim($texte), 'UTF-8');
        $remplacements = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '’' => '\'',
        ];
        return strtr($texte, $remplacements);
    };

    $coordonneesMonuments = [
        'mosquee al quaraouiyine' => ['lat' => 34.06488, 'lng' => -4.97344, 'zoom' => 17],
        'medersa bou inania'      => ['lat' => 34.06224, 'lng' => -4.98261, 'zoom' => 17],
        'bab boujloud'            => ['lat' => 34.06168, 'lng' => -4.98431, 'zoom' => 17],
        'mosquee koutoubia'       => ['lat' => 31.62417, 'lng' => -7.99361, 'zoom' => 16],
        'palais de la bahia'      => ['lat' => 31.62158, 'lng' => -7.98186, 'zoom' => 17],
        'tour hassan'             => ['lat' => 34.02417, 'lng' => -6.82278, 'zoom' => 16],
        'mausolee mohammed v'     => ['lat' => 34.02292, 'lng' => -6.82167, 'zoom' => 17],
        'bab mansour'             => ['lat' => 33.89331, 'lng' => -5.56536, 'zoom' => 17],
        'pyramides de gizeh'      => ['lat' => 29.97923, 'lng' => 31.13420, 'zoom' => 15],
        'grand sphinx de gizeh'   => ['lat' => 29.97527, 'lng' => 31.13757, 'zoom' => 16],
        'mosquee djingareyber'    => ['lat' => 16.77111, 'lng' => -3.01028, 'zoom' => 16],
        'tour eiffel'             => ['lat' => 48.85837, 'lng' => 2.29448,  'zoom' => 16],
        'alhambra'                => ['lat' => 37.17608, 'lng' => -3.58814, 'zoom' => 16],
        'colisee de rome'         => ['lat' => 41.89021, 'lng' => 12.49223, 'zoom' => 16],
        'sainte-sophie'           => ['lat' => 41.00858, 'lng' => 28.98017, 'zoom' => 16],
        "amphitheatre d'el jem"   => ['lat' => 35.29642, 'lng' => 10.70688, 'zoom' => 16],
    ];

    $coordonneesVilles = [
        'fes'        => ['lat' => 34.03313, 'lng' => -5.00028, 'zoom' => 13],
        'marrakech'  => ['lat' => 31.62947, 'lng' => -7.98108, 'zoom' => 13],
        'rabat'      => ['lat' => 34.02088, 'lng' => -6.84165, 'zoom' => 13],
        'meknes'     => ['lat' => 33.89352, 'lng' => -5.54727, 'zoom' => 13],
        'casablanca' => ['lat' => 33.57311, 'lng' => -7.58984, 'zoom' => 13],
        'tanger'     => ['lat' => 35.75946, 'lng' => -5.83395, 'zoom' => 13],
        'le caire'   => ['lat' => 30.04442, 'lng' => 31.23571, 'zoom' => 12],
        'tombouctou' => ['lat' => 16.76659, 'lng' => -3.00256, 'zoom' => 13],
        'paris'      => ['lat' => 48.85661, 'lng' => 2.35222,  'zoom' => 13],
        'grenade'    => ['lat' => 37.17734, 'lng' => -3.59856, 'zoom' => 13],
        'rome'       => ['lat' => 41.90278, 'lng' => 12.49637, 'zoom' => 13],
        'istanbul'   => ['lat' => 41.00824, 'lng' => 28.97836, 'zoom' => 12],
        'tunis'      => ['lat' => 36.80649, 'lng' => 10.18153, 'zoom' => 13],
    ];

    $cleTitre = $normaliser((string) ($monument['titre'] ?? ''));
    if (isset($coordonneesMonuments[$cleTitre])) {
        return $coordonneesMonuments[$cleTitre] + ['precision' => 'exact'];
    }

    $cleVille = $normaliser((string) ($monument['ville'] ?? ''));
    if (isset($coordonneesVilles[$cleVille])) {
        return $coordonneesVilles[$cleVille] + ['precision' => 'city'];
    }

    return null;
}

$coordsMonument = getMonumentCoordinates($monument);
$requeteCarte = trim($monument['titre'] . ', ' . $monument['ville'] . ', ' . $monument['pays']);

$googleMapsUrl = $coordsMonument && $coordsMonument['precision'] === 'exact'
    ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($coordsMonument['lat'] . ',' . $coordsMonument['lng'])
    : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($requeteCarte);

$osmUrl = $coordsMonument
    ? 'https://www.openstreetmap.org/?mlat=' . $coordsMonument['lat'] . '&mlon=' . $coordsMonument['lng'] . '#map=' . $coordsMonument['zoom'] . '/' . $coordsMonument['lat'] . '/' . $coordsMonument['lng']
    : 'https://www.openstreetmap.org/search?query=' . rawurlencode($requeteCarte);

$mapDataJson = json_encode([
    'titre'     => $monument['titre'],
    'categorie' => $monument['categorie'],
    'ville'     => $monument['ville'],
    'pays'      => $monument['pays'],
    'image'     => $imgPrincipale['chemin'] ?? '',
    'coords'    => $coordsMonument,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$pageTitle = e($monument['titre']) . ' | Patrimoine';

// JSON pour le lightbox (sécurisé)
$imagesJson = json_encode(
    array_map(fn($img) => [
        'src' => $img['chemin'],
        'alt' => $img['legende'] ?: $monument['titre'],
        'leg' => $img['legende'] ?: '',
    ], $images),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

include __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <!-- ================================================ -->
    <!-- EN-TÊTE HERO                                      -->
    <!-- ================================================ -->

    <section class="fiche-hero">
        <div class="container-xl fiche-hero-inner">

            <!-- Fil d'Ariane -->
            <nav class="catalog-breadcrumb" aria-label="Fil d'Ariane">
                <a href="index.php">Accueil</a>
                <span aria-hidden="true">/</span>
                <a href="catalogue.php">Catalogue</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($monument['titre']) ?></span>
            </nav>

            <!-- Badge catégorie -->
            <p class="section-kicker"><?= e($monument['categorie']) ?></p>

            <!-- Titre -->
            <h1 class="titre-serif fiche-hero-title">
                <?= e($monument['titre']) ?>
            </h1>

            <!-- Localisation -->
            <div class="fiche-hero-loc-row">
                <div class="fiche-hero-loc">
                    <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="1.8"/>
                        <circle cx="12" cy="10" r="2.5" stroke-width="1.8"/>
                    </svg>
                    <span><?= e($monument['ville']) ?>, <?= e($monument['pays']) ?></span>
                </div>
                <a href="#carte-monument" class="fiche-hero-map-link">
                    <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 20-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13 6-3m-6 3V7m6 10 4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span>Voir sur la carte</span>
                </a>
            </div>

        </div>
    </section>

    <!-- ================================================ -->
    <!-- CORPS : GALERIE + INFOS                           -->
    <!-- ================================================ -->

    <section class="container-xl fiche-body">

        <div class="fiche-layout">

            <!-- ---- COLONNE GAUCHE : GALERIE ---- -->
            <div class="fiche-media-col">

                <!-- Image principale -->
                <div class="fiche-main-photo" id="ficheMainWrap">

                    <?php if ($imgPrincipale): ?>
                        <img
                            id="imagePrincipale"
                            src="<?= e($imgPrincipale['chemin']) ?>"
                            alt="<?= e($imgPrincipale['legende'] ?: $monument['titre']) ?>"
                            class="fiche-main-img"
                            onclick="ouvrirImage(0)"
                        >
                        <!-- Bouton zoom -->
                        <button
                            type="button"
                            class="fiche-zoom-btn"
                            onclick="ouvrirImage(0)"
                            aria-label="Agrandir la photo"
                        >
                            <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 3h6m0 0v6m0-6-7 7M9 21H3m0 0v-6m0 6 7-7"/>
                            </svg>
                        </button>

                    <?php else: ?>
                        <div class="fiche-no-photo">
                            <svg class="icon-2xl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="1.5"/>
                                <circle cx="8.5" cy="8.5" r="1.5" stroke-width="1.5"/>
                                <path d="m21 15-5-5L5 21" stroke-width="1.5"/>
                            </svg>
                            <p>Aucune image disponible</p>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Vignettes -->
                <?php if (count($images) > 1): ?>
                    <div class="fiche-thumbs-grid">
                        <?php foreach ($images as $index => $image): ?>
                            <button
                                type="button"
                                class="fiche-thumb-btn<?= $index === 0 ? ' is-active' : '' ?>"
                                data-index="<?= $index ?>"
                                onclick="changerImage(this, <?= $index ?>)"
                                aria-label="Voir photo <?= $index + 1 ?>"
                            >
                                <img
                                    src="<?= e($image['chemin']) ?>"
                                    alt="<?= e($image['legende'] ?: $monument['titre']) ?>"
                                    loading="lazy"
                                >
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p class="fiche-photo-count">
                        <span id="photoIdx">1</span> / <?= count($images) ?> photo<?= count($images) > 1 ? 's' : '' ?>
                    </p>
                <?php endif; ?>

            </div>

            <!-- ---- COLONNE DROITE : INFOS ---- -->
            <div class="fiche-info-col">

                <!-- Carte infos -->
                <div class="fiche-info-card">

                    <div class="fiche-info-header">
                        <span class="fiche-cat-pill"><?= e($monument['categorie']) ?></span>
                    </div>

                    <!-- Localisation détaillée -->
                    <div class="fiche-meta-block">
                        <p class="fiche-meta-label">
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="2"/>
                                <circle cx="12" cy="10" r="2.5" stroke-width="2"/>
                            </svg>
                            Localisation
                        </p>
                        <p class="fiche-meta-value"><?= e($monument['ville']) ?></p>
                        <p class="fiche-meta-sub"><?= e($monument['pays']) ?></p>
                    </div>

                    <?php if (!empty($monument['description_ville'])): ?>
                    <div class="fiche-meta-block">
                        <p class="fiche-meta-label">
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke-width="2"/>
                                <path d="M12 8v4l3 3" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            À propos de <?= e($monument['ville']) ?>
                        </p>
                        <p class="fiche-meta-desc"><?= nl2br(e($monument['description_ville'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Nombre de photos -->
                    <?php if (!empty($images)): ?>
                    <div class="fiche-meta-block">
                        <p class="fiche-meta-label">
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5" stroke-width="2"/>
                                <path d="m21 15-5-5L5 21" stroke-width="2"/>
                            </svg>
                            Photographies
                        </p>
                        <p class="fiche-meta-value"><?= count($images) ?> photo<?= count($images) > 1 ? 's' : '' ?></p>
                    </div>
                    <?php endif; ?>

                </div>

                <!-- Description -->
                <div class="fiche-desc-card">
                    <h2 class="fiche-desc-title titre-serif">À propos du monument</h2>
                    <div class="fiche-desc-body">
                        <?= nl2br(e($monument['description'])) ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="fiche-actions">
                    <a href="catalogue.php" class="btn btn-surface">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                        Retour au catalogue
                    </a>
                    <?php if (!empty($images)): ?>
                    <button type="button" class="btn btn-primary" onclick="ouvrirImage(0)">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5" stroke-width="2"/>
                            <path d="m21 15-5-5L5 21" stroke-width="2"/>
                        </svg>
                        Voir en plein écran
                    </button>
                    <?php endif; ?>
                    <a href="#carte-monument" class="btn btn-outline">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="2"/>
                            <circle cx="12" cy="10" r="2.5" stroke-width="2"/>
                        </svg>
                        Localiser
                    </a>
                    <a href="export.php?id=<?= (int)$monument['id'] ?>&amp;download=1" class="btn btn-outline">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5 5 5-5M12 15V3"/>
                        </svg>
                        Télécharger XML
                    </a>
                </div>

            </div>

        </div>

    </section>

    <!-- ================================================ -->
    <!-- GALERIE COMPLÈTE                                  -->
    <!-- ================================================ -->

    <?php if (count($images) > 1): ?>
    <section class="fiche-gallery-band">
        <div class="container-xl fiche-gallery-inner">

            <div class="fiche-section-head">
                <p class="section-kicker">Collection photographique</p>
                <h2 class="titre-serif fiche-section-title">Galerie du monument</h2>
                <p class="fiche-section-desc">
                    Toutes les photographies disponibles pour ce monument.
                </p>
            </div>

            <div class="fiche-gallery-grid">
                <?php foreach ($images as $index => $image): ?>
                    <button
                        type="button"
                        class="fiche-photo-card"
                        onclick="ouvrirImage(<?= $index ?>)"
                        aria-label="Agrandir : <?= e($image['legende'] ?: $monument['titre']) ?>"
                    >
                        <div class="fiche-photo-box">
                            <img
                                src="<?= e($image['chemin']) ?>"
                                alt="<?= e($image['legende'] ?: $monument['titre']) ?>"
                                loading="lazy"
                            >
                            <div class="fiche-photo-overlay">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 3h6m0 0v6m0-6-7 7M9 21H3m0 0v-6m0 6 7-7"/>
                                </svg>
                            </div>
                        </div>
                        <?php if (!empty($image['legende'])): ?>
                            <p class="fiche-photo-caption"><?= e($image['legende']) ?></p>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

        </div>
    </section>
    <?php endif; ?>

    <!-- ================================================ -->
    <!-- EMPLACEMENT SUR LA CARTE                          -->
    <!-- ================================================ -->

    <section id="carte-monument" class="container-xl fiche-map-section">
        <div class="fiche-map-card">
            <div class="fiche-map-head">
                <div>
                    <p class="section-kicker">Emplacement géographique</p>
                    <h2 class="titre-serif fiche-section-title">Localiser <?= e($monument['titre']) ?></h2>
                    <p class="fiche-map-place">
                        <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="2"/>
                            <circle cx="12" cy="10" r="2.5" stroke-width="2"/>
                        </svg>
                        <span><?= e($monument['ville']) ?>, <?= e($monument['pays']) ?></span>
                        <span id="ficheMapCoords" class="fiche-map-coords tabular-nums">
                            <?php if ($coordsMonument): ?>
                                <?= number_format(abs($coordsMonument['lat']), 4) ?>° <?= $coordsMonument['lat'] >= 0 ? 'N' : 'S' ?>,
                                <?= number_format(abs($coordsMonument['lng']), 4) ?>° <?= $coordsMonument['lng'] >= 0 ? 'E' : 'O' ?>
                            <?php endif; ?>
                        </span>
                    </p>
                </div>

                <div class="fiche-map-actions">
                    <button type="button" id="ficheMapModeToggle" class="btn btn-sm btn-surface" hidden>
                        <span>Vue satellite</span>
                    </button>
                    <button type="button" id="ficheMapRecenter" class="btn btn-sm btn-surface" hidden>
                        <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="M12 2v3m0 14v3M2 12h3m14 0h3"/>
                        </svg>
                        <span>Recentrer</span>
                    </button>
                    <a id="ficheMapGoogleLink" href="<?= e($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">
                        <span>Google Maps</span>
                        <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17 17 7M8 7h9v9"/>
                        </svg>
                    </a>
                    <a id="ficheMapOsmLink" href="<?= e($osmUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                        <span>OpenStreetMap</span>
                    </a>
                </div>
            </div>

            <div class="fiche-map-stage">
                <div id="ficheMapCanvas" class="fiche-map-canvas" role="region" aria-label="Carte de localisation de <?= e($monument['titre']) ?>"></div>
                <div id="ficheMapLoading" class="fiche-map-status">
                    <span class="fiche-map-spinner" aria-hidden="true"></span>
                    <span>Chargement de la carte…</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================ -->
    <!-- AUTRES MONUMENTS                                  -->
    <!-- ================================================ -->

    <?php if (!empty($autresMonuments)): ?>
    <section class="container-xl fiche-autres-section">

        <div class="fiche-section-head">
            <p class="section-kicker">À découvrir également</p>
            <h2 class="titre-serif fiche-section-title">Autres monuments</h2>
        </div>

        <div class="home-monuments-grid">
            <?php foreach ($autresMonuments as $autre): ?>
                <article class="home-monument-card">

                    <div class="monument-card-thumb">
                        <?php if (!empty($autre['image_path'])): ?>
                            <img
                                src="<?= e($autre['image_path']) ?>"
                                alt="<?= e($autre['titre']) ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="monument-card-placeholder">
                                <svg class="icon-xl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="1.5"/>
                                    <circle cx="8.5" cy="8.5" r="1.5" stroke-width="1.5"/>
                                    <path d="m21 15-5-5L5 21" stroke-width="1.5"/>
                                </svg>
                            </div>
                        <?php endif; ?>
                        <span class="monument-card-badge"><?= e($autre['categorie']) ?></span>
                    </div>

                    <div class="monument-card-body">
                        <h3 class="monument-card-title"><?= e($autre['titre']) ?></h3>
                        <p class="catalog-card-location">
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="2"/>
                                <circle cx="12" cy="10" r="2.5" stroke-width="2"/>
                            </svg>
                            <?= e($autre['ville']) ?>, <?= e($autre['pays']) ?>
                        </p>
                        <a
                            href="fiche.php?id=<?= (int)$autre['id'] ?>"
                            class="monument-card-link"
                            aria-label="Découvrir <?= e($autre['titre']) ?>"
                        >
                            Découvrir
                            <svg class="icon-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                </article>
            <?php endforeach; ?>
        </div>

    </section>
    <?php endif; ?>

    <!-- ================================================ -->
    <!-- CTA FOOTER                                        -->
    <!-- ================================================ -->

    <section class="container-xl" style="padding-block: 0 5rem;">
        <div class="cta-dark-card">
            <p class="section-kicker" style="color: var(--cyan-300);">Explorer davantage</p>
            <h2 class="titre-serif" style="font-size: clamp(1.5rem,3vw,2.25rem); color: #fff; margin-bottom: 0.75rem;">
                Continuez votre voyage patrimonial
            </h2>
            <p style="color: rgba(255,255,255,0.72); max-width: 42ch; margin: 0 auto 2rem;">
                Des centaines de monuments vous attendent dans le catalogue et la galerie.
            </p>
            <div class="cta-dark-actions">
                <a href="catalogue.php" class="btn btn-primary">
                    Parcourir le catalogue
                </a>
                <a href="galerie.php" class="btn btn-surface">
                    Voir la galerie
                </a>
            </div>
        </div>
    </section>

</main>

<!-- ================================================ -->
<!-- LIGHTBOX                                          -->
<!-- ================================================ -->

<div
    id="imageModal"
    class="lightbox-modal hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Visionneuse de photos"
    onclick="fermerSiDehors(event)"
>

    <!-- Fermer -->
    <button
        type="button"
        class="lightbox-close"
        onclick="fermerImage()"
        aria-label="Fermer"
    >
        <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12"/>
        </svg>
    </button>

    <!-- Précédent -->
    <button
        type="button"
        id="lightboxPrev"
        class="lightbox-nav lightbox-prev"
        onclick="imagePrecedente(event)"
        aria-label="Photo précédente"
    >
        <svg class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
    </button>

    <!-- Image + légende -->
    <figure class="lightbox-figure">
        <img id="imageAgrandie" src="" alt="" class="lightbox-img">
        <figcaption class="lightbox-caption" id="lightboxCaption">
            <p class="lightbox-caption-title" id="lightboxLeg"></p>
            <p class="lightbox-caption-meta" id="lightboxMeta"></p>
        </figcaption>
    </figure>

    <!-- Suivant -->
    <button
        type="button"
        id="lightboxNext"
        class="lightbox-nav lightbox-next"
        onclick="imageSuivante(event)"
        aria-label="Photo suivante"
    >
        <svg class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </button>

    <!-- Compteur -->
    <div class="lightbox-counter" id="lightboxCounter"></div>

</div>

<script>
const imagesMonument = <?= $imagesJson ?>;
const titreMonument  = <?= json_encode($monument['titre'], JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let   imageActuelle  = 0;

/* ---------- Vignettes ---------- */
function changerImage(button, index) {
    imageActuelle = index;
    const principale = document.getElementById('imagePrincipale');
    const img = imagesMonument[index];
    if (principale && img) {
        principale.src = img.src;
        principale.alt = img.alt;
    }
    // État actif sur les vignettes
    document.querySelectorAll('.fiche-thumb-btn').forEach((b, i) => {
        b.classList.toggle('is-active', i === index);
    });
    // Compteur
    const cpt = document.getElementById('photoIdx');
    if (cpt) cpt.textContent = index + 1;
}

/* ---------- Lightbox ---------- */
function ouvrirImage(index) {
    if (!imagesMonument.length) return;
    imageActuelle = index;
    actualiserLightbox();
    document.getElementById('imageModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    document.getElementById('imageAgrandie').focus();
}

function actualiserLightbox() {
    const img = imagesMonument[imageActuelle];
    if (!img) return;

    document.getElementById('imageAgrandie').src = img.src;
    document.getElementById('imageAgrandie').alt = img.alt;

    const leg = document.getElementById('lightboxLeg');
    const meta = document.getElementById('lightboxMeta');
    const caption = document.getElementById('lightboxCaption');
    if (img.leg) {
        leg.textContent = img.leg;
        caption.style.display = '';
    } else {
        leg.textContent = titreMonument;
        caption.style.display = '';
    }
    meta.textContent = (imageActuelle + 1) + ' / ' + imagesMonument.length;

    const ctr = document.getElementById('lightboxCounter');
    if (ctr) ctr.textContent = (imageActuelle + 1) + ' / ' + imagesMonument.length;

    // Masquer nav si 1 seule image
    const showNav = imagesMonument.length > 1;
    document.getElementById('lightboxPrev').style.display = showNav ? '' : 'none';
    document.getElementById('lightboxNext').style.display = showNav ? '' : 'none';
}

function fermerImage() {
    document.getElementById('imageModal').classList.add('hidden');
    document.getElementById('imageAgrandie').src = '';
    document.body.style.overflow = '';
}

function fermerSiDehors(event) {
    if (event.target.id === 'imageModal') fermerImage();
}

function imageSuivante(event) {
    if (event) event.stopPropagation();
    imageActuelle = (imageActuelle + 1) % imagesMonument.length;
    actualiserLightbox();
}

function imagePrecedente(event) {
    if (event) event.stopPropagation();
    imageActuelle = (imageActuelle - 1 + imagesMonument.length) % imagesMonument.length;
    actualiserLightbox();
}

document.addEventListener('keydown', function(e) {
    if (document.getElementById('imageModal').classList.contains('hidden')) return;
    if (e.key === 'Escape')      fermerImage();
    if (e.key === 'ArrowRight')  imageSuivante();
    if (e.key === 'ArrowLeft')   imagePrecedente();
});

/* ---------- Carte interactive (Leaflet + CartoDB Clair/Sombre + Nominatim) ---------- */
(function () {
    const data = <?= $mapDataJson ?>;
    const canvasEl = document.getElementById('ficheMapCanvas');
    const statusEl = document.getElementById('ficheMapLoading');
    const coordsEl = document.getElementById('ficheMapCoords');
    const recenterBtn = document.getElementById('ficheMapRecenter');
    const googleLink = document.getElementById('ficheMapGoogleLink');
    const osmLink = document.getElementById('ficheMapOsmLink');
    if (!canvasEl || !data) return;

    function formatCoord(lat, lng) {
        const latDir = lat >= 0 ? 'N' : 'S';
        const lngDir = lng >= 0 ? 'E' : 'O';
        return Math.abs(lat).toFixed(4) + '° ' + latDir + ', ' + Math.abs(lng).toFixed(4) + '° ' + lngDir;
    }

    function escapeText(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function showErrorState(msg) {
        if (!statusEl) return;
        statusEl.classList.add('is-fallback');
        statusEl.innerHTML = '<span>' + escapeText(msg) + '</span>';
    }

    async function geocodeQuery(query) {
        const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query);
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return null;
        const items = await res.json();
        if (!Array.isArray(items) || !items.length) return null;
        const lat = parseFloat(items[0].lat);
        const lng = parseFloat(items[0].lon);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
        return { lat, lng };
    }

    async function resolveCoordinates() {
        if (data.coords && data.coords.precision === 'exact') {
            return data.coords;
        }
        try {
            const exact = await geocodeQuery([data.titre, data.ville, data.pays].filter(Boolean).join(', '));
            if (exact) {
                return { lat: exact.lat, lng: exact.lng, zoom: 16, precision: 'exact' };
            }
            if (data.coords) return data.coords;
            const city = await geocodeQuery([data.ville, data.pays].filter(Boolean).join(', '));
            if (city) {
                return { lat: city.lat, lng: city.lng, zoom: 13, precision: 'city' };
            }
        } catch (err) {
            if (data.coords) return data.coords;
        }
        return null;
    }

    function loadLeafletAssets() {
        return new Promise(function (resolve, reject) {
            if (window.L) {
                resolve();
                return;
            }
            const css = document.createElement('link');
            css.rel = 'stylesheet';
            css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(css);

            const script = document.createElement('script');
            script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            script.async = true;
            script.onload = resolve;
            script.onerror = reject;
            document.body.appendChild(script);
        });
    }

    async function initMap() {
        let target;
        try {
            await loadLeafletAssets();
            target = await resolveCoordinates();
        } catch (e) {
            showErrorState('Carte interactive indisponible hors ligne. Utilisez Google Maps ou OpenStreetMap ci-dessus.');
            return;
        }

        if (!target || !window.L) {
            showErrorState('Emplacement exact introuvable sur la carte. Utilisez Google Maps ci-dessus.');
            return;
        }

        const lat = target.lat;
        const lng = target.lng;
        const zoom = target.zoom || 15;

        if (coordsEl) {
            coordsEl.textContent = formatCoord(lat, lng);
        }
        if (googleLink) {
            googleLink.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(lat + ',' + lng);
        }
        if (osmLink) {
            osmLink.href = 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lng + '#map=' + zoom + '/' + lat + '/' + lng;
        }

        const map = L.map(canvasEl, {
            center: [lat, lng],
            zoom: zoom,
            scrollWheelZoom: false
        });

        const osmTiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        });

        const esriStreetTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri, OpenStreetMap contributors'
        });

        const satelliteTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery'
        });

        let activeStreetLayer = osmTiles;
        let isSatellite = false;
        let osmErrors = 0;

        osmTiles.on('tileerror', function () {
            osmErrors += 1;
            if (!isSatellite && activeStreetLayer === osmTiles && osmErrors >= 3) {
                map.removeLayer(osmTiles);
                activeStreetLayer = esriStreetTiles;
                esriStreetTiles.addTo(map);
            }
        });

        activeStreetLayer.addTo(map);

        const modeToggleBtn = document.getElementById('ficheMapModeToggle');
        if (modeToggleBtn) {
            modeToggleBtn.hidden = false;
            modeToggleBtn.addEventListener('click', function () {
                isSatellite = !isSatellite;
                canvasEl.classList.toggle('is-satellite', isSatellite);
                const label = modeToggleBtn.querySelector('span');
                if (isSatellite) {
                    map.removeLayer(activeStreetLayer);
                    satelliteTiles.addTo(map);
                    if (label) label.textContent = 'Vue plan';
                } else {
                    map.removeLayer(satelliteTiles);
                    activeStreetLayer.addTo(map);
                    if (label) label.textContent = 'Vue satellite';
                }
            });
        }

        const pinIcon = L.divIcon({
            className: 'fiche-map-pin-wrap',
            html:
                '<span class="fiche-map-pin-pulse"></span>' +
                '<svg class="fiche-map-pin-svg" viewBox="0 0 32 42" fill="none" aria-hidden="true">' +
                    '<path d="M16 1.5C8.54 1.5 2.5 7.54 2.5 15c0 9.86 11.72 22.98 12.22 23.53a1.72 1.72 0 0 0 2.56 0C17.78 37.98 29.5 24.86 29.5 15 29.5 7.54 23.46 1.5 16 1.5Z" fill="#0e7490" stroke="#ffffff" stroke-width="2.5"/>' +
                    '<circle cx="16" cy="15" r="5" fill="#e0b36a" stroke="#ffffff" stroke-width="1.8"/>' +
                '</svg>',
            iconSize: [32, 42],
            iconAnchor: [16, 40],
            popupAnchor: [0, -38]
        });

        const imgHtml = data.image
            ? '<img class="fiche-map-popup-img" src="' + escapeText(data.image) + '" alt="' + escapeText(data.titre) + '">'
            : '';

        const popupHtml =
            '<div class="fiche-map-popup">' +
                imgHtml +
                '<div class="fiche-map-popup-body">' +
                    '<span class="fiche-map-popup-cat">' + escapeText(data.categorie) + '</span>' +
                    '<strong class="fiche-map-popup-title">' + escapeText(data.titre) + '</strong>' +
                    '<span class="fiche-map-popup-loc">' + escapeText(data.ville + ', ' + data.pays) + '</span>' +
                '</div>' +
            '</div>';

        const marker = L.marker([lat, lng], { icon: pinIcon }).addTo(map);
        marker.bindPopup(popupHtml, { maxWidth: 250, className: 'fiche-map-leaflet-popup' }).openPopup();

        if (statusEl) {
            statusEl.classList.add('is-hidden');
        }

        if (recenterBtn) {
            recenterBtn.hidden = false;
            recenterBtn.addEventListener('click', function () {
                map.flyTo([lat, lng], zoom, { duration: 0.7 });
                marker.openPopup();
            });
        }
    }

    initMap();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
