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
        if ($nom == "") {
            $erreur = "Le nom de la catégorie est obligatoire.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categorie (nom, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $nom, $description);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Catégorie ajoutée avec succès.";
            } else {
                $erreur = "Erreur lors de l'ajout.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "modifier") {
        $id          = (int)$_POST['id'];
        $nom         = trim($_POST['nom']);
        $description = trim($_POST['description']);
        if ($id > 0 && $nom != "") {
            $stmt = mysqli_prepare($conn, "UPDATE categorie SET nom = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $nom, $description, $id);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Catégorie modifiée avec succès.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "supprimer") {
        $id = (int)$_POST['id'];
        if ($id > 0) {
            $stmtCheck = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM monument WHERE categorie_id = ?");
            mysqli_stmt_bind_param($stmtCheck, "i", $id);
            mysqli_stmt_execute($stmtCheck);
            $ligne = mysqli_fetch_array(mysqli_stmt_get_result($stmtCheck), MYSQLI_ASSOC);
            mysqli_stmt_close($stmtCheck);

            if ($ligne['total'] > 0) {
                $erreur = "Impossible de supprimer : cette catégorie contient des monuments.";
            } else {
                $stmtDel = mysqli_prepare($conn, "DELETE FROM categorie WHERE id = ?");
                mysqli_stmt_bind_param($stmtDel, "i", $id);
                mysqli_stmt_execute($stmtDel);
                mysqli_stmt_close($stmtDel);
                $succes = "Catégorie supprimée avec succès.";
            }
        }
    }
}

$editCategorie = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = mysqli_prepare($conn, "SELECT * FROM categorie WHERE id = ?");
    mysqli_stmt_bind_param($stmtEdit, "i", $editId);
    mysqli_stmt_execute($stmtEdit);
    $editCategorie = mysqli_fetch_array(mysqli_stmt_get_result($stmtEdit), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtEdit);
}

$categories = mysqli_query($conn, "SELECT id, nom, description FROM categorie ORDER BY nom ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories — Administration Patrimoine</title>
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
                    <h1 class="titre-serif admin-page-title">Gestion des catégories</h1>
                    <p class="admin-page-subtitle">Classer les monuments par thématique.</p>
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
                    <?= $editCategorie ? "Modifier la catégorie" : "Ajouter une catégorie" ?>
                </h2>

                <form method="POST" action="categories.php" class="contact-form-stack">
                    <input type="hidden" name="action" value="<?= $editCategorie ? 'modifier' : 'ajouter' ?>">
                    <?php if ($editCategorie): ?>
                        <input type="hidden" name="id" value="<?= $editCategorie['id'] ?>">
                    <?php endif; ?>

                    <div>
                        <label for="nom" class="form-label-sm">Nom</label>
                        <input type="text" id="nom" name="nom" required class="form-control"
                               value="<?= $editCategorie ? htmlspecialchars($editCategorie['nom']) : '' ?>">
                    </div>

                    <div>
                        <label for="description" class="form-label-sm">Description</label>
                        <textarea id="description" name="description" rows="3" class="form-control"><?= $editCategorie ? htmlspecialchars($editCategorie['description']) : '' ?></textarea>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary"><?= $editCategorie ? "Enregistrer" : "Ajouter" ?></button>
                        <?php if ($editCategorie): ?>
                            <a href="categories.php" class="btn btn-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-card admin-card-flush">
                <div class="admin-card-head">
                    <h2 class="titre-serif admin-card-title">Liste des catégories</h2>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($cat = mysqli_fetch_array($categories, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cat['nom']) ?></td>
                                    <td><?= htmlspecialchars($cat['description']) ?></td>
                                    <td style="display: flex; gap: 8px;">
                                        <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-outline">Modifier</a>
                                        <form method="POST" action="categories.php" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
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
