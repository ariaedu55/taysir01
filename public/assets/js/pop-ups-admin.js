/* Aperçu en direct du pop-up en cours d'écriture (/gestion/pop-ups/). */
(() => {
    const form = document.querySelector('[data-pp-form]');
    const carte = document.querySelector('[data-pp-apercu]');
    if (!form || !carte) return;
    const tons = { info: ['bleu', 'Annonce'], conseil: ['violet', 'Conseil'], succes: ['vert', 'Bonne nouvelle'], attention: ['orange', 'Important'] };
    const champ = (nom) => form.querySelector(`[data-pp-champ="${nom}"]`);
    const maj = () => {
        carte.querySelector('[data-pp-titre]').textContent = champ('titre').value.trim() || 'Titre du pop-up';
        carte.querySelector('[data-pp-texte]').textContent = champ('texte').value.trim() || 'Votre message apparaîtra ici.';
        const bouton = carte.querySelector('[data-pp-bouton]');
        bouton.hidden = champ('bouton').value.trim() === '';
        bouton.querySelector('span').textContent = champ('bouton').value.trim();
        const ton = champ('ton').value;
        const [couleur, etiquette] = tons[ton] || tons.info;
        carte.className = carte.className.replace(/\bis-(bleu|violet|vert|orange|rouge)\b/, 'is-' + couleur);
        bouton.classList.toggle('is-avertir', couleur === 'orange');
        carte.querySelector('[data-pp-etiquette]').textContent = etiquette;
        carte.querySelectorAll('[data-pp-icone]').forEach((i) => { i.hidden = i.dataset.ppIcone !== ton; });
    };
    form.addEventListener('input', maj);
    form.addEventListener('change', maj);
})();
