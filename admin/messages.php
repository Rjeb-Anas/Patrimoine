<?php
require_once "../includes/auth.php";
require_once "../includes/config.php";

$pageTitle = "Gestion des messages";

/* =========================================================
   2. PROTECTION CSRF
========================================================= */

if (empty($_SESSION['csrf_messages'])) {
    $_SESSION['csrf_messages'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_messages'];

/* =========================================================
   3. MESSAGES FLASH
========================================================= */

$messageErreur = $_SESSION['erreur_messages'] ?? "";
$messageSucces = $_SESSION['succes_messages'] ?? "";

unset(
    $_SESSION['erreur_messages'],
    $_SESSION['succes_messages']
);

/* =========================================================
   4. TRAITEMENT DES FORMULAIRES
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $_SESSION['erreur_messages'] = "Requête invalide. Actualisez la page.";
        header("Location: messages.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$id || $id <= 0) {

        $_SESSION['erreur_messages'] = "Identifiant du message invalide.";

    } else {

        /* -------------------------------------------------
           MARQUER COMME LU
        ------------------------------------------------- */

        if ($action === 'marquer_lu') {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE message SET lu = 1 WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['succes_messages'] = "Message marqué comme lu.";
            } else {
                $_SESSION['erreur_messages'] = "Erreur lors de la modification du message.";
            }

            mysqli_stmt_close($stmt);

        /* -------------------------------------------------
           MARQUER COMME NON LU
        ------------------------------------------------- */

        } elseif ($action === 'marquer_non_lu') {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE message SET lu = 0 WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['succes_messages'] = "Message marqué comme non lu.";
            } else {
                $_SESSION['erreur_messages'] = "Erreur lors de la modification du message.";
            }

            mysqli_stmt_close($stmt);

        /* -------------------------------------------------
           SUPPRIMER UN MESSAGE
        ------------------------------------------------- */

        } elseif ($action === 'supprimer') {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM message WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {

                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $_SESSION['succes_messages'] = "Message supprimé avec succès.";
                } else {
                    $_SESSION['erreur_messages'] = "Message introuvable.";
                }

            } else {
                $_SESSION['erreur_messages'] = "Erreur lors de la suppression du message.";
            }

            mysqli_stmt_close($stmt);

        } else {

            $_SESSION['erreur_messages'] = "Action inconnue.";
        }
    }

    header("Location: messages.php");
    exit;
}

/* =========================================================
   5. FILTRES ET RECHERCHE
========================================================= */

$filtre = $_GET['filtre'] ?? 'tous';
$recherche = trim($_GET['recherche'] ?? '');

$conditions = [];
$parametres = [];
$types = '';

if ($filtre === 'non_lus') {
    $conditions[] = "lu = 0";
} elseif ($filtre === 'lus') {
    $conditions[] = "lu = 1";
}

if ($recherche !== '') {

    $conditions[] = "(nom LIKE ? OR email LIKE ? OR sujet LIKE ?)";

    $motCle = "%" . $recherche . "%";

    $parametres[] = $motCle;
    $parametres[] = $motCle;
    $parametres[] = $motCle;

    $types .= "sss";
}

$sqlMessages = "
    SELECT id, nom, email, sujet, contenu, lu, date_envoi
    FROM message
";

if (!empty($conditions)) {
    $sqlMessages .= " WHERE " . implode(" AND ", $conditions);
}

$sqlMessages .= " ORDER BY date_envoi DESC, id DESC";

$stmt = mysqli_prepare($conn, $sqlMessages);

if (!empty($parametres)) {
    mysqli_stmt_bind_param($stmt, $types, ...$parametres);
}

mysqli_stmt_execute($stmt);
$resultatMessages = mysqli_stmt_get_result($stmt);

$messages = [];

while ($ligne = mysqli_fetch_assoc($resultatMessages)) {
    $messages[] = $ligne;
}

mysqli_stmt_close($stmt);

/* =========================================================
   6. STATISTIQUES
========================================================= */

$resultatStats = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN lu = 0 THEN 1 ELSE 0 END) AS non_lus,
        SUM(CASE WHEN lu = 1 THEN 1 ELSE 0 END) AS lus
     FROM message"
);

$stats = mysqli_fetch_assoc($resultatStats);

$totalMessages = (int)($stats['total'] ?? 0);
$totalNonLus = (int)($stats['non_lus'] ?? 0);
$totalLus = (int)($stats['lus'] ?? 0);

mysqli_free_result($resultatStats);

/* =========================================================
   7. MESSAGE À CONSULTER
========================================================= */

$messageDetail = null;

$voir = filter_input(
    INPUT_GET,
    'voir',
    FILTER_VALIDATE_INT
);

if ($voir && $voir > 0) {

    $stmtDetail = mysqli_prepare(
        $conn,
        "SELECT id, nom, email, sujet, contenu, lu, date_envoi
         FROM message
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmtDetail, "i", $voir);
    mysqli_stmt_execute($stmtDetail);

    $resultatDetail = mysqli_stmt_get_result($stmtDetail);
    $messageDetail = mysqli_fetch_assoc($resultatDetail);

    mysqli_stmt_close($stmtDetail);

    // Marquer automatiquement le message comme lu à sa consultation

    if ($messageDetail && (int)$messageDetail['lu'] === 0) {

        $stmtLu = mysqli_prepare(
            $conn,
            "UPDATE message SET lu = 1 WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmtLu, "i", $voir);
        mysqli_stmt_execute($stmtLu);

        mysqli_stmt_close($stmtLu);

        $messageDetail['lu'] = 1;
        $totalNonLus = max(0, $totalNonLus - 1);
        $totalLus++;

        // Affichage : la liste (déjà chargée) doit refléter le nouveau statut
        foreach ($messages as &$msgListe) {
            if ((int)$msgListe['id'] === (int)$voir) {
                $msgListe['lu'] = 1;
            }
        }
        unset($msgListe);
    }
}

/* =========================================================
   8. NAVIGATION ADMINISTRATION
========================================================= */

$messagesNonLus = $totalNonLus;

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

// Affichage : liens qui conservent le filtre et la recherche en cours
function lienMessages(array $extra, string $filtre, string $recherche): string {
    $p = [];
    if ($filtre !== 'tous') { $p['filtre'] = $filtre; }
    if ($recherche !== '')  { $p['recherche'] = $recherche; }
    $p = array_merge($p, $extra);
    return 'messages.php' . ($p ? '?' . http_build_query($p) : '');
}

$onglets = [
    ['tous',    'Tous',    $totalMessages],
    ['non_lus', 'Non lus', $totalNonLus],
    ['lus',     'Lus',     $totalLus],
];

$champ = "admin-control";
$boutonSecondaire = "btn btn-sm btn-outline";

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
                        Gestion des messages
                    </h1>
                    <p class="admin-page-subtitle">
                        Les messages envoyés par les visiteurs depuis le formulaire de contact.
                    </p>
                </div>
            </header>

            <!-- CHIFFRES -->
            <dl class="admin-stats-3">
                <?php foreach ([
                    ['Messages', $totalMessages, 'color: var(--text-strong);'],
                    ['Non lus', $totalNonLus, 'color: var(--orange-text);'],
                    ['Lus', $totalLus, 'color: var(--text-strong);'],
                ] as [$lib, $val, $couleur]): ?>
                    <div class="admin-card">
                        <dd class="titre-serif stat-card-value tabular-nums" style="margin-top: 0; <?= $couleur ?>">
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

            <!-- DÉTAIL DU MESSAGE -->
            <?php if ($voir !== false && $voir !== null): ?>

                <section id="detail" aria-labelledby="titre-detail" class="admin-card admin-section-mb" style="scroll-margin-top: 1.5rem;">

                    <?php if (!$messageDetail): ?>

                        <div style="text-align: center; padding-block: 2rem;">
                            <p class="admin-muted-sm" style="margin-bottom: 1rem;">
                                Ce message n'existe pas ou a été supprimé.
                            </p>
                            <a href="<?= h(lienMessages([], $filtre, $recherche)) ?>" class="btn btn-sm btn-primary">
                                Retour aux messages
                            </a>
                        </div>

                    <?php else: ?>

                        <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem;">
                            <div style="min-width: 0;">
                                <h2 id="titre-detail" class="titre-serif" style="font-size: 1.5rem; color: var(--text-strong); overflow-wrap: break-word;">
                                    <?= h($messageDetail['sujet']) ?>
                                </h2>
                                <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                                    De <span style="font-weight: 500; color: var(--text-main);"><?= h($messageDetail['nom']) ?></span>
                                    · <?= h(date('d/m/Y à H:i', strtotime($messageDetail['date_envoi']))) ?>
                                    ·
                                    <?php if ((int)$messageDetail['lu'] === 1): ?>
                                        <span style="font-weight: 500; color: var(--success-text);">Lu</span>
                                    <?php else: ?>
                                        <span style="font-weight: 500; color: var(--orange-text);">Non lu</span>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <a href="<?= h(lienMessages([], $filtre, $recherche)) ?>" class="<?= $boutonSecondaire ?>" style="flex-shrink: 0;">
                                Fermer
                            </a>
                        </div>

                        <div class="admin-detail-email-box">
                            <span class="admin-muted-sm">E-mail</span>
                            <a href="mailto:<?= h($messageDetail['email']) ?>"
                               id="email-detail"
                               class="admin-link" style="word-break: break-all;">
                                <?= h($messageDetail['email']) ?>
                            </a>
                            <button type="button" id="copier-email"
                                    class="admin-link" style="margin-left: auto; font-size: 0.875rem; color: var(--text-muted);">
                                Copier
                            </button>
                        </div>

                        <div class="admin-detail-body-box">
                            <p style="font-size: 0.875rem; line-height: 1.75; color: var(--text-body); white-space: pre-wrap; overflow-wrap: break-word;"><?= h($messageDetail['contenu']) ?></p>
                        </div>

                        <div class="admin-detail-actions">

                            <a href="mailto:<?= h($messageDetail['email']) ?>?subject=<?= rawurlencode('Re: ' . $messageDetail['sujet']) ?>"
                               class="btn btn-sm btn-primary">
                                Répondre par e-mail
                            </a>

                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">

                                <form method="POST" action="messages.php">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$messageDetail['id'] ?>">
                                    <input type="hidden" name="action"
                                           value="<?= (int)$messageDetail['lu'] === 1 ? 'marquer_non_lu' : 'marquer_lu' ?>">
                                    <button type="submit" class="<?= $boutonSecondaire ?>">
                                        <?= (int)$messageDetail['lu'] === 1 ? 'Marquer comme non lu' : 'Marquer comme lu' ?>
                                    </button>
                                </form>

                                <button type="button" data-supprimer="<?= (int)$messageDetail['id'] ?>"
                                        data-titre="<?= h($messageDetail['sujet']) ?>"
                                        class="btn btn-sm btn-danger-ghost">
                                    Supprimer
                                </button>
                            </div>
                        </div>

                    <?php endif; ?>
                </section>

            <?php endif; ?>

            <!-- FILTRES ET RECHERCHE -->
            <section aria-label="Filtres" style="margin-bottom: 1.5rem;">

                <div class="admin-toolbar" style="margin-bottom: 0;">

                    <div class="tabs-bar" role="group" aria-label="Filtrer par statut">
                        <?php foreach ($onglets as [$cle, $libelleOnglet, $nbOnglet]): ?>
                            <?php $ongletActif = ($filtre === $cle) || ($cle === 'tous' && !in_array($filtre, ['non_lus', 'lus'], true)); ?>
                            <a href="<?= h(lienMessages(['filtre' => $cle] + ($cle === 'tous' ? [] : []), 'tous', $recherche)) ?>"
                               <?= $ongletActif ? 'aria-current="true"' : '' ?>
                               class="tab-link <?= $ongletActif ? 'is-active' : '' ?>">
                                <?= h($libelleOnglet) ?>
                                <span class="tabular-nums" style="margin-left: 0.25rem; font-size: 0.75rem; color: var(--text-faint);"><?= (int)$nbOnglet ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <form method="GET" action="messages.php" role="search" class="admin-search-form">
                        <input type="hidden" name="filtre" value="<?= h($filtre) ?>">
                        <label class="sr-only" for="recherche">Rechercher un message</label>
                        <input type="search" id="recherche" name="recherche"
                               value="<?= h($recherche) ?>"
                               placeholder="Nom, e-mail ou sujet…"
                               class="<?= $champ ?>">
                        <button type="submit" class="btn btn-sm btn-primary">
                            Rechercher
                        </button>
                    </form>
                </div>

                <?php if ($recherche !== '' || in_array($filtre, ['non_lus', 'lus'], true)): ?>
                    <p class="admin-muted-sm" style="margin-top: 0.75rem;">
                        Filtres actifs.
                        <a href="messages.php" class="admin-link">
                            Réinitialiser
                        </a>
                    </p>
                <?php endif; ?>
            </section>

            <!-- LISTE DES MESSAGES -->
            <section aria-labelledby="titre-liste">

                <div style="margin-bottom: 1rem;">
                    <h2 id="titre-liste" class="titre-serif admin-card-title">
                        Boîte de réception
                    </h2>
                    <p class="admin-muted-sm" style="margin-top: 0.25rem;">
                        <?= count($messages) ?> message<?= count($messages) > 1 ? 's' : '' ?> trouvé<?= count($messages) > 1 ? 's' : '' ?>
                    </p>
                </div>

                <?php if (empty($messages)): ?>

                    <div class="admin-empty-dashed">
                        <h3 class="titre-serif admin-card-title">Aucun message</h3>
                        <p class="admin-muted-sm" style="margin-top: 0.5rem;">
                            Aucun message ne correspond à votre recherche.
                        </p>
                        <?php if ($filtre !== 'tous' || $recherche !== ''): ?>
                            <a href="messages.php" class="btn btn-sm btn-primary" style="margin-top: 1.25rem;">
                                Afficher tous les messages
                            </a>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <ul class="admin-card admin-card-flush">

                        <?php foreach ($messages as $message): ?>
                            <?php
                            $nonLu = ((int)$message['lu'] === 0);
                            $courant = ($messageDetail && (int)$messageDetail['id'] === (int)$message['id']);
                            ?>
                            <li class="inbox-row <?= $courant ? 'is-current' : '' ?>">

                                <a href="<?= h(lienMessages(['voir' => (int)$message['id']], $filtre, $recherche)) ?>#detail"
                                   style="display: flex; gap: 1rem; min-width: 0; flex: 1;">

                                    <span class="unread-dot <?= $nonLu ? 'is-unread' : '' ?>"
                                          <?= $nonLu ? 'title="Non lu"' : '' ?>></span>

                                    <span style="min-width: 0;">
                                        <span style="display: flex; flex-wrap: wrap; align-items: baseline; column-gap: 0.75rem;">
                                            <span style="<?= $nonLu ? 'font-weight: 600; color: var(--text-strong);' : 'font-weight: 500; color: var(--text-body);' ?>">
                                                <?= h($message['nom']) ?>
                                            </span>
                                            <span class="admin-muted-xs">
                                                <?= h(date('d/m/Y à H:i', strtotime($message['date_envoi']))) ?>
                                            </span>
                                        </span>
                                        <span style="display: block; font-size: 0.875rem; margin-top: 0.125rem; <?= $nonLu ? 'font-weight: 600; color: var(--text-main);' : 'color: var(--text-body);' ?>">
                                            <?= h($message['sujet']) ?>
                                        </span>
                                        <span class="admin-muted-sm coupe-2" style="margin-top: 0.125rem;">
                                            <?= h($message['contenu']) ?>
                                        </span>
                                        <span style="display: block; font-size: 0.75rem; color: var(--cyan-800); margin-top: 0.25rem; word-break: break-all;">
                                            <?= h($message['email']) ?>
                                        </span>
                                    </span>
                                </a>

                                <div style="display: flex; align-items: center; gap: 0.25rem; flex-shrink: 0;">

                                    <form method="POST" action="messages.php">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                                        <input type="hidden" name="action" value="<?= $nonLu ? 'marquer_lu' : 'marquer_non_lu' ?>">
                                        <button type="submit" class="btn btn-sm btn-outline" style="border: 0;">
                                            <?= $nonLu ? 'Marquer lu' : 'Marquer non lu' ?>
                                        </button>
                                    </form>

                                    <button type="button" data-supprimer="<?= (int)$message['id'] ?>"
                                            data-titre="<?= h($message['sujet']) ?>"
                                            class="btn btn-sm btn-danger-ghost">
                                        Supprimer
                                    </button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- Confirmation de suppression -->
<dialog id="dialogue" class="admin-dialog">
    <form method="POST" action="messages.php" class="dialog-body">
        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="id" id="dialogue-id" value="">

        <h2 class="titre-serif admin-card-title">Supprimer ce message ?</h2>
        <p class="admin-muted-sm" style="margin-top: 0.75rem;">
            Le message « <span id="dialogue-titre" style="font-weight: 500; overflow-wrap: break-word;"></span> »
            sera supprimé définitivement.
        </p>

        <div class="dialog-actions">
            <button type="button" id="dialogue-annuler" class="<?= $boutonSecondaire ?>">Annuler</button>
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

        // Confirmation de suppression (liste et détail)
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

        // Copier l'adresse e-mail
        var copier = document.getElementById('copier-email');
        if (copier) {
            copier.addEventListener('click', function () {
                var adresse = document.getElementById('email-detail').textContent.trim();
                var ok = function () {
                    copier.textContent = 'Copié';
                    setTimeout(function () { copier.textContent = 'Copier'; }, 1800);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(adresse).then(ok, function () {});
                }
            });
        }
    })();
</script>
</body>
</html>
