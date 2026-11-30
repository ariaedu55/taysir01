<?php
/**
 * Accueil de l'agence, le guichet (docs/plan-refonte-gestion-2.md, étape 8) : accueillir les visiteurs et les personnes
 * attendues en rendez-vous, suivre l'attente, orienter vers le bon conseiller, créer ou rattacher la fiche client.
 *
 * @var list<array> $visits        Visites du jour (attente, en entretien, terminées)
 * @var list<array> $rdv           Rendez-vous confirmés du jour
 * @var list<int>   $arrivees      Rendez-vous déjà arrivés (id)
 * @var array       $liste         Liste des visiteurs (recherche, état, période, page)
 * @var int         $nouvellesFiches
 * @var list<array> $conseillers
 * @var DateTimeZone $zone
 * @var DateTimeImmutable $jour
 */
use App\Models\Appointment;
use App\Models\Reception;

$errors = errors();
$heure = static fn (?string $utc): string => $utc ? Appointment::local($utc, $zone, 'H:i') : '—';
$ts = static fn (?string $utc): int => $utc ? (int) strtotime($utc . ' UTC') : 0;
$enAttente = array_values(array_filter($visits, static fn (array $v): bool => $v['state'] === 'attente'));
$enEntretien = array_values(array_filter($visits, static fn (array $v): bool => $v['state'] === 'recu'));
$terminees = array_values(array_filter($visits, static fn (array $v): bool => $v['state'] === 'termine'));
$attentes = array_map(static fn (array $v): int => (int) round(($ts($v['received_at']) - $ts($v['created_at'])) / 60), array_filter($visits, static fn (array $v): bool => $v['received_at'] !== null));
$attenteMoyenne = $attentes === [] ? null : (int) round(array_sum($attentes) / count($attentes));
$rdvArrives = count(array_filter($rdv, static fn (array $a): bool => in_array((int) $a['id'], $arrivees, true)));
$initiales = static fn (array $v): string => mb_strtoupper(mb_substr($v['first_name'], 0, 1) . mb_substr($v['last_name'], 0, 1));
$joursFr = ['', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
?>
<div class="g-actions-page">
    <button class="g-btn g-btn-primary" type="button" data-modal="modale-visite"><?= gestion_icone('plus', 16) ?> Ajouter un visiteur</button>
    <a class="g-btn" href="<?= e(url('/gestion/rendez-vous/')) ?>"><?= gestion_icone('calendar', 16) ?> Agenda</a>
    <a class="g-btn" href="<?= e(url('/gestion/personnes/')) ?>"><?= gestion_icone('users', 16) ?> Liste des clients</a>
    <span class="g-espace"></span>
    <span class="g-muted g-accueil-date"><?= e(ucfirst($joursFr[(int) $jour->format('N')]) . ' ' . $jour->format('d/m/Y')) ?></span>
</div>

<div data-liste="<?= e(url('/gestion/accueil/liste/')) ?>" data-liste-detail="<?= e(url('/gestion/accueil/{id}/')) ?>">
<section class="g-kpis" aria-label="Le guichet aujourd’hui">
    <button class="g-kpi is-rdv" type="button" data-liste-poser="etat="><span class="g-kpi-icon"><?= gestion_icone('users') ?></span><strong><?= count($visits) ?></strong><span class="g-kpi-label">Visites du jour</span></button>
    <button class="g-kpi is-ech" type="button" data-liste-poser="etat=attente"><span class="g-kpi-icon"><?= gestion_icone('clock') ?></span><strong><?= count($enAttente) ?></strong><span class="g-kpi-label">En attente<?= $attenteMoyenne !== null ? ' · ' . $attenteMoyenne . ' min' : '' ?></span></button>
    <button class="g-kpi is-ori" type="button" data-liste-poser="etat=recu"><span class="g-kpi-icon"><?= gestion_icone('chat') ?></span><strong><?= count($enEntretien) ?></strong><span class="g-kpi-label">En entretien</span></button>
    <button class="g-kpi is-ok" type="button" data-liste-poser="etat=termine"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= count($terminees) ?></strong><span class="g-kpi-label">Terminées</span></button>
    <div class="g-kpi is-fin"><span class="g-kpi-icon"><?= gestion_icone('calendar') ?></span><strong><?= $rdvArrives ?> / <?= count($rdv) ?></strong><span class="g-kpi-label">Rendez-vous arrivés</span></div>
</section>

<?php if ($rdv !== []): ?>
<section aria-labelledby="rdv-jour">
    <div class="g-section-titre"><h2 id="rdv-jour"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('calendar', 18) ?></span>Attendus en rendez-vous aujourd’hui</h2><span class="g-count"><?= count($rdv) ?></span></div>
    <ul class="g-rdv-jour g-card">
        <?php foreach ($rdv as $a): $arrive = in_array((int) $a['id'], $arrivees, true); ?>
            <li class="<?= $arrive ? 'is-arrive' : '' ?>">
                <time><?= e($heure($a['starts_at_utc'])) ?></time>
                <div><strong><?= e($a['first_name'] . ' ' . $a['last_name']) ?></strong><small><?= e(Appointment::MOTIVES[$a['motive']] ?? '') ?></small></div>
                <?php if ($arrive): ?><?= g_badge('Arrivé', 'green') ?><?php else: ?>
                    <form method="post" action="<?= e(url('/gestion/accueil/arrivee/' . $a['id'] . '/')) ?>"><?= csrf_field() ?><button class="g-btn g-btn-sm g-btn-success"><?= gestion_icone('check', 14) ?> Arrivé</button></form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section aria-labelledby="liste-visiteurs">
    <div class="g-section-titre"><h2 id="liste-visiteurs"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('users', 18) ?></span>Liste des visiteurs</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($liste['q']) ?>" placeholder="Nom, téléphone ou e-mail" autocomplete="off"></label>
        <label><span class="sr-only">État</span><select class="g-select" name="etat"><option value="">Tous les états</option><?php foreach (Reception::STATES as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= $liste['etat'] === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></label>
        <label><span class="sr-only">Période</span><select class="g-select" name="periode"><?php foreach (Reception::PERIODES as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= $liste['periode'] === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></label>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/accueil-liste.php'; ?>
    </div>
</section>
</div>

<?php partial('g-modal-debut', ['id' => 'modale-visite', 'titre' => 'Ajouter un visiteur', 'icone' => 'users', 'taille' => 'large',
    'intro' => 'La personne entre dans la file d’attente ; le conseiller choisi est prévenu.', 'ouvert' => isset($errors['visite']) || isset($_GET['ajouter'])]); ?>
<form method="post" action="<?= e(url('/gestion/accueil/')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['visite'])): ?><p class="g-field-error" role="alert"><?= e($errors['visite']) ?></p><?php endif; ?>
    <div class="g-form-2col">
        <label class="g-form-row">Prénom <input class="g-input" name="first_name" maxlength="80" required value="<?= e(old('first_name')) ?>"></label>
        <label class="g-form-row">Nom <input class="g-input" name="last_name" maxlength="80" required value="<?= e(old('last_name')) ?>"></label>
        <label class="g-form-row">Numéro du visiteur <input class="g-input" name="phone" type="tel" maxlength="30" data-telephone value="<?= e(old('phone')) ?>" placeholder="77 123 45 67"></label>
        <label class="g-form-row">E-mail (facultatif si téléphone) <input class="g-input" name="email" type="email" maxlength="190" value="<?= e(old('email')) ?>"></label>
        <label class="g-form-row">Motif de la visite
            <select class="g-select" name="visit_type" required>
                <?php foreach (Reception::TYPES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('visit_type', 'renseignement') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="g-form-row">Conseiller qui la reçoit
            <select class="g-select" name="assigned_to">
                <option value="">Le premier disponible</option>
                <?php foreach ($conseillers as $c): ?><option value="<?= (int) $c['id'] ?>"<?= old('assigned_to') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['first_name'] . ' ' . $c['last_name'] . ' · ' . App\Services\Access::libelle($c['role'])) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?php partial('fiche-details-champs', ['cles' => App\Services\FicheDetails::VISITEUR]); ?>
    </div>
    <div class="g-modal-actions">
        <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
        <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer la visite</button>
    </div>
</form>
<?php partial('g-modal-fin'); ?>
