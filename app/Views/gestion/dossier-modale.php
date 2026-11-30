<?php
/**
 * Dossier ouvert en modale depuis les listes de dossiers (?fragment=1), docs/plan-refonte-affichage.md.
 * Reprend la fiche complète (dossier.php) sous un en-tête de modale.
 */
?>
<header class="g-modal-haut">
    <h2><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('folder', 18) ?></span>Dossier <?= e($request['reference']) ?></h2>
    <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/dossiers/' . $request['reference'] . '/')) ?>">Pleine page</a>
    <button class="g-modal-fermer" type="button" data-modal-fermer aria-label="Fermer"><?= gestion_icone('close', 18) ?></button>
</header>
<div class="g-modal-corps g-detail-fiche">
    <?php require __DIR__ . '/dossier.php'; ?>
</div>
