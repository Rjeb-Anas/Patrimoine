<?php require_once __DIR__ . '/logo.php'; ?>

<footer class="site-footer">
    <div class="container-xl footer-inner">
        <div class="footer-grid">
            <div>
                <a href="index.php" class="footer-brand">
                    <div class="brand-mark brand-mark-emblem brand-mark-light" aria-hidden="true">
                        <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                    </div>
                    <span class="footer-brand-name brand-wordmark">Patrimoine</span>
                </a>
                <p class="footer-text">
                    Une plateforme dédiée à la découverte et à la valorisation des monuments historiques du Maroc et d'Afrique.
                </p>
            </div>

            <div>
                <h3 class="footer-heading">Navigation</h3>
                <ul class="footer-links">
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="catalogue.php">Catalogue</a></li>
                    <li><a href="galerie.php">Galerie</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>

            <div>
                <h3 class="footer-heading">À propos</h3>
                <p class="footer-text">
                    Projet Web PHP / MySQL : gestion et présentation du patrimoine culturel.
                </p>
                <a href="contact.php" class="footer-cta-link">Nous contacter &rarr;</a>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="footer-copy">&copy; <?= date('Y') ?> Patrimoine. Tous droits réservés.</p>
            <p class="footer-tagline">Monuments historiques du Maroc et d'Afrique</p>
        </div>
    </div>
</footer>

<script src="js/script.js"></script>
</body>
</html>
