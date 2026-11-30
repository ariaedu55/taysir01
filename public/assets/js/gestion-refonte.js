/*
 * Deuxième passe de la gestion (docs/plan-refonte-gestion-2.md, étape 6).
 * 1. Modales : data-modal="id" ouvre (avec data-modal-valeurs='{"champ":"valeur"}' pour préremplir),
 *    data-modal-fermer, Échap ou un clic sur le voile ferment ; dialog[data-ouvert] s'ouvre au chargement.
 * 2. Lignes de tableau : tr[data-href] mène au détail (souris, Entrée, Ctrl+clic pour un nouvel onglet).
 */
(() => {
    const ouvrir = (dialog) => {
        if (!dialog || dialog.open) return;
        dialog.showModal();
        const champ = dialog.querySelector('[autofocus], input:not([type=hidden]):not([disabled]), select, textarea');
        if (champ) champ.focus();
    };

    document.addEventListener('click', (e) => {
        const bouton = e.target.closest('[data-modal]');
        if (bouton) {
            e.preventDefault();
            const dialog = document.getElementById(bouton.dataset.modal);
            if (dialog && bouton.dataset.modalValeurs) {
                try {
                    Object.entries(JSON.parse(bouton.dataset.modalValeurs)).forEach(([nom, valeur]) => {
                        dialog.querySelectorAll(`[name="${nom}"]`).forEach((champ) => {
                            if (champ.type === 'checkbox') champ.checked = Boolean(valeur);
                            else champ.value = valeur;
                        });
                    });
                } catch (erreur) { /* valeurs ignorées */ }
            }
            ouvrir(dialog);
            return;
        }
        if (e.target.closest('[data-modal-fermer]')) {
            const dialog = e.target.closest('dialog');
            if (dialog) dialog.close();
            return;
        }
        if (e.target instanceof HTMLDialogElement && e.target.classList.contains('g-modal')) {
            const r = e.target.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
        }
    });
    document.querySelectorAll('dialog.g-modal[data-ouvert]').forEach(ouvrir);

    const lignes = document.querySelectorAll('tr[data-href]');
    lignes.forEach((ligne) => {
        if (!ligne.hasAttribute('tabindex')) ligne.tabIndex = 0;
    });
    const interactif = 'a, button, input, select, textarea, label, summary, details, dialog';
    document.addEventListener('click', (e) => {
        const ligne = e.target.closest('tr[data-href]');
        if (!ligne || e.target.closest(interactif)) return;
        const selection = window.getSelection();
        if (selection && selection.toString() !== '') return;
        if (e.ctrlKey || e.metaKey) window.open(ligne.dataset.href, '_blank');
        else window.location.href = ligne.dataset.href;
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || !(e.target instanceof HTMLElement) || !e.target.matches('tr[data-href]')) return;
        window.location.href = e.target.dataset.href;
    });
})();

/* Durées en direct (accueil : « attend depuis 12 min ») : [data-depuis] porte un horodatage Unix. */
(() => {
    const champs = document.querySelectorAll('[data-depuis]');
    if (champs.length === 0) return;
    const maj = () => {
        const maintenant = Date.now() / 1000;
        champs.forEach((c) => {
            const depuis = Number(c.dataset.depuis);
            if (!depuis) return;
            const min = Math.max(0, Math.floor((maintenant - depuis) / 60));
            c.textContent = min < 60 ? `${min} min` : `${Math.floor(min / 60)} h ${String(min % 60).padStart(2, '0')}`;
        });
    };
    maj();
    setInterval(maj, 30000);
})();

/* Lignes qui ouvrent une modale (rendez-vous) : Entrée au clavier comme un clic. */
document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target instanceof HTMLElement && e.target.matches('tr[data-modal]')) e.target.click();
});

/* Personnel (docs/plan-refonte-gestion-5.md) : mot de passe généré ou affiché, accès du rôle choisi, aperçu de la photo. */
(() => {
    const generer = () => {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        const octets = new Uint32Array(14);
        crypto.getRandomValues(octets);
        let mdp = [...octets].map((n) => alphabet[n % alphabet.length]).join('');
        if (!/\d/.test(mdp)) mdp = mdp.slice(0, 13) + String(octets[0] % 10);
        if (!/[A-Za-z]/.test(mdp)) mdp = 'a' + mdp.slice(1);
        return mdp;
    };
    document.addEventListener('click', (e) => {
        const gen = e.target.closest('[data-generer-mdp]');
        if (gen) {
            const cle = gen.dataset.genererMdp;
            const mdp = generer();
            document.querySelectorAll(`[data-mdp="${cle}"], [data-mdp-confirmation="${cle}"]`).forEach((c) => { c.value = mdp; c.type = 'text'; });
            return;
        }
        const voir = e.target.closest('[data-voir-mdp]');
        if (voir) {
            const cle = voir.dataset.voirMdp;
            document.querySelectorAll(`[data-mdp="${cle}"], [data-mdp-confirmation="${cle}"]`).forEach((c) => { c.type = c.type === 'password' ? 'text' : 'password'; });
        }
    });
    document.addEventListener('change', (e) => {
        const select = e.target.closest('select[data-role-description]');
        if (select) {
            const zone = document.querySelector(`[data-role-acces="${select.dataset.roleDescription}"]`);
            if (zone) {
                const desc = JSON.parse(zone.dataset.descriptions || '{}')[select.value] || '';
                zone.textContent = desc;
                zone.hidden = desc === '';
            }
            return;
        }
        const fichier = e.target.closest('input[type=file][data-apercu]');
        if (fichier && fichier.files && fichier.files[0]) {
            const cible = document.querySelector(`[data-apercu-cible="${fichier.dataset.apercu}"]`);
            if (cible && fichier.files[0].type.startsWith('image/')) {
                const img = document.createElement('img');
                img.alt = '';
                img.src = URL.createObjectURL(fichier.files[0]);
                cible.replaceChildren(img);
            }
        }
    });
    document.querySelectorAll('select[data-role-description]').forEach((s) => { if (s.value) s.dispatchEvent(new Event('change', { bubbles: true })); });
})();
