<?php
/**
 * Pagination AJAX des listes dynamiques (public/assets/js/liste-dynamique.js) : la page ne se recharge pas,
 * la recherche saisie reste en place.
 *
 * @var int    $page
 * @var int    $pages
 * @var int    $total
 * @var string $unite   ex. 'visite'
 */
$pluriel = $total > 1 ? 's' : '';
?>
<div class="g-liste-pied">
    <span class="g-muted"><?= (int) $total ?> <?= e($unite . $pluriel) ?><?= $pages > 1 ? ' · page ' . (int) $page . ' sur ' . (int) $pages : '' ?></span>
    <?php if ($pages > 1): ?>
        <span class="g-liste-pages">
            <button class="g-btn g-btn-sm" type="button" data-liste-page="<?= (int) $page - 1 ?>"<?= $page <= 1 ? ' disabled' : '' ?>><?= gestion_icone('collapse', 14) ?> Précédent</button>
            <button class="g-btn g-btn-sm" type="button" data-liste-page="<?= (int) $page + 1 ?>"<?= $page >= $pages ? ' disabled' : '' ?>>Suivant <?= gestion_icone('expand', 14) ?></button>
        </span>
    <?php endif; ?>
</div>
