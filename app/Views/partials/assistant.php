<?php
/**
 * Assistant IA Taysir (docs/assistant-ia.md) : bouton flottant et panneau de conversation, sur toutes les pages.
 * Le panneau est rempli par public/assets/js/assistant.js ; les réponses arrivent en flux depuis POST /assistant.
 */
use App\Core\Session;

$workspace = is_array($workspaceActor ?? null);
$staff = $workspace && \App\Services\Access::isStaff($workspaceActor);
$suggestions = $workspace ? \App\Services\Assistant\WorkspaceAnswers::suggestions($workspaceActor)
    : array_slice(config('assistant.public_questions', []), 0, 4);
$portrait = asset('images/assistant/conseillere-taysir.webp');
?>
<div class="assistant" data-assistant <?= $workspace ? 'data-workspace' : '' ?> data-endpoint="<?= e(url($workspace ? '/espace/assistant/' : '/assistant/')) ?>" <?php if (!$workspace): ?>data-speech-endpoint="<?= e(url('/assistant/voix/')) ?>"<?php endif; ?> data-csrf="<?= e(Session::csrfToken()) ?>">
    <button class="assistant-launcher" type="button" aria-haspopup="dialog" aria-controls="assistant-panel" aria-expanded="false" data-assistant-open>
        <span class="assistant-launcher-icon" aria-hidden="true">
            <img class="assistant-portrait" src="<?= e($portrait) ?>" width="192" height="192" alt="" decoding="async">
        </span>
        <span class="assistant-launcher-label">Awa · Assistant Taysir</span>
        <span class="assistant-greeting" data-assistant-greeting aria-hidden="true">Comment puis-je vous aider ?</span>
    </button>

    <section class="assistant-panel" id="assistant-panel" role="dialog" aria-modal="false" aria-labelledby="assistant-titre" hidden data-assistant-panel>
        <header class="assistant-head">
            <span class="assistant-avatar" aria-hidden="true">
                <img class="assistant-portrait" src="<?= e($portrait) ?>" width="192" height="192" alt="" decoding="async">
            </span>
            <div>
                <div class="assistant-title-row">
                    <h2 id="assistant-titre">Awa</h2>
                    <?php if (!$workspace): ?>
                    <select class="assistant-language" aria-label="Langue de réponse" data-assistant-language>
                        <?php foreach (config('assistant.languages', []) as $code => $name): ?>
                            <option value="<?= e($code) ?>" lang="<?= e($code) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="assistant-icon-button assistant-sound" type="button" aria-label="Voix d’Awa" aria-pressed="true" title="Activer ou couper la voix" data-assistant-sound>
                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9v6h4l5 4V5L7 9H3m13 0a5 5 0 0 1 0 6m2.5-8.5a8.5 8.5 0 0 1 0 11"/><path class="assistant-sound-slash" d="M4 4l16 16"/></svg>
                    </button>
                    <?php endif; ?>
                </div>
                <p><?= e($workspace ? ($staff ? 'Assistant de gestion' : 'Assistant de votre espace client') : 'Orientation, études, visa, voyage : posez votre question.') ?></p>
            </div>
            <button class="assistant-icon-button" type="button" data-assistant-reset title="Nouvelle conversation" aria-label="Nouvelle conversation">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            </button>
            <button class="assistant-icon-button" type="button" data-assistant-close aria-label="Fermer l’assistant">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="assistant-thread" data-assistant-thread aria-live="off">
            <div class="assistant-welcome" data-assistant-welcome>
                <p class="assistant-welcome-title">Bonjour, je suis <em>l’assistant</em> de Taysir.</p>
                <p><?= e($workspace ? ($staff ? 'Posez une question sur vos dossiers, vos tâches ou les modules accessibles à votre compte.' : 'Posez une question sur vos démarches, vos dossiers ou vos rendez-vous.') : 'Je connais nos destinations, universités, fiches métiers et démarches, et je peux chercher en ligne une information récente.') ?></p>
                <ul class="assistant-suggestions">
                    <?php foreach ($suggestions as $suggestion): ?>
                        <li><button type="button" data-assistant-suggestion><?= e($suggestion) ?></button></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <p class="sr-only" aria-live="polite" data-assistant-announce></p>

        <form class="assistant-form" data-assistant-form>
            <label class="sr-only" for="assistant-question">Votre question</label>
            <div class="assistant-composer">
                <textarea id="assistant-question" name="question" rows="1" maxlength="1500" placeholder="Posez votre question…" data-assistant-input></textarea>
                <?php if (!$workspace): ?>
                <button class="assistant-voice" type="button" aria-label="Dicter la question" aria-pressed="false" title="Dicter la question" data-assistant-voice>
                    <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-3 0h6"/></svg>
                </button>
                <?php endif; ?>
                <button class="assistant-send" type="submit" aria-label="Envoyer" data-assistant-send>
                    <svg class="assistant-send-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                    <svg class="assistant-stop-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2" fill="currentColor"/></svg>
                </button>
            </div>
            <p class="assistant-note" data-assistant-voice-status role="status" hidden></p>
            <p class="assistant-note"><?= e($workspace ? 'Les réponses suivent les droits de votre compte.' : 'L’IA peut se tromper : vérifiez les informations importantes avec un conseiller.') ?></p>
        </form>
    </section>
</div>
