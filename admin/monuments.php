<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

$succes = "";
$erreur = "";

function enregistrerPhoto($conn, $monumentId, $fichier) {
    if (!isset($fichier) || $fichier['error'] !== UPLOAD_ERR_OK) {
        return;
    }
    $extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensions)) {
        return;
    }
    if ($fichier['size'] > 5 * 1024 * 1024) {
        return;
    }
    $dossier = "../images/monuments/";
    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }
    $nomUnique = md5(time() . $fichier['name']) . "." . $ext;
    $destination = $dossier . $nomUnique;

    if (move_uploaded_file($fichier['tmp_name'], $destination)) {
        $cheminBdd = "images/monuments/" . $nomUnique;
        $legende = "";
        $stmt = mysqli_prepare($conn, "INSERT INTO image (chemin, legende, monument_id) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssi", $cheminBdd, $legende, $monumentId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == "ajouter") {
        $titre       = trim($_POST['titre']);
        $description = trim($_POST['description']);
        $categorieId = (int)$_POST['categorie_id'];
        $villeId     = (int)$_POST['ville_id'];

        if ($titre == "" || $description == "" || $categorieId <= 0 || $villeId <= 0) {
            $erreur = "Veuillez remplir tous les champs obligatoires.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO monument (titre, description, categorie_id, ville_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssii", $titre, $description, $categorieId, $villeId);
            if (mysqli_stmt_execute($stmt)) {
                $nouvelId = mysqli_insert_id($conn);
                if (isset($_FILES['photo'])) {
                    enregistrerPhoto($conn, $nouvelId, $_FILES['photo']);
                }
                $succes = "Monument ajouté avec succès.";
            } else {
                $erreur = "Erreur lors de l'ajout.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "modifier") {
        $id          = (int)$_POST['id'];
        $titre       = trim($_POST['titre']);
        $description = trim($_POST['description']);
        $categorieId = (int)$_POST['categorie_id'];
        $villeId     = (int)$_POST['ville_id'];

        if ($id > 0 && $titre != "" && $description != "") {
            $stmt = mysqli_prepare($conn, "UPDATE monument SET titre = ?, description = ?, categorie_id = ?, ville_id = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssiii", $titre, $description, $categorieId, $villeId, $id);
            if (mysqli_stmt_execute($stmt)) {
                if (isset($_FILES['photo'])) {
                    enregistrerPhoto($conn, $id, $_FILES['photo']);
                }
                $succes = "Monument modifié avec succès.";
            } else {
                $erreur = "Erreur lors de la modification.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action == "supprimer") {
        $id = (int)$_POST['id'];
        if ($id > 0) {
            $stmtImg = mysqli_prepare($conn, "SELECT chemin FROM image WHERE monument_id = ?");
            mysqli_stmt_bind_param($stmtImg, "i", $id);
            mysqli_stmt_execute($stmtImg);
            $resImg = mysqli_stmt_get_result($stmtImg);
            while ($img = mysqli_fetch_array($resImg, MYSQLI_ASSOC)) {
                $cheminFichier = "../" . $img['chemin'];
                if (file_exists($cheminFichier)) {
                    unlink($cheminFichier);
                }
            }
            mysqli_stmt_close($stmtImg);

            $stmtDelImg = mysqli_prepare($conn, "DELETE FROM image WHERE monument_id = ?");
            mysqli_stmt_bind_param($stmtDelImg, "i", $id);
            mysqli_stmt_execute($stmtDelImg);
            mysqli_stmt_close($stmtDelImg);

            $stmtDel = mysqli_prepare($conn, "DELETE FROM monument WHERE id = ?");
            mysqli_stmt_bind_param($stmtDel, "i", $id);
            mysqli_stmt_execute($stmtDel);
            mysqli_stmt_close($stmtDel);

            $succes = "Monument supprimé avec succès.";
        }
    }
}

$editMonument = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = mysqli_prepare($conn, "SELECT * FROM monument WHERE id = ?");
    mysqli_stmt_bind_param($stmtEdit, "i", $editId);
    mysqli_stmt_execute($stmtEdit);
    $editMonument = mysqli_fetch_array(mysqli_stmt_get_result($stmtEdit), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtEdit);
}

$categories = mysqli_query($conn, "SELECT id, nom FROM categorie ORDER BY nom ASC");
$villes     = mysqli_query($conn, "SELECT v.id, v.nom, p.nom AS pays FROM ville v INNER JOIN pays p ON p.id = v.pays_id ORDER BY v.nom ASC");
$monuments  = mysqli_query($conn, "
    SELECT m.id, m.titre, c.nom AS categorie, v.nom AS ville, p.nom AS pays,
           (SELECT i.chemin FROM image i WHERE i.monument_id = m.id ORDER BY i.id DESC LIMIT 1) AS image
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    ORDER BY m.id DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monuments — Administration Patrimoine</title>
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
                    <h1 class="titre-serif admin-page-title">Gestion des monuments</h1>
                    <p class="admin-page-subtitle">Ajouter, modifier ou supprimer un monument.</p>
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
                    <?= $editMonument ? "Modifier le monument" : "Ajouter un monument" ?>
                </h2>

                <form method="POST" action="monuments.php" enctype="multipart/form-data" class="admin-form-grid-2">
                    <input type="hidden" name="action" value="<?= $editMonument ? 'modifier' : 'ajouter' ?>">
                    <?php if ($editMonument): ?>
                        <input type="hidden" name="id" value="<?= $editMonument['id'] ?>">
                    <?php endif; ?>

                    <div class="admin-form-full">
                        <label for="titre" class="form-label-sm">Titre du monument</label>
                        <input type="text" id="titre" name="titre" required class="form-control"
                               value="<?= $editMonument ? htmlspecialchars($editMonument['titre']) : '' ?>">
                    </div>

                    <div>
                        <label for="categorie_id" class="form-label-sm">Catégorie</label>
                        <select id="categorie_id" name="categorie_id" required class="form-control">
                            <option value="">-- Choisir --</option>
                            <?php while ($cat = mysqli_fetch_array($categories, MYSQLI_ASSOC)): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($editMonument && $editMonument['categorie_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label for="ville_id" class="form-label-sm">Ville</label>
                        <select id="ville_id" name="ville_id" required class="form-control">
                            <option value="">-- Choisir --</option>
                            <?php while ($v = mysqli_fetch_array($villes, MYSQLI_ASSOC)): ?>
                                <option value="<?= $v['id'] ?>" <?= ($editMonument && $editMonument['ville_id'] == $v['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v['nom']) ?> (<?= htmlspecialchars($v['pays']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="admin-form-full">
                        <label for="description" class="form-label-sm">Description</label>
                        <textarea id="description" name="description" rows="4" required class="form-control"><?= $editMonument ? htmlspecialchars($editMonument['description']) : '' ?></textarea>
                    </div>

                    <div class="admin-form-full">
                        <label for="photo" class="form-label-sm">Photo (jpg, png, webp)</label>
                        <input type="file" id="photo" name="photo" class="form-control">
                    </div>

                    <div class="admin-form-full" style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <?= $editMonument ? "Enregistrer les modifications" : "Ajouter le monument" ?>
                        </button>
                        <?php if ($editMonument): ?>
                            <a href="monuments.php" class="btn btn-outline">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-card admin-card-flush">
                <div class="admin-card-head">
                    <h2 class="titre-serif admin-card-title">Liste des monuments</h2>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Titre</th>
                                <th>Catégorie</th>
                                <th>Ville / Pays</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_array($monuments, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($m['image'])): ?>
                                            <img src="../<?= htmlspecialchars($m['image']) ?>" alt="" style="width: 60px; height: 42px; object-fit: cover; border-radius: 6px;">
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($m['titre']) ?></td>
                                    <td><?= htmlspecialchars($m['categorie']) ?></td>
                                    <td><?= htmlspecialchars($m['ville']) ?> (<?= htmlspecialchars($m['pays']) ?>)</td>
                                    <td style="display: flex; gap: 8px;">
                                        <a href="monuments.php?edit=<?= $m['id'] ?>" class="btn btn-sm btn-outline">Modifier</a>
                                        <form method="POST" action="monuments.php" onsubmit="return confirm('Supprimer ce monument ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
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
