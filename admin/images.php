<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des images";

/* =========================================================
   2. PROTECTION CSRF
========================================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];

/* =========================================================
   3. MESSAGES FLASH
========================================================= */

$messageErreur = $_SESSION['erreur_images'] ?? "";
$messageSucces = $_SESSION['succes_images'] ?? "";

unset(
    $_SESSION['erreur_images'],
    $_SESSION['succes_images']
);

/* =========================================================
   4. DOSSIER DE STOCKAGE
========================================================= */

$cheminCreation = __DIR__ . "/../images/monuments";

if (!is_dir($cheminCreation)) {
    mkdir($cheminCreation, 0755, true);
}

$dossierImages = realpath($cheminCreation);

/* =========================================================
   5. FONCTION D'ENREGISTREMENT D'UNE IMAGE
========================================================= */

function enregistrerImage($fichier, $dossierImages) {

    if (
        !isset($fichier['tmp_name']) ||
        !isset($fichier['error']) ||
        $fichier['error'] !== UPLOAD_ERR_OK
    ) {
        throw new Exception("Erreur lors de l'envoi de l'image.");
    }

    if (!is_uploaded_file($fichier['tmp_name'])) {
        throw new Exception("Fichier envoyé invalide.");
    }

    if ($fichier['size'] > 2 * 1024 * 1024) {
        throw new Exception("L'image ne doit pas dépasser 2 Mo.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($fichier['tmp_name']);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($extensions[$mime])) {
        throw new Exception("Format invalide. Utilisez JPG, JPEG ou PNG.");
    }

    $extension = $extensions[$mime];

    $nomFichier = bin2hex(random_bytes(16)) . "." . $extension;

    $destination = $dossierImages . DIRECTORY_SEPARATOR . $nomFichier;

    if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
        throw new Exception("Impossible d'enregistrer l'image.");
    }

    return "images/monuments/" . $nomFichier;
}

/* =========================================================
   6. TRAITEMENT DES FORMULAIRES
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {

        $messageErreur = "Requête invalide. Actualisez la page.";

    } else {

        $action = $_POST['action'] ?? '';

        /* -------------------------------------------------
           AJOUTER UNE IMAGE
        ------------------------------------------------- */

        if ($action === 'ajouter') {

            $monumentId = filter_input(
                INPUT_POST,
                'monument_id',
                FILTER_VALIDATE_INT
            );

            $legende = trim($_POST['legende'] ?? '');

            if (!$monumentId || $monumentId <= 0) {

                $messageErreur = "Veuillez sélectionner un monument.";

            } elseif ($legende === '') {

                $messageErreur = "Veuillez saisir une légende.";

            } elseif (mb_strlen($legende) > 255) {

                $messageErreur = "La légende ne doit pas dépasser 255 caractères.";

            } elseif (!isset($_FILES['image'])) {

                $messageErreur = "Veuillez sélectionner une image.";

            } elseif ($dossierImages === false) {

                $messageErreur = "Le dossier de stockage des images est introuvable.";

            } else {

                // Vérifier l'existence du monument

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM monument WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $monumentId);
                mysqli_stmt_execute($stmt);

                $resultat = mysqli_stmt_get_result($stmt);
                $monumentExiste = mysqli_fetch_assoc($resultat);

                mysqli_stmt_close($stmt);

                if (!$monumentExiste) {

                    $messageErreur = "Le monument sélectionné n'existe pas.";

                } else {

                    $cheminImage = null;
                    $stmt = null;

                    try {

                        // Enregistrer le fichier physiquement

                        $cheminImage = enregistrerImage(
                            $_FILES['image'],
                            $dossierImages
                        );

                        // Enregistrer les informations dans MySQL

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO image (chemin, legende, monument_id)
                             VALUES (?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception("Erreur de préparation de la requête SQL.");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssi",
                            $cheminImage,
                            $legende,
                            $monumentId
                        );

                        if (mysqli_stmt_execute($stmt)) {

                            $messageSucces = "Image ajoutée avec succès.";

                        } else {

                            throw new Exception(
                                "Erreur lors de l'enregistrement dans la base de données."
                            );
                        }

                        mysqli_stmt_close($stmt);
                        $stmt = null;

                    } catch (Throwable $e) {

                        if ($stmt !== null) {
                            mysqli_stmt_close($stmt);
                        }

                        // Supprimer le fichier si l'insertion échoue

                        if ($cheminImage !== null) {

                            $nom = basename($cheminImage);

                            $fichierPhysique = $dossierImages .
                                DIRECTORY_SEPARATOR . $nom;

                            if (is_file($fichierPhysique)) {
                                unlink($fichierPhysique);
                            }
                        }

                        $messageErreur = $e->getMessage();
                    }
                }
            }

        /* -------------------------------------------------
           SUPPRIMER UNE IMAGE
        ------------------------------------------------- */

        } elseif ($action === 'supprimer') {

            $id = filter_input(
                INPUT_POST,
                'id',
                FILTER_VALIDATE_INT
            );

            if (!$id || $id <= 0) {

                $messageErreur = "Identifiant de l'image invalide.";

            } else {

                // Récupérer le chemin de l'image

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT chemin FROM image WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);

                $resultat = mysqli_stmt_get_result($stmt);
                $image = mysqli_fetch_assoc($resultat);

                mysqli_stmt_close($stmt);

                if (!$image) {

                    $messageErreur = "Image introuvable.";

                } else {

                    // Supprimer de la base de données

                    $stmt = mysqli_prepare(
                        $conn,
                        "DELETE FROM image WHERE id = ?"
                    );

                    mysqli_stmt_bind_param($stmt, "i", $id);

                    if (mysqli_stmt_execute($stmt)) {

                        if (mysqli_stmt_affected_rows($stmt) > 0) {

                            // Supprimer le fichier physique

                            $nomFichier = basename($image['chemin']);

                            $fichierPhysique = $dossierImages !== false
                                ? $dossierImages . DIRECTORY_SEPARATOR . $nomFichier
                                : false;

                            if (
                                $fichierPhysique !== false &&
                                is_file($fichierPhysique)
                            ) {
                                unlink($fichierPhysique);
                            }

                            $messageSucces = "Image supprimée avec succès.";

                        } else {

                            $messageErreur = "Image introuvable.";
                        }

                    } else {

                        $messageErreur = "Erreur lors de la suppression.";
                    }

                    mysqli_stmt_close($stmt);
                }
            }

        } else {

            $messageErreur = "Action inconnue.";
        }
    }

    // PRG : Post -> Redirect -> Get

    if ($messageErreur !== "") {
        $_SESSION['erreur_images'] = $messageErreur;
    }

    if ($messageSucces !== "") {
        $_SESSION['succes_images'] = $messageSucces;
    }

    header("Location: images.php");
    exit;
}

/* =========================================================
   7. STATISTIQUES
========================================================= */

$resultatStats = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COUNT(DISTINCT monument_id) AS monuments
     FROM image"
);

$stats = mysqli_fetch_assoc($resultatStats);

$totalImages = (int)($stats['total'] ?? 0);
$totalMonumentsAvecImages = (int)($stats['monuments'] ?? 0);

mysqli_free_result($resultatStats);

/* =========================================================
   8. LISTE DES MONUMENTS
========================================================= */

$resultatMonuments = mysqli_query(
    $conn,
    "SELECT id, titre FROM monument ORDER BY titre ASC"
);

$monuments = [];

if ($resultatMonuments) {
    while ($monument = mysqli_fetch_assoc($resultatMonuments)) {
        $monuments[] = $monument;
    }

    mysqli_free_result($resultatMonuments);
}

/* =========================================================
   9. LISTE DES IMAGES
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        i.id,
        i.chemin,
        i.legende,
        i.monument_id,
        m.titre AS monument
     FROM image i
     INNER JOIN monument m ON i.monument_id = m.id
     ORDER BY i.id DESC"
);

mysqli_stmt_execute($stmt);
$resultatImages = mysqli_stmt_get_result($stmt);

$totalImagesListe = mysqli_num_rows($resultatImages);

// Affichage uniquement : liste en mémoire + monuments présents (filtre)
$listeImages = mysqli_fetch_all($resultatImages, MYSQLI_ASSOC);
$monumentsFiltre = array_values(array_unique(array_column($listeImages, 'monument')));
sort($monumentsFiltre, SORT_NATURAL | SORT_FLAG_CASE);
$monumentsSansImage = max(0, count($monuments) - $totalMonumentsAvecImages);

/* =========================================================
   10. NAVIGATION
========================================================= */

$messagesNonLus = 0;

$resultatNonLus = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM message WHERE lu = 0"
);

if ($resultatNonLus) {
    $ligneNonLus = mysqli_fetch_assoc($resultatNonLus);
    $messagesNonLus = (int)$ligneNonLus['total'];
    mysqli_free_result($resultatNonLus);
}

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

$champ = "admin-control";
$etiquette = "form-label-sm";

$cssPath = __DIR__ . '/../css/style.css';
$cssVersion = file_exists($cssPath) ? filemtime($cssPath) : time();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> — Administration Patrimoine</title>
<script>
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
<body class="theme-stone">

<div class="admin">

    <!-- =====================================
         BARRE LATÉRALE (toujours fixe à gauche)
    ====================================== -->
    <?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>


    <!-- =====================================
         CONTENU
    ====================================== -->
    <main class="admin-main">
        <div class="admin-container">

            <header class="admin-page-header">
                <div>
                    <h1 class="titre-serif admin-page-title">
                        Gestion des images
                    </h1>
                    <p class="admin-page-subtitle">
                        La galerie visuelle des monuments du catalogue.
                    </p>
                </div>
                <a href="#form-image" class="btn btn-sm btn-primary">
                    Ajouter une image
                </a>
            </header>

            <!-- CHIFFRES -->
            <dl class="admin-stats-3">
                <?php foreach ([
                    ['Images', $totalImages],
                    ['Monuments illustrés', $totalMonumentsAvecImages],
                    ['Monuments sans image', $monumentsSansImage],
                ] as [$lib, $val]): ?>
                    <div class="admin-card">
                        <dd class="titre-serif stat-card-value tabular-nums" style="margin-top: 0;">
                            <?= (int)$val ?>
                        </dd>
                        <dt class="admin-muted-sm" style="margin-top: 0.25rem;"><?= h($lib) ?></dt>
                    </div>
                <?php endforeach; ?>
            </dl>

            <!-- NOTIFICATIONS -->
            <?php if ($messageSucces !== ""): ?>
                <div data-alerte data-auto role="status" class="alert-box alert-success alert-dismissible">
                    <span><?= h($messageSucces) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($messageErreur !== ""): ?>
                <div data-alerte role="alert" class="alert-box alert-error alert-dismissible">
                    <span><?= h($messageErreur) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- FORMULAIRE D'AJOUT -->
            <section id="form-image" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                <div style="margin-bottom: 1.5rem;">
                    <h2 class="titre-serif admin-card-title">Ajouter une image</h2>
                    <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                        Formats acceptés : JPG, JPEG et PNG. Taille maximale : 2 Mo.
                    </p>
                </div>

                <?php if (count($monuments) === 0): ?>

                    <div class="alert-box alert-orange">
                        Ajoutez d'abord un monument avant d'ajouter des images.
                        <a href="monuments.php" style="font-weight: 600; text-decoration: underline; margin-left: 0.25rem;">Ajouter un monument</a>
                    </div>

                <?php else: ?>

                    <form method="POST" enctype="multipart/form-data" action="images.php" class="admin-form-grid-2">

                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="ajouter">

                        <div>
                            <label for="monument_id" class="<?= $etiquette ?>">Monument</label>
                            <select name="monument_id" id="monument_id" required class="<?= $champ ?>">
                                <option value="">Sélectionner un monument</option>
                                <?php foreach ($monuments as $monument): ?>
                                    <option value="<?= (int)$monument['id'] ?>"><?= h($monument['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="legende" class="<?= $etiquette ?>">Légende</label>
                            <input type="text" id="legende" name="legende" required maxlength="255"
                                   placeholder="Ex : Vue principale du monument"
                                   class="<?= $champ ?>">
                        </div>

                        <!-- ZONE DE DÉPÔT -->
                        <div class="admin-form-full">
                            <span class="<?= $etiquette ?>" id="etiquette-image">Image</span>

                            <label id="zone" for="image" class="dropzone">
                                <svg class="icon-xl" style="color: var(--text-faint);" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>
                                </svg>
                                <span style="font-size: 0.875rem; color: var(--text-body);">
                                    <span style="font-weight: 600; color: var(--cyan-800);">Choisir un fichier</span>
                                    ou le glisser ici
                                </span>
                                <span id="info-fichier" class="admin-muted-xs">
                                    JPG, JPEG ou PNG — 2 Mo maximum
                                </span>
                                <input type="file" id="image" name="image" required
                                       aria-labelledby="etiquette-image"
                                       accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                       class="sr-only">
                            </label>

                            <p id="erreur-fichier" class="hidden text-error-inline" style="font-size: 0.875rem; margin-top: 0.5rem;" role="alert"></p>
                        </div>

                        <!-- APERÇU -->
                        <div id="preview-container" class="hidden admin-form-full">
                            <p class="<?= $etiquette ?>" style="margin-bottom: 0.5rem;">Aperçu</p>
                            <img id="preview-image" src="" alt="Aperçu de l'image sélectionnée"
                                 style="max-height: 16rem; border-radius: var(--radius-md); border: 1px solid var(--border-stone);">
                        </div>

                        <div class="admin-form-full admin-form-actions">
                            <button type="submit" class="btn btn-sm btn-primary" style="padding-inline: 1.5rem;">
                                Ajouter l'image
                            </button>
                        </div>
                    </form>

                <?php endif; ?>
            </section>

            <!-- GALERIE -->
            <section aria-labelledby="titre-liste">

                <div class="admin-toolbar">
                    <div>
                        <h2 id="titre-liste" class="titre-serif admin-card-title">
                            Galerie des images
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;" aria-live="polite">
                            <span id="nb-resultats"><?= (int)$totalImagesListe ?></span>
                            image<?= $totalImagesListe > 1 ? 's' : '' ?> affichée<?= $totalImagesListe > 1 ? 's' : '' ?>
                        </p>
                    </div>

                    <?php if ($totalImagesListe > 0): ?>
                        <div class="admin-toolbar-filters">
                            <label class="sr-only" for="recherche">Rechercher une image</label>
                            <input type="search" id="recherche" placeholder="Rechercher une légende…"
                                   class="<?= $champ ?>" style="min-width: 15rem;">

                            <label class="sr-only" for="filtre-monument">Filtrer par monument</label>
                            <select id="filtre-monument" class="<?= $champ ?>" style="min-width: 13rem;">
                                <option value="">Tous les monuments</option>
                                <?php foreach ($monumentsFiltre as $mf): ?>
                                    <option value="<?= h($mf) ?>"><?= h($mf) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($totalImagesListe === 0): ?>

                    <div class="admin-empty-dashed">
                        <h3 class="titre-serif admin-card-title">Aucune image</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Les images ajoutées apparaîtront ici.
                        </p>
                    </div>

                <?php else: ?>

                    <div id="grille" class="admin-cards-grid">

                        <?php foreach ($listeImages as $image): ?>

                            <article class="admin-entity-card admin-entity-card-flush"
                                     data-monument="<?= h($image['monument']) ?>"
                                     data-texte="<?= h($image['legende'] . ' ' . $image['monument']) ?>">

                                <button type="button" data-voir
                                        data-src="../<?= h($image['chemin']) ?>"
                                        data-legende="<?= h($image['legende']) ?>"
                                        aria-label="Agrandir l'image : <?= h($image['legende']) ?>"
                                        class="admin-monument-thumb" style="display: block; width: 100%; cursor: zoom-in;">
                                    <img src="../<?= h($image['chemin']) ?>"
                                         alt="<?= h($image['legende']) ?>" loading="lazy">
                                </button>

                                <div style="display: flex; flex-direction: column; flex: 1; padding: 1rem;">
                                    <p style="font-size: 0.75rem; font-weight: 500; color: var(--cyan-800);">
                                        <?= h($image['monument']) ?>
                                    </p>
                                    <h3 class="coupe-2" style="font-weight: 600; color: var(--text-strong); margin-top: 0.25rem; flex: 1;">
                                        <?= h($image['legende']) ?>
                                    </h3>
                                    <p class="admin-muted-xs" style="margin-top: 0.5rem;">
                                        Image n° <?= (int)$image['id'] ?>
                                    </p>

                                    <div class="admin-card-actions">
                                        <button type="button" data-supprimer="<?= (int)$image['id'] ?>"
                                                data-titre="<?= h($image['legende']) ?>"
                                                data-src="../<?= h($image['chemin']) ?>"
                                                class="action-delete">
                                            Supprimer l'image
                                        </button>
                                    </div>
                                </div>
                            </article>

                        <?php endforeach; ?>
                    </div>

                    <p id="aucun" class="hidden admin-empty-filter">
                        Aucune image ne correspond à votre recherche.
                    </p>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Visionneuse -->
<dialog id="visionneuse" class="admin-dialog is-wide">
    <div class="admin-card-head">
        <p id="visionneuse-legende" style="font-weight: 600;"></p>
        <button type="button" id="visionneuse-fermer" aria-label="Fermer"
                class="alert-close" style="font-size: 1.5rem; color: var(--text-soft);">&times;</button>
    </div>
    <div style="padding: 1rem; background-color: var(--bg-stone-subtle);">
        <img id="visionneuse-image" src="" alt="" style="margin-inline: auto; max-height: 75vh; width: auto; border-radius: var(--radius-sm);">
    </div>
</dialog>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" action="images.php" class="dialog-body">
        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer cette image ?</h2>
        <img id="dialogue-image" src="" alt="" style="margin-top: 1rem; height: 8rem; width: 100%; object-fit: cover; border-radius: var(--radius-md);">
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            « <span id="dialogue-titre" style="font-weight: 500;"></span> » sera supprimée définitivement,
            fichier compris.
        </p>

        <div class="dialog-actions">
            <button type="button" id="dialogue-annuler" class="btn btn-sm btn-outline">
                Annuler
            </button>
            <button type="submit" class="btn btn-sm btn-danger">
                Supprimer
            </button>
        </div>
    </form>
</dialog>

<script>
    (function () {
        // Thème clair / sombre
        document.getElementById('theme').addEventListener('click', function () {
            var sombre = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('theme', sombre ? 'dark' : 'light'); } catch (e) {}
        });

        // Alertes : fermeture + disparition automatique du succès
        document.querySelectorAll('[data-alerte]').forEach(function (a) {
            a.querySelector('[data-fermer]').addEventListener('click', function () { a.remove(); });
            if (a.hasAttribute('data-auto')) setTimeout(function () { a.remove(); }, 6000);
        });

        // Dépôt d'image : glisser-déposer, aperçu et contrôles
        var input = document.getElementById('image');
        if (input) {
            var zone = document.getElementById('zone');
            var info = document.getElementById('info-fichier');
            var infoInitiale = info.textContent;
            var erreur = document.getElementById('erreur-fichier');
            var bloc = document.getElementById('preview-container');
            var apercu = document.getElementById('preview-image');
            var url = null;

            function taille(o) { return o < 1048576 ? Math.round(o / 1024) + ' Ko' : (o / 1048576).toFixed(1).replace('.', ',') + ' Mo'; }

            function refuser(msg) {
                input.value = '';
                bloc.classList.add('hidden');
                info.textContent = infoInitiale;
                erreur.textContent = msg;
                erreur.classList.remove('hidden');
            }

            function verifier() {
                if (url) { URL.revokeObjectURL(url); url = null; }
                erreur.classList.add('hidden');
                var f = input.files[0];
                if (!f) { bloc.classList.add('hidden'); info.textContent = infoInitiale; return; }
                if (['image/jpeg', 'image/png'].indexOf(f.type) === -1) { refuser('Format invalide. Utilisez JPG, JPEG ou PNG.'); return; }
                if (f.size > 2 * 1024 * 1024) { refuser('L\u2019image ne doit pas dépasser 2 Mo (' + taille(f.size) + ').'); return; }
                url = URL.createObjectURL(f);
                apercu.src = url;
                bloc.classList.remove('hidden');
                info.textContent = f.name + ' — ' + taille(f.size);
            }

            input.addEventListener('change', verifier);

            ['dragenter', 'dragover'].forEach(function (ev) {
                zone.addEventListener(ev, function (e) {
                    e.preventDefault();
                    zone.classList.add('is-dragging');
                });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                zone.addEventListener(ev, function () {
                    zone.classList.remove('is-dragging');
                });
            });
            zone.addEventListener('drop', function (e) {
                e.preventDefault();
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    verifier();
                }
            });
        }

        // Recherche + filtre par monument (côté client)
        var champ = document.getElementById('recherche');
        var filtre = document.getElementById('filtre-monument');
        var cartes = document.querySelectorAll('#grille [data-monument]');
        var nb = document.getElementById('nb-resultats');
        var aucun = document.getElementById('aucun');

        function norm(t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
        function filtrer() {
            var q = norm(champ.value.trim());
            var n = 0;
            cartes.forEach(function (c) {
                var ok = (!filtre.value || c.getAttribute('data-monument') === filtre.value) &&
                         (!q || norm(c.getAttribute('data-texte')).indexOf(q) !== -1);
                c.hidden = !ok;
                if (ok) n++;
            });
            nb.textContent = n;
            aucun.classList.toggle('hidden', n !== 0);
        }
        if (champ && filtre) {
            champ.addEventListener('input', filtrer);
            filtre.addEventListener('change', filtrer);
        }

        // Visionneuse
        var vis = document.getElementById('visionneuse');
        document.querySelectorAll('[data-voir]').forEach(function (b) {
            b.addEventListener('click', function () {
                var img = document.getElementById('visionneuse-image');
                img.src = b.getAttribute('data-src');
                img.alt = b.getAttribute('data-legende');
                document.getElementById('visionneuse-legende').textContent = b.getAttribute('data-legende');
                vis.showModal();
            });
        });
        document.getElementById('visionneuse-fermer').addEventListener('click', function () { vis.close(); });
        vis.addEventListener('click', function (e) { if (e.target === vis) vis.close(); });

        // Confirmation de suppression
        var dlg = document.getElementById('dialogue');
        document.querySelectorAll('[data-supprimer]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.getElementById('dialogue-id').value = b.getAttribute('data-supprimer');
                document.getElementById('dialogue-titre').textContent = b.getAttribute('data-titre');
                document.getElementById('dialogue-image').src = b.getAttribute('data-src');
                dlg.showModal();
            });
        });
        document.getElementById('dialogue-annuler').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    })();
</script>

<?php
mysqli_stmt_close($stmt);
?>
</body>
</html>
