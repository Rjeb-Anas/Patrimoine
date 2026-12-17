document.addEventListener("DOMContentLoaded", function () {
    // Lancement de la présentation depuis l’affiche, puis commandes du navigateur.
    var presentation = document.getElementById("presentation");
    var boutonLecture = document.querySelector(".presentation-play");

    if (presentation && boutonLecture && presentation.paused && !presentation.currentTime) {
        function afficherCommandes() {
            boutonLecture.hidden = true;
            presentation.controls = true;
        }

        boutonLecture.addEventListener("click", function () {
            presentation.play().then(function () {
                presentation.focus({ preventScroll: true });
            }).catch(afficherCommandes);
        });
        presentation.addEventListener("play", afficherCommandes, { once: true });
        presentation.controls = false;
        boutonLecture.hidden = false;
    }

    // 1. Filtrage dynamique des villes selon le pays choisi (catalogue.php)
    var selectPays = document.getElementById("pays");
    var selectVille = document.getElementById("ville");

    if (selectPays && selectVille) {
        var filtrerVilles = function () {
            var paysId = selectPays.value;
            var options = selectVille.querySelectorAll("option");
            var selectionValide = false;

            options.forEach(function (opt) {
                if (opt.value === "0") {
                    opt.hidden = false;
                    opt.disabled = false;
                    return;
                }
                var optPays = opt.getAttribute("data-pays-id");
                var visible = (paysId === "0" || paysId === "" || optPays === paysId);
                opt.hidden = !visible;
                opt.disabled = !visible;
                if (visible && opt.selected) {
                    selectionValide = true;
                }
            });

            if (!selectionValide && selectVille.value !== "0") {
                selectVille.value = "0";
            }
        };

        selectPays.addEventListener("change", filtrerVilles);
        filtrerVilles();
    }

    // 2. Validation côté client du formulaire de contact (contact.php)
    var contactForm = document.getElementById("contactForm");
    if (contactForm) {
        contactForm.addEventListener("submit", function (e) {
            var nom = document.getElementById("nom");
            var email = document.getElementById("email");
            var sujet = document.getElementById("sujet");
            var contenu = document.getElementById("contenu");
            var erreurs = [];

            if (!nom || nom.value.trim() === "") {
                erreurs.push("Le nom est obligatoire.");
            }
            var emailVal = email ? email.value.trim() : "";
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (emailVal === "" || !emailRegex.test(emailVal)) {
                erreurs.push("Veuillez saisir une adresse email valide.");
            }
            if (!sujet || sujet.value.trim() === "") {
                erreurs.push("Le sujet est obligatoire.");
            }
            if (!contenu || contenu.value.trim() === "") {
                erreurs.push("Le message est obligatoire.");
            }

            var ancienBloc = document.getElementById("clientContactErrors");
            if (ancienBloc) {
                ancienBloc.remove();
            }

            if (erreurs.length > 0) {
                e.preventDefault();
                var bloc = document.createElement("div");
                bloc.id = "clientContactErrors";
                bloc.className = "contact-alert contact-alert-error";

                var ul = document.createElement("ul");
                ul.className = "contact-error-list";
                erreurs.forEach(function (msg) {
                    var li = document.createElement("li");
                    li.textContent = msg;
                    ul.appendChild(li);
                });
                bloc.appendChild(ul);
                contactForm.parentNode.insertBefore(bloc, contactForm);
            }
        });
    }

    // 3. Lightbox sur la galerie et les fiches (galerie.php & fiche.php)
    var lightboxModal = document.getElementById("lightboxModal");
    var lightboxLinks = Array.prototype.slice.call(document.querySelectorAll("[data-lightbox]"));

    if (lightboxModal && lightboxLinks.length > 0) {
        var lightboxImg = document.getElementById("lightboxImg");
        var lightboxTitle = document.getElementById("lightboxTitle");
        var lightboxMeta = document.getElementById("lightboxMeta");
        var lightboxCounter = document.getElementById("lightboxCounter");
        var btnClose = document.getElementById("lightboxClose");
        var btnPrev = document.getElementById("lightboxPrev");
        var btnNext = document.getElementById("lightboxNext");
        var currentIndex = 0;

        var afficherImage = function (index) {
            if (index < 0) {
                index = lightboxLinks.length - 1;
            } else if (index >= lightboxLinks.length) {
                index = 0;
            }
            currentIndex = index;
            var item = lightboxLinks[currentIndex];
            var src = item.getAttribute("href");
            var title = item.getAttribute("data-title") || "";
            var meta = item.getAttribute("data-meta") || "";

            lightboxImg.src = src;
            lightboxImg.alt = title;
            if (lightboxTitle) {
                lightboxTitle.textContent = title;
            }
            if (lightboxMeta) {
                lightboxMeta.textContent = meta;
            }
            if (lightboxCounter) {
                lightboxCounter.textContent = (currentIndex + 1) + " / " + lightboxLinks.length;
            }
        };

        var ouvrirLightbox = function (index) {
            afficherImage(index);
            lightboxModal.classList.remove("hidden");
            document.body.style.overflow = "hidden";
        };

        var fermerLightbox = function () {
            lightboxModal.classList.add("hidden");
            lightboxImg.src = "";
            document.body.style.overflow = "";
        };

        lightboxLinks.forEach(function (link, idx) {
            link.addEventListener("click", function (e) {
                e.preventDefault();
                ouvrirLightbox(idx);
            });
        });

        if (btnClose) {
            btnClose.addEventListener("click", fermerLightbox);
        }
        if (btnPrev) {
            btnPrev.addEventListener("click", function () {
                afficherImage(currentIndex - 1);
            });
        }
        if (btnNext) {
            btnNext.addEventListener("click", function () {
                afficherImage(currentIndex + 1);
            });
        }

        lightboxModal.addEventListener("click", function (e) {
            if (e.target === lightboxModal) {
                fermerLightbox();
            }
        });

        document.addEventListener("keydown", function (e) {
            if (lightboxModal.classList.contains("hidden")) {
                return;
            }
            if (e.key === "Escape") {
                fermerLightbox();
            } else if (e.key === "ArrowLeft") {
                afficherImage(currentIndex - 1);
            } else if (e.key === "ArrowRight") {
                afficherImage(currentIndex + 1);
            }
        });
    }
});
