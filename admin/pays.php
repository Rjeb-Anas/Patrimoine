<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

$succes = "";
$erreur = "";

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == "ajouter") {
        $nom     = trim($_POST['nom']);
        $codeIso = strtoupper(trim($_POST['code_iso']));

        if ($nom == "" || $codeIso == "") {
            $erreur = "Le nom et le code ISO sont obligatoires.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pays (nom, code_iso) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $nom, $codeIso);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Pays ajouté avec succès.";
            } else {
                $erreur = "Erreur lors de l'ajout.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "modifier") {
        $id      = (int)$_POST['id'];
        $nom     = trim($_POST['nom']);
        $codeIso = strtoupper(trim($_POST['code_iso']));

        if ($id > 0 && $nom != "" && $codeIso != "") {
            $stmt = mysqli_prepare($conn, "UPDATE pays SET nom = ?, code_iso = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $nom, $codeIso, $id);
            if (mysqli_stmt_execute($stmt)) {
                $succes = "Pays modifié avec succès.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "supprimer") {
        $id = (int)$_POST['id'];
        if ($id > 0) {
            $stmtCheck = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM ville WHERE pays_id = ?");
            mysqli_stmt_bind_param($stmtCheck, "i", $id);
            mysqli_stmt_execute($stmtCheck);
            $ligne = mysqli_fetch_array(mysqli_stmt_get_result($stmtCheck), MYSQLI_ASSOC);
            mysqli_stmt_close($stmtCheck);

            if ($ligne['total'] > 0) {
                $erreur = "Impossible de supprimer : ce pays contient des villes.";
            } else {
                $stmtDel = mysqli_prepare($conn, "DELETE FROM pays WHERE id = ?");
                mysqli_stmt_bind_param($stmtDel, "i", $id);
                mysqli_stmt_execute($stmtDel);
                mysqli_stmt_close($stmtDel);
                $succes = "Pays supprimé avec succès.";
            }
        }
    }
}

$editPays = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = mysqli_prepare($conn, "SELECT * FROM pays WHERE id = ?");
    mysqli_stmt_bind_param($stmtEdit, "i", $editId);
    mysqli_stmt_execute($stmtEdit);
    $editPays = mysqli_fetch_array(mysqli_stmt_get_result($stmtEdit), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtEdit);
}

$paysListe = mysqli_query($conn, "
    SELECT p.id, p.nom, p.code_iso, COUNT(v.id) AS nb_villes
    FROM pays p
    LEFT JOIN ville v ON v.pays_id = p.id
    GROUP BY p.id, p.nom, p.code_iso
    ORDER BY p.nom ASC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pays — Administration Patrimoine</title>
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
                    <h1 class="titre-serif admin-page-title">Gestion des pays</h1>
                    <p class="admin-page-subtitle">Ajouter, modifier ou supprimer un pays.</p>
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
                    <?= $editPays ? "Modifier le pays" : "Ajouter un pays" ?>
                </h2>

                <form method="POST" action="pays.php" class="admin-form-grid-2">
                    <input type="hidden" name="action" value="<?= $editPays ? 'modifier' : 'ajouter' ?>">
                    <?php if ($editPays): ?>
                        <input type="hidden" name="id" value="<?= $editPays['id'] ?>">
                    <?php endif; ?>

                    <div>
                        <label for="nom" class="form-label-sm">Nom du pays</label>
                        <input type="text" id="nom" name="nom" required class="form-control"
                               value="<?= $editPays ? htmlspecialchars($editPays['nom']) : '' ?>">
                    </div>

                    <div>
                        <label for="code_iso" class="form-label-sm">Code ISO (ex: MA, FR)</label>
                        <input type="text" id="code_iso" name="code_iso" maxlength="3" required class="form-control"
                               value="<?= $editPays ? htmlspecialchars($editPays['code_iso']) : '' ?>">
                    </div>

                    <div class="admin-form-full" style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary"><?= $editPays ? "Enregistrer" : "Ajouter" ?></button>
                        <?php if ($editPays): ?>
                            <a href="pays.php" class="btn btn-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-card admin-card-flush">
                <div class="admin-card-head">
                    <h2 class="titre-serif admin-card-title">Liste des pays</h2>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Code ISO</th>
                                <th>Villes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = mysqli_fetch_array($paysListe, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['nom']) ?></td>
                                    <td><?= htmlspecialchars($p['code_iso']) ?></td>
                                    <td><?= $p['nb_villes'] ?></td>
                                    <td style="display: flex; gap: 8px;">
                                        <a href="pays.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline">Modifier</a>
                                        <form method="POST" action="pays.php" onsubmit="return confirm('Supprimer ce pays ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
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
