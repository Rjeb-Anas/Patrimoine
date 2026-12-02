<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des pays";


/* =========================================================
   2. PROTECTION CSRF
========================================================= */

if (empty($_SESSION['csrf_pays'])) {
    $_SESSION['csrf_pays'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_pays'];


/* =========================================================
   3. MESSAGES FLASH
========================================================= */

$erreur = $_SESSION['erreur_pays'] ?? "";
$succes = $_SESSION['succes_pays'] ?? "";

unset(
    $_SESSION['erreur_pays'],
    $_SESSION['succes_pays']
);


/* =========================================================
   4. TRAITEMENT DES FORMULAIRES
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $messageErreur = "";
    $messageSucces = "";

    // Vérification CSRF
    if (
        !isset($_POST['csrf']) ||
        !hash_equals($csrf, $_POST['csrf'])
    ) {

        $messageErreur = "Requête invalide.";

    }

    /* -----------------------------------------------------
       AJOUTER UN PAYS
    ----------------------------------------------------- */

    elseif (isset($_POST['ajouter'])) {

        $nom = trim($_POST['nom'] ?? '');
        $codeIso = strtoupper(trim($_POST['code_iso'] ?? ''));

        if ($nom === '' || $codeIso === '') {

            $messageErreur = "Veuillez remplir tous les champs.";

        } elseif (!preg_match('/^[A-Z]{2}$/', $codeIso)) {

            $messageErreur = "Le code ISO doit contenir exactement deux lettres.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pays (nom, code_iso)
                 VALUES (?, ?)"
            );

            mysqli_stmt_bind_param($stmt, "ss", $nom, $codeIso);

            if (mysqli_stmt_execute($stmt)) {

                $messageSucces = "Pays ajouté avec succès.";

            } else {

                if (mysqli_errno($conn) === 1062) {
                    $messageErreur = "Ce pays ou ce code ISO existe déjà.";
                } else {
                    $messageErreur = "Erreur lors de l'ajout du pays.";
                }
            }

            mysqli_stmt_close($stmt);
        }
    }


    /* -----------------------------------------------------
       MODIFIER UN PAYS
    ----------------------------------------------------- */

    elseif (isset($_POST['modifier'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nom = trim($_POST['nom'] ?? '');
        $codeIso = strtoupper(trim($_POST['code_iso'] ?? ''));

        if (!$id || $nom === '' || $codeIso === '') {

            $messageErreur = "Veuillez remplir tous les champs.";

        } elseif (!preg_match('/^[A-Z]{2}$/', $codeIso)) {

            $messageErreur = "Le code ISO doit contenir exactement deux lettres.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE pays
                 SET nom = ?, code_iso = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $nom,
                $codeIso,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                $messageSucces = "Pays modifié avec succès.";

            } else {

                if (mysqli_errno($conn) === 1062) {
                    $messageErreur = "Ce pays ou ce code ISO existe déjà.";
                } else {
                    $messageErreur = "Erreur lors de la modification.";
                }
            }

            mysqli_stmt_close($stmt);
        }
    }


    /* -----------------------------------------------------
       SUPPRIMER UN PAYS
    ----------------------------------------------------- */

    elseif (isset($_POST['supprimer'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {

            $messageErreur = "Pays invalide.";

        } else {

            // Vérifier si le pays possède des villes
            $stmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM ville
                 WHERE pays_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($resultat);

            mysqli_stmt_close($stmt);

            if ((int)$row['total'] > 0) {

                $messageErreur = "Impossible de supprimer ce pays : il possède des villes.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM pays WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $messageSucces = "Pays supprimé avec succès.";
                } else {
                    $messageErreur = "Ce pays n'existe pas.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }


    /* -----------------------------------------------------
       REDIRECTION POST → GET
    ----------------------------------------------------- */

    if ($messageErreur !== "") {
        $_SESSION['erreur_pays'] = $messageErreur;
    }

    if ($messageSucces !== "") {
        $_SESSION['succes_pays'] = $messageSucces;
    }

    header("Location: pays.php");
    exit;
}


/* =========================================================
   5. RÉCUPÉRER LE PAYS À MODIFIER
========================================================= */

$edition = null;

if (isset($_GET['modifier'])) {

    $editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, nom, code_iso
             FROM pays
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $editId);
        mysqli_stmt_execute($stmt);

        $resultat = mysqli_stmt_get_result($stmt);
        $edition = mysqli_fetch_assoc($resultat);

        mysqli_stmt_close($stmt);
    }
}


/* =========================================================
   6. RÉCUPÉRER LES PAYS ET LEURS STATISTIQUES
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.id,
        p.nom,
        p.code_iso,
        COUNT(v.id) AS total_villes
     FROM pays p
     LEFT JOIN ville v ON v.pays_id = p.id
     GROUP BY p.id, p.nom, p.code_iso
     ORDER BY p.nom ASC"
);

mysqli_stmt_execute($stmt);

$pays = mysqli_stmt_get_result($stmt);

$totalPays = mysqli_num_rows($pays);

// Affichage uniquement : liste en mémoire, chiffres de synthèse, badge messages
$listePays = mysqli_fetch_all($pays, MYSQLI_ASSOC);
$totalVillesLiees = array_sum(array_map(fn($p) => (int)$p['total_villes'], $listePays));
$paysSansVille = count(array_filter($listePays, fn($p) => (int)$p['total_villes'] === 0));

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
                        Gestion des pays
                    </h1>
                    <p class="admin-page-subtitle">
                        Les pays auxquels sont rattachées les villes et les monuments.
                    </p>
                </div>
                <?php if ($edition): ?>
                    <a href="pays.php" class="btn btn-sm btn-primary">
                        Ajouter un nouveau pays
                    </a>
                <?php else: ?>
                    <a href="#form-pays" class="btn btn-sm btn-primary">
                        Ajouter un pays
                    </a>
                <?php endif; ?>
            </header>

            <!-- CHIFFRES -->
            <dl class="admin-stats-3">
                <?php foreach ([
                    ['Pays', $totalPays],
                    ['Villes rattachées', $totalVillesLiees],
                    ['Pays sans ville', $paysSansVille],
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

            <!-- FORMULAIRE -->
            <section id="form-pays" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.5rem;">
                    <div>
                        <h2 class="titre-serif admin-card-title">
                            <?= $edition ? "Modifier le pays" : "Ajouter un pays" ?>
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                            <?= $edition
                                ? "Modifiez les informations du pays."
                                : "Ajoutez un nouveau pays au patrimoine."
                            ?>
                        </p>
                    </div>

                    <?php if ($edition): ?>
                        <span class="pill-badge pill-cyan" style="border-radius: var(--radius-md); padding: 0.375rem 0.75rem; flex-shrink: 0;">
                            Mode modification
                        </span>
                    <?php endif; ?>
                </div>

                <form method="POST" action="pays.php" class="contact-form-stack">

                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                    <?php if ($edition): ?>
                        <input type="hidden" name="id" value="<?= (int)$edition['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-form-grid-3">
                        <div class="admin-form-span-2">
                            <label for="nom" class="<?= $etiquette ?>">Nom du pays</label>
                            <input type="text" id="nom" name="nom" maxlength="255" required
                                   value="<?= h($edition['nom'] ?? '') ?>"
                                   placeholder="Ex : Maroc"
                                   class="<?= $champ ?>">
                        </div>

                        <div>
                            <label for="code_iso" class="<?= $etiquette ?>">Code ISO</label>
                            <input type="text" id="code_iso" name="code_iso"
                                   minlength="2" maxlength="2" pattern="[A-Za-z]{2}" required
                                   autocomplete="off" spellcheck="false"
                                   value="<?= h($edition['code_iso'] ?? '') ?>"
                                   placeholder="Ex : MA"
                                   aria-describedby="aide-iso"
                                   class="<?= $champ ?>"
                                   style="text-transform: uppercase; font-family: var(--font-mono); letter-spacing: 0.1em;">
                        </div>
                    </div>

                    <p id="aide-iso" class="admin-muted-xs" style="margin-top: -0.5rem;">
                        Code ISO à deux lettres, converti automatiquement en majuscules. Exemple : MA pour le Maroc.
                    </p>

                    <div class="admin-form-actions">
                        <?php if ($edition): ?>
                            <a href="pays.php" class="btn btn-sm btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>

                        <button type="submit" name="<?= $edition ? 'modifier' : 'ajouter' ?>" class="btn btn-sm btn-primary">
                            <?= $edition ? "Enregistrer les modifications" : "Ajouter le pays" ?>
                        </button>
                    </div>
                </form>
            </section>

            <!-- LISTE DES PAYS -->
            <section aria-labelledby="titre-liste">

                <div class="admin-toolbar">
                    <div>
                        <h2 id="titre-liste" class="titre-serif admin-card-title">
                            Liste des pays
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;" aria-live="polite">
                            <span id="nb-resultats"><?= (int)$totalPays ?></span>
                            pays affiché<?= $totalPays > 1 ? 's' : '' ?>
                        </p>
                    </div>

                    <?php if ($totalPays > 0): ?>
                        <div class="admin-toolbar-filters">
                            <label class="sr-only" for="recherche">Rechercher un pays</label>
                            <input type="search" id="recherche" placeholder="Rechercher un nom ou un code…"
                                   class="<?= $champ ?>" style="min-width: 16rem;">

                            <label class="admin-checkbox-label">
                                <input type="checkbox" id="filtre-vides" class="admin-checkbox">
                                Sans ville seulement
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($totalPays === 0): ?>

                    <div class="admin-empty-dashed">
                        <h3 style="font-weight: 600; color: var(--text-strong);">Aucun pays disponible</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Les pays ajoutés apparaîtront ici.
                        </p>
                    </div>

                <?php else: ?>

                    <div id="grille" class="admin-cards-grid">

                        <?php foreach ($listePays as $country): ?>
                            <?php $nbVilles = (int)$country['total_villes']; ?>

                            <article class="admin-entity-card"
                                     data-nb="<?= $nbVilles ?>"
                                     data-texte="<?= h($country['nom'] . ' ' . $country['code_iso']) ?>">

                                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                                    <h3 class="titre-serif truncate" style="font-size: 1.5rem; color: var(--text-strong);">
                                        <?= h($country['nom']) ?>
                                    </h3>
                                    <span class="iso-badge">
                                        <?= h($country['code_iso']) ?>
                                    </span>
                                </div>

                                <p class="admin-muted-sm" style="margin-top: 1rem; flex: 1;">
                                    <span class="titre-serif tabular-nums" style="font-size: 1.5rem; color: var(--text-strong);">
                                        <?= $nbVilles ?>
                                    </span>
                                    ville<?= $nbVilles > 1 ? 's' : '' ?> associée<?= $nbVilles > 1 ? 's' : '' ?>
                                </p>

                                <div class="admin-card-actions" style="margin-top: 1.25rem;">
                                    <a href="pays.php?modifier=<?= (int)$country['id'] ?>#form-pays" class="action-edit">
                                        Modifier
                                    </a>

                                    <?php if ($nbVilles === 0): ?>
                                        <button type="button" data-supprimer="<?= (int)$country['id'] ?>"
                                                data-titre="<?= h($country['nom']) ?>" class="action-delete">
                                            Supprimer
                                        </button>
                                    <?php else: ?>
                                        <button type="button" disabled
                                                title="Ce pays possède des villes."
                                                class="action-disabled">
                                            Supprimer
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <?php if ($nbVilles > 0): ?>
                                    <p class="admin-muted-xs" style="margin-top: 0.5rem;">
                                        Suppression impossible : ce pays possède des villes.
                                    </p>
                                <?php endif; ?>
                            </article>

                        <?php endforeach; ?>
                    </div>

                    <p id="aucun" class="hidden admin-empty-filter">
                        Aucun pays ne correspond à votre recherche.
                    </p>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" action="pays.php" class="dialog-body">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer ce pays ?</h2>
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            Le pays « <span id="dialogue-titre" style="font-weight: 500;"></span> » sera supprimé définitivement.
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

        // Code ISO : lettres uniquement, en majuscules
        var iso = document.getElementById('code_iso');
        iso.addEventListener('input', function () {
            iso.value = iso.value.replace(/[^a-zA-Z]/g, '').toUpperCase().slice(0, 2);
        });

        // Recherche + filtre « sans ville » (côté client)
        var champ = document.getElementById('recherche');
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
                var ok = (!vides.checked || c.getAttribute('data-nb') === '0') &&
                         (!q || norm(c.getAttribute('data-texte')).indexOf(q) !== -1);
                c.hidden = !ok;
                if (ok) n++;
            });
            nb.textContent = n;
            aucun.classList.toggle('hidden', n !== 0);
        }
        if (champ && vides) {
            champ.addEventListener('input', filtrer);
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
        n.focus();
        n.setSelectionRange(n.value.length, n.value.length);
        <?php endif; ?>
    })();
</script>

<?php
mysqli_stmt_close($stmt);
?>
</body>
</html>
