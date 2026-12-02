<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des catégories";

// Protection CSRF
if (empty($_SESSION['csrf_categories'])) {
    $_SESSION['csrf_categories'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_categories'];

// Messages temporaires
$erreur = $_SESSION['erreur_categories'] ?? "";
$succes = $_SESSION['succes_categories'] ?? "";

unset(
    $_SESSION['erreur_categories'],
    $_SESSION['succes_categories']
);


/* =====================================================
   2. TRAITEMENT DES FORMULAIRES
===================================================== */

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

    /* ---------------- AJOUTER ---------------- */

    elseif (isset($_POST['ajouter'])) {

        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($nom === '' || $description === '') {

            $messageErreur = "Veuillez remplir tous les champs.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO categorie (nom, description)
                 VALUES (?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ss",
                $nom,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {

                $messageSucces = "Catégorie ajoutée avec succès.";

            } else {

                if (mysqli_errno($conn) === 1062) {
                    $messageErreur = "Cette catégorie existe déjà.";
                } else {
                    $messageErreur = "Erreur lors de l'ajout.";
                }
            }

            mysqli_stmt_close($stmt);
        }
    }

    /* ---------------- MODIFIER ---------------- */

    elseif (isset($_POST['modifier'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$id || $nom === '' || $description === '') {

            $messageErreur = "Veuillez remplir tous les champs.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE categorie
                 SET nom = ?, description = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $nom,
                $description,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                $messageSucces = "Catégorie modifiée avec succès.";

            } else {

                if (mysqli_errno($conn) === 1062) {
                    $messageErreur = "Cette catégorie existe déjà.";
                } else {
                    $messageErreur = "Erreur lors de la modification.";
                }
            }

            mysqli_stmt_close($stmt);
        }
    }

    /* ---------------- SUPPRIMER ---------------- */

    elseif (isset($_POST['supprimer'])) {

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {

            $messageErreur = "Catégorie invalide.";

        } else {

            // Vérifier l'utilisation de la catégorie
            $stmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM monument
                 WHERE categorie_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $resultat = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($resultat);

            mysqli_stmt_close($stmt);

            if ((int)$row['total'] > 0) {

                $messageErreur =
                    "Impossible de supprimer cette catégorie : elle est utilisée par des monuments.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM categorie WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $id);

                if (mysqli_stmt_execute($stmt)) {
                    $messageSucces = "Catégorie supprimée avec succès.";
                } else {
                    $messageErreur = "Erreur lors de la suppression.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }

    /* ---------------- REDIRECTION ---------------- */

    if ($messageErreur !== "") {
        $_SESSION['erreur_categories'] = $messageErreur;
    }

    if ($messageSucces !== "") {
        $_SESSION['succes_categories'] = $messageSucces;
    }

    // Retour à la page sans données POST ni mode édition
    header("Location: categories.php");
    exit;
}


/* =====================================================
   3. RÉCUPÉRER LA CATÉGORIE À MODIFIER
===================================================== */

$edition = null;

if (isset($_GET['modifier'])) {

    $editId = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, nom, description
             FROM categorie
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $editId);
        mysqli_stmt_execute($stmt);

        $resultat = mysqli_stmt_get_result($stmt);
        $edition = mysqli_fetch_assoc($resultat);

        mysqli_stmt_close($stmt);
    }
}


/* =====================================================
   4. RÉCUPÉRER LES CATÉGORIES
===================================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        c.id,
        c.nom,
        c.description,
        COUNT(m.id) AS total_monuments
     FROM categorie c
     LEFT JOIN monument m ON m.categorie_id = c.id
     GROUP BY c.id, c.nom, c.description
     ORDER BY c.id DESC"
);

mysqli_stmt_execute($stmt);

$categories = mysqli_stmt_get_result($stmt);
$totalCategories = mysqli_num_rows($categories);

// Affichage uniquement : liste en mémoire, chiffres de synthèse, badge messages
$listeCategories = mysqli_fetch_all($categories, MYSQLI_ASSOC);
$totalClasses = array_sum(array_map(fn($c) => (int)$c['total_monuments'], $listeCategories));
$totalVides = count(array_filter($listeCategories, fn($c) => (int)$c['total_monuments'] === 0));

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
                        Gestion des catégories
                    </h1>
                    <p class="admin-page-subtitle">
                        Organisez les monuments par thème.
                    </p>
                </div>
                <?php if ($edition): ?>
                    <a href="categories.php" class="btn btn-sm btn-primary">
                        Ajouter une nouvelle catégorie
                    </a>
                <?php else: ?>
                    <a href="#formulaire" class="btn btn-sm btn-primary">
                        Ajouter une catégorie
                    </a>
                <?php endif; ?>
            </header>

            <!-- CHIFFRES -->
            <dl class="admin-stats-3">
                <?php foreach ([
                    ['Catégories', $totalCategories],
                    ['Monuments classés', $totalClasses],
                    ['Catégories vides', $totalVides],
                ] as [$lib, $val]): ?>
                    <div class="admin-card">
                        <dd class="titre-serif stat-card-value tabular-nums" style="margin-top: 0;">
                            <?= (int)$val ?>
                        </dd>
                        <dt class="admin-muted-sm" style="margin-top: 0.25rem;"><?= h($lib) ?></dt>
                    </div>
                <?php endforeach; ?>
            </dl>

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

            <!-- FORMULAIRE AJOUT / MODIFICATION -->
            <section id="formulaire" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.5rem;">
                    <div>
                        <h2 class="titre-serif admin-card-title">
                            <?= $edition ? "Modifier la catégorie" : "Ajouter une catégorie" ?>
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                            <?= $edition
                                ? "Modifiez les informations de cette catégorie."
                                : "Renseignez les informations de la nouvelle catégorie."
                            ?>
                        </p>
                    </div>

                    <?php if ($edition): ?>
                        <span class="pill-badge pill-cyan" style="border-radius: var(--radius-md); padding: 0.375rem 0.75rem; flex-shrink: 0;">
                            Mode modification
                        </span>
                    <?php endif; ?>
                </div>

                <form method="POST" action="categories.php" class="contact-form-stack">

                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                    <?php if ($edition): ?>
                        <input type="hidden" name="id" value="<?= (int)$edition['id'] ?>">
                    <?php endif; ?>

                    <div>
                        <label for="nom" class="<?= $etiquette ?>">Nom de la catégorie</label>
                        <input type="text" id="nom" name="nom" maxlength="255" required
                               value="<?= h($edition['nom'] ?? '') ?>"
                               placeholder="Ex : Monuments historiques"
                               class="<?= $champ ?>">
                    </div>

                    <div>
                        <div class="admin-label-row">
                            <label for="description" class="<?= $etiquette ?>">Description</label>
                            <span id="compteur" class="admin-muted-xs tabular-nums"></span>
                        </div>
                        <textarea id="description" name="description" rows="4" required
                                  placeholder="Description de la catégorie..."
                                  class="<?= $champ ?> textarea-resize"><?= h($edition['description'] ?? '') ?></textarea>
                    </div>

                    <div class="admin-form-actions">
                        <?php if ($edition): ?>
                            <a href="categories.php" class="btn btn-sm btn-outline">
                                Annuler
                            </a>
                        <?php endif; ?>

                        <button type="submit" name="<?= $edition ? 'modifier' : 'ajouter' ?>" class="btn btn-sm btn-primary">
                            <?= $edition ? "Enregistrer les modifications" : "Ajouter la catégorie" ?>
                        </button>
                    </div>
                </form>
            </section>

            <!-- LISTE DES CATÉGORIES -->
            <section aria-labelledby="titre-liste">

                <div class="admin-toolbar">
                    <div>
                        <h2 id="titre-liste" class="titre-serif admin-card-title">
                            Liste des catégories
                        </h2>
                        <p class="admin-muted-sm" style="margin-top: 0.25rem;" aria-live="polite">
                            <span id="nb-resultats"><?= (int)$totalCategories ?></span>
                            résultat<?= $totalCategories > 1 ? 's' : '' ?>
                        </p>
                    </div>

                    <?php if ($totalCategories > 0): ?>
                        <div class="admin-toolbar-filters">
                            <label class="sr-only" for="recherche">Rechercher une catégorie</label>
                            <input type="search" id="recherche" placeholder="Rechercher une catégorie…"
                                   class="<?= $champ ?>" style="min-width: 16rem;">

                            <label class="admin-checkbox-label">
                                <input type="checkbox" id="filtre-vides" class="admin-checkbox">
                                Vides seulement
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($totalCategories === 0): ?>

                    <div class="admin-empty-dashed">
                        <h3 style="font-weight: 600; color: var(--text-strong);">Aucune catégorie disponible</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Les catégories ajoutées apparaîtront ici.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="admin-card admin-card-flush">
                        <div class="table-scroll">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Catégorie</th>
                                        <th scope="col">Description</th>
                                        <th scope="col" style="text-align: center;">Monuments</th>
                                        <th scope="col" style="text-align: right;">Actions</th>
                                    </tr>
                                </thead>

                                <tbody id="corps">
                                    <?php foreach ($listeCategories as $cat): ?>
                                        <?php $nbMonuments = (int)$cat['total_monuments']; ?>
                                        <tr data-nb="<?= $nbMonuments ?>"
                                            data-texte="<?= h($cat['nom'] . ' ' . $cat['description']) ?>">

                                            <td>
                                                <span style="font-weight: 500; color: var(--text-strong);">
                                                    <?= h($cat['nom']) ?>
                                                </span>
                                            </td>

                                            <td class="admin-muted-sm" style="max-width: 28rem;">
                                                <p class="coupe-2"><?= h($cat['description']) ?></p>
                                            </td>

                                            <td style="text-align: center;">
                                                <span class="pill-badge tabular-nums <?= $nbMonuments > 0 ? 'pill-cyan' : 'pill-muted' ?>">
                                                    <?= $nbMonuments ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 1rem; white-space: nowrap;">
                                                    <a href="categories.php?modifier=<?= (int)$cat['id'] ?>#formulaire" class="admin-link">
                                                        Modifier
                                                    </a>

                                                    <?php if ($nbMonuments === 0): ?>
                                                        <button type="button"
                                                                data-supprimer="<?= (int)$cat['id'] ?>"
                                                                data-titre="<?= h($cat['nom']) ?>"
                                                                class="admin-link-danger">
                                                            Supprimer
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="action-disabled"
                                                              title="Cette catégorie est utilisée par des monuments.">
                                                            Supprimer
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <p id="aucun" class="hidden admin-empty-filter" style="border: 0;">
                            Aucune catégorie ne correspond à votre recherche.
                        </p>
                    </div>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" action="categories.php" class="dialog-body">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer cette catégorie ?</h2>
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            La catégorie « <span id="dialogue-titre" style="font-weight: 500;"></span> » sera supprimée définitivement.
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

        // Recherche + filtre « vides seulement » (côté client)
        var champ = document.getElementById('recherche');
        var vides = document.getElementById('filtre-vides');
        var lignes = document.querySelectorAll('#corps tr');
        var nb = document.getElementById('nb-resultats');
        var aucun = document.getElementById('aucun');

        function norm(t) {
            return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        function filtrer() {
            var q = norm(champ.value.trim());
            var n = 0;
            lignes.forEach(function (l) {
                var ok = (!vides.checked || l.getAttribute('data-nb') === '0') &&
                         (!q || norm(l.getAttribute('data-texte')).indexOf(q) !== -1);
                l.hidden = !ok;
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
