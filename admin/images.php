<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

$succes = "";
$erreur = "";

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == "ajouter") {
        $monumentId = (int)$_POST['monument_id'];
        $legende    = trim($_POST['legende']);

        if ($monumentId <= 0) {
            $erreur = "Veuillez sélectionner un monument.";
        } elseif (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
            $erreur = "Erreur lors du téléversement du fichier.";
        } else {
            $extensions = ['jpg', 'jpeg', 'png', 'webp'];
            $fileName   = $_FILES['fichier']['name'];
            $fileSize   = $_FILES['fichier']['size'];
            $fileTmp    = $_FILES['fichier']['tmp_name'];
            $ext        = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (!in_array($ext, $extensions)) {
                $erreur = "Extension non autorisée (jpg, jpeg, png, webp uniquement).";
            } elseif ($fileSize > 5 * 1024 * 1024) {
                $erreur = "Fichier trop volumineux (5 Mo maximum).";
            } else {
                $dossier = "../images/monuments/";
                if (!is_dir($dossier)) {
                    mkdir($dossier, 0755, true);
                }
                $nomUnique   = md5(time() . $fileName) . "." . $ext;
                $destination = $dossier . $nomUnique;

                if (move_uploaded_file($fileTmp, $destination)) {
                    $cheminBdd = "images/monuments/" . $nomUnique;
                    $stmt = mysqli_prepare($conn, "INSERT INTO image (chemin, legende, monument_id) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "ssi", $cheminBdd, $legende, $monumentId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $succes = "Image ajoutée avec succès.";
                } else {
                    $erreur = "Impossible de déplacer le fichier.";
                }
            }
        }
    } elseif ($action == "supprimer") {
        $id = (int)$_POST['id'];
        if ($id > 0) {
            $stmtGet = mysqli_prepare($conn, "SELECT chemin FROM image WHERE id = ?");
            mysqli_stmt_bind_param($stmtGet, "i", $id);
            mysqli_stmt_execute($stmtGet);
            $img = mysqli_fetch_array(mysqli_stmt_get_result($stmtGet), MYSQLI_ASSOC);
            mysqli_stmt_close($stmtGet);

            if ($img) {
                $cheminFichier = "../" . $img['chemin'];
                if (file_exists($cheminFichier)) {
                    unlink($cheminFichier);
                }
                $stmtDel = mysqli_prepare($conn, "DELETE FROM image WHERE id = ?");
                mysqli_stmt_bind_param($stmtDel, "i", $id);
                mysqli_stmt_execute($stmtDel);
                mysqli_stmt_close($stmtDel);
                $succes = "Image supprimée avec succès.";
            }
        }
    }
}

$monuments = mysqli_query($conn, "SELECT id, titre FROM monument ORDER BY titre ASC");
$images = mysqli_query($conn, "
    SELECT i.id, i.chemin, i.legende, m.titre AS monument
    FROM image i
    INNER JOIN monument m ON m.id = i.monument_id
    ORDER BY i.id DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Images — Administration Patrimoine</title>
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
                    <h1 class="titre-serif admin-page-title">Gestion des images</h1>
                    <p class="admin-page-subtitle">Ajouter ou supprimer des photos de monuments.</p>
                </div>
            </header>

            <?php if ($succes != ""): ?>
                <div class="alert-box alert-success"><?= htmlspecialchars($succes) ?></div>
            <?php endif; ?>
            <?php if ($erreur != ""): ?>
                <div class="alert-box alert-error"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <section class="admin-card admin-section-mb">
                <h2 class="titre-serif admin-card-title" style="margin-bottom: 16px;">Ajouter une image</h2>
                <form method="POST" action="images.php" enctype="multipart/form-data" class="admin-form-grid-2">
                    <input type="hidden" name="action" value="ajouter">

                    <div>
                        <label for="monument_id" class="form-label-sm">Monument associé</label>
                        <select id="monument_id" name="monument_id" required class="form-control">
                            <option value="">-- Choisir un monument --</option>
                            <?php while ($m = mysqli_fetch_array($monuments, MYSQLI_ASSOC)): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label for="fichier" class="form-label-sm">Fichier image (jpg, jpeg, png, webp)</label>
                        <input type="file" id="fichier" name="fichier" required class="form-control">
                    </div>

                    <div class="admin-form-full">
                        <label for="legende" class="form-label-sm">Légende (optionnel)</label>
                        <input type="text" id="legende" name="legende" class="form-control">
                    </div>

                    <div class="admin-form-full">
                        <button type="submit" class="btn btn-primary">Téléverser</button>
                    </div>
                </form>
            </section>

            <section class="admin-card admin-card-flush">
                <div class="admin-card-head">
                    <h2 class="titre-serif admin-card-title">Images enregistrées</h2>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Aperçu</th>
                                <th>Monument</th>
                                <th>Légende</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($img = mysqli_fetch_array($images, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td>
                                        <img src="../<?= htmlspecialchars($img['chemin']) ?>" alt="" style="width: 80px; height: 56px; object-fit: cover; border-radius: 6px;">
                                    </td>
                                    <td><?= htmlspecialchars($img['monument']) ?></td>
                                    <td><?= htmlspecialchars($img['legende']) ?></td>
                                    <td>
                                        <form method="POST" action="images.php" onsubmit="return confirm('Supprimer cette image ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $img['id'] ?>">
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
