<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

$succes = "";
$erreur = "";

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == "ajouter") {
        $nom         = trim($_POST['nom']);
        $description = trim($_POST['description']);
        $paysId      = (int)$_POST['pays_id'];

        if ($nom == "" || $paysId <= 0) {
            $erreur = "Le nom de la ville et le pays sont obligatoires.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO ville (nom, description, pays_id) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssi", $nom, $description, $paysId);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Ville ajoutée avec succès.";
            } else {
                $erreur = "Erreur lors de l'ajout.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "modifier") {
        $id          = (int)$_POST['id'];
        $nom         = trim($_POST['nom']);
        $description = trim($_POST['description']);
        $paysId      = (int)$_POST['pays_id'];

        if ($id > 0 && $nom != "" && $paysId > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE ville SET nom = ?, description = ?, pays_id = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssii", $nom, $description, $paysId, $id);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Ville modifiée avec succès.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "supprimer") {
        $id = (int)$_POST['id'];
        if ($id > 0) {
            $stmtCheck = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM monument WHERE ville_id = ?");
            mysqli_stmt_bind_param($stmtCheck, "i", $id);
            mysqli_stmt_execute($stmtCheck);
            $ligne = mysqli_fetch_array(mysqli_stmt_get_result($stmtCheck), MYSQLI_ASSOC);
            mysqli_stmt_close($stmtCheck);

            if ($ligne['total'] > 0) {
                $erreur = "Impossible de supprimer : cette ville contient des monuments.";
            } else {
                $stmtDel = mysqli_prepare($conn, "DELETE FROM ville WHERE id = ?");
                mysqli_stmt_bind_param($stmtDel, "i", $id);
                mysqli_stmt_execute($stmtDel);
                mysqli_stmt_close($stmtDel);
                $succes = "Ville supprimée avec succès.";
            }
        }
    }
}

$editVille = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = mysqli_prepare($conn, "SELECT * FROM ville WHERE id = ?");
    mysqli_stmt_bind_param($stmtEdit, "i", $editId);
    mysqli_stmt_execute($stmtEdit);
    $editVille = mysqli_fetch_array(mysqli_stmt_get_result($stmtEdit), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtEdit);
}

$paysListe = mysqli_query($conn, "SELECT id, nom FROM pays ORDER BY nom ASC");
$villes = mysqli_query($conn, "
    SELECT v.id, v.nom, v.description, p.nom AS pays, COUNT(m.id) AS nb_monuments
    FROM ville v
    INNER JOIN pays p ON p.id = v.pays_id
    LEFT JOIN monument m ON m.ville_id = v.id
    GROUP BY v.id, v.nom, v.description, p.nom
    ORDER BY v.nom ASC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Villes — Administration Patrimoine</title>
    <link rel="icon" type="image/svg+xml" href="../images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="theme-stone">

<div class="admin">
    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-container">

            <header class="admin-page-header">
                <div>
                    <h1 class="titre-serif admin-page-title">Gestion des villes</h1>
                    <p class="admin-page-subtitle">Associer chaque ville à un pays.</p>
                </div>
            </header>

            <?php if ($succes != ""): ?>
                <div class="alert-box alert-success"><?= htmlspecialchars($succes) ?></div>
            <?php endif; ?>
            <?php if ($erreur != ""): ?>
                <div class="alert-box alert-error"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <section class="admin-card admin-section-mb">
                <h2 class="titre-serif admin-card-title" style="margin-bottom: 16px;">
                    <?= $editVille ? "Modifier la ville" : "Ajouter une ville" ?>
                </h2>

                <form method="POST" action="villes.php" class="admin-form-grid-2">
                    <input type="hidden" name="action" value="<?= $editVille ? 'modifier' : 'ajouter' ?>">
                    <?php if ($editVille): ?>
                        <input type="hidden" name="id" value="<?= $editVille['id'] ?>">
                    <?php endif; ?>

                    <div>
                        <label for="nom" class="form-label-sm">Nom de la ville</label>
                        <input type="text" id="nom" name="nom" required class="form-control"
                               value="<?= $editVille ? htmlspecialchars($editVille['nom']) : '' ?>">
                    </div>

                    <div>
                        <label for="pays_id" class="form-label-sm">Pays</label>
                        <select id="pays_id" name="pays_id" required class="form-control">
                            <option value="">-- Choisir un pays --</option>
                            <?php while ($p = mysqli_fetch_array($paysListe, MYSQLI_ASSOC)): ?>
                                <option value="<?= $p['id'] ?>" <?= ($editVille && $editVille['pays_id'] == $p['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nom']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="admin-form-full">
                        <label for="description" class="form-label-sm">Description</label>
                        <textarea id="description" name="description" rows="3" class="form-control"><?= $editVille ? htmlspecialchars($editVille['description']) : '' ?></textarea>
                    </div>

                    <div class="admin-form-full" style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary"><?= $editVille ? "Enregistrer" : "Ajouter" ?></button>
                        <?php if ($editVille): ?>
                            <a href="villes.php" class="btn btn-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-card admin-card-flush">
                <div class="admin-card-head">
                    <h2 class="titre-serif admin-card-title">Liste des villes</h2>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Ville</th>
                                <th>Pays</th>
                                <th>Monuments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($v = mysqli_fetch_array($villes, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($v['nom']) ?></td>
                                    <td><?= htmlspecialchars($v['pays']) ?></td>
                                    <td><?= $v['nb_monuments'] ?></td>
                                    <td style="display: flex; gap: 8px;">
                                        <a href="villes.php?edit=<?= $v['id'] ?>" class="btn btn-sm btn-outline">Modifier</a>
                                        <form method="POST" action="villes.php" onsubmit="return confirm('Supprimer cette ville ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger-ghost">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>
</div>

</body>
</html>
