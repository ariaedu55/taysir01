<?php
/**
 * Soldes et échéances (/gestion/finance/), administrateur et comptable (docs/plan-refonte-gestion-3.md, étape 17) :
 * mini-cartes cliquables, trois lectures (par dossier, par établissement de l'élève, par service) dans l'explorateur
 * en cascade, et la finance complète d'un dossier dans un panneau.
 *
 * @var array<string, int> $totaux
 * @var string             $filtre    '', 'solde' ou 'retard'
 * @var string             $today
 */
use App\Services\ProspectionExplorateur;

$root = '/gestion/finance/';
$par = in_array($_GET['par'] ?? '', ['etablissement', 'service'], true) ? (string) $_GET['par'] : 'dossier';
$vue = in_array($_GET['vue'] ?? '', ['retard', 'solde', 'soldes'], true) ? (string) $_GET['vue'] : '';
$fcfa = static fn (int|string $m): string => number_format((int) $m, 0, ',', "\u{202F}");
$taux = $totaux['devis'] > 0 ? min(100, (int) round(100 * $totaux['paye'] / $totaux['devis'])) : 0;
$api = '/gestion/api/finance/';
$colMontants = [
    ['cle' => 'encaisse', 'libelle' => 'Encaissé', 'type' => 'progression'],
    ['cle' => 'solde', 'libelle' => 'Solde', 'type' => 'badge'],
    ['cle' => 'retard', 'libelle' => 'En retard', 'type' => 'badge'],
];
$dossiers = ['titre' => 'Dossiers', 'source' => url($api . 'dossiers'), 'recherche' => 'Client, référence, établissement ou service', 'vide' => 'Aucun dossier avec devis.',
    'colonnes' => [['cle' => 'client', 'libelle' => 'Client', 'type' => 'perso'],
        ...$colMontants],
    'fiche' => url('/gestion/dossiers/{id}/finance/') . '?fragment=1'];
$groupe = static fn (string $titre, string $source, string $libelle): array => ['titre' => $titre, 'source' => url($api . $source), 'recherche' => 'Rechercher ' . mb_strtolower($libelle),
    'vide' => 'Aucun résultat.', 'suivant' => 'dossiers',
    'colonnes' => [['cle' => 'groupe', 'libelle' => $libelle, 'type' => 'perso'], ...$colMontants]];
$config = [
    'racine' => ['dossier' => 'dossiers', 'etablissement' => 'etablissements', 'service' => 'services'][$par],
    'contexte' => $vue !== '' ? ['vue' => $vue] : [],
    'niveaux' => ['dossiers' => $dossiers, 'etablissements' => $groupe('Établissements', 'etablissements', 'Établissement'), 'services' => $groupe('Services', 'services', 'Service')],
];
if (preg_match('/\A[A-Z0-9-]{3,30}\z/', (string) ($_GET['dossier'] ?? ''))) {
    $config['ouvrirFiche'] = ['url' => url('/gestion/dossiers/' . $_GET['dossier'] . '/finance/') . '?fragment=1', 'chemin' => ['Finance du dossier ' . $_GET['dossier']]];
}
$lien = static fn (array $p): string => g_filtre($root, $p + ['par' => $par !== 'dossier' ? $par : null]);
?>
<div class="g-actions-page">
    <a class="g-btn g-btn-primary" href="<?= e(url('/gestion/exports/finance/')) ?>"><?= gestion_icone('download', 16) ?> Exporter (CSV)</a>
    <span class="g-espace"></span>
    <div class="g-progression g-finance-global<?= $taux >= 100 ? ' is-ok' : '' ?>" title="Part encaissée de l’ensemble des devis"><span><span style="width: <?= $taux ?>%"></span></span><small><?= $taux ?> % encaissé</small></div>
</div>
<?php if ($erreur = errors()['finance'] ?? null): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>

<section class="g-kpis" aria-label="Situation financière">
    <a class="g-kpi is-rdv" href="<?= e($lien([])) ?>"<?= $vue === '' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('doc') ?></span><strong><?= e($fcfa($totaux['devis'])) ?></strong><span class="g-kpi-label">Devis (FCFA)</span></a>
    <a class="g-kpi is-ok" href="<?= e($lien(['vue' => 'soldes'])) ?>"<?= $vue === 'soldes' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= e($fcfa($totaux['paye'])) ?></strong><span class="g-kpi-label">Encaissé (FCFA)</span></a>
    <a class="g-kpi is-ech" href="<?= e($lien(['vue' => 'solde'])) ?>"<?= $vue === 'solde' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('clock') ?></span><strong><?= e($fcfa($totaux['solde'])) ?></strong><span class="g-kpi-label">Reste à encaisser (FCFA)</span></a>
    <a class="g-kpi is-<?= $totaux['retard'] > 0 ? 'urgent' : 'neutre' ?>" href="<?= e($lien(['vue' => 'retard'])) ?>"<?= $vue === 'retard' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('alert') ?></span><strong><?= e($fcfa($totaux['retard'])) ?></strong><span class="g-kpi-label">En retard (FCFA) · <?= (int) $totaux['nbRetard'] ?> dossier<?= $totaux['nbRetard'] > 1 ? 's' : '' ?></span></a>
</section>

<div class="g-section-titre">
    <h2><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('wallet', 18) ?></span><?= ['dossier' => 'Par dossier', 'etablissement' => 'Par établissement de l’élève', 'service' => 'Par service'][$par] ?><?= $vue !== '' ? ' · ' . ['retard' => 'en retard', 'solde' => 'avec un solde', 'soldes' => 'soldés'][$vue] : '' ?></h2>
    <span class="g-segment" role="group" aria-label="Lecture">
        <?php foreach (['dossier' => 'Dossiers', 'etablissement' => 'Établissements', 'service' => 'Services'] as $cle => $libelle): ?>
            <a href="<?= e(g_filtre($root, ['par' => $cle !== 'dossier' ? $cle : null, 'vue' => $vue ?: null])) ?>"<?= $par === $cle ? ' aria-current="true"' : '' ?>><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </span>
</div>
<?php partial('explorateur', ['config' => $config + ['icones' => ProspectionExplorateur::icones()]]); ?>
<p class="g-muted g-form-note">« En retard » : échéances arrivées au <?= e(date('d/m/Y', strtotime($today))) ?>, moins les règlements encaissés (hors règlements annulés). L’établissement est celui de la fiche de demande de l’élève, à défaut celui de sa prospection.</p>
