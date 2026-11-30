<?php
/**
 * Détail d'une visite, chargé dans la modale de la liste des visiteurs (?fragment=1) : toutes les informations,
 * les actions du guichet et la création ou le rattachement de la fiche client.
 *
 * @var array        $v
 * @var list<array>  $proches
 * @var DateTimeZone $zone
 */
use App\Models\Appointment;
use App\Models\Reception;
use App\Services\FicheDetails;

$ts = static fn (?string $utc): int => $utc ? (int) strtotime($utc . ' UTC') : 0;
$attente = $v['received_at'] ? (int) round(($ts($v['received_at']) - $ts($v['created_at'])) / 60) : null;
$duree = $v['ended_at'] && $v['received_at'] ? (int) round(($ts($v['ended_at']) - $ts($v['received_at'])) / 60) : null;
$infos = [
    'Type de visite' => Reception::TYPES[$v['visit_type'] ?? ''] ?? $v['purpose'],
    'Arrivée' => Appointment::local($v['created_at'], $zone, 'd/m/Y à H:i'),
    'Attente' => $attente !== null ? $attente . ' min' : ($v['state'] === 'attente' ? 'En cours' : '—'),
    'Entretien' => $duree !== null ? $duree . ' min' : '—',
    'Conseiller' => $v['conseiller'] ?: 'Le premier disponible',
    'Téléphone' => $v['phone'] ?: '—',
    'E-mail' => $v['email'] ?: '—',
] + ($v['rdv_reference'] ? ['Rendez-vous' => $v['rdv_reference']] : []) + FicheDetails::lignes($v['details'] ?? null);
$couleurs = ['attente' => 'amber', 'recu' => 'violet', 'termine' => 'grey'];
?>
<header class="g-modal-haut">
    <h2><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('user', 18) ?></span><?= e($v['first_name'] . ' ' . $v['last_name']) ?> <?= g_badge(Reception::STATES[$v['state']], $couleurs[$v['state']]) ?></h2>
    <button class="g-modal-fermer" type="button" data-modal-fermer aria-label="Fermer"><?= gestion_icone('close', 18) ?></button>
</header>
<div class="g-modal-corps">
    <?php if ($v['state'] !== 'termine'): ?>
        <form class="g-detail-actions" method="post" action="<?= e(url('/gestion/accueil/' . (int) $v['id'] . '/')) ?>">
            <?= csrf_field() ?>
            <?php if ($v['state'] === 'attente'): ?>
                <button class="g-btn g-btn-primary" name="action" value="recu"><?= gestion_icone('chat', 15) ?> Recevoir</button>
            <?php endif; ?>
            <button class="g-btn g-btn-success" name="action" value="termine"><?= gestion_icone('check', 15) ?> Terminer la visite</button>
        </form>
    <?php endif; ?>

    <dl class="g-detail-infos">
        <?php foreach ($infos as $libelle => $valeur): ?>
            <div<?= $libelle === 'Commentaire' ? ' class="g-wide"' : '' ?>><dt><?= e($libelle) ?></dt><dd><?= e((string) $valeur) ?></dd></div>
        <?php endforeach; ?>
    </dl>

    <h3 class="g-detail-titre">Fiche client</h3>
    <?php if ($v['person_id']): ?>
        <a class="g-btn" href="<?= e(url('/gestion/personnes/' . (int) $v['person_id'] . '/')) ?>"><?= gestion_icone('user', 15) ?> Ouvrir la fiche client</a>
    <?php else: ?>
        <form method="post" action="<?= e(url('/gestion/accueil/' . (int) $v['id'] . '/')) ?>">
            <?= csrf_field() ?>
            <p class="g-muted"><?= $proches ? 'Des fiches existantes lui ressemblent : rattachez la visite à la bonne, ou créez une nouvelle fiche.' : 'Aucune fiche existante ne lui ressemble : une nouvelle fiche sera créée avec ces informations.' ?></p>
            <fieldset class="g-choice">
                <legend class="sr-only">Rattacher la visite à</legend>
                <?php foreach ($proches as $fiche): ?>
                    <label class="g-choice-card is-rdv"><input type="radio" name="person_id" value="<?= (int) $fiche['id'] ?>"><span><strong><?= e($fiche['first_name'] . ' ' . $fiche['last_name']) ?></strong><small><?= e(trim(($fiche['phone'] ?? '') . ' · ' . ($fiche['email'] ?? ''), ' ·') ?: 'Sans coordonnées') ?></small></span></label>
                <?php endforeach; ?>
                <label class="g-choice-card is-ok"><input type="radio" name="person_id" value=""<?= $proches ? '' : ' checked' ?>><span><strong>Créer une nouvelle fiche</strong><small>Avec le nom, les coordonnées et les informations de la visite.</small></span></label>
            </fieldset>
            <div class="g-modal-actions"><button class="g-btn g-btn-success" name="action" value="convertir"><?= gestion_icone('check', 15) ?> Valider la fiche</button></div>
        </form>
    <?php endif; ?>
</div>
