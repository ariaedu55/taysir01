<?php if (!empty($result['summary'])): ?>
    <h3>Votre bilan avec Awa</h3>
    <p><?= nl2br(e($result['summary'])) ?></p>
<?php endif; ?>
<?php if (!empty($result['options'])): ?>
    <ol class="orientation-result-list">
        <?php foreach ($result['options'] as $option): ?>
            <li>
                <strong><?= e($option['label']) ?></strong>
                <p><?= e($option['interest']) ?> · <?= (int) $option['count'] ?> réponse(s)</p>
                <?php if ($option['examples']): ?><p><?= e($option['examples']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php elseif (empty($result['summary'])): ?>
    <p>Vos réponses ne font pas encore ressortir de piste. Essayez deux activités différentes, notez ce qui vous plaît dans chacune, puis revenez au test.</p>
<?php endif; ?>
