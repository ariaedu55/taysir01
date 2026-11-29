(() => {
    const form = document.querySelector('[data-appointment-form]');
    if (!form) return;

    const panels = [...form.querySelectorAll('[data-appointment-step]')];
    const progress = form.querySelector('[data-appointment-progress]');
    const steps = [...progress.querySelectorAll('button')];
    const back = form.querySelector('[data-appointment-back]');
    const next = form.querySelector('[data-appointment-next]');
    const submit = form.querySelector('[data-appointment-submit]');
    const recap = form.querySelector('[data-appointment-recap]');
    const booking = form.closest('#formulaire');
    const date = form.elements.preferred_date;
    const periods = form.querySelector('[data-appointment-periods]');
    const radios = [...periods.querySelectorAll('input')];
    const direct = form.querySelector('[data-direct-slots]');
    const time = form.elements.direct_time;
    const picker = direct?.querySelector('[data-direct-picker]');
    const status = direct?.querySelector('[data-slot-status]');
    const last = panels.length - 1;
    const dateFormat = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full', timeZone: 'UTC' });
    let current = 0;
    let furthest = 0;
    let lookup;

    const localDate = () => date.value ? new Date(date.value + 'T00:00:00Z') : null;
    const selectedText = (name) => {
        const control = form.querySelector('input[name="' + name + '"]:checked');
        return control?.nextElementSibling.children[1].textContent.trim() || 'À choisir';
    };
    const updateRecap = () => {
        const day = localDate();
        const moment = time?.value ? time.value.replace(':', ' h ') + ' (heure de l’agence)' : selectedText('preferred_slot');
        recap.querySelector('[data-recap-motive]').textContent = selectedText('motive');
        recap.querySelector('[data-recap-mode]').textContent = selectedText('mode');
        recap.querySelector('[data-recap-date]').textContent = day ? dateFormat.format(day) + ' · ' + moment : 'À choisir';
    };
    const updateSchedule = () => {
        const day = localDate()?.getUTCDay();
        const confirmed = Boolean(time?.value);
        date.setCustomValidity(!confirmed && day === 0 ? 'L’agence est fermée le dimanche. Choisissez un autre jour.' : '');
        periods.hidden = confirmed;
        radios.forEach((radio) => {
            radio.disabled = confirmed || (day === 6 && radio.value === 'apres-midi');
            radio.required = !radio.disabled;
            if (day === 6 && radio.value === 'apres-midi') radio.checked = false;
        });
        submit.querySelector('span').textContent = confirmed ? 'Confirmer ce rendez-vous' : 'Envoyer ma demande';
        updateRecap();
    };
    const loadTimes = async () => {
        if (!direct) {
            updateSchedule();
            return;
        }
        lookup?.abort();
        time.options.length = 1;
        picker.hidden = true;
        status.textContent = '';
        const previous = time.dataset.previousTime;
        time.dataset.previousTime = '';
        updateSchedule();
        const { motive, mode } = form.elements;
        if (!motive.value || !mode.value || !date.value || date.validity.rangeUnderflow || date.validity.rangeOverflow) return;
        const request = new AbortController();
        lookup = request;
        const url = new URL(direct.dataset.directSlots, window.location.href);
        url.search = new URLSearchParams({ date: date.value, motif: motive.value, mode: mode.value });
        status.textContent = 'Recherche des horaires disponibles…';
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error('Horaires indisponibles');
            const times = await response.json();
            if (request.signal.aborted) return;
            times.forEach((option) => time.add(new Option(option.replace(':', ' h '), option)));
            picker.hidden = times.length === 0;
            if (previous && times.includes(previous)) time.value = previous;
            status.textContent = previous && time.value !== previous ? 'Le créneau choisi a changé. Choisissez un autre horaire ou un moment de la journée.'
                : times.length ? '' : 'Choisissez un moment de la journée. L’agence vous proposera une heure.';
        } catch {
            if (!request.signal.aborted) status.textContent = 'Les horaires sont indisponibles. Vous pouvez indiquer un moment de la journée.';
        }
        if (!request.signal.aborted) updateSchedule();
    };

    const show = (index, focus = true) => {
        current = index;
        furthest = Math.max(furthest, index);
        panels.forEach((panel, i) => { panel.hidden = i !== index; });
        steps.forEach((button, i) => {
            button.disabled = i > furthest;
            button.classList.toggle('is-complete', i < index);
            if (i === index) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        back.hidden = index === 0;
        next.hidden = index === last;
        submit.hidden = index !== last;
        if (index === last) updateRecap();
        if (focus) {
            booking.scrollIntoView({ block: 'start' });
            panels[index].querySelector('h2').focus({ preventScroll: true });
        }
    };

    const findInvalid = (panel) => panel.querySelector('input:invalid, select:invalid, textarea:invalid');
    const advance = () => {
        const invalid = findInvalid(panels[current]);
        if (invalid) invalid.reportValidity();
        else if (current < last) show(current + 1);
    };
    next.addEventListener('click', advance);
    back.addEventListener('click', () => show(current - 1));
    steps.forEach((button, i) => button.addEventListener('click', () => {
        if (i > current) {
            const index = panels.slice(0, i).findIndex(findInvalid);
            if (index !== -1) {
                show(index);
                findInvalid(panels[index]).reportValidity();
                return;
            }
        }
        show(i);
    }));

    form.addEventListener('change', (event) => {
        if (['motive', 'mode', 'preferred_date'].includes(event.target.name)) loadTimes();
        else if (event.target === time) updateSchedule();
        else if (event.target.name === 'preferred_slot') updateRecap();
    });

    form.addEventListener('submit', (event) => {
        if (current !== last) {
            event.preventDefault();
            advance();
            return;
        }
        const index = panels.findIndex(findInvalid);
        if (index !== -1) {
            event.preventDefault();
            show(index);
            findInvalid(panels[index]).reportValidity();
            return;
        }
        if (submit.disabled) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.querySelector('span').textContent = 'Envoi en cours…';
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            submit.disabled = false;
            submit.removeAttribute('aria-busy');
            updateSchedule();
        }
    });

    const errorStep = panels.findIndex((panel) => panel.querySelector('.has-error'));
    progress.hidden = false;
    recap.hidden = false;
    form.noValidate = true;
    updateSchedule();
    show(Math.max(0, errorStep), errorStep !== -1);
    loadTimes();
})();
