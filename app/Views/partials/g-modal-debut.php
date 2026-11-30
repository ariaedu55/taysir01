<?php
/**
 * Ouverture d'une fenêtre modale de l'espace équipe (docs/plan-refonte-gestion-2.md, étape 6). À fermer avec
 * partial('g-modal-fin'). Un bouton data-modal="<id>" l'ouvre ; ouverte d'office quand $ouvert est vrai
 * (retour d'un formulaire en erreur).
 *
 * @var string      $id
 * @var string      $titre
 * @var string|null $icone
 * @var string|null $intro
 * @var bool|null   $ouvert
 * @var string|null $taille  'large' pour un formulaire en deux colonnes
 */
require_once BASE_PATH . '/app/Views/gestion/icones.php';
?>
<dialog class="g-modal<?= ($taille ?? '') === 'large' ? ' is-large' : '' ?>" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-titre"<?= !empty($ouvert) ? ' data-ouvert' : '' ?>>
    <div class="g-modal-boite">
        <header class="g-modal-haut">
            <h2 id="<?= e($id) ?>-titre"><?php if (!empty($icone)): ?><span class="g-head-icon" aria-hidden="true"><?= gestion_icone($icone, 18) ?></span><?php endif; ?><?= e($titre) ?></h2>
            <button class="g-modal-fermer" type="button" data-modal-fermer aria-label="Fermer"><?= gestion_icone('close', 18) ?></button>
        </header>
        <?php if (!empty($intro)): ?><p class="g-modal-intro"><?= e($intro) ?></p><?php endif; ?>
        <div class="g-modal-corps">
