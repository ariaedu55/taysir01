<?php
/**
 * Fiche prospect (/gestion/prospects/{id}/), en page ou dans un panneau de l'explorateur (?fragment=1),
 * docs/plan-refonte-gestion-3.md, étape 15 : identité, élève et parent, contexte de collecte, suivi, rendez-vous, actions.
 *
 * @var array $row, $events, $appointments
 * @var bool $canTrack
 * @var string $today
 * @var bool|null $fragment
 */
use App\Models\Appointment;
use App\Models\Prospect;

$root = '/gestion/prospects/';
$action = url($root . $row['id'] . '/');
$status = Prospect::STATES[$row['state']];
$tons = ['nouveau' => 'blue', 'contacte' => 'amber', 'interesse' => 'green', 'a-rappeler' => 'amber', 'non-interesse' => 'grey', 'transmis' => 'green'];
$activeAppointment = array_find($appointments, static fn (array $appointment): bool => $appointment['status'] === 'demande'
    || ($appointment['status'] === 'confirme' && $appointment['ends_at_utc'] >= gmdate('Y-m-d H:i:s')));
// Ouverte depuis l'explorateur : les actions ramènent sur la page d'origine, fiche rouverte
$depuis = in_array($_GET['depuis'] ?? '', ['etablissements', 'campagnes'], true) ? $_GET['depuis'] . '/' : '';
$retour = !empty($fragment) ? $root . $depuis . '?fiche=' . (int) $row['id'] : '';
$tel = static fn (?string $n): string => $n ? '<a href="tel:' . e($n) . '">' . e($n) . '</a> <a class="g-wa" href="https://wa.me/' . e(ltrim($n, '+')) . '" target="_blank" rel="noopener" aria-label="WhatsApp">WhatsApp</a>' : '<span class="g-muted">—</span>';
?>
<?php if (empty($fragment)): ?>
    <div class="g-actions-page">
        <a class="g-btn" href="<?= e(url($root)) ?>"><?= gestion_icone('collapse', 15) ?> Prospects</a>
        <?php if ($me['role'] === 'admin'): ?><a class="g-btn" href="<?= e(url('/gestion/personnes/' . $row['person_id'] . '/')) ?>"><?= gestion_icone('user', 15) ?> Fiche client</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($error = errors()['prospection'] ?? null): ?><p class="g-field-error" role="alert"><?= e($error) ?></p><?php endif; ?>

<div class="g-fiche-prospect">
    <header class="g-card g-fiche-tete">
        <span class="g-avatar is-num is-pro g-fiche-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($row['first_name'], 0, 1) . mb_substr($row['last_name'], 0, 1))) ?></span>
        <div>
            <h2><?= e($row['first_name'] . ' ' . $row['last_name']) ?> <?= g_badge($status, $tons[$row['state']] ?? 'grey') ?></h2>
            <p class="g-muted"><?= e($row['level']) ?> · <?= e($row['school']) ?> · campagne <?= e($row['campaign']) ?></p>
        </div>
        <?php if (!empty($fragment) && $me['role'] === 'admin'): ?><a class="g-btn g-btn-sm" href="<?= e(url('/gestion/personnes/' . $row['person_id'] . '/')) ?>"><?= gestion_icone('user', 14) ?> Fiche client</a><?php endif; ?>
    </header>

    <div class="g-fiche-blocs">
        <section class="g-card" aria-label="Élève">
            <h3 class="g-bloc-titre"><span class="g-head-icon is-rdv"><?= gestion_icone('user', 16) ?></span>Élève</h3>
            <dl class="g-dl-net">
                <div><dt>Téléphone</dt><dd><?= $tel($row['phone']) ?></dd></div>
                <div><dt>E-mail</dt><dd><?= $row['email'] ? '<a href="mailto:' . e($row['email']) . '">' . e($row['email']) . '</a>' : '<span class="g-muted">—</span>' ?></dd></div>
                <div><dt>Niveau</dt><dd><?= e($row['level']) ?></dd></div>
            </dl>
        </section>
        <section class="g-card" aria-label="Parent">
            <h3 class="g-bloc-titre"><span class="g-head-icon is-ori"><?= gestion_icone('users', 16) ?></span>Parent</h3>
            <dl class="g-dl-net">
                <div><dt>Nom</dt><dd><?= e($row['parent_name'] ?? '') ?: '<span class="g-muted">—</span>' ?></dd></div>
                <div><dt>Téléphone</dt><dd><?= $tel($row['parent_phone'] ?? null) ?></dd></div>
            </dl>
        </section>
        <section class="g-card" aria-label="Collecte et suivi">
            <h3 class="g-bloc-titre"><span class="g-head-icon is-pro"><?= gestion_icone('flag', 16) ?></span>Collecte et suivi</h3>
            <dl class="g-dl-net">
                <div><dt>Campagne</dt><dd><?= e($row['campaign']) ?></dd></div>
                <div><dt>Établissement</dt><dd><?= e($row['school']) ?></dd></div>
                <div><dt>Agence</dt><dd><?= e($row['agency']) ?></dd></div>
                <div><dt>Commerciale</dt><dd><?= e($row['assignee'] ?? 'Non attribué') ?></dd></div>
                <div><dt>Relance</dt><dd><?= $row['follow_up_on'] ? e(g_date($row['follow_up_on'])) : '<span class="g-muted">—</span>' ?></dd></div>
                <div><dt>Collecté le</dt><dd><?= e(g_date($row['created_at'])) ?></dd></div>
            </dl>
        </section>
    </div>

    <div class="g-grid g-grid-egal">
        <div class="g-grid">
            <section class="g-card" aria-labelledby="prospect-history">
                <h3 class="g-bloc-titre" id="prospect-history"><span class="g-head-icon is-neutre"><?= gestion_icone('clock', 16) ?></span>Historique du suivi</h3>
                <?php if (!$events): ?><p class="g-empty">Aucune action de suivi enregistrée.</p><?php else: ?>
                    <ol class="g-chrono"><?php foreach ($events as $event): ?>
                        <li><strong><?= e($event['author']) ?></strong> <small class="g-muted"><?= e(g_date($event['created_at'], true)) ?></small><p><?= e($event['detail']) ?></p></li>
                    <?php endforeach; ?></ol>
                <?php endif; ?>
            </section>
            <section class="g-card" aria-labelledby="prospect-appointments">
                <h3 class="g-bloc-titre" id="prospect-appointments"><span class="g-head-icon is-rdv"><?= gestion_icone('calendar', 16) ?></span>Rendez-vous</h3>
                <?php if (!$appointments): ?><p class="g-empty">Aucun rendez-vous proposé.</p><?php else: ?>
                    <ul class="g-liste-simple"><?php foreach ($appointments as $appointment): ?>
                        <li><span><strong><?= e($appointment['reference']) ?></strong><small><?= e($appointment['starts_at_utc'] ? Appointment::local($appointment['starts_at_utc'], Appointment::zone((int) $appointment['agency_id']), 'd/m/Y H:i') : g_date($appointment['preferred_date']) . ' · ' . ($appointment['preferred_slot'] === 'matin' ? 'Matin' : 'Après-midi')) ?></small></span><?= g_badge(Appointment::statusLabel($appointment['status']), Appointment::statusTone($appointment['status'])) ?></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
            </section>
        </div>
        <?php if ($canTrack): ?><div class="g-grid">
            <form class="g-card" method="post" action="<?= e($action) ?>">
                <h3 class="g-bloc-titre"><span class="g-head-icon is-ok"><?= gestion_icone('phone', 16) ?></span>Enregistrer un appel</h3>
                <?= csrf_field() ?><input type="hidden" name="action" value="appel"><?php if ($retour): ?><input type="hidden" name="retour" value="<?= e($retour) ?>"><?php endif; ?>
                <div class="g-form-2col">
                    <label class="g-form-row">Résultat <select class="g-select" name="state" required><option value="">Choisir un résultat</option>
                        <?php foreach (Prospect::CALLS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
                    </select></label>
                    <label class="g-form-row">Relance si « À rappeler » <input class="g-input" name="follow_up" type="date" min="<?= e($today) ?>"></label>
                    <label class="g-form-row g-wide">Note interne (facultative) <textarea class="g-input" name="note" rows="2" maxlength="1500"></textarea></label>
                </div>
                <div class="g-modal-actions"><button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer l’appel</button></div>
            </form>
            <form class="g-card" method="post" action="<?= e($action) ?>">
                <h3 class="g-bloc-titre"><span class="g-head-icon is-rdv"><?= gestion_icone('calendar', 16) ?></span><?= $activeAppointment ? 'Transmettre le prospect' : 'Proposer un rendez-vous' ?></h3>
                <?= csrf_field() ?><?php if ($retour): ?><input type="hidden" name="retour" value="<?= e($retour) ?>"><?php endif; ?>
                <?php if ($activeAppointment): ?>
                    <p class="g-muted">Le rendez-vous <?= e($activeAppointment['reference']) ?> est déjà dans l’agenda. Transmettre la fiche clôture le suivi commercial.</p>
                    <div class="g-modal-actions"><button class="g-btn g-btn-success" name="action" value="transmission" type="submit">Transmettre à l’accueil</button></div>
                <?php else: ?>
                    <div class="g-form-2col">
                        <label class="g-form-row">Jour souhaité <input class="g-input" name="date" type="date" min="<?= e($today) ?>" required></label>
                        <label class="g-form-row">Plage <select class="g-select" name="slot"><option value="matin">Matin</option><option value="apres-midi">Après-midi</option></select></label>
                        <label class="g-form-row g-wide">Mode <select class="g-select" name="mode">
                            <?php foreach (Prospect::MODES as $mode): ?><option value="<?= e($mode) ?>"><?= e(Appointment::MODES[$mode]) ?></option><?php endforeach; ?>
                        </select></label>
                    </div>
                    <p class="g-muted">L’accueil confirme le rendez-vous. Transmettre la fiche clôture le suivi commercial.</p>
                    <div class="g-modal-actions">
                        <button class="g-btn g-btn-primary" name="action" value="rendez-vous" type="submit">Proposer</button>
                        <button class="g-btn g-btn-success" name="action" value="transmission" type="submit">Transmettre à l’accueil</button>
                    </div>
                <?php endif; ?>
            </form>
        </div><?php endif; ?>
    </div>
</div>
