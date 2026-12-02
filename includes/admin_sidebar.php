<?php
/**
 * Barre latérale partagée de l'espace d'administration.
 * Attend $navigation (liste [libelle, lien, icone, badge]) et $pageCourante.
 */
$pageCourante = $pageCourante ?? basename($_SERVER['PHP_SELF']);
$navigation = $navigation ?? [];
?>
<aside id="menu" class="admin-sidebar" aria-label="Navigation de l'administration">
    <div class="admin-sidebar-beam" aria-hidden="true"></div>

    <button
        type="button"
        id="adminSidebarToggle"
        class="admin-sidebar-toggle"
        aria-label="Réduire la barre latérale"
        aria-expanded="true"
        title="Réduire / déployer le menu">
        <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
    </button>

    <div class="admin-sidebar-head">
        <a href="../index.php" class="admin-sidebar-brand" title="Voir le site">
            <span class="admin-logo-mark" aria-hidden="true">
                <?php renderPatrimoineLogoMark('admin-logo-svg'); ?>
            </span>
            <span class="admin-brand-text">
                <span class="admin-logo-full brand-wordmark">Patrimoine</span>
                <span class="admin-sidebar-sub">Administration</span>
            </span>
        </a>
    </div>

    <nav class="admin-nav" aria-label="Menu principal">
        <p class="admin-nav-heading" aria-hidden="true">Navigation</p>
        <?php foreach ($navigation as $navIndex => [$libelle, $lien, $icone, $badge]): ?>
            <?php $actif = ($pageCourante === $lien); ?>
            <a href="<?= h($lien) ?>"
               title="<?= h($libelle) ?>"
               data-tooltip="<?= h($libelle) ?>"
               <?= $actif ? 'aria-current="page"' : '' ?>
               class="admin-nav-link <?= $actif ? 'is-active' : '' ?>"
               style="--nav-i: <?= (int)$navIndex ?>;">
                <?php if ($actif): ?>
                    <span class="admin-nav-indicator" aria-hidden="true"></span>
                <?php endif; ?>
                <span class="admin-nav-icon" aria-hidden="true">
                    <svg class="icon-md" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.75"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="<?= h($icone) ?>"/>
                    </svg>
                </span>
                <span class="admin-nav-label"><?= h($libelle) ?></span>
                <?php if ((int)$badge > 0): ?>
                    <span class="admin-badge-dot" aria-hidden="true"></span>
                    <span class="admin-badge-count"><?= (int)$badge ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-foot">
        <a href="../index.php" title="Voir le site" data-tooltip="Voir le site" class="admin-nav-link admin-nav-external" style="--nav-i: <?= count($navigation) ?>;">
            <span class="admin-nav-icon" aria-hidden="true">
                <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 4h6v6M20 4l-9 9M18 14v5H5V6h5"/>
                </svg>
            </span>
            <span class="admin-nav-label">Voir le site</span>
        </a>

        <button type="button" id="theme" title="Changer de thème" data-tooltip="Thème clair / sombre" aria-label="Changer de thème" class="admin-nav-link admin-nav-theme" style="--nav-i: <?= count($navigation) + 1 ?>;">
            <span class="admin-nav-icon" aria-hidden="true">
                <svg class="icon-md admin-theme-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/>
                </svg>
                <svg class="icon-md admin-theme-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
                </svg>
            </span>
            <span class="admin-nav-label" id="adminThemeLabel">Mode sombre</span>
        </button>

        <a href="logout.php" title="Déconnexion" data-tooltip="Déconnexion" class="admin-nav-link admin-nav-logout" style="--nav-i: <?= count($navigation) + 2 ?>;">
            <span class="admin-nav-icon" aria-hidden="true">
                <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>
                </svg>
            </span>
            <span class="admin-nav-label">Déconnexion</span>
        </a>
    </div>

    <div id="adminNavTooltip" class="admin-nav-tooltip" role="tooltip" aria-hidden="true"></div>
</aside>

<script>
    (function () {
        var html = document.documentElement;
        var sidebar = document.getElementById('menu');
        var toggleBtn = document.getElementById('adminSidebarToggle');
        var tooltip = document.getElementById('adminNavTooltip');
        var themeBtn = document.getElementById('theme');
        var themeLabel = document.getElementById('adminThemeLabel');
        var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Restaure l'état réduit avant transition pour éviter un flash visuel
        try {
            if (localStorage.getItem('adminSidebarCollapsed') === '1') {
                html.classList.add('admin-sidebar-collapsed');
            }
        } catch (e) {}

        function syncToggleState() {
            if (!toggleBtn) return;
            var collapsed = html.classList.contains('admin-sidebar-collapsed');
            toggleBtn.setAttribute('aria-expanded', String(!collapsed));
            toggleBtn.setAttribute('aria-label', collapsed ? 'Déployer la barre latérale' : 'Réduire la barre latérale');
        }
        syncToggleState();

        requestAnimationFrame(function () {
            html.classList.add('admin-sidebar-ready');
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                var collapsed = html.classList.toggle('admin-sidebar-collapsed');
                syncToggleState();
                try {
                    localStorage.setItem('adminSidebarCollapsed', collapsed ? '1' : '0');
                } catch (e) {}
                if (tooltip) {
                    tooltip.classList.remove('is-visible');
                    tooltip.setAttribute('aria-hidden', 'true');
                }
            });
        }

        // Synchronise l'icône et le libellé du bouton thème avec html.dark
        function syncThemeUi(animate) {
            var isDark = html.classList.contains('dark');
            if (themeLabel) {
                themeLabel.textContent = isDark ? 'Mode clair' : 'Mode sombre';
            }
            if (themeBtn) {
                var labelText = isDark ? 'Passer au mode clair' : 'Activer le mode sombre';
                themeBtn.setAttribute('aria-label', labelText);
                themeBtn.setAttribute('data-tooltip', labelText);
                if (animate && !reduit) {
                    themeBtn.classList.remove('is-toggling');
                    void themeBtn.offsetWidth;
                    themeBtn.classList.add('is-toggling');
                }
            }
        }
        syncThemeUi(false);

        if ('MutationObserver' in window) {
            var darkPrev = html.classList.contains('dark');
            var observer = new MutationObserver(function () {
                var darkNow = html.classList.contains('dark');
                if (darkNow !== darkPrev) {
                    darkPrev = darkNow;
                    syncThemeUi(true);
                }
            });
            observer.observe(html, { attributes: true, attributeFilter: ['class'] });
        }

        // Info-bulle flottante lorsque la barre est compacte (mobile/tablette ou réduite)
        if (sidebar && tooltip) {
            var isCompactMode = function () {
                return window.innerWidth < 1024 || html.classList.contains('admin-sidebar-collapsed');
            };

            var showTooltip = function (el) {
                if (!isCompactMode()) return;
                var text = el.getAttribute('data-tooltip');
                if (!text) return;
                var rect = el.getBoundingClientRect();
                tooltip.textContent = text;
                tooltip.style.top = (rect.top + rect.height / 2) + 'px';
                tooltip.style.left = (sidebar.getBoundingClientRect().right + 10) + 'px';
                tooltip.setAttribute('aria-hidden', 'false');
                tooltip.classList.add('is-visible');
            };

            var hideTooltip = function () {
                tooltip.classList.remove('is-visible');
                tooltip.setAttribute('aria-hidden', 'true');
            };

            sidebar.querySelectorAll('[data-tooltip]').forEach(function (el) {
                el.addEventListener('mouseenter', function () { showTooltip(el); });
                el.addEventListener('mouseleave', hideTooltip);
                el.addEventListener('focus', function () { showTooltip(el); });
                el.addEventListener('blur', hideTooltip);
            });
        }
    })();
</script>
