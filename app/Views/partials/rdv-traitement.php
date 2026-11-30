<?php
/**
 * Modales de traitement des rendez-vous (docs/plan-refonte-gestion-3.md, étape 16), communes à l'Agenda et aux Rendez-vous.
 *
 * @var list<array> $appointments, $members
 * @var array $calendar
 * @var bool $canAssign
 * @var array $me
 */
use App\Models\Appointment;
use App\Services\Access;

$errors = errors();
$root = '/gestion/rendez-vous/';
?>
<?php /* ---------- Traitement de chaque rendez-vous (modale ouverte par la ligne ou l'agenda) ---------- */ ?>
<?php
$visibles = $appointments;
$deja = array_column($appointments, 'id');
foreach ($calendar as $entries) {
    foreach ($entries as $entry) {
        if (!in_array($entry['id'], $deja, true)) {
            $complet = Appointment::find((int) $entry['id']);
            if ($complet) {
                $visibles[] = $complet + ['needs_reschedule' => 0, 'person_timezone' => null];
                $deja[] = $entry['id'];
            }
        }
    }
}
?>
<?php foreach ($visibles as $a):
    $erreur = $errors['rdv_' . $a['id']] ?? null;
    $zoneRdv = Appointment::zone($a['agency_id'] ? (int) $a['agency_id'] : null);
    $villeRdv = Appointment::city($a['agency_id'] ? (int) $a['agency_id'] : null);
    $redacteur = Access::posteEcriture($me) !== null && ((int) $a['assigned_to'] === (int) $me['id'] || in_array('admin', Access::postes($me), true));
?>
    <?php partial('g-modal-debut', ['id' => 'rdv-' . $a['id'], 'titre' => $a['first_name'] . ' ' . $a['last_name'] . ' · ' . $a['reference'], 'icone' => 'calendar', 'taille' => 'large', 'ouvert' => $erreur !== null]); ?>
    <div class="g-rdv-fiche">
        <div class="g-rdv-fiche-etat"><?= g_badge(Appointment::statusLabel($a['status']), Appointment::statusTone($a['status'])) ?><?= !empty($a['needs_reschedule']) ? ' ' . g_badge('Responsable indisponible · à replanifier', 'urgent') : '' ?></div>
        <dl class="g-visite-infos">
            <div><dt>Motif</dt><dd><?= e(Appointment::MOTIVES[$a['motive']] ?? '') ?></dd></div>
            <div><dt>Mode</dt><dd><?= e(Appointment::MODES[$a['mode']] ?? '') ?></dd></div>
            <div><dt>Téléphone</dt><dd><a href="tel:<?= e(str_replace(' ', '', $a['phone'])) ?>"><?= e($a['phone']) ?></a></dd></div>
            <div><dt>E-mail</dt><dd><?= $a['email'] ? '<a href="mailto:' . e($a['email']) . '">' . e($a['email']) . '</a>' : '—' ?></dd></div>
        </dl>
        <p class="g-muted g-rdv-souhait">Souhaité le <?= e(date('d/m/Y', strtotime($a['preferred_date']))) ?>, <?= $a['preferred_slot'] === 'matin' ? 'le matin' : 'l’après-midi' ?> · <?= $a['user_id'] ? 'compte client' : 'sans compte' ?></p>
        <?php if (!empty($a['message'])): ?><p class="g-quote"><?= nl2br(e($a['message'])) ?></p><?php endif; ?>
        <?php if ($a['starts_at_utc'] && $a['mode'] === 'visio' && !empty($a['person_timezone'])): ?>
            <?php $visio = new DateTimeImmutable($a['starts_at_utc'], new DateTimeZone('UTC')); ?>
            <p class="g-muted"><?= e($visio->setTimezone($zoneRdv)->format('d/m H:i')) ?> à <?= e($villeRdv) ?> · <?= e($visio->setTimezone(new DateTimeZone($a['person_timezone']))->format('d/m H:i T')) ?> pour la personne</p>
        <?php endif; ?>
    </div>
    <form method="post" action="<?= e(url($root . $a['reference'] . '/')) ?>">
        <?= csrf_field() ?>
        <?php if ($erreur): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <div class="g-form-2col">
            <label class="g-form-row">Statut
                <select class="g-select" name="status">
                    <?php foreach (Appointment::STATUSES as $cle => [$label]): ?><option value="<?= e($cle) ?>"<?= $cle === $a['status'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php if ($canAssign): ?>
                <label class="g-form-row">Responsable
                    <select class="g-select" name="assigned_to">
                        <option value="">À attribuer</option>
                        <?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>"<?= (int) $member['id'] === (int) $a['assigned_to'] ? ' selected' : '' ?>><?= e($member['first_name'] . ' ' . $member['last_name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <label class="g-form-row">Début · heure de <?= e($villeRdv) ?><input class="g-input" name="scheduled_at" type="datetime-local" value="<?= e(Appointment::local($a['starts_at_utc'], $zoneRdv, 'Y-m-d\TH:i')) ?>"></label>
            <label class="g-form-row">Fin · heure de <?= e($villeRdv) ?><input class="g-input" name="ends_at" type="datetime-local" value="<?= e(Appointment::local($a['ends_at_utc'], $zoneRdv, 'Y-m-d\TH:i')) ?>"></label>
        </div>
        <div class="g-modal-actions">
            <?php if ($redacteur && $a['assigned_to'] && in_array($a['status'], ['confirme', 'honore'], true) && $a['starts_at_utc'] && $a['starts_at_utc'] <= gmdate('Y-m-d H:i:s')): ?>
                <a class="g-btn" href="<?= e(url($root . $a['reference'] . '/compte-rendu/')) ?>"><?= gestion_icone('chat', 15) ?> Compte rendu</a>
            <?php endif; ?>
            <button class="g-btn" type="button" data-modal-fermer>Fermer</button>
            <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Mettre à jour</button>
        </div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endforeach; ?>
