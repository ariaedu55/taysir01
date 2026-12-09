<?php $base = '/gestion/tests-orientation/'; ?>
<section class="g-card">
    <div class="g-card-head"><h1>Tests d’orientation</h1></div>
    <?php if ($record): ?>
        <a href="<?= e(url($base)) ?>">Retour aux résultats</a>
        <h2><?= e($record['name']) ?> · <?= e($tests[$record['kind']][0]) ?></h2>
        <p>Téléphone · <?= e($record['phone']) ?> · <?= $record['contact_allowed'] ? 'Rappel autorisé' : 'Rappel non autorisé' ?></p>
        <p><?= nl2br(e($record['context'])) ?></p>
        <?php partial('orientation-result', ['result' => json_decode($record['result'], true, 512, JSON_THROW_ON_ERROR)]); ?>
        <h3>Réponses</h3>
        <dl>
            <?php foreach (json_decode($record['answers'], true, 512, JSON_THROW_ON_ERROR) as $index => $answer): ?>
                <?php $choice = is_array($answer) ? $answer['choice'] : $answer; ?>
                <dt><?= e($tests[$record['kind']][3][$index] ?? '') ?></dt>
                <dd>
                    <?php if ($choice !== ''): ?><?= e($activities[$index - 1][$choice] ?? $domains[$choice][1] ?? 'Je ne sais pas encore') ?><?php endif; ?>
                    <?php if (!empty($answer['text'])): ?><p><?= nl2br(e($answer['text'])) ?></p><?php endif; ?>
                    <?php if (!empty($answer['audio'])): ?>
                        <a href="<?= e(url($base . $record['id'] . '/piece/audio' . $index . '/')) ?>">Télécharger la note vocale de cette réponse</a>
                    <?php endif; ?>
                </dd>
            <?php endforeach; ?>
        </dl>
        <?php $extras = array_filter($files, static fn (array $file): bool => in_array($file['kind'], ['document', 'image', 'audio'], true)); ?>
        <?php if ($extras): ?>
            <h3>Pièces jointes</h3>
            <ul><?php foreach ($extras as $file): ?>
                <li><a href="<?= e(url($base . $record['id'] . '/piece/' . $file['kind'] . '/')) ?>"><?= e(['document' => 'Document PDF', 'image' => 'Image', 'audio' => 'Note vocale'][$file['kind']]) ?></a></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    <?php else: ?>
        <form method="get" action="<?= e(url($base)) ?>">
            <label>Type de test <select name="type"><option value="">Tous</option>
                <?php foreach ($tests as $key => [$title]): ?><option value="<?= e($key) ?>"<?= $kind === $key ? ' selected' : '' ?>><?= e($title) ?></option><?php endforeach; ?>
            </select></label>
            <button type="submit" class="g-btn">Filtrer</button>
        </form>
        <?php if (!$rows): ?><p>Aucun test enregistré.</p><?php endif; ?>
        <ul>
            <?php foreach ($rows as $row): ?>
                <li><a href="<?= e(url($base . $row['id'] . '/')) ?>"><?= e($row['name']) ?></a>
                    · <?= e($tests[$row['kind']][0]) ?> · <?= e($row['phone']) ?> · <?= e($row['created_at']) ?> · <?= $row['contact_allowed'] ? 'Rappel autorisé' : 'Rappel non autorisé' ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($more): ?><a class="g-btn" href="<?= e(url($base . '?' . http_build_query(['type' => $kind, 'avant' => end($rows)['id']]))) ?>">Résultats plus anciens</a><?php endif; ?>
    <?php endif; ?>
</section>
