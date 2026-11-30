<?php
/**
 * Formulaire d'un établissement de prospection, dans une modale (création ou modification).
 *
 * @var array|null $ecole
 * @var list<array> $agencies
 * @var array $me
 */
use App\Models\ProspectCatalog;

$v = static fn (string $cle, string $col = '') => (string) old($cle, (string) ($ecole[$col ?: $cle] ?? ''));
$admin = $me['role'] === 'admin';
?>
<form method="post" action="<?= e(url('/gestion/prospects/etablissements/')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($ecole): ?><input type="hidden" name="id" value="<?= (int) $ecole['id'] ?>"><?php endif; ?>
    <?php if ($message = errors()['etablissement'] ?? null): ?><p class="g-field-error" role="alert"><?= e($message) ?></p><?php endif; ?>
    <div class="g-form-2col">
        <label class="g-form-row g-wide">Nom de l’établissement <input class="g-input" name="name" maxlength="150" required value="<?= e($v('name')) ?>" placeholder="Lycée Blaise Diagne"></label>
        <label class="g-form-row">Type
            <select class="g-select" name="school_type">
                <option value="">Choisir…</option>
                <?php foreach (ProspectCatalog::TYPES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $v('school_type') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="g-form-row">Ville <input class="g-input" name="city" maxlength="100" required value="<?= e($v('city')) ?>" placeholder="Dakar"></label>
        <label class="g-form-row g-wide">Adresse ou quartier <input class="g-input" name="address" maxlength="190" value="<?= e($v('address')) ?>" placeholder="Plateau, avenue…"></label>
        <label class="g-form-row">Contact sur place <input class="g-input" name="contact_name" maxlength="120" value="<?= e($v('contact_name')) ?>" placeholder="M. Diallo"></label>
        <label class="g-form-row">Fonction du contact <input class="g-input" name="contact_role" maxlength="80" value="<?= e($v('contact_role')) ?>" placeholder="Proviseur, censeur…"></label>
        <label class="g-form-row">Téléphone <input class="g-input" name="phone" type="tel" maxlength="30" data-telephone value="<?= e($v('phone')) ?>" placeholder="33 123 45 67"></label>
        <?php if ($admin && count($agencies) > 1): ?>
            <label class="g-form-row">Agence
                <select class="g-select" name="agency"><?php foreach ($agencies as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) ($ecole['agency_id'] ?? $me['agency_id']) === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select>
            </label>
        <?php else: ?>
            <input type="hidden" name="agency" value="<?= (int) ($ecole['agency_id'] ?? $me['agency_id'] ?? ($agencies[0]['id'] ?? 0)) ?>">
        <?php endif; ?>
        <label class="g-form-row g-wide">Notes <textarea class="g-input" name="notes" rows="2" maxlength="500" placeholder="Créneaux de passage, classes visées, accord de la direction…"><?= e($v('notes')) ?></textarea></label>
        <?php if ($ecole): ?><label class="g-check-row g-wide"><input type="checkbox" name="active" value="1"<?= $ecole['active'] ? ' checked' : '' ?>> Établissement actif (proposé à la saisie des prospects)</label><?php endif; ?>
    </div>
    <div class="g-modal-actions">
        <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
        <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> <?= $ecole ? 'Enregistrer les modifications' : 'Ajouter l’établissement' ?></button>
    </div>
</form>
