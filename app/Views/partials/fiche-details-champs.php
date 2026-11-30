<?php
/**
 * Champs complémentaires (visiteur ou client), lot 6 : à placer dans un .g-form-2col.
 *
 * @var list<string> $cles     clés de App\Services\FicheDetails::CHAMPS
 * @var array|null   $valeurs  valeurs déjà enregistrées (modification)
 */
use App\Models\Prospect;
use App\Services\FicheDetails;

$valeurs ??= [];
foreach ($cles as $cle):
    [$libelle, $type] = FicheDetails::CHAMPS[$cle];
    $v = (string) old($cle, (string) ($valeurs[$cle] ?? ''));
    if ($type === 'niveau'): ?>
        <label class="g-form-row"><?= e($libelle) ?>
            <select class="g-select" name="<?= e($cle) ?>">
                <option value="">Non précisé</option>
                <?php foreach (Prospect::NIVEAUX as $groupe => $liste): ?><optgroup label="<?= e($groupe) ?>"><?php foreach ($liste as $n): ?><option<?= $v === $n ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
            </select>
        </label>
    <?php elseif ($type === 'visa'): ?>
        <label class="g-form-row"><?= e($libelle) ?>
            <select class="g-select" name="<?= e($cle) ?>">
                <option value="">Non précisé</option>
                <?php foreach (FicheDetails::VISAS as $n): ?><option<?= $v === $n ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
            </select>
        </label>
    <?php elseif ($type === 'zone'): ?>
        <label class="g-form-row g-wide"><?= e($libelle) ?> <textarea class="g-input" name="<?= e($cle) ?>" rows="3" maxlength="1000" placeholder="Pourquoi la personne est venue, ce qu’elle demande…"><?= e($v) ?></textarea></label>
    <?php else: ?>
        <label class="g-form-row"><?= e($libelle) ?> <input class="g-input" name="<?= e($cle) ?>" type="<?= $type === 'tel' ? 'tel' : ($type === 'date' ? 'date' : 'text') ?>" maxlength="190"<?= $type === 'tel' ? ' data-telephone' : '' ?> value="<?= e($v) ?>"></label>
    <?php endif;
endforeach;
