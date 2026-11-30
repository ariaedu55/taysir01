/*
 * Pop-ups d'accueil (app/Views/partials/pop-ups.php) : carrousel accessible.
 * Flèches gauche/droite, Échap, focus gardé dans la fenêtre, glissement du doigt sur mobile.
 */
(() => {
    const racine = document.querySelector('[data-popups]');
    if (!racine) return;

    const fenetre = racine.querySelector('.pp-fenetre');
    const cartes = [...racine.querySelectorAll('[data-popups-carte]')];
    const points = [...racine.querySelectorAll('[data-popups-point]')];
    const precedent = racine.querySelector('[data-popups-precedent]');
    const suivant = racine.querySelector('[data-popups-suivant]');
    const position = racine.querySelector('[data-popups-position]');
    const focusAvant = document.activeElement;
    let actuelle = 0;

    document.documentElement.classList.add('pp-ouvert');
    requestAnimationFrame(() => fenetre.focus({ preventScroll: true }));

    const montrer = (index) => {
        if (index < 0 || index >= cartes.length || index === actuelle) return;
        const sens = index > actuelle ? 'suivant' : 'precedent';
        cartes[actuelle].hidden = true;
        cartes[actuelle].classList.remove('is-active', 'is-entree-suivant', 'is-entree-precedent');
        actuelle = index;
        const carte = cartes[actuelle];
        carte.hidden = false;
        carte.classList.add('is-active', 'is-entree-' + sens);
        carte.closest('.pp-piste').scrollTop = 0;
        fenetre.setAttribute('aria-labelledby', carte.getAttribute('aria-labelledby'));
        points.forEach((p, i) => p.setAttribute('aria-selected', String(i === actuelle)));
        precedent.disabled = actuelle === 0;
        const fin = actuelle === cartes.length - 1;
        suivant.textContent = fin ? suivant.dataset.fin : 'Suivant';
        suivant.classList.toggle('is-fin', fin);
        position.textContent = String(actuelle + 1);
    };

    const fermer = () => {
        if (racine.classList.contains('is-sortie')) return;
        racine.classList.add('is-sortie');
        const fini = () => {
            racine.remove();
            document.documentElement.classList.remove('pp-ouvert');
            if (focusAvant && typeof focusAvant.focus === 'function') focusAvant.focus({ preventScroll: true });
        };
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) fini();
        else setTimeout(fini, 230);
    };

    if (cartes.length === 1) suivant.classList.add('is-fin');
    precedent.addEventListener('click', () => montrer(actuelle - 1));
    suivant.addEventListener('click', () => (actuelle === cartes.length - 1 ? fermer() : montrer(actuelle + 1)));
    points.forEach((p) => p.addEventListener('click', () => montrer(Number(p.dataset.popupsPoint))));
    racine.querySelectorAll('[data-popups-fermer]').forEach((b) => b.addEventListener('click', fermer));

    racine.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { e.preventDefault(); fermer(); return; }
        if (e.key === 'ArrowRight') { e.preventDefault(); montrer(actuelle + 1); return; }
        if (e.key === 'ArrowLeft') { e.preventDefault(); montrer(actuelle - 1); return; }
        if (e.key !== 'Tab') return;
        const focusables = [...fenetre.querySelectorAll('a[href], button:not([disabled])')].filter((el) => !el.closest('[hidden]'));
        if (focusables.length === 0) return;
        const premier = focusables[0];
        const dernier = focusables[focusables.length - 1];
        if (e.shiftKey && (document.activeElement === premier || document.activeElement === fenetre)) { e.preventDefault(); dernier.focus(); }
        else if (!e.shiftKey && document.activeElement === dernier) { e.preventDefault(); premier.focus(); }
    });

    let depart = null;
    fenetre.addEventListener('touchstart', (e) => { depart = e.touches[0]; }, { passive: true });
    fenetre.addEventListener('touchend', (e) => {
        if (!depart) return;
        const fin = e.changedTouches[0];
        const dx = fin.clientX - depart.clientX;
        const dy = fin.clientY - depart.clientY;
        depart = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) montrer(actuelle + (dx < 0 ? 1 : -1));
    }, { passive: true });
})();
