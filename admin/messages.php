<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

$succes = "";

if (isset($_POST['action']) && isset($_POST['id'])) {
    $action = $_POST['action'];
    $id     = (int)$_POST['id'];

    if ($id > 0) {
        if ($action == "marquer_lu") {
            $stmt = mysqli_prepare($conn, "UPDATE message SET lu = 1 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $succes = "Message marqué comme lu.";
        } elseif ($action == "marquer_non_lu") {
            $stmt = mysqli_prepare($conn, "UPDATE message SET lu = 0 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $succes = "Message marqué comme non lu.";
        } elseif ($action == "supprimer") {
            $stmt = mysqli_prepare($conn, "DELETE FROM message WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $succes = "Message supprimé.";
        }
    }
}

$messages = mysqli_query($conn, "SELECT id, nom, email, sujet, contenu, lu, date_envoi FROM message ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages — Administration Patrimoine</title>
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
                    <h1 class="titre-serif admin-page-title">Messages des visiteurs</h1>
                    <p class="admin-page-subtitle">Consulter, marquer comme lu ou supprimer les messages.</p>
                </div>
            </header>

            <?php if ($succes != ""): ?>
                <div class="alert-box alert-success"><?= htmlspecialchars($succes) ?></div>
            <?php endif; ?>

            <section class="admin-card admin-card-flush">
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Expéditeur</th>
                                <th>Sujet &amp; Message</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($msg = mysqli_fetch_array($messages, MYSQLI_ASSOC)): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($msg['nom']) ?></strong><br>
                                        <small><?= htmlspecialchars($msg['email']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($msg['sujet']) ?></strong><br>
                                        <?= nl2br(htmlspecialchars($msg['contenu'])) ?>
                                    </td>
                                    <td><?= htmlspecialchars($msg['date_envoi']) ?></td>
                                    <td><?= ($msg['lu'] == 1) ? 'Lu' : '<strong>Non lu</strong>' ?></td>
                                    <td style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <?php if ($msg['lu'] == 0): ?>
                                            <form method="POST" action="messages.php">
                                                <input type="hidden" name="action" value="marquer_lu">
                                                <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-primary">Marquer lu</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="messages.php">
                                                <input type="hidden" name="action" value="marquer_non_lu">
                                                <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline">Marquer non lu</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" action="messages.php" onsubmit="return confirm('Supprimer ce message ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">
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
