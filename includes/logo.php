<?php

if (!function_exists('renderPatrimoineLogoMark')) {
    /**
     * Affiche l'emblème vectoriel du logo Patrimoine (arche marocaine et rosace zellige).
     */
    function renderPatrimoineLogoMark(string $className = 'brand-logo-svg'): void
    {
        $safeClass = htmlspecialchars($className, ENT_QUOTES, 'UTF-8');
        ?>
        <svg class="<?= $safeClass ?>" viewBox="0 0 200 180" fill="none" aria-hidden="true">
            <g class="logo-arch-stroke" stroke-width="5.2" stroke-linecap="round" stroke-linejoin="round">
                <path pathLength="100" d="M 100 12 C 66 20, 34 48, 34 86 C 34 108, 39 124, 47 135"/>
                <path pathLength="100" d="M 100 12 C 134 20, 166 48, 166 86 C 166 108, 161 124, 153 135"/>
                <path pathLength="100" d="M 100 26 C 72 33, 48 56, 48 86 C 48 108, 54 123, 62 132"/>
                <path pathLength="100" d="M 100 26 C 128 33, 152 56, 152 86 C 152 108, 146 123, 138 132"/>

                <line pathLength="100" x1="87" y1="16" x2="90" y2="28.8"/>
                <line pathLength="100" x1="113" y1="16" x2="110" y2="28.8"/>
                <line pathLength="100" x1="58.05" y1="34.04" x2="66.45" y2="44.35"/>
                <line pathLength="100" x1="141.95" y1="34.04" x2="133.55" y2="44.35"/>
                <line pathLength="100" x1="46.22" y1="47.55" x2="57.30" y2="55.32"/>
                <line pathLength="100" x1="153.78" y1="47.55" x2="142.70" y2="55.32"/>
                <line pathLength="100" x1="35.33" y1="72.77" x2="49.00" y2="75.51"/>
                <line pathLength="100" x1="164.67" y1="72.77" x2="151.00" y2="75.51"/>

                <path pathLength="100" d="M 36.2 107 L 36.2 166 L 51 166 L 51 141 L 54.5 141 L 62 132"/>
                <line pathLength="100" x1="48.8" y1="101.6" x2="48.8" y2="135"/>
                <line pathLength="100" x1="36.2" y1="135" x2="54.5" y2="135"/>

                <path pathLength="100" d="M 163.8 107 L 163.8 166 L 149 166 L 149 141 L 145.5 141 L 138 132"/>
                <line pathLength="100" x1="151.2" y1="101.6" x2="151.2" y2="135"/>
                <line pathLength="100" x1="163.8" y1="135" x2="145.5" y2="135"/>
            </g>

            <g class="logo-zellige-teal" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                <rect pathLength="100" x="75.86" y="61.86" width="14.14" height="14.14"/>
                <rect pathLength="100" x="110.00" y="61.86" width="14.14" height="14.14"/>
                <rect pathLength="100" x="110.00" y="96.00" width="14.14" height="14.14"/>
                <rect pathLength="100" x="75.86" y="96.00" width="14.14" height="14.14"/>

                <polygon pathLength="100" points="100,51.86 110,61.86 100,71.86 90,61.86"/>
                <polygon pathLength="100" points="134.14,86 124.14,96 114.14,86 124.14,76"/>
                <polygon pathLength="100" points="100,120.14 90,110.14 100,100.14 110,110.14"/>
                <polygon pathLength="100" points="65.86,86 75.86,76 85.86,86 75.86,96"/>

                <polygon pathLength="100" points="100,71.86 104.14,76 110,76 110,81.86 114.14,86 110,90.14 110,96 104.14,96 100,100.14 95.86,96 90,96 90,90.14 85.86,86 90,81.86 90,76 95.86,76"/>
            </g>

            <g class="logo-zellige-gold">
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(45 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(90 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(135 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(180 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(225 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(270 100 86)"/>
                <polygon points="110.9,59.6 108.26,56.56 114.92,59.32" transform="rotate(315 100 86)"/>
            </g>
        </svg>
        <?php
    }
}
