
<?php require_once __DIR__ . '/logo.php'; ?>
<!-- FOOTER -->

<footer class="site-footer">

    <div class="container-xl footer-inner">

        <div class="footer-grid">

            <div>
                <a href="<?= $baseUrl ?>/index.php" class="footer-brand">
                    <div class="brand-mark brand-mark-emblem brand-mark-light" aria-hidden="true">
                        <?php renderPatrimoineLogoMark('brand-logo-svg'); ?>
                    </div>
                    <span class="footer-brand-name brand-wordmark">Patrimoine</span>
                </a>
                <p class="footer-text">
                    Une plateforme dédiée à la découverte et à la
                    valorisation des monuments historiques du Maroc
                    et d'Afrique. Explorez leur histoire, leur
                    architecture et leur richesse culturelle.
                </p>
            </div>

            <div>
                <h3 class="footer-heading">Navigation</h3>
                <ul class="footer-links">
                    <li><a href="<?= $baseUrl ?>/index.php">Accueil</a></li>
                    <li><a href="<?= $baseUrl ?>/catalogue.php">Catalogue</a></li>
                    <li><a href="<?= $baseUrl ?>/galerie.php">Galerie</a></li>
                    <li><a href="<?= $baseUrl ?>/contact.php">Contact</a></li>
                </ul>
            </div>

            <div>
                <h3 class="footer-heading">À propos</h3>
                <p class="footer-text">
                    Notre objectif est de faire connaître les
                    monuments historiques et de contribuer à
                    la préservation du patrimoine culturel.
                </p>
                <a href="<?= $baseUrl ?>/contact.php" class="footer-cta-link">
                    Nous contacter <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

        </div>

        <div class="footer-bottom">
            <p class="footer-copy">&copy; <?= date('Y') ?> Patrimoine. Tous droits réservés.</p>
            <p class="footer-tagline">Monuments historiques du Maroc et d'Afrique</p>
        </div>

    </div>

</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Thème clair / sombre
    const themeToggle = document.getElementById('themeToggle');
    const themeToggleMobile = document.getElementById('themeToggleMobile');
    const sunIcon = document.getElementById('sunIcon');
    const moonIcon = document.getElementById('moonIcon');
    const mobileThemeLabel = document.getElementById('mobileThemeLabel');

    function updateThemeIcons() {
        const isDark = document.documentElement.classList.contains('dark');
        sunIcon?.classList.toggle('hidden', !isDark);
        moonIcon?.classList.toggle('hidden', isDark);
        if (themeToggle) {
            themeToggle.setAttribute('aria-label', isDark ? 'Passer au mode clair' : 'Activer le mode sombre');
        }
        if (mobileThemeLabel) {
            mobileThemeLabel.textContent = isDark ? 'Passer au mode clair' : 'Passer au mode sombre';
        }
    }

    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        updateThemeIcons();
    }

    themeToggle?.addEventListener('click', toggleTheme);
    themeToggleMobile?.addEventListener('click', toggleTheme);
    updateThemeIcons();

    // Ombre du header au scroll
    const siteHeader = document.getElementById('siteHeader');
    if (siteHeader) {
        const onScroll = () => siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Barre de recherche
    const searchToggle = document.getElementById('headerSearchToggle');
    const searchBar    = document.getElementById('headerSearchBar');
    const searchInput  = document.getElementById('headerSearchInput');
    const searchClose  = document.getElementById('headerSearchClose');

    function setSearchOpen(open) {
        if (!searchToggle || !searchBar) return;
        searchBar.classList.toggle('hidden', !open);
        searchToggle.setAttribute('aria-expanded', String(open));
        if (open) searchInput?.focus();
    }

    if (searchToggle && searchBar) {
        searchToggle.addEventListener('click', () => setSearchOpen(searchBar.classList.contains('hidden')));
        searchClose?.addEventListener('click', () => { setSearchOpen(false); searchToggle.focus(); });
    }

    // Menu mobile
    const menuButton    = document.getElementById('menuButton');
    const mobileMenu    = document.getElementById('mobileMenu');
    const menuIcon      = document.getElementById('menuIcon');
    const menuCloseIcon = document.getElementById('menuCloseIcon');

    function setMobileMenuOpen(open) {
        if (!menuButton || !mobileMenu) return;
        mobileMenu.classList.toggle('hidden', !open);
        menuIcon?.classList.toggle('hidden', open);
        menuCloseIcon?.classList.toggle('hidden', !open);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    }

    if (menuButton && mobileMenu) {
        menuButton.addEventListener('click', () => setMobileMenuOpen(mobileMenu.classList.contains('hidden')));
    }

    // Fermeture au clavier (Échap) ou clic extérieur
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (searchBar && !searchBar.classList.contains('hidden')) { setSearchOpen(false); searchToggle?.focus(); }
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) { setMobileMenuOpen(false); menuButton?.focus(); }
    });

    document.addEventListener('click', (e) => {
        if (!siteHeader?.contains(e.target)) {
            setSearchOpen(false);
            setMobileMenuOpen(false);
        }
    });

});
</script>

</body>
</html>
