/*
 * Champs téléphoniques internationaux (docs/plan-refonte-gestion-3.md, étape 13) : drapeau et indicatif du pays
 * (intl-tel-input, version figée), Sénégal par défaut, validation selon le pays, envoi au format E.164
 * (+221771234567). La bibliothèque n'est chargée que si la page contient un champ input[data-telephone].
 */
(() => {
    const VERSION = '24.6.0';
    const BASE = `https://cdn.jsdelivr.net/npm/intl-tel-input@${VERSION}/build`;
    const champs = () => [...document.querySelectorAll('input[data-telephone]:not([data-telephone-pret])')];
    if (champs().length === 0) return;

    const charger = () => new Promise((resolve, reject) => {
        if (window.intlTelInput) { resolve(); return; }
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = `${BASE}/css/intlTelInput.css`;
        document.head.appendChild(css);
        const js = document.createElement('script');
        js.src = `${BASE}/js/intlTelInputWithUtils.min.js`;
        js.onload = () => resolve();
        js.onerror = () => reject(new Error('intl-tel-input indisponible'));
        document.head.appendChild(js);
    });

    const erreurs = { 0: 'Numéro invalide.', 1: 'Indicatif de pays invalide.', 2: 'Numéro trop court.', 3: 'Numéro trop long.', 4: 'Numéro trop court ou incomplet.', 5: 'Numéro invalide pour ce pays.' };

    const initialiser = () => {
        champs().forEach((input) => {
            input.dataset.telephonePret = '1';
            const iti = window.intlTelInput(input, {
                initialCountry: input.dataset.pays || 'sn',
                countryOrder: ['sn', 'fr', 'ca', 'be', 'ma', 'ci', 'ml', 'gn', 'gm', 'mr'],
                separateDialCode: true,
                strictMode: true,
                countrySearch: true,
                formatAsYouType: true,
                nationalMode: true,
            });
            input._iti = iti;
            const message = document.createElement('small');
            message.className = 'g-telephone-erreur';
            message.setAttribute('role', 'alert');
            message.hidden = true;
            (input.closest('.iti') || input).insertAdjacentElement('afterend', message);
            const verifier = () => {
                if (input.value.trim() === '') { message.hidden = true; input.removeAttribute('aria-invalid'); return true; }
                const ok = iti.isValidNumber();
                message.hidden = ok;
                message.textContent = ok ? '' : (erreurs[iti.getValidationError()] || erreurs[0]);
                input.toggleAttribute('aria-invalid', !ok);
                return ok;
            };
            input.addEventListener('blur', verifier);
            input.form?.addEventListener('submit', (e) => {
                if (input.value.trim() === '') return;
                if (!verifier()) { e.preventDefault(); input.focus(); return; }
                input.value = iti.getNumber(); // E.164
            });
        });
    };

    charger().then(initialiser).catch(() => { /* sans la bibliothèque, le serveur normalise le numéro saisi */ });
})();
