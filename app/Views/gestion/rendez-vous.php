<?php
/**
 * Agenda et rendez-vous de l'équipe (docs/plan-refonte-gestion-2.md, étape 10) : boutons en haut, mini-cartes,
 * agenda jour ou semaine, liste en tableau dont chaque ligne ouvre le traitement du rendez-vous en modale.
 *
 * @var list<array>        $appointments
 * @var array<string, int> $counts
 * @var array<string, int> $indicateurs  a_confirmer, aujourdhui, semaine, honores, absents, annules
 * @var string|null        $status
 * @var DateTimeZone       $zone   Fuseau de l'agence du compte (B2)
 * @var string             $ville  Ville de cette agence
 * @var bool               $peutCreer
 */
use App\Models\Appointment;
use App\Services\Access;

$errors = errors();
$memberNames = array_column(array_map(static fn (array $member): array => [
    'id' => $member['id'],
    'name' => $member['first_name'] . ' ' . $member['last_name'],
], $members), 'name', 'id');
$root = '/gestion/rendez-vous/';
$step = $semaine ? 'week' : 'day';
$vueParam = $canAssign && $semaine ? '&vue=semaine' : '';
$joursFr = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$aujourdhui = (new DateTimeImmutable('now', $zone))->format('Y-m-d');
$lundi = $agendaDay->modify('monday this week');
$cartes = [
    ['demande', 'À confirmer', $indicateurs['a_confirmer'], 'clock', 'ech', null],
    ['', 'Aujourd’hui', $indicateurs['aujourdhui'], 'sun', 'rdv', url('/gestion/agenda/')],
    ['', 'Cette semaine', $indicateurs['semaine'], 'calendar', 'ori', url('/gestion/agenda/?vue=semaine')],
    ['honore', 'Honorés ce mois', $indicateurs['honores'], 'check', 'ok', null],
    ['absent', 'Absents ce mois', $indicateurs['absents'], 'alert', 'urgent', null],
    ['annule', 'Annulés ou reportés', $indicateurs['annules'], 'close', 'neutre', null],
];
?>
<div class="g-actions-page">
    <?php if ($peutCreer): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-nouveau-rdv"><?= gestion_icone('plus', 16) ?> Nouveau rendez-vous</button><?php endif; ?>
    <a class="g-btn" href="<?= e(url('/gestion/agenda/')) ?>"><?= gestion_icone('calendar', 16) ?> Ouvrir l’agenda</a>
</div>

<div data-liste="<?= e(url($racineListe ?? $root)) ?>">
<section class="g-kpis" aria-label="Indicateurs des rendez-vous">
    <?php foreach ($cartes as [$cle, $libelle, $nombre, $icone, $ton, $lien]): ?>
        <?php if ($lien === null): ?>
            <button class="g-kpi is-<?= e($ton) ?><?= $status === $cle ? ' is-actif' : '' ?>" type="button" data-liste-poser="statut=<?= e($cle) ?>"><span class="g-kpi-icon"><?= gestion_icone($icone) ?></span><strong><?= (int) $nombre ?></strong><span class="g-kpi-label"><?= e($libelle) ?></span></button>
        <?php else: ?>
            <a class="g-kpi is-<?= e($ton) ?>" href="<?= e($lien) ?>"><span class="g-kpi-icon"><?= gestion_icone($icone) ?></span><strong><?= (int) $nombre ?></strong><span class="g-kpi-label"><?= e($libelle) ?></span></a>
        <?php endif; ?>
    <?php endforeach; ?>
</section>

<section aria-labelledby="liste-rdv">
    <div class="g-section-titre"><h2 id="liste-rdv"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('queue', 18) ?></span>Tous les rendez-vous</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <input type="hidden" name="liste" value="1">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher un rendez-vous</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, référence, téléphone ou e-mail" autocomplete="off"></label>
        <label><span class="sr-only">Statut</span><select class="g-select" name="statut"><option value="">Tous les statuts (<?= (int) array_sum($counts) ?>)</option>
            <?php foreach (Appointment::STATUSES as $cle => [$label]): ?><option value="<?= e($cle) ?>"<?= $status === $cle ? ' selected' : '' ?>><?= e($label) ?> (<?= (int) ($counts[$cle] ?? 0) ?>)</option><?php endforeach; ?>
        </select></label>
        <label><span class="sr-only">Période</span><select class="g-select" name="periode">
            <?php foreach (['' => 'Toutes les dates', 'a-venir' => 'À venir', 'passes' => 'Passés'] as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= $periode === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
        </select></label>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/rendez-vous-liste.php'; ?>
    </div>
</section>
</div>

<?php partial('rdv-traitement', ['appointments' => $appointments, 'calendar' => $calendar, 'members' => $members, 'canAssign' => $canAssign, 'me' => $me]); ?>

<?php if ($peutCreer): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-nouveau-rdv', 'titre' => 'Nouveau rendez-vous', 'icone' => 'calendar', 'taille' => 'large',
        'intro' => 'Pris par téléphone ou au guichet : le rendez-vous est confirmé à l’heure choisie et la personne reçoit la confirmation par e-mail.', 'ouvert' => isset($errors['nouveau_rdv'])]); ?>
    <form method="post" action="<?= e(url($root . 'nouveau/')) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if (isset($errors['nouveau_rdv'])): ?><p class="g-field-error" role="alert"><?= e($errors['nouveau_rdv']) ?></p><?php endif; ?>
        <div class="g-form-2col">
            <label class="g-form-row">Prénom <input class="g-input" name="first_name" maxlength="80" required value="<?= e(old('first_name')) ?>"></label>
            <label class="g-form-row">Nom <input class="g-input" name="last_name" maxlength="80" required value="<?= e(old('last_name')) ?>"></label>
            <label class="g-form-row">Téléphone <input class="g-input" name="phone" type="tel" maxlength="30" required data-telephone value="<?= e(old('phone')) ?>"></label>
            <label class="g-form-row">E-mail (pour la confirmation) <input class="g-input" name="email" type="email" maxlength="190" value="<?= e(old('email')) ?>"></label>
            <label class="g-form-row">Motif <select class="g-select" name="motive"><?php foreach (Appointment::MOTIVES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('motive') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select></label>
            <label class="g-form-row">Mode <select class="g-select" name="mode"><?php foreach (Appointment::MODES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('mode') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select></label>
            <label class="g-form-row">Date <input class="g-input" type="date" name="date" min="<?= e($aujourdhui) ?>" required value="<?= e(old('date', $aujourdhui)) ?>"></label>
            <label class="g-form-row">Heure · heure de <?= e($ville) ?> <input class="g-input" type="time" name="heure" step="900" required value="<?= e(old('heure')) ?>"></label>
            <?php if ($canAssign): ?>
                <label class="g-form-row g-wide">Responsable <select class="g-select" name="assigned_to"><option value="">À attribuer</option><?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>"<?= old('assigned_to') === (string) $member['id'] ? ' selected' : '' ?>><?= e($member['first_name'] . ' ' . $member['last_name']) ?></option><?php endforeach; ?></select></label>
            <?php endif; ?>
            <label class="g-form-row g-wide">Message ou contexte (facultatif) <textarea class="g-input" name="message" rows="2" maxlength="1000"><?= e(old('message')) ?></textarea></label>
        </div>
        <div class="g-modal-actions">
            <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
            <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Confirmer le rendez-vous</button>
        </div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
