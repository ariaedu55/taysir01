<main id="contenu" class="orientation-test">
    <div class="wrap orientation-test-layout">
        <header class="orientation-test-intro">
            <a href="<?= e(url('/' . $test[1] . '/')) ?>">Retour à la rubrique</a>
            <h1><?= e($test[0]) ?></h1>
            <p><?= e($test[2]) ?></p>
            <nav aria-label="Choisir un test">
                <?php foreach (config('orientation-tests.tests') as $key => [$title]): ?>
                    <a href="<?= e(url('/tests-orientation/' . $key . '/')) ?>"<?= $key === $kind ? ' aria-current="page"' : '' ?>><?= e($title) ?></a>
                <?php endforeach; ?>
            </nav>
        </header>
        <section class="orientation-test-panel" aria-labelledby="orientation-form-title">
            <?php if ($result !== null): ?>
                <h2 id="orientation-form-title">Vos pistes à explorer</h2>
                <?php
                $options = $result['options'] ?? [];
                $top = $options[0]['count'] ?? 0;
                $leaders = array_filter($options, static fn (array $option): bool => $option['count'] === $top);
                $summary = $result['summary'] ?? '';
                if (mb_strlen($summary) > 260) {
                    $summary = preg_split('/(?<=[.!?])\s+/u', $summary, 2)[0];
                    $summary = mb_strlen($summary) <= 260 ? $summary : '';
                }
                ?>
                <?php if ($options): ?>
                    <div class="orientation-result-feature">
                        <h3><?= count($leaders) > 1 ? 'Pistes à égalité' : 'Votre piste principale' ?></h3>
                        <ul>
                            <?php foreach ($leaders as $option): ?>
                                <li><strong><?= e($option['label']) ?></strong>
                                    <?php if ($option['examples']): ?><p><?= e($option['examples']) ?></p><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="orientation-result-reason">
                        <h3>Pourquoi cette orientation ?</h3>
                        <p><?= e($summary ?: 'Vos réponses font ressortir ce type d’activité : ' . $options[0]['interest'] . '.') ?></p>
                    </div>
                    <?php $others = array_diff_key($options, $leaders); ?>
                    <?php if ($others): ?><p class="orientation-result-alternatives"><strong>Autres pistes :</strong> <?= e(implode(' · ', array_column($others, 'label'))) ?></p><?php endif; ?>
                <?php else: ?>
                    <p class="orientation-result-reason"><?= e($summary ?: 'Vos réponses ne dégagent pas encore de piste. Essayez deux activités différentes pour voir ce qui vous plaît le plus.') ?></p>
                <?php endif; ?>
                <?php if (!empty($result['review'])): ?><p class="orientation-result-alternatives">Le conseiller pourra compléter ce bilan avec vos notes vocales.</p><?php endif; ?>
                <div class="orientation-result-next">
                    <h3>Votre prochaine étape</h3>
                    <p><?= e(match ($kind) {
                        'filiere' => 'Comparez les matières de première année de deux filières.',
                        'secteur' => 'Comparez les activités de deux organisations du secteur.',
                        default => 'Lisez deux fiches métiers et repérez une tâche à essayer.',
                    }) ?></p>
                    <a class="button primary" href="<?= e(url('/rendez_vous_orientation/')) ?>">En parler avec un conseiller</a>
                </div>
            <?php else: ?>
                <h2 id="orientation-form-title">Votre test avec Awa</h2>
                <p><?= count($test[3]) ?> questions, une à la fois. Vous pourrez répondre à l’écrit, choisir une option ou laisser une note vocale.</p>
                <button class="button primary" type="button" data-test-launch hidden>Ouvrir le test avec Awa</button>
                <form method="post" enctype="multipart/form-data" data-orientation-test
                    data-auto-open="<?= isset($_GET['ouvrir']) || $error ? '1' : '0' ?>"
                    data-voice-url="<?= e(url('/tests-orientation/' . $kind . '/voix/')) ?>"
                    data-intro="<?= e($introMessage) ?>">
                    <?php if ($error): ?><p class="flash" role="alert"><?= e($error) ?> Si vous aviez joint des fichiers, sélectionnez-les de nouveau.</p><?php endif; ?>
                    <?= csrf_field() ?>
                    <input type="hidden" name="nonce" value="<?= e($nonce) ?>">
                    <?php foreach ($test[3] as $index => $question): ?>
                        <fieldset data-test-question>
                            <legend><?= e($question) ?></legend>
                            <label class="orientation-field">Choisir une réponse
                            <select name="answers[<?= $index ?>]">
                                <option value="">Choisir une réponse</option>
                                <?php foreach ($domains as $key => $domain): ?>
                                    <option value="<?= $key ?>"<?= ($input['answers'][$index] ?? null) === (string) $key ? ' selected' : '' ?>><?= e($activities[$index - 1][$key] ?? $domain[1]) ?></option>
                                <?php endforeach; ?>
                                <option value="skip"<?= ($input['answers'][$index] ?? null) === 'skip' ? ' selected' : '' ?>>Je ne sais pas encore</option>
                            </select>
                            </label>
                            <label class="orientation-field">Ou écrire une réponse
                                <textarea name="written[<?= $index ?>]" rows="2" maxlength="600"><?= e(is_string($input['written'][$index] ?? null) ? $input['written'][$index] : '') ?></textarea>
                            </label>
                            <label class="orientation-field">Note vocale pour cette question
                                <input type="file" name="audio<?= $index ?>" accept="audio/*,.webm,.ogg,.m4a" data-question-audio>
                            </label>
                        </fieldset>
                    <?php endforeach; ?>
                    <fieldset data-test-profile>
                        <legend>Votre situation</legend>
                        <label class="orientation-field">Situation actuelle
                            <select name="stage" required>
                                <option value="">Choisir votre niveau</option>
                                <?php foreach ($stages as $stage): ?><option<?= ($input['stage'] ?? '') === $stage ? ' selected' : '' ?>><?= e($stage) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </fieldset>
                    <details data-test-extras>
                        <summary>Ajouter des éléments pour le conseiller (facultatif)</summary>
                        <p>Vous pouvez joindre un exemple de projet. Évitez les pièces d’identité et les documents qui contiennent des informations sur d’autres personnes.</p>
                        <label class="orientation-field">Document PDF · 3 Mo maximum<input type="file" name="document" accept="application/pdf"></label>
                        <label class="orientation-field">Image JPEG, PNG ou WebP · 10 Mo maximum<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
                        <label class="orientation-field">Note vocale · 3 Mo maximum<input type="file" name="audio" accept="audio/*,.webm,.ogg,.m4a" data-test-audio></label>
                    </details>
                    <fieldset data-test-contact>
                        <legend>Vos coordonnées</legend>
                        <label class="orientation-field">Nom <input name="name" autocomplete="name" maxlength="120" required value="<?= e($input['name'] ?? '') ?>"></label>
                        <label class="orientation-field">Téléphone <input name="phone" type="tel" autocomplete="tel" maxlength="24" placeholder="+221 77 000 00 00" required value="<?= e($input['phone'] ?? '') ?>"></label>
                    </fieldset>
                    <label class="orientation-check" data-test-privacy><input type="checkbox" name="privacy" value="1" required<?= !empty($input['privacy']) ? ' checked' : '' ?>> J’ai compris que Taysir enregistre mes réponses, mon nom, mon téléphone et les fichiers joints pour le suivi du test.</label>
                    <button class="button primary" type="submit">Voir mes pistes</button>
                    <p role="status" data-test-status></p>
                </form>
                <dialog class="orientation-dialog" aria-labelledby="orientation-dialog-title" data-test-dialog>
                    <header class="orientation-dialog-head">
                        <img src="<?= e(asset('images/assistant/conseillere-taysir.webp')) ?>" alt="" width="48" height="48">
                        <div><h2 id="orientation-dialog-title">Awa · Test d’orientation</h2><p data-test-progress></p></div>
                        <button type="button" data-test-sound aria-pressed="true">Voix activée</button>
                        <button type="button" data-test-read>Lire</button>
                        <button type="button" data-test-close aria-label="Fermer le test">×</button>
                    </header>
                    <div class="orientation-dialog-body">
                        <p class="orientation-chat-message" data-test-message tabindex="-1"></p>
                        <div data-test-form-slot></div>
                    </div>
                    <footer class="orientation-dialog-actions">
                        <div class="orientation-composer">
                            <button type="button" data-test-attach aria-label="Joindre un document ou une image" title="Joindre un document ou une image">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 13 7-7a3 3 0 0 1 4 4l-9 9a5 5 0 0 1-7-7l9-9"/></svg>
                            </button>
                            <input type="file" data-test-picker accept="application/pdf,image/jpeg,image/png,image/webp" hidden>
                            <textarea data-test-composer aria-label="Votre réponse" placeholder="Écrivez votre réponse…" maxlength="600" rows="1" hidden></textarea>
                            <button type="button" data-record aria-label="Enregistrer une note vocale" title="Enregistrer une note vocale" aria-pressed="false" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0m-7 7v4m-4 0h8"/></svg>
                            </button>
                        </div>
                        <div class="orientation-composer-files" data-test-files></div>
                        <span class="orientation-composer-status" role="status" data-record-status></span>
                        <button type="button" class="button light" data-test-back>Retour</button>
                        <button type="button" class="button primary" data-test-next>Commencer</button>
                    </footer>
                </dialog>
            <?php endif; ?>
        </section>
    </div>
</main>
