<?php
/**
 * Création d'une fiche personne (/gestion/personnes/nouvelle/) par l'accueil (visite), le conseiller, l'orientation
 * ou l'administrateur. Étape 2A (docs/gestion-phase-2.md).
 *
 * @var list<array> $agences
 * @var string      $origineParDefaut
 * (erreurs du formulaire : errors())
 */
use App\Models\Person;

$errors = errors();
$champ = static function (string $nom, string $label, string $type = 'text', string $aide = '') use ($errors): string {
    $html = '<label class="g-form-row">' . e($label)
        . '<input class="g-input" type="' . e($type) . '" name="' . e($nom) . '" value="' . e(old($nom)) . '"' . (isset($errors[$nom]) ? ' aria-invalid="true"' : '') . '>'
        . ($aide !== '' ? '<small class="g-muted">' . e($aide) . '</small>' : '') . '</label>';

    return $html . (isset($errors[$nom]) ? '<p class="g-field-error">' . e($errors[$nom]) . '</p>' : '');
};
$fuseaux = ['Africa/Dakar' => 'Dakar', 'Europe/Paris' => 'Paris', 'America/Toronto' => 'Toronto', 'America/Montreal' => 'Montréal', 'Europe/Brussels' => 'Bruxelles', 'Africa/Casablanca' => 'Casablanca'];
?>
<p class="g-back"><a class="g-btn g-btn-sm" href="<?= e(url('/gestion/personnes/')) ?>"><?= gestion_icone('collapse', 15) ?> Liste des clients</a></p>

<section class="g-card is-ok g-form-card" aria-labelledby="nouvelle-titre">
    <div class="g-card-head"><h3 id="nouvelle-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('plus', 18) ?></span>Nouvelle fiche client</h3></div>
    <?php partial('personne-form', ['jetonCreation' => $jetonCreation, 'agences' => $agences, 'origineParDefaut' => $origineParDefaut]); ?>
</section>
