<?php
/**
 * Liste des clients (/gestion/personnes/) : fiches des clients, élèves, parents et prospects, limitées au périmètre
 * du compte (docs/gestion-phase-2.md, 2A ; docs/plan-refonte-gestion-2.md, étape 8).
 *
 * @var list<array> $personnes
 * @var int         $total, $pageCourante, $pages
 * @var string      $q, $vue
 * @var array       $indicateurs
 * @var bool        $peutCreer
 */
use App\Models\Person;

$root = '/gestion/personnes/';
$initiales = static fn (string $prenom, string $nom): string => mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
$cartes = [
    ['', 'Fiches', 'total', 'users', 'rdv'],
    ['compte', 'Avec compte client', 'compte', 'user', 'ok'],
    ['dossier', 'Avec un dossier ouvert', 'dossier', 'folder', 'ori'],
    ['rapprocher', 'À rapprocher', 'rapprocher', 'alert', 'ech'],
];
$filtresVue = [
    '' => 'Tous les clients',
    'compte' => 'Avec compte client',
    'dossier' => 'Avec un dossier ouvert',
    'prospects' => 'Issues de la prospection',
    'rapprocher' => 'À rapprocher',
];
$erreurCreation = array_intersect_key(errors(), array_flip(['creation', 'first_name', 'last_name', 'phone', 'email', 'birth_date'])) !== [];
?>
<div class="g-actions-page">
    <?php if ($peutCreer): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-personne"><?= gestion_icone('plus', 16) ?> Ajouter un client</button><?php endif; ?>
    <a class="g-btn" href="<?= e(url('/gestion/accueil/')) ?>"><?= gestion_icone('users', 16) ?> Liste des visiteurs</a>
    <a class="g-btn" href="<?= e(url('/gestion/doublons/')) ?>"><?= gestion_icone('swap', 16) ?> Fiches à rapprocher</a>
</div>

<div data-liste="<?= e(url('/gestion/personnes/liste/')) ?>" data-liste-detail="<?= e(url('/gestion/personnes/{id}/')) ?>">
<section class="g-kpis" aria-label="Indicateurs des clients">
    <?php foreach ($cartes as [$cle, $libelle, $champ, $icone, $ton]): ?>
        <button class="g-kpi is-<?= e($ton) ?><?= $vue === $cle ? ' is-actif' : '' ?>" type="button" data-liste-poser="vue=<?= e($cle) ?>">
            <span class="g-kpi-icon"><?= gestion_icone($icone) ?></span><strong><?= (int) ($indicateurs[$champ] ?? 0) ?></strong><span class="g-kpi-label"><?= e($libelle) ?></span>
        </button>
    <?php endforeach; ?>
</section>

<section aria-labelledby="liste-clients">
    <div class="g-section-titre"><h2 id="liste-clients"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('users', 18) ?></span>Liste des clients</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher un client</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, téléphone ou e-mail" autocomplete="off"></label>
        <label><span class="sr-only">Afficher</span><select class="g-select" name="vue"><?php foreach ($filtresVue as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $vue === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select></label>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/personnes-liste.php'; ?>
    </div>
</section>
</div>

<?php if ($peutCreer): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-personne', 'titre' => 'Ajouter un client', 'icone' => 'user', 'taille' => 'large',
        'intro' => 'Élève, étudiant, parent ou particulier : la fiche réunit ses dossiers, rendez-vous et paiements.', 'ouvert' => $erreurCreation]); ?>
    <?php partial('personne-form', ['jetonCreation' => $jetonCreation, 'agences' => $agences, 'origineParDefaut' => $origineParDefaut, 'modale' => true]); ?>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
