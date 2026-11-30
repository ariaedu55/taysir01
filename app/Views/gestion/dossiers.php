<?php
/**
 * Listes de dossiers (/gestion/dossiers/ et pages des services orientation et traitement), limitées au périmètre du
 * compte. docs/plan-refonte-affichage.md, étape 3 : mini-cartes qui filtrent en AJAX, recherche en temps réel,
 * filtres utiles seulement, 4 colonnes, pagination AJAX, dossier ouvert en modale.
 *
 * @var list<array> $dossiers   page courante (30)
 * @var int         $total, $pageCourante, $pages
 * @var array       $counts     dossiers du périmètre par statut
 * @var string|null $vue, $status, $service
 * @var string      $q
 * @var array       $extra      conseiller, pieces, paiement…
 * @var list<array> $services
 * @var bool        $affectable
 * @var int|null    $aPrendre, $enRetard
 * @var int         $aVerifier
 * @var list<array> $conseillers
 */
use App\Models\ServiceRequest;

$root = $racine ?? '/gestion/dossiers/';
$nombreTotal = array_sum($counts);
$vide = ['statut' => '', 'vue' => '', 'pieces' => '', 'paiement' => ''];
$poser = static fn (array $p): string => http_build_query($p + $vide);
$carteTout = [$poser([]), 'Tous les dossiers', $nombreTotal, 'folder', 'neutre'];
$carteNouveaux = [$poser(['statut' => 'nouvelle']), 'Nouveaux', (int) ($counts['nouvelle'] ?? 0), 'inbox', 'rdv'];
$carteEnCours = [$poser(['statut' => 'en-cours']), 'En cours', (int) ($counts['en-cours'] ?? 0), 'clock', 'ech'];
$carteAttente = [$poser(['statut' => 'attente-client']), 'En attente du client', (int) ($counts['attente-client'] ?? 0), 'chat', 'ori'];
$carteTermines = [$poser(['statut' => 'terminee']), 'Terminés', (int) ($counts['terminee'] ?? 0), 'check', 'ok'];
$carteAPrendre = [$poser(['vue' => 'a-prendre']), 'À prendre', (int) ($aPrendre ?? 0), 'queue', 'jour'];
$cartePieces = [$poser(['pieces' => 'a-verifier']), 'Pièces à vérifier', $aVerifier, 'file', 'pro'];

// Quatre raccourcis au maximum ; les autres états restent filtrables dans la liste.
if ($root === '/gestion/dossiers/') {
    $cartes = [$carteTout, $carteNouveaux, $carteEnCours, $carteAttente];
} elseif ($root === '/gestion/traitement/pieces/') {
    $cartes = [$cartePieces, $carteNouveaux, $carteEnCours, $carteAttente];
} elseif ($servicePoste === 'a-orienter') {
    $cartes = $aPrendre !== null
        ? [$carteAPrendre, $carteNouveaux, $carteEnCours, $carteAttente]
        : [$carteTout, $carteNouveaux, $carteEnCours, $carteAttente];
} elseif ($servicePoste === 'traitement') {
    $cartes = [$aPrendre !== null ? $carteAPrendre : $carteTout, $cartePieces, $carteEnCours, $carteAttente];
} else {
    $cartes = [$carteTout, $carteEnCours, $carteAttente, $carteTermines];
}
$aides = [
    'a-orienter' => 'Dossiers confiés à l’orientation (dans sa file ou à une personne), pas encore transmis au traitement.',
    'orientes' => 'Dossiers passés par l’orientation et transmis au traitement, ou clos.',
    'traitement' => 'Dossiers confiés au traitement, encore ouverts.',
];
?>
<?php if ($root !== '/gestion/dossiers/'): ?>
    <p class="g-muted g-explorateur-aide"><?= e($aides[$servicePoste] ?? 'Dossiers dont une pièce déposée attend la vérification.') ?></p>
<?php endif; ?>
<div class="g-actions-page">
    <a class="g-btn g-btn-primary" href="<?= e(url('/gestion/personnes/')) ?>" title="Un dossier s’ouvre depuis la fiche du client"><?= gestion_icone('plus', 16) ?> Ouvrir un dossier</a>
</div>

<div data-liste="<?= e(url($root)) ?>" data-liste-detail="<?= e(url('/gestion/dossiers/{id}/')) ?>">
<section class="g-kpis" aria-label="Indicateurs des dossiers">
    <?php foreach ($cartes as [$poserCarte, $libelle, $nombre, $icone, $ton]): ?>
        <button class="g-kpi is-<?= e($ton) ?>" type="button" data-liste-poser="<?= e($poserCarte) ?>"><span class="g-kpi-icon"><?= gestion_icone($icone) ?></span><strong><?= (int) $nombre ?></strong><span class="g-kpi-label"><?= e($libelle) ?></span></button>
    <?php endforeach; ?>
</section>

<section aria-labelledby="liste-dossiers">
    <div class="g-section-titre"><h2 id="liste-dossiers"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('folder', 18) ?></span>Liste des dossiers</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <input type="hidden" name="liste" value="1">
        <input type="hidden" name="pieces" value="<?= e($extra['pieces']) ?>">
        <input type="hidden" name="paiement" value="<?= e($extra['paiement']) ?>">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher un dossier</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, référence, e-mail ou téléphone" autocomplete="off"></label>
        <label><span class="sr-only">Statut</span><select class="g-select" name="statut"><option value="">Tous les statuts</option>
            <?php foreach (ServiceRequest::STATUSES as $cle => [, $court]): ?><option value="<?= e($cle) ?>"<?= $status === $cle ? ' selected' : '' ?>><?= e($court) ?></option><?php endforeach; ?>
        </select></label>
        <?php if ($root === '/gestion/dossiers/'): ?>
            <label><span class="sr-only">Service</span><select class="g-select" name="service"><option value="">Tous les services</option>
                <?php foreach ($services as $s): ?><option value="<?= e($s['key']) ?>"<?= $service === $s['key'] ? ' selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?>
            </select></label>
        <?php endif; ?>
        <?php if ($affectable): ?>
            <label><span class="sr-only">Responsable</span><select class="g-select" name="vue">
                <?php foreach (['' => 'Tout mon périmètre', 'mes' => 'Mes dossiers', 'a-prendre' => 'À prendre'] as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= ($vue ?? '') === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
            </select></label>
        <?php else: ?>
            <label><span class="sr-only">Responsable</span><select class="g-select" name="conseiller"><option value="">Tous les responsables</option>
                <?php foreach ($conseillers as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $extra['conseiller'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['first_name'] . ' ' . $c['last_name']) ?></option><?php endforeach; ?>
            </select></label>
        <?php endif; ?>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/dossiers-liste.php'; ?>
    </div>
</section>
</div>
