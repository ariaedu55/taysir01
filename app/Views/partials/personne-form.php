<?php
/**
 * Formulaire de création d'une fiche client (modale de « Liste des clients » et page /gestion/personnes/nouvelle/).
 *
 * @var string      $jetonCreation
 * @var list<array> $agences
 * @var string      $origineParDefaut
 * @var bool|null   $modale
 */
use App\Models\Person;

$errors = errors();
$champ = static function (string $nom, string $label, string $type = 'text', string $aide = '', bool $telephone = false) use ($errors): string {
    $html = '<label class="g-form-row">' . e($label)
        . '<input class="g-input" type="' . e($type) . '" name="' . e($nom) . '" value="' . e(old($nom)) . '"' . ($telephone ? ' data-telephone' : '') . (isset($errors[$nom]) ? ' aria-invalid="true"' : '') . '>'
        . ($aide !== '' ? '<small class="g-muted">' . e($aide) . '</small>' : '') . '</label>';

    return $html . (isset($errors[$nom]) ? '<p class="g-field-error">' . e($errors[$nom]) . '</p>' : '');
};
$fuseaux = ['Africa/Dakar' => 'Dakar', 'Europe/Paris' => 'Paris', 'America/Toronto' => 'Toronto', 'America/Montreal' => 'Montréal', 'Europe/Brussels' => 'Bruxelles', 'Africa/Casablanca' => 'Casablanca'];
?>
<form method="post" action="<?= e(url('/gestion/personnes/nouvelle/')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="creation_token" value="<?= e($jetonCreation) ?>">
    <?php if (isset($errors['creation'])): ?><p class="g-field-error" role="alert"><?= e($errors['creation']) ?></p><?php endif; ?>
    <div class="g-form-2col">
        <?= $champ('first_name', 'Prénom') ?>
        <?= $champ('last_name', 'Nom') ?>
        <?= $champ('phone', 'Téléphone', 'tel', '', true) ?>
        <?= $champ('email', 'Adresse e-mail (facultative)', 'email') ?>
        <label class="g-form-row">Profil
            <select class="g-select" name="profile">
                <option value="">Non précisé</option>
                <?php foreach (Person::PROFILS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('profile') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?= $champ('birth_date', 'Date de naissance (facultative)', 'date') ?>
        <label class="g-form-row">Agence
            <select class="g-select" name="agency_id">
                <?php foreach ($agences as $a): ?><option value="<?= (int) $a['id'] ?>"<?= old('agency_id') === (string) $a['id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="g-form-row">Fuseau de la personne
            <select class="g-select" name="timezone">
                <?php foreach ($fuseaux as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('timezone', 'Africa/Dakar') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="g-form-row">Origine
            <select class="g-select" name="origin">
                <?php foreach (['visite', 'site', 'prospect'] as $cle): ?><option value="<?= e($cle) ?>"<?= old('origin', $origineParDefaut) === $cle ? ' selected' : '' ?>><?= e(Person::ORIGINES[$cle]) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?php partial('fiche-details-champs', ['cles' => App\Services\FicheDetails::CLIENT]); ?>
    </div>
    <p class="g-muted g-form-note">Au moins un téléphone ou une adresse e-mail. Une adresse déjà connue ne rattache rien automatiquement : la fiche est marquée « à rapprocher ».</p>
    <div class="g-modal-actions">
        <?php if (!empty($modale)): ?><button class="g-btn" type="button" data-modal-fermer>Annuler</button><?php endif; ?>
        <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 16) ?> Créer la fiche</button>
    </div>
</form>
