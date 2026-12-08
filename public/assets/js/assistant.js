// Assistant IA Taysir (docs/assistant-ia.md).
// La réponse arrive en flux (POST /assistant, text/event-stream) ; le texte reçu passe par une file et s'écrit
// caractère par caractère à vitesse régulière (machine à écrire), sans jamais prendre de retard sur le flux.
// La mise en forme (gras, listes, titres, liens) est construite à partir de texte échappé : aucun HTML de l'IA n'est injecté.
(() => {
    const root = document.querySelector('[data-assistant]');
    if (!root) {
        return;
    }
    const panel = root.querySelector('[data-assistant-panel]');
    const launcher = root.querySelector('[data-assistant-open]');
    const greeting = launcher.querySelector('[data-assistant-greeting]');
    const thread = root.querySelector('[data-assistant-thread]');
    const welcome = root.querySelector('[data-assistant-welcome]');
    const form = root.querySelector('[data-assistant-form]');
    const input = root.querySelector('[data-assistant-input]');
    const voice = root.querySelector('[data-assistant-voice]');
    const voiceStatus = root.querySelector('[data-assistant-voice-status]');
    const announce = root.querySelector('[data-assistant-announce]');
    const language = root.querySelector('[data-assistant-language]');
    const sound = root.querySelector('[data-assistant-sound]');
    const workspace = root.hasAttribute('data-workspace');
    let voiceEnabled = !workspace;
    let cancelReplyVoice = null;
    let stopPlayback = null;
    const audioUrls = new Set();
    try {
        if (!workspace) {
            const savedLanguage = sessionStorage.getItem('taysir-assistant-language');
            if ([...language.options].some((option) => option.value === savedLanguage)) language.value = savedLanguage;
            voiceEnabled = sessionStorage.getItem('taysir-assistant-voice') !== 'off';
        }
    } catch {
        // Le sélecteur et la voix fonctionnent aussi sans le stockage de l’onglet.
    }
    sound?.setAttribute('aria-pressed', String(voiceEnabled));
    language?.addEventListener('change', () => {
        try { sessionStorage.setItem('taysir-assistant-language', language.value); } catch {}
    });
    sound?.addEventListener('click', () => {
        voiceEnabled = !voiceEnabled;
        sound.setAttribute('aria-pressed', String(voiceEnabled));
        if (!voiceEnabled) {
            cancelReplyVoice?.();
            stopPlayback?.();
        }
        thread.querySelectorAll('.assistant-replay').forEach((button) => { button.disabled = !voiceEnabled; });
        try { sessionStorage.setItem('taysir-assistant-voice', voiceEnabled ? 'on' : 'off'); } catch {}
    });
    const endpoint = root.dataset.endpoint;
    const speechEndpoint = root.dataset.speechEndpoint;
    const csrf = root.dataset.csrf;
    const STORE = 'taysir-assistant';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const avatar = root.querySelector('.assistant-avatar').innerHTML;

    let conversation = [];      // [{role, content, sources}]
    let controller = null;      // AbortController de la réponse en cours

    /* ---------- Mise en forme Markdown sûre ---------- */
    const escapeHtml = (text) => text.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const plainLinks = (text) => text
        .replace(/\[([^\]]+)\]\((?:https?:\/\/|\/)[^)]*\)?/gi, '$1')
        .replace(/(?:https?:\/\/|www\.)[^\s<>)]+/gi, '');
    const inline = (text) => {
        let html = escapeHtml(plainLinks(text));
        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
        return html;
    };
    const markdown = (source) => {
        const lines = source.replace(/\r/g, '').split('\n');
        let html = '';
        let list = null;
        let paragraph = [];
        const flushParagraph = () => {
            if (paragraph.length) {
                html += `<p>${paragraph.map(inline).join('<br>')}</p>`;
                paragraph = [];
            }
        };
        const closeList = () => {
            if (list) {
                html += `</${list}>`;
                list = null;
            }
        };
        for (const raw of lines) {
            const line = raw.trimEnd();
            let match;
            if (!line.trim()) {
                flushParagraph();
                closeList();
            } else if ((match = line.match(/^\s*#{1,6}\s+(.*)$/))) {
                flushParagraph();
                closeList();
                html += `<h3>${inline(match[1])}</h3>`;
            } else if ((match = line.match(/^\s*(?:[-*•])\s+(.*)$/)) || (match = line.match(/^\s*\d+[.)]\s+(.*)$/))) {
                flushParagraph();
                const type = /^\s*\d/.test(line) ? 'ol' : 'ul';
                if (list !== type) {
                    closeList();
                    html += `<${type}>`;
                    list = type;
                }
                html += `<li>${inline(match[1])}</li>`;
            } else {
                closeList();
                paragraph.push(line.trim());
            }
        }
        flushParagraph();
        closeList();
        return html;
    };

    /* ---------- Fil de conversation ---------- */
    const nearBottom = () => thread.scrollHeight - thread.scrollTop - thread.clientHeight < 80;
    const scrollDown = (force = false) => {
        if (force || nearBottom()) {
            thread.scrollTop = thread.scrollHeight;
        }
    };

    const addUser = (text) => {
        welcome.hidden = true;
        const item = document.createElement('div');
        item.className = 'assistant-msg is-user';
        const bubble = document.createElement('div');
        bubble.className = 'assistant-bubble';
        bubble.textContent = text;
        item.append(bubble);
        thread.append(item);
        scrollDown(true);
    };

    const addBot = () => {
        const item = document.createElement('div');
        item.className = 'assistant-msg is-bot';
        item.innerHTML = `<span class="assistant-avatar" aria-hidden="true">${avatar}</span>
            <div>
                <ul class="assistant-steps" hidden></ul>
                <p class="assistant-status"><span class="assistant-status-dots" aria-hidden="true"><i></i><i></i><i></i></span><span>Réflexion</span></p>
                <div class="assistant-answer"></div>
                <ul class="assistant-suggestions assistant-followups" hidden></ul>
            </div>`;
        thread.append(item);
        scrollDown(true);
        return {
            steps: item.querySelector('.assistant-steps'),
            status: item.querySelector('.assistant-status'),
            statusText: item.querySelector('.assistant-status span:last-child'),
            answer: item.querySelector('.assistant-answer'),
            suggestions: item.querySelector('.assistant-followups'),
        };
    };

    const renderSuggestions = (box, items) => {
        if (!Array.isArray(items)) return;
        for (const text of items.slice(0, 3)) {
            if (typeof text !== 'string') continue;
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = plainLinks(text);
            button.addEventListener('click', () => {
                if (!controller) ask(button.textContent);
            });
            item.append(button);
            box.append(item);
        }
        box.hidden = !box.childElementCount;
    };

    /* ---------- Machine à écrire ---------- */
    const typewriter = (target, onIdle) => {
        let received = '';
        let shown = 0;
        let ended = false;
        let frame = 0;
        let audioClock = null;
        const caret = '<span class="assistant-caret" aria-hidden="true"></span>';
        const tick = () => {
            frame = 0;
            const remaining = received.length - shown;
            const targetLength = audioClock
                ? Math.floor(received.length * Math.min(1, audioClock.currentTime / audioClock.duration || 0))
                : received.length;
            if (remaining > 0 && targetLength > shown) {
                // Vitesse régulière (environ 60 caractères/s), accélérée si le flux prend de l'avance.
                shown = audioClock ? targetLength : shown + (reduceMotion.matches ? remaining : Math.max(1, Math.ceil(remaining / 45)));
                target.innerHTML = markdown(received.slice(0, shown)) + caret;
                // Le curseur suit le dernier mot : il entre dans le dernier paragraphe, titre ou élément de liste.
                const cursor = target.lastElementChild;
                const block = cursor?.previousElementSibling;
                if (block) {
                    (/^(UL|OL)$/.test(block.tagName) && block.lastElementChild ? block.lastElementChild : block).append(cursor);
                }
                scrollDown();
            }
            if (shown < received.length || !ended) {
                frame = requestAnimationFrame(tick);
            } else {
                target.innerHTML = markdown(received);
                onIdle(received);
            }
        };
        frame = requestAnimationFrame(tick);
        return {
            push(text) {
                received += text;
            },
            followAudio(audio) {
                audioClock = audio;
            },
            end() {
                audioClock = null;
                ended = true;
            },
            stop() {
                cancelAnimationFrame(frame);
                target.innerHTML = markdown(received.slice(0, Math.max(shown, 0)));
                return received.slice(0, shown);
            },
            get text() {
                return received;
            },
        };
    };

    /* ---------- Envoi et flux ---------- */
    const setBusy = (busy) => {
        root.classList.toggle('is-busy', busy);
        root.querySelector('[data-assistant-send]').setAttribute('aria-label', busy ? 'Arrêter la réponse' : 'Envoyer');
    };

    const save = () => {
        if (workspace) return;
        try {
            sessionStorage.setItem(STORE, JSON.stringify(conversation.slice(-30)));
        } catch {
            // Navigation privée ou stockage plein : la conversation reste en mémoire.
        }
    };

    const playSpeech = (audio, onStop) => {
        stopPlayback?.();
        const stop = () => {
            if (stopPlayback !== stop) return;
            stopPlayback = null;
            audio.pause();
            audio.removeEventListener('ended', stop);
            audio.removeEventListener('error', stop);
            onStop();
        };
        stopPlayback = stop;
        audio.addEventListener('ended', stop);
        audio.addEventListener('error', stop);
        audio.play().catch(stop);
        return stop;
    };

    const attachReplay = (target, blob) => {
        const source = URL.createObjectURL(blob);
        audioUrls.add(source);
        const audio = new Audio(source);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'assistant-replay';
        button.textContent = 'Réécouter';
        button.disabled = !voiceEnabled;
        target.after(button);
        let stopReplay = null;
        button.addEventListener('click', () => {
            if (stopReplay) {
                stopReplay();
                return;
            }
            if (!voiceEnabled || controller) return;
            audio.currentTime = 0;
            button.textContent = 'Arrêter la lecture';
            stopReplay = playSpeech(audio, () => {
                stopReplay = null;
                button.textContent = 'Réécouter';
            });
        });
        return audio;
    };

    const ask = async (question) => {
        const replyLanguage = language?.value || 'fr';
        const wantsVoice = voiceEnabled;
        stopPlayback?.();
        const history = conversation.filter((turn) => turn.content).map(({ role, content, suggestions }) => ({
            role,
            content: role === 'assistant' && suggestions?.length
                ? content + '\nRelances proposées :\n' + suggestions.join('\n')
                : content,
        }));
        thread.querySelectorAll('.assistant-followups').forEach((box) => { box.hidden = true; });
        addUser(question);
        conversation.push({ role: 'user', content: question });
        save();
        const view = addBot();
        view.answer.lang = replyLanguage;
        view.answer.dir = replyLanguage === 'ar' ? 'rtl' : 'auto';
        view.suggestions.lang = replyLanguage;
        view.suggestions.dir = view.answer.dir;
        let pendingText = '';
        let voiceTicket = null;
        let suggestions = [];
        let errorText = '';
        let finished = false;
        setBusy(true);
        controller = new AbortController();

        const done = new Promise((resolve) => {
            const writer = typewriter(view.answer, (text) => resolve(text));
            const request = controller;
            const voiceRequest = new AbortController();
            let holdForVoice = wantsVoice;
            let stopResponsePlayback = null;
            cancelReplyVoice = () => {
                holdForVoice = false;
                voiceRequest.abort();
                stopResponsePlayback?.();
                if (pendingText) {
                    writer.push(pendingText);
                    pendingText = '';
                }
            };

            const finish = async () => {
                if (finished) return;
                finished = true;
                if (holdForVoice && voiceEnabled && pendingText && voiceTicket && !panel.hidden && !errorText) {
                    view.statusText.textContent = 'Préparation de la voix d’Alia';
                    try {
                        const body = new FormData();
                        body.append('_csrf', csrf);
                        body.append('ticket', voiceTicket);
                        body.append('answer', pendingText);
                        const response = await fetch(speechEndpoint, {
                            method: 'POST', body, credentials: 'same-origin', signal: voiceRequest.signal,
                        });
                        if (!response.ok || !response.headers.get('content-type')?.startsWith('audio/wav')) {
                            throw new Error('Synthèse indisponible');
                        }
                        const blob = await response.blob();
                        if (holdForVoice && !request.signal.aborted) {
                            const audio = attachReplay(view.answer, blob);
                            view.status.hidden = true;
                            if (!reduceMotion.matches) writer.followAudio(audio);
                            writer.push(pendingText);
                            pendingText = '';
                            stopResponsePlayback = playSpeech(audio, () => writer.end());
                            return;
                        }
                    } catch {
                        if (!voiceRequest.signal.aborted) {
                            const note = document.createElement('p');
                            note.className = 'assistant-audio-note';
                            note.textContent = 'La voix est indisponible pour cette réponse.';
                            view.answer.after(note);
                        }
                    }
                }
                view.status.hidden = true;
                writer.push(pendingText);
                pendingText = '';
                writer.end();
            };

            const handle = (event) => {
                if (event.type === 'status') {
                    if (view.statusText.textContent && view.status.dataset.kind && view.status.dataset.kind !== 'platform') {
                        const step = document.createElement('li');
                        step.textContent = view.statusText.textContent;
                        view.steps.append(step);
                        view.steps.hidden = false;
                    }
                    view.status.dataset.kind = event.kind;
                    view.statusText.textContent = event.text;
                    view.status.hidden = false;
                } else if (event.type === 'delta') {
                    if (holdForVoice) {
                        pendingText += event.text;
                        return;
                    }
                    if (!view.status.hidden) {
                        if (view.status.dataset.kind && view.status.dataset.kind !== 'platform') {
                            const step = document.createElement('li');
                            step.textContent = view.statusText.textContent;
                            view.steps.append(step);
                            view.steps.hidden = false;
                        }
                        view.status.hidden = true;
                    }
                    writer.push(event.text);
                } else if (event.type === 'voice_ticket') {
                    voiceTicket = event.ticket;
                } else if (event.type === 'suggestions') {
                    suggestions = event.items || [];
                } else if (event.type === 'error') {
                    errorText = event.text;
                } else if (event.type === 'done') {
                    finish();
                }
            };

            (async () => {
                try {
                    const body = new FormData();
                    body.append('_csrf', csrf);
                    body.append('question', question);
                    body.append('history', JSON.stringify(history));
                    body.append('language', replyLanguage);
                    body.append('voice', wantsVoice ? '1' : '0');
                    const response = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin', signal: controller.signal, headers: { Accept: 'text/event-stream' } });
                    if (!response.ok || !(response.headers.get('content-type') || '').includes('text/event-stream')) {
                        errorText = response.status === 419 || response.status === 403
                            ? 'Votre session a expiré. Rechargez la page pour continuer la conversation.'
                            : 'L’assistant est indisponible pour le moment. Réessayez dans un instant.';
                        finish();
                        return;
                    }
                    const reader = response.body.getReader();
                    const decoder = new TextDecoder();
                    let buffer = '';
                    for (;;) {
                        const { value, done: streamDone } = await reader.read();
                        if (streamDone) {
                            break;
                        }
                        buffer += decoder.decode(value, { stream: true });
                        let index;
                        while ((index = buffer.indexOf('\n\n')) !== -1) {
                            const block = buffer.slice(0, index);
                            buffer = buffer.slice(index + 2);
                            for (const line of block.split('\n')) {
                                if (line.startsWith('data:')) {
                                    try {
                                        handle(JSON.parse(line.slice(5)));
                                    } catch {
                                        // ligne incomplète ou inattendue : ignorée
                                    }
                                }
                            }
                        }
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        errorText = 'La connexion a été interrompue. Vérifiez votre réseau et réessayez.';
                    }
                }
                finish();
            })();

            request.signal.addEventListener('abort', () => {
                finished = true;
                voiceRequest.abort();
                stopResponsePlayback?.();
                resolve(writer.stop());
            }, { once: true });
        });

        const text = await done;
        cancelReplyVoice = null;
        view.status.hidden = true;
        if (!text && errorText) {
            view.answer.classList.add('is-error');
            view.answer.innerHTML = markdown(errorText);
        } else if (!text && controller?.signal.aborted) {
            view.answer.innerHTML = '<p><em>Réponse interrompue.</em></p>';
        }
        if (!view.answer.isConnected) {
            controller = null;
            setBusy(false);
            return;
        }
        renderSuggestions(view.suggestions, suggestions);
        conversation.push({ role: 'assistant', content: plainLinks(text), suggestions, language: replyLanguage, error: text ? '' : errorText });
        save();
        announce.textContent = plainLinks(text || errorText).replace(/[#*`[\]()]/g, '').slice(0, 600);
        controller = null;
        setBusy(false);
        scrollDown();
        if (!panel.hidden) input.focus();
    };

    /* ---------- Restauration de la conversation de l'onglet ---------- */
    const restore = () => {
        if (workspace) return;
        try {
            conversation = JSON.parse(sessionStorage.getItem(STORE) || '[]');
        } catch {
            conversation = [];
        }
        if (!Array.isArray(conversation)) {
            conversation = [];
        }
        for (const [index, turn] of conversation.entries()) {
            if (turn.role === 'user') {
                addUser(turn.content);
            } else {
                const view = addBot();
                view.status.hidden = true;
                view.answer.lang = turn.language || 'fr';
                view.answer.dir = turn.language === 'ar' ? 'rtl' : 'auto';
                view.suggestions.lang = turn.language || 'fr';
                view.suggestions.dir = view.answer.dir;
                view.answer.innerHTML = markdown(turn.content || turn.error || '');
                view.answer.classList.toggle('is-error', !turn.content);
                if (index === conversation.length - 1) renderSuggestions(view.suggestions, turn.suggestions);
            }
        }
    };

    /* ---------- Ouverture, fermeture, saisie ---------- */
    const open = () => {
        greeting.hidden = true;
        panel.hidden = false;
        root.classList.add('is-open');
        launcher.setAttribute('aria-expanded', 'true');
        if (!thread.dataset.ready) {
            thread.dataset.ready = '1';
            restore();
        }
        scrollDown(true);
        setTimeout(() => input.focus(), 50);
    };
    const close = () => {
        recognition?.abort();
        cancelReplyVoice?.();
        stopPlayback?.();
        panel.hidden = true;
        root.classList.remove('is-open');
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    };

    launcher.addEventListener('click', open);
    root.querySelector('[data-assistant-close]').addEventListener('click', close);
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
    const reset = () => {
        controller?.abort();
        stopPlayback?.();
        audioUrls.forEach((url) => URL.revokeObjectURL(url));
        audioUrls.clear();
        conversation = [];
        save();
        thread.querySelectorAll('.assistant-msg').forEach((item) => item.remove());
        welcome.hidden = false;
    };
    root.querySelector('[data-assistant-reset]').addEventListener('click', () => {
        reset();
        input.focus();
    });
    if (workspace) {
        window.addEventListener('pagehide', () => {
            reset();
            input.value = '';
            announce.textContent = '';
        });
    }
    root.querySelectorAll('[data-assistant-suggestion]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!controller) {
                ask(button.textContent.trim());
            }
        });
    });

    const autosize = () => {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 144)}px`;
    };
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const recognition = voice && SpeechRecognition ? new SpeechRecognition() : null;
    const showVoiceStatus = (message) => {
        voiceStatus.textContent = message;
        voiceStatus.hidden = message === '';
    };
    let listening = false;
    if (voice && !recognition) {
        voice.disabled = true;
        voice.title = 'Dictée indisponible dans ce navigateur';
    } else if (recognition && voice) {
        recognition.lang = navigator.language || 'fr-SN';
        recognition.onstart = () => {
            listening = true;
            voice.setAttribute('aria-pressed', 'true');
            showVoiceStatus('Écoute en cours…');
        };
        recognition.onresult = (event) => {
            const transcript = Array.from(event.results, (result) => result[0].transcript).join(' ').trim();
            input.value = [input.value.trim(), transcript].filter(Boolean).join(' ').slice(0, input.maxLength);
            autosize();
            showVoiceStatus('Vérifiez la transcription avant de l’envoyer.');
            input.focus();
        };
        recognition.onerror = (event) => {
            if (event.error !== 'aborted') {
                showVoiceStatus(event.error === 'not-allowed'
                    ? 'Autorisez le microphone dans votre navigateur pour dicter.'
                    : 'La dictée a échoué. Réessayez ou écrivez votre question.');
            }
        };
        recognition.onend = () => {
            listening = false;
            voice.setAttribute('aria-pressed', 'false');
            if (voiceStatus.textContent === 'Écoute en cours…') showVoiceStatus('');
        };
        voice.addEventListener('click', () => {
            if (listening) {
                recognition.stop();
                return;
            }
            try {
                recognition.start();
            } catch {
                showVoiceStatus('La dictée est déjà en cours ou indisponible.');
            }
        });
    }
    input.addEventListener('input', autosize);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (controller) {
            controller.abort();
            return;
        }
        const question = input.value.trim();
        if (!question) {
            return;
        }
        recognition?.abort();
        showVoiceStatus('');
        input.value = '';
        autosize();
        ask(question);
    });
})();
