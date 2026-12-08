<?php
/**
 * Journal d'audit (/gestion/journal/, administrateur) : connexions, accès refusés, pièces ouvertes, affectations,
 * changements de poste et missions. docs/plan-refonte-affichage.md, étape 6 : recherche en temps réel, filtre par
 * action, 4 colonnes, pagination AJAX, détail en modale.
 *
 * @var list<array> $lignes
 * @var int         $total, $pageCourante, $pages
 * @var string      $q
 * @var string|null $action
 * @var array       $actions
 */
?>
<div data-liste="<?= e(url('/gestion/journal/')) ?>">
<section aria-labelledby="liste-journal">
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <input type="hidden" name="liste" value="1">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher dans le journal</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Auteur, objet ou adresse IP" autocomplete="off"></label>
        <label><span class="sr-only">Action</span><select class="g-select" name="action"><option value="">Toutes les actions</option><?php foreach ($actions as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= $action === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></label>
    </form>
    <h2 id="liste-journal" class="sr-only">Journal d’audit</h2>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/journal-liste.php'; ?>
    </div>
</section>
</div>
