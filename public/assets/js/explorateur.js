/*
 * Explorateur en cascade (docs/plan-refonte-gestion-3.md, étape 14).
 *
 * La page fournit sa configuration dans <script type="application/json" id="explorateur-config"> :
 *   racine     : niveau affiché dans la page ([data-explorateur]) ;
 *   contexte   : paramètres de départ (ex. {"ecole": 3}) ;
 *   niveaux    : { cle: { titre, source, recherche, vide, colonnes: [{cle, libelle, type, mobile}], suivant | fiche, selection } } ;
 *   icones     : { nom: "<svg…>" } (icônes du serveur) ;
 *   ouvrirFiche: identifiant d'une fiche à rouvrir au chargement (retour d'une action).
 * Chaque clic sur une ligne ouvre le niveau suivant dans un panneau plein écran empilé ; la recherche de chaque tableau
 * filtre en temps réel (AJAX après 250 ms) et la pagination charge la page suivante sans recharger.
 */
(() => {
    const noeud = document.getElementById('explorateur-config');
    const hote = document.querySelector('[data-explorateur]');
    if (!noeud || !hote) return;
    const cfg = JSON.parse(noeud.textContent);
    const pile = [];
    const echapper = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const icone = (nom) => cfg.icones?.[nom] || '';

    const cellule = (col, v) => {
        if (v === null || v === undefined || v === '') return '<span class="g-muted">—</span>';
        switch (col.type) {
            case 'perso': {
                const pastille = v.icone ? icone(v.icone) : echapper(v.initiales || '');
                return `<div class="g-cell-perso"><span class="g-avatar is-sm is-${echapper(v.ton || 'neutre')}" aria-hidden="true">${pastille}</span><span><strong>${echapper(v.titre)}</strong>${v.sous ? `<small>${echapper(v.sous)}</small>` : ''}</span></div>`;
            }
            case 'badge':
                return `<span class="g-badge is-${echapper(({ green: 'ok', amber: 'ech', blue: 'rdv', grey: 'neutre', violet: 'ori', red: 'urgent', urgent: 'urgent' })[v.ton] || v.ton)}"><span class="g-dot"></span>${echapper(v.libelle)}</span>`;
            case 'progression':
                if (typeof v !== 'object') return `<strong>${echapper(v)}</strong>`;
                return `<div class="g-progression${v.pct >= 100 ? ' is-ok' : ''}${v.ton ? ' is-' + echapper(v.ton) : ''}"><span><span style="width:${Math.max(0, Math.min(100, Number(v.pct) || 0))}%"></span></span><small>${echapper(v.texte)}</small></div>`;
            case 'nombre':
                return `<strong>${echapper(v)}</strong>`;
            default:
                if (typeof v === 'object') return `<strong class="g-cell-ligne">${echapper(v.titre)}</strong>${v.sous ? `<small class="g-muted g-cell-ligne">${echapper(v.sous)}</small>` : ''}`;
                return echapper(v);
        }
    };

    /* Un tableau de l'explorateur : recherche, lignes, pagination, sélection. */
    const tableau = (conteneur, niveauCle, contexte, chemin) => {
        const niv = cfg.niveaux[niveauCle];
        const etat = { q: '', page: 1, selection: new Set(), controleur: null };
        conteneur.innerHTML = `
            <div class="x-outils">
                <label class="g-search-field x-recherche">${icone('search')}<span class="sr-only">${echapper(niv.recherche || 'Rechercher')}</span>
                    <input class="g-input" type="search" placeholder="${echapper(niv.recherche || 'Rechercher')}" autocomplete="off"></label>
                <span class="x-compte g-muted" aria-live="polite"></span>
            </div>
            <div class="g-table-wrap x-table"><p class="g-table-vide">Chargement…</p></div>
            <div class="x-bas">
                <div class="x-selection" hidden></div>
                <nav class="x-pages" aria-label="Pages">
                    <button class="g-btn g-btn-sm" type="button" data-x="prec">${icone('chevron')}<span>Précédent</span></button>
                    <span class="x-position g-muted"></span>
                    <button class="g-btn g-btn-sm" type="button" data-x="suiv"><span>Suivant</span>${icone('chevron')}</button>
                </nav>
            </div>`;
        const saisie = conteneur.querySelector('input[type=search]');
        const zone = conteneur.querySelector('.x-table');
        const compte = conteneur.querySelector('.x-compte');
        const position = conteneur.querySelector('.x-position');
        const prec = conteneur.querySelector('[data-x=prec]');
        const suiv = conteneur.querySelector('[data-x=suiv]');
        const barreSel = conteneur.querySelector('.x-selection');
        let donnees = null;

        const majSelection = () => {
            if (!niv.selection) return;
            barreSel.hidden = etat.selection.size === 0;
            if (etat.selection.size === 0) return;
            const s = niv.selection;
            barreSel.innerHTML = `<form method="post" action="${echapper(s.action)}" class="x-selection-form">
                <input type="hidden" name="_csrf" value="${echapper(s.csrf)}">
                ${[...etat.selection].map((id) => `<input type="hidden" name="selection[]" value="${echapper(id)}">`).join('')}
                <strong>${etat.selection.size} sélectionné${etat.selection.size > 1 ? 's' : ''}</strong>
                <label class="sr-only" for="x-assignee">Commerciale</label>
                <select class="g-select" id="x-assignee" name="assignee" required><option value="">Attribuer à…</option>${s.commerciales.map((c) => `<option value="${echapper(c.id)}">${echapper(c.nom)}</option>`).join('')}</select>
                <button class="g-btn g-btn-primary g-btn-sm" type="submit">Attribuer</button>
            </form>`;
        };

        const afficher = () => {
            const d = donnees;
            const debut = d.total === 0 ? 0 : (d.page - 1) * d.parPage + 1;
            const fin = Math.min(d.total, d.page * d.parPage);
            compte.textContent = `${d.total} résultat${d.total > 1 ? 's' : ''}`;
            position.textContent = d.total === 0 ? '' : `${debut}–${fin} sur ${d.total}`;
            prec.disabled = d.page <= 1;
            suiv.disabled = d.page >= d.pages;
            conteneur.querySelector('.x-pages').hidden = d.pages <= 1;
            if (d.lignes.length === 0) {
                zone.innerHTML = `<p class="g-table-vide">${echapper(etat.q ? 'Aucun résultat pour « ' + etat.q + ' ».' : (niv.vide || 'Aucun élément.'))}</p>`;
                return;
            }
            const sel = !!niv.selection;
            const cliquable = !!(niv.suivant || niv.fiche);
            zone.innerHTML = `<table class="g-table x-grille"><thead><tr>${sel ? '<th class="g-check"><span class="sr-only">Sélection</span></th>' : ''}${niv.colonnes.map((c) => `<th class="${c.type === 'nombre' ? 'is-num' : ''}${c.secondaire ? ' x-sec' : ''}">${echapper(c.libelle)}</th>`).join('')}</tr></thead><tbody>${
                d.lignes.map((l, i) => `<tr data-i="${i}"${cliquable ? ' tabindex="0" class="x-ligne"' : ''}>${sel ? `<td class="g-check">${l.selectionnable ? `<input type="checkbox" class="g-checkbox" aria-label="Sélectionner ${echapper(l.libelle)}" value="${echapper(l.id)}"${etat.selection.has(String(l.id)) ? ' checked' : ''}>` : ''}</td>` : ''}${
                    niv.colonnes.map((c, j) => `<td class="${[c.type === 'nombre' ? 'is-num' : '', j === 0 ? 'g-cell-main' : '', c.secondaire ? 'x-sec' : ''].join(' ').trim()}" data-label="${echapper(c.libelle)}">${cellule(c, l.cellules[c.cle])}</td>`).join('')}</tr>`).join('')
            }</tbody></table>`;
        };

        const charger = async () => {
            etat.controleur?.abort();
            etat.controleur = new AbortController();
            const params = new URLSearchParams({ ...contexte, q: etat.q, page: String(etat.page) });
            zone.setAttribute('aria-busy', 'true');
            try {
                const r = await fetch(`${niv.source}?${params}`, { headers: { Accept: 'application/json' }, signal: etat.controleur.signal, credentials: 'same-origin' });
                if (!r.ok) throw new Error(String(r.status));
                donnees = await r.json();
                afficher();
            } catch (e) {
                if (e.name !== 'AbortError') zone.innerHTML = '<p class="g-table-vide">Chargement impossible. Vérifiez la connexion puis réessayez.</p>';
            } finally {
                zone.removeAttribute('aria-busy');
            }
        };

        let minuterie = null;
        saisie.addEventListener('input', () => {
            clearTimeout(minuterie);
            minuterie = setTimeout(() => { etat.q = saisie.value.trim(); etat.page = 1; charger(); }, 250);
        });
        prec.addEventListener('click', () => { etat.page -= 1; charger(); zone.scrollIntoView({ block: 'nearest' }); });
        suiv.addEventListener('click', () => { etat.page += 1; charger(); zone.scrollIntoView({ block: 'nearest' }); });
        zone.addEventListener('change', (e) => {
            if (!e.target.matches('input[type=checkbox]')) return;
            e.target.checked ? etat.selection.add(e.target.value) : etat.selection.delete(e.target.value);
            majSelection();
        });
        const activer = (tr) => {
            const ligne = donnees?.lignes[Number(tr.dataset.i)];
            if (!ligne) return;
            if (niv.suivant) ouvrirNiveau(niv.suivant, { ...contexte, ...ligne.params }, [...chemin, ligne.libelle], ligne.id);
            else if (niv.fiche) ouvrirFiche(niv.fiche.replace('{id}', encodeURIComponent(ligne.id)), [...chemin, ligne.libelle]);
        };
        zone.addEventListener('click', (e) => {
            const tr = e.target.closest('tr.x-ligne');
            if (!tr || e.target.closest('input, a, button, label, select')) return;
            activer(tr);
        });
        zone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.matches('tr.x-ligne')) activer(e.target);
        });
        charger();
        return { recharger: charger, saisie };
    };

    /* Panneaux plein écran empilés */
    const panneau = (titre, chemin) => {
        const el = document.createElement('section');
        el.className = 'x-panneau';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        el.setAttribute('aria-label', titre);
        el.innerHTML = `<header class="x-tete">
                <button class="g-btn g-btn-sm x-retour" type="button" data-x="retour">${icone('collapse')}<span>Retour</span></button>
                <div class="x-titres"><nav class="x-ariane" aria-label="Chemin">${chemin.map((c) => `<span>${echapper(c)}</span>`).join('')}</nav><h2>${echapper(titre)}</h2></div>
                <button class="x-fermer" type="button" data-x="fermer" aria-label="Tout fermer">${icone('close')}</button>
            </header><div class="x-corps"></div>`;
        document.body.appendChild(el);
        document.documentElement.classList.add('x-ouvert');
        pile.push(el);
        history.pushState({ explorateur: pile.length }, '');
        el.querySelector('[data-x=retour]').addEventListener('click', () => history.back());
        el.querySelector('[data-x=fermer]').addEventListener('click', () => history.go(-pile.length));
        requestAnimationFrame(() => el.classList.add('is-visible'));
        return el.querySelector('.x-corps');
    };

    const fermerDernier = () => {
        const el = pile.pop();
        if (!el) return;
        el.classList.remove('is-visible');
        setTimeout(() => el.remove(), 220);
        if (pile.length === 0) document.documentElement.classList.remove('x-ouvert');
    };
    window.addEventListener('popstate', () => {
        const cible = history.state?.explorateur || 0;
        while (pile.length > cible) fermerDernier();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && pile.length > 0 && !document.querySelector('dialog[open]')) { e.preventDefault(); history.back(); }
    });

    const ouvrirNiveau = (cle, contexte, chemin, idLigne = null) => {
        const niv = cfg.niveaux[cle];
        const corps = panneau(chemin[chemin.length - 1] ? `${niv.titre} · ${chemin[chemin.length - 1]}` : niv.titre, chemin);
        // En-tête du niveau (fiche de l'établissement ou de la campagne choisie) au-dessus du tableau
        if (niv.entete && idLigne !== null) {
            const entete = document.createElement('div');
            entete.className = 'x-entete';
            corps.appendChild(entete);
            fetch(niv.entete.replace('{id}', encodeURIComponent(idLigne)), { credentials: 'same-origin' })
                .then((r) => (r.ok ? r.text() : '')).then((html) => { entete.innerHTML = html; });
        }
        const zone = document.createElement('div');
        zone.className = 'x-niveau';
        corps.appendChild(zone);
        if (niv.intertitre) zone.insertAdjacentHTML('beforebegin', `<h3 class="x-intertitre">${echapper(niv.intertitre)}</h3>`);
        const t = tableau(zone, cle, contexte, chemin);
        setTimeout(() => t.saisie.focus({ preventScroll: true }), 50);
    };

    const ouvrirFiche = async (url, chemin) => {
        const corps = panneau(chemin[chemin.length - 1] || 'Fiche', chemin);
        corps.innerHTML = '<p class="g-table-vide">Chargement…</p>';
        try {
            const r = await fetch(url, { credentials: 'same-origin' });
            if (!r.ok) throw new Error(String(r.status));
            corps.innerHTML = `<div class="x-fiche">${await r.text()}</div>`;
            document.dispatchEvent(new CustomEvent('explorateur:fiche', { detail: corps }));
        } catch (e) {
            corps.innerHTML = '<p class="g-table-vide">Fiche indisponible.</p>';
        }
    };

    window.TaysirExplorateur = { ouvrirNiveau, ouvrirFiche };
    tableau(hote, cfg.racine, cfg.contexte || {}, cfg.chemin || []);
    if (cfg.ouvrirNiveau) ouvrirNiveau(cfg.ouvrirNiveau.cle, { ...(cfg.contexte || {}), ...cfg.ouvrirNiveau.contexte }, cfg.ouvrirNiveau.chemin || [], cfg.ouvrirNiveau.id ?? null);
    if (cfg.ouvrirFiche) ouvrirFiche(cfg.ouvrirFiche.url, cfg.ouvrirFiche.chemin || ['Fiche']);
})();
