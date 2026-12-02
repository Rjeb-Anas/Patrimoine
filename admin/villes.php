<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des villes";

/* =========================================================
   2. PROTECTION CSRF
========================================================= */

if (empty($_SESSION['csrf_villes'])) {
    $_SESSION['csrf_villes'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_villes'];

/* =========================================================
   3. MESSAGES FLASH
========================================================= */

$erreur = $_SESSION['erreur_villes'] ?? "";
$succes = $_SESSION['succes_villes'] ?? "";

unset(
    $_SESSION['erreur_villes'],
    $_SESSION['succes_villes']
);

/* =========================================================
   4. TRAITEMENT DES FORMULAIRES
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $messageErreur = "";
    $messageSucces = "";

    if (
        !isset($_POST['csrf']) ||
        !hash_equals($csrf, $_POST['csrf'])
    ) {
        $messageErreur = "Requête invalide.";
    }

    /* AJOUTER UNE VILLE */
    elseif (isset($_POST['ajouter'])) {

        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $paysId = filter_input(INPUT_POST, 'pays_id', FILTER_VALIDATE_INT);

        if ($nom === '' || $description === '' || !$paysId) {
            $messageErreur = "Veuillez remplir tous les champs.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM pays WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $paysId);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $paysExiste = mysqli_num_rows($resultat) > 0;

            mysqli_stmt_close($stmt);

            if (!$paysExiste) {
                $messageErreur = "Le pays sélectionné n'existe pas.";
            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO ville (nom, description, pays_id)
                     VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssi",
                    $nom,
                    $description,
                    $paysId
                );

                if (mysqli_stmt_execute($stmt)) {
                    $messageSucces = "Ville ajoutée avec succès.";
                } else {
                    $messageErreur = "Erreur lors de l'ajout de la ville.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }

    /* MODIFIER UNE VILLE */
    elseif (isset($_POST['modifier'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $paysId = filter_input(INPUT_POST, 'pays_id', FILTER_VALIDATE_INT);

        if (!$id || $nom === '' || $description === '' || !$paysId) {
            $messageErreur = "Veuillez remplir tous les champs.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM pays WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $paysId);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $paysExiste = mysqli_num_rows($resultat) > 0;

            mysqli_stmt_close($stmt);

            if (!$paysExiste) {
                $messageErreur = "Le pays sélectionné n'existe pas.";
            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE ville
                     SET nom = ?, description = ?, pays_id = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssii",
                    $nom,
                    $description,
                    $paysId,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {
                    $messageSucces = "Ville modifiée avec succès.";
                } else {
                    $messageErreur = "Erreur lors de la modification.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }

    /* SUPPRIMER UNE VILLE */
    elseif (isset($_POST['supprimer'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $messageErreur = "Ville invalide.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM monument
                 WHERE ville_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($resultat);

            mysqli_stmt_close($stmt);

            if ((int)$row['total'] > 0) {
                $messageErreur =
                    "Impossible de supprimer cette ville : elle contient des monuments.";
            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM ville WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $messageSucces = "Ville supprimée avec succès.";
                } else {
                    $messageErreur = "Cette ville n'existe pas.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }

    /* REDIRECTION POST → GET */

    if ($messageErreur !== "") {
        $_SESSION['erreur_villes'] = $messageErreur;
    }

    if ($messageSucces !== "") {
        $_SESSION['succes_villes'] = $messageSucces;
    }

    header("Location: villes.php");
    exit;
}

/* =========================================================
   5. RÉCUPÉRER LA VILLE À MODIFIER
========================================================= */

$edition = null;

if (isset($_GET['modifier'])) {

    $editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT);

    if ($editId) {

        $stmtEdit = mysqli_prepare(
            $conn,
            "SELECT id, nom, description, pays_id
             FROM ville
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmtEdit, "i", $editId);
        mysqli_stmt_execute($stmtEdit);

        $resultatEdit = mysqli_stmt_get_result($stmtEdit);
        $edition = mysqli_fetch_assoc($resultatEdit);

        mysqli_stmt_close($stmtEdit);
    }
}

/* =========================================================
   6. RÉCUPÉRER LES PAYS
========================================================= */

$resultatPays = mysqli_query(
    $conn,
    "SELECT id, nom FROM pays ORDER BY nom ASC"
);

$paysDisponibles = [];

if ($resultatPays) {
    while ($country = mysqli_fetch_assoc($resultatPays)) {
        $paysDisponibles[] = $country;
    }

    mysqli_free_result($resultatPays);
}

/* =========================================================
   7. RÉCUPÉRER LES VILLES ET LEURS STATISTIQUES
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        v.id,
        v.nom,
        v.description,
        v.pays_id,
        p.nom AS nom_pays,
        p.code_iso,
        COUNT(m.id) AS total_monuments
     FROM ville v
     INNER JOIN pays p ON p.id = v.pays_id
     LEFT JOIN monument m ON m.ville_id = v.id
     GROUP BY
        v.id,
        v.nom,
        v.description,
        v.pays_id,
        p.nom,
        p.code_iso
     ORDER BY v.nom ASC"
);

mysqli_stmt_execute($stmt);
$villes = mysqli_stmt_get_result($stmt);

$totalVilles = mysqli_num_rows($villes);

// Affichage uniquement : liste en mémoire + pays présents dans la liste (filtre)
$listeVilles = mysqli_fetch_all($villes, MYSQLI_ASSOC);
$paysFiltre = array_values(array_unique(array_column($listeVilles, 'nom_pays')));
sort($paysFiltre, SORT_NATURAL | SORT_FLAG_CASE);
$villesVides = count(array_filter($listeVilles, fn($v) => (int)$v['total_monuments'] === 0));

/* =========================================================
   8. STATISTIQUES COMPLÉMENTAIRES
========================================================= */

$resultatStats = mysqli_query(
    $conn,
    "SELECT
        COUNT(DISTINCT pays_id) AS total_pays,
        COUNT(*) AS total_villes
     FROM ville"
);

$stats = mysqli_fetch_assoc($resultatStats);

$totalPaysAvecVilles = (int)$stats['total_pays'];

mysqli_free_result($resultatStats);

$totalMonuments = 0;

$resultatMonuments = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM monument"
);

if ($resultatMonuments) {
    $ligneMonuments = mysqli_fetch_assoc($resultatMonuments);
    $totalMonuments = (int)$ligneMonuments['total'];
    mysqli_free_result($resultatMonuments);
}

/* =========================================================
   9. NAVIGATION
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
                        Gestion des villes
                    </h1>
                    <p class="admin-page-subtitle">
                        Les villes rattachées à un pays, qui accueillent les monuments.
                    </p>
                </div>
                <?php if ($edition): ?>
                    <a href="villes.php" class="btn btn-sm btn-primary">
                        Ajouter une nouvelle ville
                    </a>
                <?php else: ?>
                    <a href="#form-ville" class="btn btn-sm btn-primary">
                        Ajouter une ville
                    </a>
                <?php endif; ?>
            </header>

            <!-- CHIFFRES -->
            <dl class="admin-stats-4">
                <?php foreach ([
                    ['Villes', $totalVilles],
                    ['Pays représentés', $totalPaysAvecVilles],
                    ['Monuments', $totalMonuments],
                    ['Villes sans monument', $villesVides],
                ] as [$lib, $val]): ?>
                    <div class="admin-card">
                        <dd class="titre-serif stat-card-value tabular-nums" style="margin-top: 0;">
                            <?= (int)$val ?>
                        </dd>
                        <dt class="admin-muted-sm" style="margin-top: 0.25rem;"><?= h($lib) ?></dt>
                    </div>
                <?php endforeach; ?>
            </dl>

            <!-- MESSAGES FLASH -->
            <?php if ($erreur !== ""): ?>
                <div data-alerte role="alert" class="alert-box alert-error alert-dismissible">
                    <span><?= h($erreur) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($succes !== ""): ?>
                <div data-alerte data-auto role="status" class="alert-box alert-success alert-dismissible">
                    <span><?= h($succes) ?></span>
                    <button type="button" data-fermer aria-label="Fermer le message" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <!-- FORMULAIRE AJOUT / MODIFICATION -->
            <section id="form-ville" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.5rem;">
                    <div>
                        <h2 class="titre-serif admin-card-title">
                            <?= $edition ? "Modifier la ville" : "Ajouter une ville" ?>
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                            <?= $edition
                                ? "Modifiez les informations de cette ville."
                                : "Ajoutez une nouvelle ville au patrimoine."
                            ?>
                        </p>
                    </div>

                    <?php if ($edition): ?>
                        <span class="pill-badge pill-cyan" style="border-radius: var(--radius-md); padding: 0.375rem 0.75rem; flex-shrink: 0;">
                            Mode modification
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (count($paysDisponibles) === 0): ?>

                    <div class="alert-box alert-orange">
                        Aucun pays n'est disponible.
                        <a href="pays.php" style="font-weight: 600; text-decoration: underline;">Ajouter un pays</a>
                        avant de créer une ville.
                    </div>

                <?php else: ?>

                    <form method="POST" action="villes.php" class="contact-form-stack">

                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                        <?php if ($edition): ?>
                            <input type="hidden" name="id" value="<?= (int)$edition['id'] ?>">
                        <?php endif; ?>

                        <div class="admin-form-grid-2">
                            <div>
                                <label for="nom" class="<?= $etiquette ?>">Nom de la ville</label>
                                <input type="text" id="nom" name="nom" maxlength="255" required
                                       value="<?= h($edition['nom'] ?? '') ?>"
                                       placeholder="Ex : Fès"
                                       class="<?= $champ ?>">
                            </div>

                            <div>
                                <label for="pays_id" class="<?= $etiquette ?>">Pays</label>
                                <select id="pays_id" name="pays_id" required class="<?= $champ ?>">
                                    <option value="">Sélectionner un pays</option>
                                    <?php foreach ($paysDisponibles as $country): ?>
                                        <option value="<?= (int)$country['id'] ?>"
                                            <?= isset($edition['pays_id']) &&
                                                (int)$edition['pays_id'] === (int)$country['id']
                                                ? 'selected' : '' ?>>
                                            <?= h($country['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div>
                            <div class="admin-label-row">
                                <label for="description" class="<?= $etiquette ?>">Description</label>
                                <span id="compteur" class="admin-muted-xs tabular-nums"></span>
                            </div>
                            <textarea id="description" name="description" rows="4" required
                                      placeholder="Description de la ville..."
                                      class="<?= $champ ?> textarea-resize"><?= h($edition['description'] ?? '') ?></textarea>
                        </div>

                        <div class="admin-form-actions">
                            <?php if ($edition): ?>
                                <a href="villes.php" class="btn btn-sm btn-outline">
                                    Annuler
                                </a>
                            <?php endif; ?>

                            <button type="submit" name="<?= $edition ? 'modifier' : 'ajouter' ?>" class="btn btn-sm btn-primary">
                                <?= $edition ? "Enregistrer les modifications" : "Ajouter la ville" ?>
                            </button>
                        </div>
                    </form>

                <?php endif; ?>
            </section>

            <!-- LISTE DES VILLES -->
            <section aria-labelledby="titre-liste">

                <div class="admin-toolbar">
                    <div>
                        <h2 id="titre-liste" class="titre-serif admin-card-title">
                            Liste des villes
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;" aria-live="polite">
                            <span id="nb-resultats"><?= (int)$totalVilles ?></span>
                            ville<?= $totalVilles > 1 ? 's' : '' ?> affichée<?= $totalVilles > 1 ? 's' : '' ?>
                        </p>
                    </div>

                    <?php if ($totalVilles > 0): ?>
                        <div class="admin-toolbar-filters">
                            <label class="sr-only" for="recherche">Rechercher une ville</label>
                            <input type="search" id="recherche" placeholder="Rechercher une ville…"
                                   class="<?= $champ ?>" style="min-width: 14rem;">

                            <label class="sr-only" for="filtre-pays">Filtrer par pays</label>
                            <select id="filtre-pays" class="<?= $champ ?>" style="min-width: 11rem;">
                                <option value="">Tous les pays</option>
                                <?php foreach ($paysFiltre as $pf): ?>
                                    <option value="<?= h($pf) ?>"><?= h($pf) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <label class="admin-checkbox-label">
                                <input type="checkbox" id="filtre-vides" class="admin-checkbox">
                                Sans monument
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($totalVilles === 0): ?>

                    <div class="admin-empty-dashed">
                        <h3 class="titre-serif admin-card-title">Aucune ville disponible</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Les villes ajoutées apparaîtront ici.
                        </p>
                    </div>

                <?php else: ?>

                    <div id="grille" class="admin-cards-grid">

                        <?php foreach ($listeVilles as $ville): ?>
                            <?php $nbMonuments = (int)$ville['total_monuments']; ?>

                            <article class="admin-entity-card"
                                     data-nb="<?= $nbMonuments ?>"
                                     data-pays="<?= h($ville['nom_pays']) ?>"
                                     data-texte="<?= h($ville['nom'] . ' ' . $ville['nom_pays'] . ' ' . $ville['code_iso']) ?>">

                                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                                    <div style="min-width: 0;">
                                        <h3 class="titre-serif truncate" style="font-size: 1.5rem; color: var(--text-strong);">
                                            <?= h($ville['nom']) ?>
                                        </h3>
                                        <p class="admin-muted-sm" style="margin-top: 0.125rem;">
                                            <?= h($ville['nom_pays']) ?>
                                        </p>
                                    </div>
                                    <span class="iso-badge">
                                        <?= h($ville['code_iso']) ?>
                                    </span>
                                </div>

                                <p class="admin-muted-sm coupe-2" style="line-height: 1.625; margin-top: 1rem; min-height: 2.5rem; flex: 1;">
                                    <?= h($ville['description']) ?>
                                </p>

                                <p class="admin-muted-sm" style="margin-top: 1rem;">
                                    <span class="titre-serif tabular-nums" style="font-size: 1.5rem; color: var(--text-strong);">
                                        <?= $nbMonuments ?>
                                    </span>
                                    monument<?= $nbMonuments > 1 ? 's' : '' ?> associé<?= $nbMonuments > 1 ? 's' : '' ?>
                                </p>

                                <div class="admin-card-actions" style="margin-top: 1.25rem;">
                                    <a href="villes.php?modifier=<?= (int)$ville['id'] ?>#form-ville" class="action-edit">
                                        Modifier
                                    </a>

                                    <?php if ($nbMonuments === 0): ?>
                                        <button type="button" data-supprimer="<?= (int)$ville['id'] ?>"
                                                data-titre="<?= h($ville['nom']) ?>" class="action-delete">
                                            Supprimer
                                        </button>
                                    <?php else: ?>
                                        <button type="button" disabled
                                                title="Cette ville possède des monuments."
                                                class="action-disabled">
                                            Supprimer
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <?php if ($nbMonuments > 0): ?>
                                    <p class="admin-muted-xs" style="margin-top: 0.5rem;">
                                        Suppression impossible : cette ville possède des monuments.
                                    </p>
                                <?php endif; ?>
                            </article>

                        <?php endforeach; ?>
                    </div>

                    <p id="aucun" class="hidden admin-empty-filter">
                        Aucune ville ne correspond à votre recherche.
                    </p>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" action="villes.php" class="dialog-body">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer cette ville ?</h2>
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            La ville « <span id="dialogue-titre" style="font-weight: 500;"></span> » sera supprimée définitivement.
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
        if (desc && cpt) {
            var maj = function () { cpt.textContent = desc.value.length.toLocaleString('fr-FR') + ' caractères'; };
            desc.addEventListener('input', maj);
            maj();
        }

        // Recherche + filtre pays + « sans monument » (côté client)
        var champ = document.getElementById('recherche');
        var pays = document.getElementById('filtre-pays');
        var vides = document.getElementById('filtre-vides');
        var cartes = document.querySelectorAll('#grille [data-nb]');
        var nb = document.getElementById('nb-resultats');
        var aucun = document.getElementById('aucun');

        function norm(t) {
            return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        function filtrer() {
            var q = norm(champ.value.trim());
            var n = 0;
            cartes.forEach(function (c) {
                var ok = (!pays.value || c.getAttribute('data-pays') === pays.value) &&
                         (!vides.checked || c.getAttribute('data-nb') === '0') &&
                         (!q || norm(c.getAttribute('data-texte')).indexOf(q) !== -1);
                c.hidden = !ok;
                if (ok) n++;
            });
            nb.textContent = n;
            aucun.classList.toggle('hidden', n !== 0);
        }
        if (champ && pays && vides) {
            champ.addEventListener('input', filtrer);
            pays.addEventListener('change', filtrer);
            vides.addEventListener('change', filtrer);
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

        // En mode modification : placer le curseur dans le nom
        <?php if ($edition): ?>
        var n = document.getElementById('nom');
        if (n) {
            n.focus();
            n.setSelectionRange(n.value.length, n.value.length);
        }
        <?php endif; ?>
    })();
</script>

<?php
mysqli_stmt_close($stmt);
?>
</body>
</html>
