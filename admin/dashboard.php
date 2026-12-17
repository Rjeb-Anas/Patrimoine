<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

function obtenirNombre($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    $ligne = mysqli_fetch_array($res, MYSQLI_ASSOC);
    return $ligne ? $ligne['total'] : 0;
}

$totalMonuments  = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM monument");
$totalCategories = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM categorie");
$totalPays       = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM pays");
$totalVilles     = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM ville");
$totalImages     = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM image");
$totalMessages   = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM message");
$nonLus          = obtenirNombre($conn, "SELECT COUNT(*) AS total FROM message WHERE lu = 0");

$resDerniersMonuments = mysqli_query($conn, "
    SELECT m.id, m.titre, c.nom AS categorie, v.nom AS ville
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    ORDER BY m.id DESC
    LIMIT 5
");

$resDerniersMessages = mysqli_query($conn, "
    SELECT id, nom, sujet, lu, date_envoi
    FROM message
    ORDER BY id DESC
    LIMIT 5
");

$resParCategorie = mysqli_query($conn, "
    SELECT c.nom, COUNT(m.id) AS total
    FROM categorie c
    LEFT JOIN monument m ON m.categorie_id = c.id
    GROUP BY c.id, c.nom
    ORDER BY total DESC, c.nom ASC
");

$resParPays = mysqli_query($conn, "
    SELECT p.nom, COUNT(m.id) AS total
    FROM pays p
    LEFT JOIN ville v ON v.pays_id = p.id
    LEFT JOIN monument m ON m.ville_id = v.id
    GROUP BY p.id, p.nom
    ORDER BY total DESC, p.nom ASC
");

$resParVille = mysqli_query($conn, "
    SELECT v.nom, p.nom AS pays, COUNT(m.id) AS total
    FROM ville v
    INNER JOIN pays p ON p.id = v.pays_id
    LEFT JOIN monument m ON m.ville_id = v.id
    GROUP BY v.id, v.nom, p.nom
    ORDER BY total DESC, v.nom ASC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — Administration Patrimoine</title>
    <link rel="icon" type="image/svg+xml" href="../images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="theme-stone dashboard-body">

<div class="admin">
    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-topbar">
            <span class="admin-muted-sm">Connecté en tant que <strong><?= htmlspecialchars($_SESSION['login']) ?></strong></span>
            <a href="monuments.php" class="btn btn-sm btn-primary">Gérer les monuments &rarr;</a>
        </div>

        <div class="admin-container">
            <header class="admin-page-header">
                <div>
                    <h1 class="titre-serif admin-page-title">Tableau de bord</h1>
                    <p class="admin-page-subtitle">Vue d'ensemble de la plateforme Patrimoine.</p>
                </div>
            </header>

            <section class="admin-section-mb">
                <div class="admin-stats-dashboard">
                    <a href="monuments.php" class="stat-card-link">
                        <p class="admin-muted-sm">Monuments</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalMonuments ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                    <a href="categories.php" class="stat-card-link">
                        <p class="admin-muted-sm">Catégories</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalCategories ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                    <a href="pays.php" class="stat-card-link">
                        <p class="admin-muted-sm">Pays</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalPays ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                    <a href="villes.php" class="stat-card-link">
                        <p class="admin-muted-sm">Villes</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalVilles ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                    <a href="images.php" class="stat-card-link">
                        <p class="admin-muted-sm">Images</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalImages ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                    <a href="messages.php" class="stat-card-link">
                        <p class="admin-muted-sm">Messages (<?= $nonLus ?> non lus)</p>
                        <p class="titre-serif stat-card-value tabular-nums"><?= $totalMessages ?></p>
                        <p class="stat-card-hint">Ouvrir la liste &rarr;</p>
                    </a>
                </div>
            </section>

            <section class="admin-two-col">
                <div class="admin-card admin-card-flush">
                    <div class="admin-card-head">
                        <h2 class="titre-serif admin-card-title">Monuments récents</h2>
                        <a href="monuments.php" class="admin-link">Tout voir</a>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Catégorie</th>
                                    <th>Ville</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($m = mysqli_fetch_array($resDerniersMonuments, MYSQLI_ASSOC)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($m['titre']) ?></td>
                                        <td><?= htmlspecialchars($m['categorie']) ?></td>
                                        <td><?= htmlspecialchars($m['ville']) ?></td>
                                        <td><a href="monuments.php?edit=<?= $m['id'] ?>" class="btn btn-sm btn-outline">Modifier</a></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-card admin-card-flush">
                    <div class="admin-card-head">
                        <h2 class="titre-serif admin-card-title">Messages récents</h2>
                        <a href="messages.php" class="admin-link">Tout voir</a>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Expéditeur</th>
                                    <th>Sujet</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($msg = mysqli_fetch_array($resDerniersMessages, MYSQLI_ASSOC)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($msg['nom']) ?></td>
                                        <td><?= htmlspecialchars($msg['sujet']) ?></td>
                                        <td><?= ($msg['lu'] == 1) ? 'Lu' : '<strong>Non lu</strong>' ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="admin-two-col" style="margin-top: 24px;">
                <div class="admin-card admin-card-flush">
                    <div class="admin-card-head">
                        <h2 class="titre-serif admin-card-title">Monuments par catégorie</h2>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    <th>Monuments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($cat = mysqli_fetch_array($resParCategorie, MYSQLI_ASSOC)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($cat['nom']) ?></td>
                                        <td class="tabular-nums"><strong><?= $cat['total'] ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-card admin-card-flush">
                    <div class="admin-card-head">
                        <h2 class="titre-serif admin-card-title">Répartition par pays et par ville</h2>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Pays</th>
                                    <th>Monuments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($p = mysqli_fetch_array($resParPays, MYSQLI_ASSOC)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['nom']) ?></td>
                                        <td class="tabular-nums"><strong><?= $p['total'] ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-wrap" style="border-top: 1px solid rgba(15, 23, 42, 0.08);">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Ville</th>
                                    <th>Pays</th>
                                    <th>Monuments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($v = mysqli_fetch_array($resParVille, MYSQLI_ASSOC)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($v['nom']) ?></td>
                                        <td><?= htmlspecialchars($v['pays']) ?></td>
                                        <td class="tabular-nums"><strong><?= $v['total'] ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>
    </main>
</div>

</body>
</html>
