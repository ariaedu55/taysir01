<?php
/**
 * Établissements de prospection (/gestion/prospects/etablissements/), docs/plan-refonte-gestion-2.md, étape 7.
 *
 * @var list<array> $ecoles  Liste filtrée
 * @var list<array> $toutes  Toutes (indicateurs)
 * @var string $q, $type, $etat
 * @var bool $manage
 * @var list<array> $agencies
 * @var array $me
 */
use App\Models\ProspectCatalog;

$root = '/gestion/prospects/etablissements/';
$actifs = count(array_filter($toutes, static fn (array $s): bool => (bool) $s['active']));
$collectes = array_sum(array_map(static fn (array $s): int => (int) $s['prospects'], $toutes));
$sansProspect = count(array_filter($toutes, static fn (array $s): bool => (int) $s['prospects'] === 0 && $s['active']));
$transmis = array_sum(array_map(static fn (array $s): int => (int) $s['transmis'], $toutes));
$filtres = ['q' => $q ?: null, 'type' => $type ?: null, 'etat' => $etat ?: null];
?>
<div class="g-actions-page">
    <?php if ($manage): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-ecole"><?= gestion_icone('plus', 16) ?> Ajouter un établissement</button><?php endif; ?>
</div>

<section class="g-kpis" aria-label="Indicateurs des établissements">
    <a class="g-kpi is-rdv" href="<?= e(url($root)) ?>"<?= $etat === '' && $type === '' && $q === '' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('building') ?></span><strong><?= count($toutes) ?></strong><span class="g-kpi-label">Établissements</span></a>
    <a class="g-kpi is-ok" href="<?= e(g_filtre($root, ['etat' => 'actifs'])) ?>"<?= $etat === 'actifs' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= $actifs ?></strong><span class="g-kpi-label">Actifs</span></a>
    <div class="g-kpi is-pro"><span class="g-kpi-icon"><?= gestion_icone('users') ?></span><strong><?= $collectes ?></strong><span class="g-kpi-label">Prospects collectés</span></div>
    <div class="g-kpi is-fin"><span class="g-kpi-icon"><?= gestion_icone('send') ?></span><strong><?= $transmis ?></strong><span class="g-kpi-label">Transmis à l’accueil</span></div>
    <div class="g-kpi is-ech"><span class="g-kpi-icon"><?= gestion_icone('alert') ?></span><strong><?= $sansProspect ?></strong><span class="g-kpi-label">Actifs sans prospect</span></div>
</section>

<?php
$niveaux = App\Services\ProspectionExplorateur::niveaux($me, 'etablissements');
$niveaux['ecoles'] = ['titre' => 'Établissements', 'source' => url('/gestion/api/prospection/etablissements'), 'recherche' => 'Rechercher un établissement, une ville, un contact',
    'vide' => 'Aucun établissement. Ajoutez le premier pour y rattacher les prospects.', 'suivant' => 'campagnes',
    'colonnes' => [['cle' => 'etablissement', 'libelle' => 'Établissement', 'type' => 'perso'], ['cle' => 'contact', 'libelle' => 'Contact', 'type' => 'texte'],
        ['cle' => 'prospects', 'libelle' => 'Prospects', 'type' => 'nombre'], ['cle' => 'campagnes', 'libelle' => 'Campagnes', 'type' => 'nombre'],
        ['cle' => 'transmis', 'libelle' => 'Transmis', 'type' => 'nombre'], ['cle' => 'etat', 'libelle' => 'État', 'type' => 'badge']]];
// Un clic sur un établissement : sa fiche (contact, indicateurs, modification) au-dessus de ses campagnes
$niveaux['campagnes']['entete'] = url('/gestion/prospects/etablissements/{id}/') . '?fragment=1';
$niveaux['campagnes']['intertitre'] = 'Campagnes menées dans cet établissement';
$config = ['racine' => 'ecoles', 'contexte' => [], 'niveaux' => $niveaux];
if (ctype_digit((string) ($_GET['fiche'] ?? ''))) {
    $config['ouvrirFiche'] = ['url' => url('/gestion/prospects/' . (int) $_GET['fiche'] . '/') . '?fragment=1&depuis=etablissements', 'chemin' => ['Fiche du prospect']];
}
if (ctype_digit((string) ($_GET['ecole'] ?? ''))) {
    $config['ouvrirNiveau'] = ['cle' => 'campagnes', 'contexte' => ['ecole' => (int) $_GET['ecole']], 'chemin' => ['Établissement'], 'id' => (int) $_GET['ecole']];
}
?>
<section aria-label="Liste des établissements">
    <?php partial('explorateur', ['config' => $config]); ?>
</section>

<?php if ($manage): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-ecole', 'titre' => 'Ajouter un établissement', 'icone' => 'building', 'taille' => 'large',
        'intro' => 'Les prospects collectés lors des campagnes sont rattachés à cet établissement.', 'ouvert' => isset(errors()['etablissement'])]); ?>
    <?php partial('prospection-ecole-form', ['ecole' => null, 'agencies' => $agencies, 'me' => $me]); ?>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
