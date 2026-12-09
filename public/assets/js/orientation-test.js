(() => {
    const form = document.querySelector('[data-orientation-test]');
    const dialog = document.querySelector('[data-test-dialog]');
    if (!form || !dialog?.showModal) return;

    const launch = document.querySelector('[data-test-launch]');
    const progress = dialog.querySelector('[data-test-progress]');
    const message = dialog.querySelector('[data-test-message]');
    const next = dialog.querySelector('[data-test-next]');
    const back = dialog.querySelector('[data-test-back]');
    const sound = dialog.querySelector('[data-test-sound]');
    const questions = [...form.querySelectorAll('[data-test-question]')];
    const introduction = ['contact', 'profile', 'privacy'].map((key) => form.querySelector('[data-test-' + key + ']'));
    const extras = form.querySelector('[data-test-extras]');
    const submit = form.querySelector('[type="submit"]');
    const status = form.querySelector('[data-test-status]');
    const record = dialog.querySelector('[data-record]');
    const composer = dialog.querySelector('[data-test-composer]');
    const attach = dialog.querySelector('[data-test-attach]');
    const picker = dialog.querySelector('[data-test-picker]');
    const fileList = dialog.querySelector('[data-test-files]');
    const audioStatus = dialog.querySelector('[data-record-status]');
    const extraAudio = form.querySelector('[data-test-audio]');
    const speech = window.speechSynthesis;
    const recordSupported = Boolean(navigator.mediaDevices?.getUserMedia && window.MediaRecorder && window.DataTransfer);
    let step = 0;
    let muted = false;
    let recording = null;
    let waiting = false;
    let voiceRequest;
    let voiceAudio;
    let voiceUrl;

    const stopVoice = () => {
        voiceRequest?.abort();
        voiceAudio?.pause();
        if (voiceUrl) URL.revokeObjectURL(voiceUrl);
        voiceAudio = null;
        voiceUrl = null;
        speech?.cancel();
    };
    const say = async () => {
        if (muted || !dialog.open) return;
        stopVoice();
        const request = new AbortController();
        voiceRequest = request;
        const body = new FormData();
        body.append('_csrf', form.elements._csrf.value);
        body.append('step', String(step));
        try {
            const response = await fetch(form.dataset.voiceUrl, { method: 'POST', body, signal: request.signal });
            if (!response.ok || !response.headers.get('content-type')?.startsWith('audio/wav')) throw new Error('Voix indisponible');
            const clip = await response.blob();
            if (request.signal.aborted) return;
            voiceUrl = URL.createObjectURL(clip);
            voiceAudio = new Audio(voiceUrl);
            await voiceAudio.play();
        } catch {
            if (request.signal.aborted || !speech) return;
            const utterance = new SpeechSynthesisUtterance(message.textContent);
            utterance.lang = 'fr-FR';
            const french = speech.getVoices().find((voice) => voice.lang.startsWith('fr') && voice.localService);
            if (french) utterance.voice = french;
            speech.speak(utterance);
        }
    };

    const audioField = () => step ? questions[step - 1].querySelector('[data-question-audio]') : extraAudio;
    const writtenField = () => questions[step - 1]?.querySelector('textarea');
    const documentField = form.elements.document;
    const imageField = form.elements.image;
    const renderFiles = () => {
        fileList.replaceChildren();
        for (const field of [documentField, imageField, audioField()]) {
            if (!field.files.length) continue;
            const button = document.createElement('button');
            const name = field.files[0].name;
            button.type = 'button';
            button.textContent = name + ' ×';
            button.setAttribute('aria-label', 'Retirer ' + name);
            button.addEventListener('click', () => {
                field.value = '';
                renderFiles();
                (step ? composer : attach).focus();
            });
            fileList.append(button);
        }
    };

    const show = (read = true) => {
        introduction.forEach((field) => { field.hidden = step !== 0; });
        questions.forEach((field, index) => { field.hidden = index + 1 !== step; });
        progress.textContent = step ? 'Question ' + step + ' sur ' + questions.length : 'Avant de commencer';
        message.textContent = step
            ? questions[step - 1].querySelector('legend').textContent.trim()
            : form.dataset.intro;
        back.hidden = step === 0;
        next.textContent = step === questions.length ? 'Voir mes pistes' : step ? 'Suivant' : 'Commencer';
        composer.hidden = step === 0;
        composer.value = writtenField()?.value ?? '';
        record.hidden = !step || !recordSupported;
        renderFiles();
        audioStatus.textContent = '';
        message.focus();
        if (read) say();
    };

    const validStep = () => {
        if (step === 0) {
            return introduction.flatMap((field) => [...field.querySelectorAll('input, select, textarea')])
                .every((field) => field.reportValidity());
        }
        const question = questions[step - 1];
        if (question.querySelector('select').value || question.querySelector('textarea').value.trim() || audioField().files.length) return true;
        status.textContent = 'Choisissez une réponse, écrivez quelques mots ou joignez une note vocale.';
        return false;
    };

    const advance = () => {
        if (waiting) {
            status.textContent = 'Arrêtez l’enregistrement pour continuer.';
            return;
        }
        if (!validStep()) return;
        status.textContent = '';
        if (step < questions.length) {
            step++;
            show();
            return;
        }
        const documentFile = form.elements.document.files[0];
        const image = form.elements.image.files[0];
        const audioBytes = [extraAudio, ...questions.map((q) => q.querySelector('[data-question-audio]'))]
            .reduce((sum, field) => sum + (field.files[0]?.size || 0), 0);
        if (documentFile?.size > 3 * 1024 * 1024 || image?.size > 10 * 1024 * 1024 || audioBytes > 3 * 1024 * 1024) {
            status.textContent = 'Limites : PDF 3 Mo, image 10 Mo, notes vocales 3 Mo au total.';
            return;
        }
        next.disabled = true;
        back.disabled = true;
        status.textContent = 'Awa prépare vos pistes…';
        stopVoice();
        HTMLFormElement.prototype.submit.call(form);
    };

    const open = (read) => {
        dialog.showModal();
        show(read);
    };

    dialog.querySelector('[data-test-form-slot]').append(form);
    form.prepend(...introduction);
    form.classList.add('is-guided');
    form.noValidate = true;
    submit.hidden = true;
    launch.hidden = false;
    extras.hidden = true;

    launch.addEventListener('click', () => open(true));
    next.addEventListener('click', advance);
    back.addEventListener('click', () => {
        if (waiting || step === 0) return;
        status.textContent = '';
        step--;
        show();
    });
    dialog.querySelector('[data-test-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (recording?.state === 'recording') recording.stop();
        stopVoice();
        launch.focus();
    });
    sound.addEventListener('click', () => {
        muted = !muted;
        sound.setAttribute('aria-pressed', String(!muted));
        sound.textContent = muted ? 'Voix coupée' : 'Voix activée';
        if (muted) stopVoice();
        else say();
    });
    dialog.querySelector('[data-test-read]').addEventListener('click', () => {
        if (muted) sound.click();
        else say();
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        advance();
    });

    composer.addEventListener('input', () => {
        if (step) writtenField().value = composer.value;
    });
    composer.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            advance();
        }
    });
    attach.addEventListener('click', () => picker.click());
    picker.addEventListener('change', () => {
        const file = picker.files[0];
        if (!file) return;
        const pdf = file.type === 'application/pdf' || (!file.type && /\.pdf$/i.test(file.name));
        const image = /^image\/(jpeg|png|webp)$/.test(file.type) || (!file.type && /\.(jpe?g|png|webp)$/i.test(file.name));
        picker.value = '';
        if (!pdf && !image) {
            audioStatus.textContent = 'Choisissez un PDF ou une image JPEG, PNG ou WebP.';
            return;
        }
        const limit = pdf ? 3 : 10;
        if (file.size > limit * 1024 * 1024) {
            audioStatus.textContent = 'Ce fichier dépasse ' + limit + ' Mo.';
            return;
        }
        const transfer = new DataTransfer();
        transfer.items.add(file);
        (pdf ? documentField : imageField).files = transfer.files;
        audioStatus.textContent = '';
        renderFiles();
    });
    const recordingState = (active) => {
        const label = active ? 'Arrêter l’enregistrement' : 'Enregistrer une note vocale';
        record.setAttribute('aria-label', label);
        record.setAttribute('aria-pressed', String(active));
        record.title = label;
    };
    record.addEventListener('click', async () => {
        if (recording?.state === 'recording') {
            recording.stop();
            return;
        }
        waiting = true;
        record.disabled = true;
        stopVoice();
        const target = audioField();
        let stream;
        let timeout;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            if (!dialog.open) {
                stream.getTracks().forEach((track) => track.stop());
                waiting = false;
                return;
            }
            const chunks = [];
            const recorder = new MediaRecorder(stream);
            recording = recorder;
            recorder.addEventListener('dataavailable', (event) => { if (event.data.size) chunks.push(event.data); });
            recorder.addEventListener('stop', () => {
                clearTimeout(timeout);
                stream.getTracks().forEach((track) => track.stop());
                waiting = false;
                recordingState(false);
                const type = recorder.mimeType.split(';')[0] || 'audio/webm';
                const extension = type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm';
                const note = new File(chunks, 'note.' + extension, { type });
                if (!note.size || note.size > 3 * 1024 * 1024) {
                    audioStatus.textContent = 'La note est vide ou dépasse 3 Mo.';
                    return;
                }
                const transfer = new DataTransfer();
                transfer.items.add(note);
                target.files = transfer.files;
                renderFiles();
                audioStatus.textContent = 'Note prête à joindre.';
            });
            recorder.addEventListener('error', () => {
                clearTimeout(timeout);
                stream.getTracks().forEach((track) => track.stop());
                waiting = false;
                recordingState(false);
                audioStatus.textContent = 'Enregistrement interrompu. Vous pouvez joindre un fichier audio.';
            });
            recorder.start();
            recordingState(true);
            audioStatus.textContent = 'Enregistrement en cours · 45 secondes maximum';
            timeout = setTimeout(() => { if (recorder.state === 'recording') recorder.stop(); }, 45000);
        } catch {
            stream?.getTracks().forEach((track) => track.stop());
            waiting = false;
            audioStatus.textContent = 'Microphone indisponible. Vous pouvez écrire ou choisir une réponse.';
        } finally {
            record.disabled = false;
        }
    });
    window.addEventListener('pagehide', () => {
        stopVoice();
        if (recording?.state === 'recording') recording.stop();
    });
    window.addEventListener('pageshow', () => {
        next.disabled = false;
        back.disabled = false;
        status.textContent = '';
    });

    if (form.dataset.autoOpen === '1') open(true);
})();
