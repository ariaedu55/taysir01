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
$quand = static function (array $a) use ($joursFr): string {
    if (!$a['starts_at_utc']) {
        return 'Souhaité le ' . date('d/m', strtotime($a['preferred_date'])) . ($a['preferred_slot'] === 'matin' ? ', matin' : ', après-midi');
    }
    $z = Appointment::zone($a['agency_id'] ? (int) $a['agency_id'] : null);

    return mb_substr($joursFr[(int) Appointment::local($a['starts_at_utc'], $z, 'N')], 0, 3) . '. ' . Appointment::local($a['starts_at_utc'], $z, 'd/m · H:i');
};
$cartes = [
    ['demande', 'À confirmer', $indicateurs['a_confirmer'], 'clock', 'ech', g_filtre($root, ['statut' => 'demande'])],
    ['', 'Aujourd’hui', $indicateurs['aujourdhui'], 'sun', 'rdv', url($root)],
    ['', 'Cette semaine', $indicateurs['semaine'], 'calendar', 'ori', url($root . '?vue=semaine')],
    ['honore', 'Honorés ce mois', $indicateurs['honores'], 'check', 'ok', g_filtre($root, ['statut' => 'honore'])],
    ['absent', 'Absents ce mois', $indicateurs['absents'], 'alert', 'urgent', g_filtre($root, ['statut' => 'absent'])],
    ['annule', 'Annulés ou reportés', $indicateurs['annules'], 'close', 'neutre', g_filtre($root, ['statut' => 'annule'])],
];
?>
<div class="g-actions-page">
    <?php if ($peutCreer): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-nouveau-rdv"><?= gestion_icone('plus', 16) ?> Nouveau rendez-vous</button><?php endif; ?>
    <button class="g-btn" type="button" data-modal="modale-dispos"><?= gestion_icone('clock', 16) ?> Mes disponibilités</button>
    <?php if ($durations): ?><button class="g-btn" type="button" data-modal="modale-durees"><?= gestion_icone('sort', 16) ?> Durées par motif</button><?php endif; ?>
    <a class="g-btn" href="<?= e(url('/gestion/rendez-vous/')) ?>"><?= gestion_icone('queue', 16) ?> Liste des rendez-vous</a>
</div>

<section class="g-card" aria-labelledby="agenda-periode">
    <div class="g-toolbar g-agenda-bar">
        <h2 id="agenda-periode"><?= $semaine ? ($canAssign ? 'Agenda de la semaine' : 'Ma semaine') : 'Agenda du jour' ?> <span class="g-muted">· heure de <?= e($ville) ?></span></h2>
        <div class="g-views">
            <?php if ($canAssign): ?>
                <span class="g-segment" role="group" aria-label="Affichage">
                    <a href="<?= e(url('/gestion/agenda/?jour=' . $agendaDay->format('Y-m-d'))) ?>"<?= $semaine ? '' : ' aria-current="true"' ?>>Jour</a>
                    <a href="<?= e(url('/gestion/agenda/?vue=semaine&jour=' . $agendaDay->format('Y-m-d'))) ?>"<?= $semaine ? ' aria-current="true"' : '' ?>>Semaine</a>
                </span>
            <?php endif; ?>
            <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/agenda/?jour=' . $agendaDay->modify("-1 $step")->format('Y-m-d') . $vueParam)) ?>" aria-label="Période précédente"><?= gestion_icone('chevron', 15) ?></a>
            <time datetime="<?= e($agendaDay->format('Y-m-d')) ?>"><?= $semaine ? 'Du ' . e($lundi->format('d/m')) . ' au ' . e($lundi->modify('+6 days')->format('d/m/Y')) : e($joursFr[(int) $agendaDay->format('N')] . ' ' . $agendaDay->format('d/m/Y')) ?></time>
            <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/agenda/?jour=' . $agendaDay->modify("+1 $step")->format('Y-m-d') . $vueParam)) ?>" aria-label="Période suivante"><?= gestion_icone('chevron', 15) ?></a>
            <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/agenda/' . ($vueParam ? '?vue=semaine' : ''))) ?>">Aujourd’hui</a>
        </div>
    </div>
    <?php $total = array_sum(array_map('count', $calendar)); ?>
    <?php if (!$semaine && $total === 0): ?><p class="g-empty">Aucun rendez-vous planifié ce jour-là.</p><?php endif; ?>
    <div class="g-agenda-columns<?= $semaine ? ' is-semaine' : '' ?>">
        <?php foreach ($calendar as $group => $entries): ?>
            <?php $estAujourdhui = $semaine && $group === $aujourdhui; ?>
            <div class="<?= $estAujourdhui ? 'is-today' : '' ?>">
                <h3><?php if ($semaine): $jour = new DateTimeImmutable($group); ?><?= e(mb_substr($joursFr[(int) $jour->format('N')], 0, 3)) ?>. <strong><?= e($jour->format('d')) ?></strong><?php else: ?><?= e($memberNames[$group] ?? 'À attribuer') ?><?php endif; ?></h3>
                <?php if ($entries === []): ?>
                    <p class="g-agenda-libre">Libre</p>
                <?php else: ?>
                    <ul class="g-agenda">
                        <?php usort($entries, static fn ($a, $b) => $a['starts_at_utc'] <=> $b['starts_at_utc']); ?>
                        <?php foreach ($entries as $entry): ?>
                            <li><button type="button" class="g-agenda-ouvrir" data-modal="rdv-<?= (int) $entry['id'] ?>"><time><?= e($entry['heure_locale']) ?></time><span class="g-agenda-qui">
                                <strong><?= e($entry['first_name'] . ' ' . $entry['last_name']) ?></strong>
                                <span><?= e(Appointment::MOTIVES[$entry['motive']] ?? '') ?><?= $semaine && $canAssign ? ' · ' . e($memberNames[(int) $entry['assigned_to']] ?? 'à attribuer') : '' ?></span>
                            </span></button></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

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

<?php if ($durations): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-durees', 'titre' => 'Durées par motif', 'icone' => 'sort', 'intro' => 'Durée d’un entretien selon son motif : elle fixe la fin des rendez-vous et les créneaux proposés en ligne.', 'ouvert' => isset($errors['duration'])]); ?>
    <?php if (isset($errors['duration'])): ?><p class="g-field-error" role="alert"><?= e($errors['duration']) ?></p><?php endif; ?>
    <ul class="g-liste-simple">
        <?php foreach (Appointment::MOTIVES as $motive => $label): ?>
            <li>
                <span><?= e($label) ?></span>
                <form method="post" action="<?= e(url($root . 'durees/')) ?>" class="g-duree-form">
                    <?= csrf_field() ?><input type="hidden" name="motive" value="<?= e($motive) ?>">
                    <label class="sr-only" for="duree-<?= e($motive) ?>">Minutes pour <?= e($label) ?></label>
                    <input class="g-input" id="duree-<?= e($motive) ?>" name="minutes" type="number" min="15" max="180" step="5" value="<?= (int) $durations[$motive] ?>" required> <small>min</small>
                    <button type="submit" class="g-btn g-btn-success g-btn-sm">Enregistrer</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>

<?php partial('g-modal-debut', ['id' => 'modale-dispos', 'titre' => 'Mes disponibilités et absences', 'icone' => 'clock', 'taille' => 'large',
    'intro' => 'Vos plages de chaque semaine servent aux réservations en ligne ; une absence bloque les créneaux et signale les rendez-vous à replanifier.', 'ouvert' => isset($errors['availability'])]); ?>
<?php if (isset($errors['availability'])): ?><p class="g-field-error" role="alert"><?= e($errors['availability']) ?></p><?php endif; ?>
<?php $days = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche']; ?>
<div class="g-dispos">
    <?php foreach (['rules' => 'Plages hebdomadaires', 'absences' => 'Absences à venir'] as $key => $label): ?>
        <div>
            <h3><?= e($label) ?></h3>
            <?php if ($availability[$key] === []): ?><p class="g-muted"><?= $key === 'rules' ? 'Aucune plage : ajoutez vos heures de rendez-vous.' : 'Aucune absence prévue.' ?></p><?php endif; ?>
            <?php foreach ($availability[$key] as $entry): ?>
                <form class="g-dispo-ligne" method="post" action="<?= e(url($root . 'disponibilites/')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="kind" value="<?= $key === 'rules' ? 'delete-rule' : 'delete-absence' ?>">
                    <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                    <span><?= e($key === 'rules'
                        ? $days[$entry['weekday']] . ' · ' . substr($entry['starts_at'], 0, 5) . ' – ' . substr($entry['ends_at'], 0, 5) . ' · ' . $entry['mode']
                        : g_date(Appointment::local($entry['starts_at_utc'], $zone, 'Y-m-d H:i:s'), true) . ' – ' . g_date(Appointment::local($entry['ends_at_utc'], $zone, 'Y-m-d H:i:s'), true)) ?></span>
                    <button class="g-btn g-btn-sm g-btn-danger" type="submit">Supprimer</button>
                </form>
            <?php endforeach; ?>
            <form class="g-dispo-ajout" method="post" action="<?= e(url($root . 'disponibilites/')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="kind" value="<?= $key === 'rules' ? 'rule' : 'absence' ?>">
                <?php if ($key === 'rules'): ?>
                    <label class="g-form-row">Jour <select class="g-select" name="weekday"><?php foreach ($days as $day => $name): ?><option value="<?= $day ?>"><?= e($name) ?></option><?php endforeach; ?></select></label>
                    <label class="g-form-row">Mode <select class="g-select" name="mode"><option value="agence">En agence</option><option value="visio">Visio</option></select></label>
                <?php endif; ?>
                <label class="g-form-row">Début<?= $key === 'absences' ? ' · heure de ' . e($ville) : '' ?> <input class="g-input" name="start" type="<?= $key === 'rules' ? 'time' : 'datetime-local' ?>" required></label>
                <label class="g-form-row">Fin<?= $key === 'absences' ? ' · heure de ' . e($ville) : '' ?> <input class="g-input" name="end" type="<?= $key === 'rules' ? 'time' : 'datetime-local' ?>" required></label>
                <button class="g-btn g-btn-sm g-btn-success" type="submit"><?= gestion_icone('plus', 14) ?> Ajouter</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
<?php partial('g-modal-fin'); ?>
