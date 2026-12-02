<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des monuments";

$erreur = "";
$succes = "";

// Messages temporaires après redirection
$erreur = $_SESSION['erreur_monuments'] ?? "";
$succes = $_SESSION['succes_monuments'] ?? "";

unset($_SESSION['erreur_monuments'], $_SESSION['succes_monuments']);

// Protection CSRF
if (empty($_SESSION['csrf_monuments'])) {
    $_SESSION['csrf_monuments'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_monuments'];

$dossierImages = "../images/monuments/";
$cheminImages = "images/monuments/";

if (!is_dir($dossierImages)) {
    mkdir($dossierImages, 0755, true);
}

// Fonction d'enregistrement d'une photo
function enregistrerPhoto($conn, $monumentId, $fichier) {

    if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return true;
    }

    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return "Erreur lors de l'envoi de la photo.";
    }

    if ($fichier['size'] > 2 * 1024 * 1024) {
        return "La photo ne doit pas dépasser 2 Mo.";
    }

    $extension = strtolower(
        pathinfo($fichier['name'], PATHINFO_EXTENSION)
    );

    $types = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($fichier['tmp_name']);

    if (
        !isset($types[$extension]) ||
        $types[$extension] !== $mime ||
        getimagesize($fichier['tmp_name']) === false
    ) {
        return "Format invalide. Utilisez JPG, JPEG ou PNG.";
    }

    $dossier = "../images/monuments/";

    if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
        return "Impossible de créer le dossier des images.";
    }

    $nom = bin2hex(random_bytes(16)) . "." . $extension;
    $chemin = "images/monuments/" . $nom;
    $destination = $dossier . $nom;

    if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
        return "Impossible d'enregistrer la photo.";
    }

    $legende = "Photo de présentation";

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO image (chemin, legende, monument_id)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "ssi", $chemin, $legende, $monumentId);

    if (!mysqli_stmt_execute($stmt)) {
        unlink($destination);
        mysqli_stmt_close($stmt);
        return "Erreur lors de l'enregistrement de la photo.";
    }

    mysqli_stmt_close($stmt);

    return true;
}

// TRAITEMENT DES FORMULAIRES
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $messageErreur = "";
    $messageSucces = "";

    if (
        !isset($_POST['csrf']) ||
        !hash_equals($csrf, $_POST['csrf'])
    ) {
        $messageErreur = "Requête invalide.";
    }

    // AJOUTER
    elseif (isset($_POST['ajouter'])) {

        $titre = trim($_POST['titre'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categorieId = filter_input(INPUT_POST, 'categorie_id', FILTER_VALIDATE_INT);
        $villeId = filter_input(INPUT_POST, 'ville_id', FILTER_VALIDATE_INT);

        if (
            $titre === '' ||
            $description === '' ||
            !$categorieId ||
            !$villeId
        ) {
            $messageErreur = "Veuillez remplir tous les champs obligatoires.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO monument
                 (titre, description, categorie_id, ville_id)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssii",
                $titre,
                $description,
                $categorieId,
                $villeId
            );

            if (mysqli_stmt_execute($stmt)) {

                $id = mysqli_insert_id($conn);

                $photo = enregistrerPhoto(
                    $conn,
                    $id,
                    $_FILES['image'] ?? null
                );

                if ($photo === true) {
                    $messageSucces = "Monument ajouté avec succès.";
                } else {
                    $messageErreur = "Monument ajouté, mais : " . $photo;
                }

            } else {
                $messageErreur = "Erreur lors de l'ajout du monument.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // MODIFIER
    elseif (isset($_POST['modifier'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $titre = trim($_POST['titre'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categorieId = filter_input(INPUT_POST, 'categorie_id', FILTER_VALIDATE_INT);
        $villeId = filter_input(INPUT_POST, 'ville_id', FILTER_VALIDATE_INT);

        if (
            !$id ||
            $titre === '' ||
            $description === '' ||
            !$categorieId ||
            !$villeId
        ) {
            $messageErreur = "Veuillez remplir tous les champs obligatoires.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE monument
                 SET titre = ?, description = ?, categorie_id = ?, ville_id = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssiii",
                $titre,
                $description,
                $categorieId,
                $villeId,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                $photo = enregistrerPhoto(
                    $conn,
                    $id,
                    $_FILES['image'] ?? null
                );

                if ($photo === true) {
                    $messageSucces = "Monument modifié avec succès.";
                } else {
                    $messageErreur = "Monument modifié, mais : " . $photo;
                }

            } else {
                $messageErreur = "Erreur lors de la modification.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // SUPPRIMER
    elseif (isset($_POST['supprimer'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $messageErreur = "Monument invalide.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT chemin FROM image WHERE monument_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $chemins = [];

            while ($row = mysqli_fetch_assoc($resultat)) {
                $chemins[] = $row['chemin'];
            }

            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM monument WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {

                $dossierReel = realpath($dossierImages);

                foreach ($chemins as $chemin) {

                    if (strpos($chemin, $cheminImages) !== 0) {
                        continue;
                    }

                    $fichier = realpath(__DIR__ . "/../" . $chemin);

                    if (
                        $fichier !== false &&
                        $dossierReel !== false &&
                        strpos(
                            $fichier,
                            $dossierReel . DIRECTORY_SEPARATOR
                        ) === 0 &&
                        is_file($fichier)
                    ) {
                        unlink($fichier);
                    }
                }

                $messageSucces = "Monument et images associées supprimés.";

            } else {
                $messageErreur = "Erreur lors de la suppression.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // PRG : REDIRECTION APRÈS POST
    if ($messageErreur !== "") {
        $_SESSION['erreur_monuments'] = $messageErreur;
    }

    if ($messageSucces !== "") {
        $_SESSION['succes_monuments'] = $messageSucces;
    }

    header("Location: monuments.php");
    exit;
}

// RÉCUPÉRER LE MONUMENT À MODIFIER
$edition = null;

if (isset($_GET['modifier'])) {

    $editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM monument WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $editId);
        mysqli_stmt_execute($stmt);

        $resultat = mysqli_stmt_get_result($stmt);
        $edition = mysqli_fetch_assoc($resultat);

        mysqli_stmt_close($stmt);
    }
}

// CATÉGORIES
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nom FROM categorie ORDER BY nom"
);
mysqli_stmt_execute($stmt);
$categories = mysqli_stmt_get_result($stmt);

// VILLES
$stmtVilles = mysqli_prepare(
    $conn,
    "SELECT v.id, v.nom, p.nom AS pays
     FROM ville v
     INNER JOIN pays p ON p.id = v.pays_id
     ORDER BY v.nom"
);
mysqli_stmt_execute($stmtVilles);
$villes = mysqli_stmt_get_result($stmtVilles);

// MONUMENTS ET LEUR DERNIÈRE IMAGE
$stmtMonuments = mysqli_prepare(
    $conn,
    "SELECT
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
            ORDER BY i.id DESC
            LIMIT 1
        ) AS image_principale
     FROM monument m
     INNER JOIN categorie c ON c.id = m.categorie_id
     INNER JOIN ville v ON v.id = m.ville_id
     INNER JOIN pays p ON p.id = v.pays_id
     ORDER BY m.id DESC"
);

mysqli_stmt_execute($stmtMonuments);
$monuments = mysqli_stmt_get_result($stmtMonuments);

$totalMonuments = mysqli_num_rows($monuments);

// Affichage uniquement : liste des catégories pour le filtre + badge messages
$listeMonuments = mysqli_fetch_all($monuments, MYSQLI_ASSOC);
$filtresCat = array_values(array_unique(array_column($listeMonuments, 'categorie')));
sort($filtresCat, SORT_NATURAL | SORT_FLAG_CASE);

$resBadge = mysqli_query($conn, "SELECT COUNT(*) AS total FROM message WHERE lu = 0");
$messagesNonLus = $resBadge ? (int)(mysqli_fetch_assoc($resBadge)['total'] ?? 0) : 0;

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
                        Gestion des monuments
                    </h1>
                    <p class="admin-page-subtitle">
                        <?= (int)$totalMonuments ?> monument<?= $totalMonuments > 1 ? 's' : '' ?> enregistré<?= $totalMonuments > 1 ? 's' : '' ?>.
                    </p>
                </div>
                <?php if ($edition): ?>
                    <a href="monuments.php" class="btn btn-sm btn-primary">
                        Ajouter un nouveau monument
                    </a>
                <?php else: ?>
                    <a href="#formulaire" class="btn btn-sm btn-primary">
                        Ajouter un monument
                    </a>
                <?php endif; ?>
            </header>

            <!-- MESSAGES -->
            <?php if ($erreur): ?>
                <div data-alerte role="alert" class="alert-box alert-error alert-dismissible">
                    <span><?= h($erreur) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($succes): ?>
                <div data-alerte data-auto role="status" class="alert-box alert-success alert-dismissible">
                    <span><?= h($succes) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- FORMULAIRE -->
            <section id="formulaire" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                <div style="margin-bottom: 1.5rem;">
                    <h2 class="titre-serif admin-card-title">
                        <?= $edition ? "Modifier le monument" : "Ajouter un monument" ?>
                    </h2>
                    <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                        Renseignez les informations du monument et sa photo.
                    </p>
                </div>

                <form method="POST" enctype="multipart/form-data" class="admin-form-grid-2">

                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                    <?php if ($edition): ?>
                        <input type="hidden" name="id" value="<?= (int)$edition['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-form-full">
                        <label for="titre" class="<?= $etiquette ?>">Titre du monument</label>
                        <input type="text" id="titre" name="titre" required maxlength="255"
                               value="<?= h($edition['titre'] ?? '') ?>"
                               placeholder="Nom du monument"
                               class="<?= $champ ?>">
                    </div>

                    <div class="admin-form-full">
                        <div class="admin-label-row">
                            <label for="description" class="<?= $etiquette ?>">Description</label>
                            <span id="compteur" class="admin-muted-xs tabular-nums"></span>
                        </div>
                        <textarea id="description" name="description" rows="5" required
                                  placeholder="Description du monument..."
                                  class="<?= $champ ?> textarea-resize"><?= h($edition['description'] ?? '') ?></textarea>
                    </div>

                    <div>
                        <label for="categorie_id" class="<?= $etiquette ?>">Catégorie</label>
                        <select id="categorie_id" name="categorie_id" required class="<?= $champ ?>">
                            <option value="">Sélectionner une catégorie</option>
                            <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?= (int)$c['id'] ?>"
                                    <?= isset($edition['categorie_id']) && $edition['categorie_id'] == $c['id'] ? 'selected' : '' ?>>
                                    <?= h($c['nom']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label for="ville_id" class="<?= $etiquette ?>">Ville</label>
                        <select id="ville_id" name="ville_id" required class="<?= $champ ?>">
                            <option value="">Sélectionner une ville</option>
                            <?php while ($v = mysqli_fetch_assoc($villes)): ?>
                                <option value="<?= (int)$v['id'] ?>"
                                    <?= isset($edition['ville_id']) && $edition['ville_id'] == $v['id'] ? 'selected' : '' ?>>
                                    <?= h($v['nom']) ?> (<?= h($v['pays']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- PHOTO -->
                    <div class="admin-form-full">
                        <label for="image" class="<?= $etiquette ?>">Photo du monument</label>

                        <div class="admin-photo-drop-box">

                            <?php
                            $photoActuelle = null;
                            if ($edition) {
                                $stmtPhoto = mysqli_prepare(
                                    $conn,
                                    "SELECT chemin FROM image
                                     WHERE monument_id = ?
                                     ORDER BY id DESC LIMIT 1"
                                );

                                mysqli_stmt_bind_param(
                                    $stmtPhoto,
                                    "i",
                                    $edition['id']
                                );

                                mysqli_stmt_execute($stmtPhoto);
                                $resultatPhoto = mysqli_stmt_get_result($stmtPhoto);
                                $photoActuelle = mysqli_fetch_assoc($resultatPhoto);
                                mysqli_stmt_close($stmtPhoto);
                            }
                            ?>

                            <div style="display: flex; flex-wrap: wrap; gap: 1.5rem; margin-bottom: 1rem;">
                                <?php if ($photoActuelle): ?>
                                    <div>
                                        <p class="admin-muted-xs" style="margin-bottom: 0.5rem;">Photo actuelle</p>
                                        <img src="../<?= h($photoActuelle['chemin']) ?>" alt="Photo actuelle"
                                             class="photo-preview-img">
                                    </div>
                                <?php endif; ?>

                                <div id="apercu-bloc" class="hidden">
                                    <p class="admin-muted-xs" style="margin-bottom: 0.5rem;">Nouvelle photo</p>
                                    <img id="apercu" alt="Aperçu de la nouvelle photo" class="photo-preview-img">
                                </div>
                            </div>

                            <input type="file" id="image" name="image"
                                   accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                   class="file-input-styled">

                            <p id="aide-photo" class="admin-muted-xs" style="margin-top: 0.75rem;">
                                JPG, JPEG ou PNG — 2 Mo maximum. Facultatif.
                            </p>
                        </div>
                    </div>

                    <!-- BOUTONS -->
                    <div class="admin-form-full admin-form-actions">
                        <?php if ($edition): ?>
                            <a href="monuments.php" class="btn btn-sm btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>

                        <button type="submit" name="<?= $edition ? 'modifier' : 'ajouter' ?>"
                                class="btn btn-sm btn-primary">
                            <?= $edition ? "Enregistrer les modifications" : "Ajouter le monument" ?>
                        </button>
                    </div>
                </form>
            </section>

            <!-- LISTE DES MONUMENTS -->
            <section aria-labelledby="titre-liste">

                <div class="admin-toolbar">
                    <div>
                        <h2 id="titre-liste" class="titre-serif admin-card-title">
                            Liste des monuments
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;" aria-live="polite">
                            <span id="nb-resultats"><?= (int)$totalMonuments ?></span>
                            résultat<?= $totalMonuments > 1 ? 's' : '' ?>
                        </p>
                    </div>

                    <?php if ($totalMonuments > 0): ?>
                        <div class="admin-toolbar-filters">
                            <label class="sr-only" for="recherche">Rechercher un monument</label>
                            <input type="search" id="recherche" placeholder="Rechercher un titre, une ville…"
                                   class="<?= $champ ?>" style="min-width: 16rem;">

                            <label class="sr-only" for="filtre-cat">Filtrer par catégorie</label>
                            <select id="filtre-cat" class="<?= $champ ?>" style="min-width: 12rem;">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($filtresCat as $fc): ?>
                                    <option value="<?= h($fc) ?>"><?= h($fc) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($totalMonuments === 0): ?>

                    <div class="admin-empty-dashed">
                        <h3 style="font-weight: 600; color: var(--text-strong);">Aucun monument disponible</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Les monuments ajoutés apparaîtront ici.
                        </p>
                    </div>

                <?php else: ?>

                    <div id="grille" class="admin-cards-grid">

                        <?php foreach ($listeMonuments as $m): ?>

                            <article class="admin-entity-card admin-entity-card-flush"
                                     data-cat="<?= h($m['categorie']) ?>"
                                     data-texte="<?= h($m['titre'] . ' ' . $m['ville'] . ' ' . $m['pays'] . ' ' . $m['categorie']) ?>">

                                <div class="admin-monument-thumb">
                                    <?php if (!empty($m['image_principale'])): ?>
                                        <img src="../<?= h($m['image_principale']) ?>"
                                             alt="<?= h($m['titre']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="media-card-placeholder">
                                            <span style="font-size: 2rem;">▧</span>
                                            <span class="admin-muted-sm" style="margin-top: 0.5rem;">Aucune image</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div style="display: flex; flex-direction: column; flex: 1; padding: 1rem;">
                                    <p style="font-size: 0.75rem; font-weight: 500; color: var(--cyan-800);">
                                        <?= h($m['categorie']) ?>
                                    </p>

                                    <h3 class="titre-serif truncate" style="font-size: 1.25rem; margin-top: 0.25rem; color: var(--text-strong);">
                                        <?= h($m['titre']) ?>
                                    </h3>

                                    <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                                        <?= h($m['ville']) ?>, <?= h($m['pays']) ?>
                                    </p>

                                    <p class="admin-muted-sm coupe-2" style="margin-top: 0.75rem; flex: 1;">
                                        <?= h($m['description']) ?>
                                    </p>

                                    <div class="admin-card-actions">
                                        <a href="monuments.php?modifier=<?= (int)$m['id'] ?>#formulaire" class="action-edit">
                                            Modifier
                                        </a>

                                        <button type="button" data-supprimer="<?= (int)$m['id'] ?>"
                                                data-titre="<?= h($m['titre']) ?>" class="action-delete">
                                            Supprimer
                                        </button>
                                    </div>
                                </div>
                            </article>

                        <?php endforeach; ?>
                    </div>

                    <p id="aucun" class="hidden admin-empty-filter">
                        Aucun monument ne correspond à votre recherche.
                    </p>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" class="dialog-body">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer ce monument ?</h2>
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            « <span id="dialogue-titre" style="font-weight: 500;"></span> » et toutes ses images
            seront supprimés définitivement.
        </p>

        <div class="dialog-actions">
            <button type="button" id="dialogue-annuler" class="btn btn-sm btn-outline">
                Annuler
            </button>
            <button type="submit" name="supprimer" class="btn btn-sm btn-danger">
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

        // Compteur de caractères
        var desc = document.getElementById('description');
        var cpt = document.getElementById('compteur');
        function majCompteur() { cpt.textContent = desc.value.length.toLocaleString('fr-FR') + ' caractères'; }
        desc.addEventListener('input', majCompteur);
        majCompteur();

        // Aperçu de la nouvelle photo + contrôle de taille
        var fichier = document.getElementById('image');
        var apercu = document.getElementById('apercu');
        var bloc = document.getElementById('apercu-bloc');
        var aide = document.getElementById('aide-photo');
        var aideInitiale = aide.textContent;
        var url = null;

        fichier.addEventListener('change', function () {
            if (url) { URL.revokeObjectURL(url); url = null; }
            var f = fichier.files[0];
            aide.classList.remove('text-error-inline');

            if (!f) { bloc.classList.add('hidden'); aide.textContent = aideInitiale; return; }

            if (f.size > 2 * 1024 * 1024) {
                fichier.value = '';
                bloc.classList.add('hidden');
                aide.textContent = 'Cette photo dépasse 2 Mo. Choisissez un fichier plus léger.';
                aide.classList.add('text-error-inline');
                return;
            }
            url = URL.createObjectURL(f);
            apercu.src = url;
            bloc.classList.remove('hidden');
            aide.textContent = f.name;
        });

        // Recherche + filtre par catégorie (côté client)
        var champ = document.getElementById('recherche');
        var filtre = document.getElementById('filtre-cat');
        var cartes = document.querySelectorAll('#grille [data-cat]');
        var nb = document.getElementById('nb-resultats');
        var aucun = document.getElementById('aucun');

        function norm(t) {
            return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        function filtrer() {
            var q = norm(champ.value.trim());
            var cat = filtre.value;
            var n = 0;
            cartes.forEach(function (c) {
                var ok = (!cat || c.getAttribute('data-cat') === cat) &&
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

        // Confirmation de suppression
        var dlg = document.getElementById('dialogue');
        document.querySelectorAll('[data-supprimer]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.getElementById('dialogue-id').value = b.getAttribute('data-supprimer');
                document.getElementById('dialogue-titre').textContent = b.getAttribute('data-titre');
                dlg.showModal();
            });
        });
        document.getElementById('dialogue-annuler').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });

        // En mode modification : placer le curseur dans le titre
        <?php if ($edition): ?>
        var t = document.getElementById('titre');
        t.focus();
        t.setSelectionRange(t.value.length, t.value.length);
        <?php endif; ?>
    })();
</script>

<?php
mysqli_stmt_close($stmtMonuments);
mysqli_stmt_close($stmtVilles);
mysqli_stmt_close($stmt);
?>
</body>
</html>
