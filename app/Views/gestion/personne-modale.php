<?php
/**
 * Fiche client ouverte en modale depuis la liste des clients (?fragment=1), docs/plan-refonte-affichage.md.
 * Reprend la fiche complète (personne.php) sous un en-tête de modale.
 */
?>
<header class="g-modal-haut">
    <h2><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('user', 18) ?></span>Fiche client</h2>
    <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/personnes/' . (int) $personne['id'] . '/')) ?>">Pleine page</a>
    <button class="g-modal-fermer" type="button" data-modal-fermer aria-label="Fermer"><?= gestion_icone('close', 18) ?></button>
</header>
<div class="g-modal-corps g-detail-fiche">
    <?php require __DIR__ . '/personne.php'; ?>
</div>
