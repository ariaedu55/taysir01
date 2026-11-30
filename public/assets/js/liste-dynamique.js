/**
 * Listes dynamiques de la gestion (docs/plan-refonte-affichage.md, étape 1).
 *
 * <section data-liste="/adresse/liste/">              source : renvoie le HTML des lignes et de la pagination
 *   <form data-liste-filtres> champs q, filtres… </form> recherche en temps réel (250 ms), sans bouton « Filtrer »
 *   [data-liste-poser="etat=attente"]                   mini-carte : pose un filtre
 *   <div data-liste-corps> … </div>                     remplacé à chaque requête
 * </section>
 * Dans le corps : button[data-liste-page="n"] (pagination AJAX, la recherche reste en place),
 * tr[data-detail="/adresse/"] : la ligne ouvre une modale de détail chargée en AJAX (?fragment=1), sans changer de page.
 */
(() => {
    'use strict';

    let modale = null;
    const detail = () => {
        if (modale) return modale;
        modale = document.createElement('dialog');
        modale.className = 'g-modal is-large g-detail';
        modale.setAttribute('aria-label', 'Détail');
        modale.innerHTML = '<div class="g-modal-boite"></div>';
        document.body.appendChild(modale);
        modale.addEventListener('close', () => {
            const adresse = new URL(location.href);
            if (adresse.searchParams.has('fiche')) {
                adresse.searchParams.delete('fiche');
                history.replaceState(null, '', adresse);
            }
        });
        return modale;
    };

    const ouvrirDetail = async (url, id) => {
        const d = detail();
        const boite = d.querySelector('.g-modal-boite');
        boite.innerHTML = '<p class="g-detail-charge">Chargement…</p>';
        if (!d.open) d.showModal();
        if (id) {
            const adresse = new URL(location.href);
            adresse.searchParams.set('fiche', id);
            history.replaceState(null, '', adresse);
        }
        try {
            const r = await fetch(url + (url.includes('?') ? '&' : '?') + 'fragment=1', { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
            if (!r.ok) throw new Error(String(r.status));
            boite.innerHTML = await r.text();
            boite.querySelectorAll('input[data-telephone]').forEach((champ) => champ.dispatchEvent(new Event('telephone:init', { bubbles: true })));
        } catch (e) {
            boite.innerHTML = '<header class="g-modal-haut"><h2>Détail indisponible</h2><button class="g-modal-fermer" type="button" data-modal-fermer aria-label="Fermer">×</button></header><p class="g-modal-intro">Rechargez la page et réessayez.</p>';
        }
    };

    document.addEventListener('click', (e) => {
        const ligne = e.target.closest('tr[data-detail]');
        if (!ligne || e.target.closest('a, button, input, select, label, form')) return;
        e.preventDefault();
        ouvrirDetail(ligne.dataset.detail, ligne.dataset.detailId);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target instanceof HTMLElement && e.target.matches('tr[data-detail]')) {
            ouvrirDetail(e.target.dataset.detail, e.target.dataset.detailId);
        }
    });

    document.querySelectorAll('[data-liste]').forEach((liste) => {
        const source = liste.dataset.liste;
        const filtres = liste.querySelector('[data-liste-filtres]');
        const corps = liste.querySelector('[data-liste-corps]');
        if (!filtres || !corps) return;
        let minuteur = 0;
        let requete = null;

        const charger = async (page = 1) => {
            const params = new URLSearchParams(new FormData(filtres));
            params.set('page', String(page));
            if (requete) requete.abort();
            requete = new AbortController();
            liste.setAttribute('aria-busy', 'true');
            try {
                const r = await fetch(source + '?' + params.toString(), { signal: requete.signal, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
                if (!r.ok) throw new Error(String(r.status));
                corps.innerHTML = await r.text();
                liste.querySelectorAll('[data-liste-poser]').forEach((carte) => {
                    carte.classList.toggle('is-actif', [...new URLSearchParams(carte.dataset.listePoser)].every(([nom, valeur]) => (params.get(nom) ?? '') === valeur));
                });
            } catch (e) {
                if (e.name !== 'AbortError') corps.innerHTML = '<p class="g-table-vide">La liste n’a pas pu être chargée. Réessayez.</p>';
            } finally {
                liste.removeAttribute('aria-busy');
            }
        };

        filtres.addEventListener('submit', (e) => { e.preventDefault(); charger(1); });
        filtres.addEventListener('input', (e) => {
            if (e.target.matches('select')) return;
            clearTimeout(minuteur);
            minuteur = setTimeout(() => charger(1), 250);
        });
        filtres.addEventListener('change', (e) => { if (e.target.matches('select')) charger(1); });
        liste.addEventListener('click', (e) => {
            const bouton = e.target.closest('[data-liste-page]');
            if (bouton) {
                e.preventDefault();
                charger(Number(bouton.dataset.listePage) || 1);
                liste.scrollIntoView({ block: 'start', behavior: 'smooth' });
                return;
            }
            const carte = e.target.closest('[data-liste-poser]');
            if (carte) {
                const paires = [...new URLSearchParams(carte.dataset.listePoser)];
                const actif = carte.classList.contains('is-actif') && paires.some(([, valeur]) => valeur !== '');
                paires.forEach(([nom, valeur]) => {
                    const champ = filtres.elements.namedItem(nom);
                    if (champ) champ.value = actif ? '' : valeur;
                });
                charger(1);
            }
        });
    });

    const fiche = new URLSearchParams(location.search).get('fiche');
    const ligneFiche = fiche ? document.querySelector(`[data-detail-id="${CSS.escape(fiche)}"]`) : null;
    if (ligneFiche) ouvrirDetail(ligneFiche.dataset.detail, fiche);
    else if (fiche && /^[\w-]+$/.test(fiche) && document.querySelector("[data-liste-detail]")) ouvrirDetail(document.querySelector("[data-liste-detail]").dataset.listeDetail.replace("{id}", fiche), fiche);
})();
