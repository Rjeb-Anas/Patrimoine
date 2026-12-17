<?php
require_once __DIR__ . '/includes/config.php';

$nom     = "";
$email   = "";
$sujet   = "";
$contenu = "";
$erreurs = [];
$succes  = "";

if (isset($_POST['envoyer'])) {
    $nom     = isset($_POST['nom']) ? trim($_POST['nom']) : "";
    $email   = isset($_POST['email']) ? trim($_POST['email']) : "";
    $sujet   = isset($_POST['sujet']) ? trim($_POST['sujet']) : "";
    $contenu = isset($_POST['contenu']) ? trim($_POST['contenu']) : "";

    if ($nom == "") {
        $erreurs[] = "Le nom est obligatoire.";
    }
    if ($email == "" || !str_contains($email, "@")) {
        $erreurs[] = "Veuillez saisir une adresse email valide.";
    }
    if ($sujet == "") {
        $erreurs[] = "Le sujet est obligatoire.";
    }
    if ($contenu == "") {
        $erreurs[] = "Le message est obligatoire.";
    }

    if (count($erreurs) == 0) {
        $sql = "INSERT INTO message (nom, email, sujet, contenu, lu, date_envoi) VALUES (?, ?, ?, ?, 0, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $nom, $email, $sujet, $contenu);

        if (mysqli_stmt_execute($stmt)) {
            $succes = "Votre message a été envoyé avec succès.";
            $nom = "";
            $email = "";
            $sujet = "";
            $contenu = "";
        } else {
            $erreurs[] = "Erreur lors de l'envoi du message.";
        }
        mysqli_stmt_close($stmt);
    }
}

$pageTitle = "Contact | Patrimoine";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb">
                <a href="index.php">Accueil</a> / <span>Contact</span>
            </nav>
            <p class="section-kicker">Communication</p>
            <h1 class="titre-serif catalog-hero-title">Contactez-nous</h1>
            <p class="catalog-hero-desc">Une question ou une suggestion sur un monument ? Écrivez-nous.</p>
        </div>
    </section>

    <section class="container-xl catalog-section">
        <div class="contact-form-card" style="max-width: 720px; margin: 0 auto;">

            <div class="contact-form-header">
                <h2 class="titre-serif contact-form-title">Envoyer un message</h2>
                <p class="contact-form-hint">Tous les champs sont obligatoires.</p>
            </div>

            <?php if ($succes != ""): ?>
                <div class="contact-alert contact-alert-success">
                    <span><?= htmlspecialchars($succes) ?></span>
                </div>
            <?php endif; ?>

            <?php if (count($erreurs) > 0): ?>
                <div class="contact-alert contact-alert-error">
                    <ul class="contact-error-list">
                        <?php foreach ($erreurs as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="contact.php" id="contactForm" class="contact-form-stack" novalidate>
                <div>
                    <label for="nom" class="form-label-sm">Nom complet</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required class="form-control">
                </div>

                <div>
                    <label for="email" class="form-label-sm">Adresse email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required class="form-control">
                </div>

                <div>
                    <label for="sujet" class="form-label-sm">Sujet</label>
                    <input type="text" id="sujet" name="sujet" value="<?= htmlspecialchars($sujet) ?>" required class="form-control">
                </div>

                <div>
                    <label for="contenu" class="form-label-sm">Message</label>
                    <textarea id="contenu" name="contenu" rows="5" required class="form-control"><?= htmlspecialchars($contenu) ?></textarea>
                </div>

                <div>
                    <button type="submit" name="envoyer" class="btn btn-primary">Envoyer le message</button>
                </div>
            </form>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
