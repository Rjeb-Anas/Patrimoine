<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/config.php';

// Protection CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialisation
$nom = '';
$email = '';
$sujet = '';
$contenu = '';

$erreurs = [];
$succes = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sujet = trim($_POST['sujet'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Vérification CSRF
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $erreurs[] = "Session expirée. Veuillez actualiser la page.";
    }

    // Validation
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
        $erreurs[] = "Le nom doit contenir entre 2 et 100 caractères.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erreurs[] = "Veuillez saisir une adresse e-mail valide.";
    }

    if (mb_strlen($sujet) < 3 || mb_strlen($sujet) > 150) {
        $erreurs[] = "Le sujet doit contenir entre 3 et 150 caractères.";
    }

    if (mb_strlen($contenu) < 10 || mb_strlen($contenu) > 5000) {
        $erreurs[] = "Le message doit contenir entre 10 et 5000 caractères.";
    }

    // Enregistrement dans la base de données
    if (empty($erreurs)) {

        $sql = "INSERT INTO message
                (nom, email, sujet, contenu, lu, date_envoi)
                VALUES (?, ?, ?, ?, 0, NOW())";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nom,
                $email,
                $sujet,
                $contenu
            );

            if (mysqli_stmt_execute($stmt)) {

                $succes = "Votre message a été envoyé avec succès.";

                // Réinitialisation du formulaire
                $nom = '';
                $email = '';
                $sujet = '';
                $contenu = '';

                // Nouveau token CSRF
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } else {
                $erreurs[] = "Une erreur est survenue. Veuillez réessayer.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $erreurs[] = "Impossible de traiter votre demande.";
        }
    }
}

$pageTitle = "Contact | Patrimoine";

include __DIR__ . '/includes/header.php';
?>

<main class="main-content main-stone">

    <!-- EN-TÊTE -->
    <section class="catalog-hero">
        <div class="container-xl catalog-hero-inner">
            <nav class="catalog-breadcrumb" aria-label="Fil d'Ariane">
                <a href="index.php">Accueil</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Contact</span>
            </nav>

            <p class="section-kicker">Nous contacter</p>
            <h1 class="titre-serif catalog-hero-title">
                Parlons de notre patrimoine
            </h1>
            <p class="catalog-hero-desc">
                Une question, une suggestion ou une information à partager ?
                Envoyez-nous votre message, nous serons ravis de vous lire.
            </p>
        </div>
    </section>

    <!-- CONTENU -->
    <section class="container-xl contact-section">

        <div class="contact-grid">

            <!-- COLONNE INFO -->
            <aside class="contact-aside">

                <!-- Carte infos -->
                <div class="contact-info-card">
                    <h2 class="titre-serif contact-aside-title">Restons en contact</h2>
                    <p class="contact-aside-desc">
                        Vos questions et contributions nous aident à enrichir et
                        à valoriser notre patrimoine historique.
                    </p>

                    <ul class="contact-info-list">

                        <li class="contact-info-item">
                            <div class="contact-icon-box" aria-hidden="true">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.8"/>
                                    <path d="m3 7 9 6 9-6" stroke-width="1.8"/>
                                </svg>
                            </div>
                            <div>
                                <p class="contact-info-label">E-mail</p>
                                <p class="contact-info-value">Via le formulaire ci-contre</p>
                            </div>
                        </li>

                        <li class="contact-info-item">
                            <div class="contact-icon-box" aria-hidden="true">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke-width="1.8"/>
                                    <circle cx="12" cy="10" r="2.5" stroke-width="1.8"/>
                                </svg>
                            </div>
                            <div>
                                <p class="contact-info-label">Localisation</p>
                                <p class="contact-info-value">Fès, Maroc</p>
                            </div>
                        </li>

                        <li class="contact-info-item">
                            <div class="contact-icon-box" aria-hidden="true">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 3 3 8l9 5 9-5-9-5Z" stroke-width="1.8"/>
                                    <path d="m3 12 9 5 9-5M3 16l9 5 9-5" stroke-width="1.8"/>
                                </svg>
                            </div>
                            <div>
                                <p class="contact-info-label">Mission</p>
                                <p class="contact-info-value">Préserver et faire découvrir le patrimoine</p>
                            </div>
                        </li>

                    </ul>
                </div>

                <!-- Encart inspiration -->
                <div class="contact-note-card">
                    <div class="contact-note-icon" aria-hidden="true">
                        <svg class="icon-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M7 8h10M7 12h6m-9 9V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H7l-5 4Z"/>
                        </svg>
                    </div>
                    <h3 class="contact-note-title">Votre avis compte</h3>
                    <p class="contact-note-text">
                        Chaque contribution participe à la transmission
                        de notre héritage culturel aux générations futures.
                    </p>
                </div>

                <!-- Liens rapides -->
                <div class="contact-quick-links">
                    <p class="contact-quick-label">Explorer</p>
                    <a href="catalogue.php" class="contact-quick-link">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h10"/>
                        </svg>
                        Catalogue des monuments
                    </a>
                    <a href="galerie.php" class="contact-quick-link">
                        <svg class="icon-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 15-5-5L5 21"/>
                        </svg>
                        Galerie photographique
                    </a>
                </div>

            </aside>

            <!-- FORMULAIRE -->
            <div>
                <div class="contact-form-card">

                    <div class="contact-form-header">
                        <h2 class="titre-serif contact-form-title">Envoyer un message</h2>
                        <p class="contact-form-hint">Tous les champs marqués sont obligatoires.</p>
                    </div>

                    <!-- SUCCÈS -->
                    <?php if ($succes): ?>
                        <div class="contact-alert contact-alert-success" role="alert">
                            <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                            </svg>
                            <span><?= e($succes) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- ERREURS -->
                    <?php if (!empty($erreurs)): ?>
                        <div class="contact-alert contact-alert-error" role="alert">
                            <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink:0; margin-top:0.1rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                            </svg>
                            <ul class="contact-error-list">
                                <?php foreach ($erreurs as $erreur): ?>
                                    <li><?= e($erreur) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- FORMULAIRE -->
                    <form method="POST" action="contact.php" class="contact-form-stack" novalidate>

                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <!-- NOM ET EMAIL -->
                        <div class="contact-form-row">

                            <div class="contact-field">
                                <label for="nom" class="form-label">
                                    Nom complet <span class="contact-required" aria-hidden="true">*</span>
                                </label>
                                <div class="contact-input-wrap">
                                    <svg class="icon-sm contact-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
                                    </svg>
                                    <input
                                        type="text"
                                        id="nom"
                                        name="nom"
                                        value="<?= e($nom) ?>"
                                        placeholder="Votre nom complet"
                                        maxlength="100"
                                        required
                                        autocomplete="name"
                                        class="form-control contact-field-input"
                                    >
                                </div>
                            </div>

                            <div class="contact-field">
                                <label for="email" class="form-label">
                                    Adresse e-mail <span class="contact-required" aria-hidden="true">*</span>
                                </label>
                                <div class="contact-input-wrap">
                                    <svg class="icon-sm contact-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2"/>
                                        <path d="m3 7 9 6 9-6" stroke-width="2"/>
                                    </svg>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="<?= e($email) ?>"
                                        placeholder="exemple@email.com"
                                        maxlength="150"
                                        required
                                        autocomplete="email"
                                        class="form-control contact-field-input"
                                    >
                                </div>
                            </div>

                        </div>

                        <!-- SUJET -->
                        <div class="contact-field">
                            <label for="sujet" class="form-label">
                                Sujet <span class="contact-required" aria-hidden="true">*</span>
                            </label>
                            <div class="contact-input-wrap">
                                <svg class="icon-sm contact-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16 4-16M6 9h14M4 15h14"/>
                                </svg>
                                <input
                                    type="text"
                                    id="sujet"
                                    name="sujet"
                                    value="<?= e($sujet) ?>"
                                    placeholder="Objet de votre message"
                                    maxlength="150"
                                    required
                                    class="form-control contact-field-input"
                                >
                            </div>
                        </div>

                        <!-- MESSAGE -->
                        <div class="contact-field">
                            <label for="contenu" class="form-label">
                                Message <span class="contact-required" aria-hidden="true">*</span>
                            </label>
                            <textarea
                                id="contenu"
                                name="contenu"
                                rows="6"
                                maxlength="5000"
                                required
                                placeholder="Écrivez votre message ici…"
                                class="form-control textarea-resize"
                                oninput="document.getElementById('charCount').textContent = this.value.length"
                            ><?= e($contenu) ?></textarea>
                            <p class="contact-char-hint">
                                <span id="charCount"><?= mb_strlen($contenu) ?></span> / 5 000 caractères
                            </p>
                        </div>

                        <!-- ENVOYER -->
                        <div class="contact-form-actions">
                            <button type="submit" class="btn btn-primary contact-submit-btn">
                                <svg class="icon-md" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"
                                          stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Envoyer le message
                            </button>
                            <p class="contact-privacy-note">
                                Vos données sont utilisées uniquement pour répondre à votre demande.
                            </p>
                        </div>

                    </form>

                </div>
            </div>

        </div>

    </section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
