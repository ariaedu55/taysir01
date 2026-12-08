<?php
/**
 * Finance d'un dossier (/gestion/dossiers/{ref}/finance/), docs/plan-refonte-gestion-2.md, étape 11 :
 * boutons en haut (devis, échéance, règlement, en modales), mini-cartes, échéancier avec état de chaque échéance,
 * historique des paiements avec reçus et annulations.
 *
 * @var array  $request
 * @var array  $finance  quote, installments, payments
 * @var string $paymentToken
 * @var array  $me
 */
use App\Models\Appointment;
use App\Models\CaseFinance;
use App\Models\RequestRequirement;

$ref = $request['reference'];
$action = url('/gestion/dossiers/' . $ref . '/finance/');
$quote = $finance['quote'];
$open = RequestRequirement::isOpen($request);
$errors = errors();
// Ouverte dans le panneau des soldes : les actions ramènent sur Soldes et échéances, finance du dossier rouverte
$retourChamp = !empty($fragment) ? '<input type="hidden" name="retour" value="' . e('/gestion/finance/?dossier=' . $ref) . '">' : '';
$erreur = $errors['finance'] ?? null;
$actionEnErreur = $erreur !== null ? old('action') : '';
$fcfa = static fn (int|string $m): string => number_format((int) $m, 0, ',', "\u{202F}") . "\u{00A0}FCFA";
$nombre = static fn (int|string $m): string => number_format((int) $m, 0, ',', "\u{202F}");
$today = (new DateTimeImmutable('now', Appointment::zone(isset($me['agency_id']) ? (int) $me['agency_id'] : null)))->format('Y-m-d');
$valides = array_values(array_filter($finance['payments'], static fn (array $p): bool => !$p['cancelled_at']));
$paye = array_sum(array_map(static fn (array $p): int => (int) $p['amount'], $valides));
$devis = (int) ($quote['amount'] ?? 0);
$solde = max(0, $devis - $paye);
$pct = $devis > 0 ? min(100, (int) round(100 * $paye / $devis)) : 0;

// Échéancier : les règlements couvrent les échéances dans l'ordre des dates
$cumul = 0;
$echu = 0;
$prochaine = null;
$echeances = [];
foreach ($finance['installments'] as $i) {
    $avant = $cumul;
    $cumul += (int) $i['amount'];
    if ($i['due_date'] <= $today) {
        $echu += (int) $i['amount'];
    }
    $etat = $cumul <= $paye ? 'payee' : ($avant < $paye ? 'partielle' : ($i['due_date'] < $today ? 'retard' : 'a-venir'));
    if ($etat === 'partielle' && $i['due_date'] < $today) {
        $etat = 'partielle-retard';
    }
    if ($prochaine === null && in_array($etat, ['a-venir', 'partielle'], true) && $i['due_date'] >= $today) {
        $prochaine = $i + ['reste' => $cumul - max($paye, $avant)];
    }
    $echeances[] = $i + ['etat' => $etat, 'cumul' => $cumul, 'reste' => max(0, $cumul - max($paye, $avant))];
}
$retard = max(0, $echu - $paye);
$etats = [
    'payee' => ['Payée', 'green'], 'partielle' => ['Partiellement payée', 'amber'], 'partielle-retard' => ['Partielle · en retard', 'urgent'],
    'retard' => ['En retard', 'urgent'], 'a-venir' => ['À venir', 'blue'],
];
?>
<div class="g-actions-page">
    <a class="g-btn" href="<?= e(url('/gestion/dossiers/' . $ref . '/')) ?>"><?= gestion_icone('collapse', 15) ?> Dossier <?= e($ref) ?></a>
    <span class="g-espace"></span>
    <?php if ($open && !$finance['payments']): ?><button class="g-btn<?= $quote ? '' : ' g-btn-primary' ?>" type="button" data-modal="modale-devis"><?= gestion_icone('doc', 16) ?> <?= $quote ? 'Modifier le devis' : 'Établir le devis' ?></button><?php endif; ?>
    <?php if ($open && $quote): ?><button class="g-btn" type="button" data-modal="modale-echeance"><?= gestion_icone('calendar', 16) ?> Ajouter une échéance</button><?php endif; ?>
    <?php if ($quote && ($open || $solde > 0)): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-reglement"><?= gestion_icone('wallet', 16) ?> Enregistrer un règlement</button><?php endif; ?>
</div>
<?php if ($erreur && $actionEnErreur === ''): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>

<header class="g-card g-fiche-tete">
    <span class="g-avatar is-num is-fin g-fiche-avatar" aria-hidden="true"><?= gestion_icone('wallet', 22) ?></span>
    <div>
        <h2><?= e($request['first_name'] . ' ' . $request['last_name']) ?> <?= g_badge(App\Models\ServiceRequest::statusLabel($request['status'], true), App\Models\ServiceRequest::statusTone($request['status'])) ?></h2>
        <p class="g-muted"><?= e($ref) ?> · <?= e($quote['title'] ?? 'Aucun devis établi') ?></p>
    </div>
    <?php if ($quote): ?>
        <div class="g-finance-jauge" aria-label="Part réglée du devis">
            <div class="g-progression<?= $pct >= 100 ? ' is-ok' : '' ?>"><span><span style="width: <?= $pct ?>%"></span></span><small><?= $pct ?> % réglé</small></div>
        </div>
    <?php endif; ?>
</header>

<section class="g-kpis" aria-label="Situation financière du dossier">
    <div class="g-kpi is-rdv"><span class="g-kpi-icon"><?= gestion_icone('doc') ?></span><strong><?= e($nombre($devis)) ?></strong><span class="g-kpi-label">Devis (FCFA)</span></div>
    <div class="g-kpi is-ok"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= e($nombre($paye)) ?></strong><span class="g-kpi-label">Encaissé (FCFA) · <?= count($valides) ?> règlement<?= count($valides) > 1 ? 's' : '' ?></span></div>
    <div class="g-kpi is-ech"><span class="g-kpi-icon"><?= gestion_icone('clock') ?></span><strong><?= e($nombre($solde)) ?></strong><span class="g-kpi-label">Reste à encaisser (FCFA)</span></div>
    <div class="g-kpi is-<?= $retard > 0 ? 'urgent' : 'neutre' ?>"><span class="g-kpi-icon"><?= gestion_icone('alert') ?></span><strong><?= e($nombre($retard)) ?></strong><span class="g-kpi-label">En retard (FCFA)</span></div>
    <div class="g-kpi is-ori"><span class="g-kpi-icon"><?= gestion_icone('calendar') ?></span><strong><?= $prochaine ? e(date('d/m/Y', strtotime($prochaine['due_date']))) : '—' ?></strong><span class="g-kpi-label"><?= $prochaine ? 'Prochaine échéance · ' . e($fcfa($prochaine['reste'])) : 'Aucune échéance à venir' ?></span></div>
</section>

<div class="g-grid g-grid-egal">
    <section aria-labelledby="echeancier">
        <div class="g-section-titre"><h2 id="echeancier"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('calendar', 18) ?></span>Échéancier</h2><span class="g-count"><?= count($echeances) ?></span></div>
        <div class="g-table-wrap">
            <?php if ($echeances === []): ?>
                <p class="g-table-vide"><?= $quote ? 'Aucune échéance : ajoutez-en pour suivre les dates de paiement et déclencher les rappels.' : 'Établissez d’abord le devis.' ?></p>
            <?php else: ?>
                <table class="g-table">
                    <thead><tr><th>Échéance</th><th class="is-num">Montant</th><th class="is-num">Reste</th><th>État</th></tr></thead>
                    <tbody>
                        <?php foreach ($echeances as $n => $i): [$libelle, $ton] = $etats[$i['etat']]; ?>
                            <tr>
                                <td class="g-cell-main"><strong><?= e(date('d/m/Y', strtotime($i['due_date']))) ?></strong><small>Échéance <?= $n + 1 ?> sur <?= count($echeances) ?></small></td>
                                <td class="is-num" data-label="Montant"><?= e($fcfa($i['amount'])) ?></td>
                                <td class="is-num" data-label="Reste"><?= $i['etat'] === 'payee' ? '—' : e($fcfa(min((int) $i['amount'], $i['reste']))) ?></td>
                                <td data-label="État"><?= g_badge($libelle, $ton) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

    <section aria-labelledby="historique-paiements">
        <div class="g-section-titre"><h2 id="historique-paiements"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('receipt', 18) ?></span>Historique des paiements</h2><span class="g-count"><?= count($finance['payments']) ?></span></div>
        <div class="g-table-wrap">
            <?php if ($finance['payments'] === []): ?>
                <p class="g-table-vide">Aucun règlement enregistré.</p>
            <?php else: ?>
                <table class="g-table">
                    <thead><tr><th>Date</th><th class="is-num">Montant</th><th>Mode</th><th>Reçu</th><th>Saisi par</th></tr></thead>
                    <tbody>
                        <?php foreach ($finance['payments'] as $p): ?>
                            <tr class="<?= $p['cancelled_at'] ? 'is-annule' : '' ?>" data-href="<?= e(url('/gestion/dossiers/' . $ref . '/finance/recus/' . $p['receipt'] . '/')) ?>">
                                <td class="g-cell-main"><strong><?= e(date('d/m/Y', strtotime($p['received_on']))) ?></strong><?php if ($p['cancelled_at']): ?><small>Annulé · <?= e($p['reason']) ?></small><?php endif; ?></td>
                                <td class="is-num" data-label="Montant"><strong><?= e($fcfa($p['amount'])) ?></strong></td>
                                <td data-label="Mode"><?= e(CaseFinance::METHODS[$p['method']] ?? $p['method']) ?></td>
                                <td data-label="Reçu"><span class="g-cell-ligne"><?= e($p['receipt']) ?></span><?= $p['cancelled_at'] ? g_badge('Annulé', 'grey') : '' ?></td>
                                <td data-label="Saisi par">
                                    <?= e($p['recorded_name'] ?: '—') ?>
                                    <?php if ($me['role'] === 'admin' && !$p['cancelled_at']): ?>
                                        <button class="g-btn g-btn-sm g-btn-danger g-ligne-action" type="button" data-modal="modale-annulation" data-modal-valeurs="<?= e(json_encode(['receipt' => $p['receipt']])) ?>">Annuler</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <p class="g-muted g-finance-note">Un clic sur une ligne ouvre le reçu PDF. Une annulation garde la trace du règlement et de son motif.</p>
    </section>
</div>

<?php if ($open && !$finance['payments']): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-devis', 'titre' => $quote ? 'Modifier le devis' : 'Établir le devis', 'icone' => 'doc', 'intro' => 'Montant total convenu avec le client pour ce dossier. Il ne se modifie plus après le premier règlement.', 'ouvert' => $actionEnErreur === 'quote']); ?>
    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?><?= $retourChamp ?><input type="hidden" name="action" value="quote">
        <?php if ($actionEnErreur === 'quote'): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <label class="g-form-row">Intitulé <input class="g-input" name="title" maxlength="190" required value="<?= e(old('title', $quote['title'] ?? '')) ?>" placeholder="Accompagnement admission France"></label>
        <label class="g-form-row">Montant en FCFA <input class="g-input" name="amount" type="number" min="1" max="1000000000" required value="<?= e(old('amount', (string) ($quote['amount'] ?? ''))) ?>"></label>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Annuler</button><button class="g-btn g-btn-success"><?= gestion_icone('check', 15) ?> Enregistrer le devis</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>

<?php if ($open && $quote): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-echeance', 'titre' => 'Ajouter une échéance', 'icone' => 'calendar', 'intro' => 'Le client et le comptable sont prévenus trois jours avant, puis en cas de retard.', 'ouvert' => $actionEnErreur === 'installment']); ?>
    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?><?= $retourChamp ?><input type="hidden" name="action" value="installment">
        <?php if ($actionEnErreur === 'installment'): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <div class="g-form-2col">
            <label class="g-form-row">Date <input class="g-input" name="date" type="date" required value="<?= e(old('date')) ?>"></label>
            <label class="g-form-row">Montant en FCFA <input class="g-input" name="amount" type="number" min="1" max="1000000000" required value="<?= e(old('amount', $solde > 0 ? (string) $solde : '')) ?>"></label>
        </div>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Annuler</button><button class="g-btn g-btn-success"><?= gestion_icone('check', 15) ?> Enregistrer l’échéance</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>

<?php if ($quote && ($open || $solde > 0)): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-reglement', 'titre' => 'Enregistrer un règlement', 'icone' => 'wallet', 'intro' => 'Un reçu numéroté est créé et le client est prévenu.', 'ouvert' => $actionEnErreur === 'payment']); ?>
    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?><?= $retourChamp ?><input type="hidden" name="action" value="payment">
        <input type="hidden" name="form_token" value="<?= e($paymentToken) ?>">
        <?php if ($actionEnErreur === 'payment'): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <div class="g-form-2col">
            <label class="g-form-row">Date de réception <input class="g-input" name="date" type="date" max="<?= e($today) ?>" required value="<?= e(old('date', $today)) ?>"></label>
            <label class="g-form-row">Montant en FCFA <input class="g-input" name="amount" type="number" min="1" max="1000000000" required value="<?= e(old('amount', $retard > 0 ? (string) $retard : ($prochaine ? (string) $prochaine['reste'] : ($solde > 0 ? (string) $solde : '')))) ?>"></label>
            <label class="g-form-row g-wide">Mode <select class="g-select" name="method"><?php foreach (CaseFinance::METHODS as $key => $label): ?><option value="<?= e($key) ?>"<?= old('method') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        </div>
        <p class="g-muted">Reste à encaisser : <strong><?= e($fcfa($solde)) ?></strong><?= $retard > 0 ? ' · dont ' . e($fcfa($retard)) . ' en retard' : '' ?>.</p>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Annuler</button><button class="g-btn g-btn-success"><?= gestion_icone('check', 15) ?> Enregistrer le règlement</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>

<?php if ($me['role'] === 'admin' && $valides !== []): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-annulation', 'titre' => 'Annuler un règlement', 'icone' => 'alert', 'intro' => 'Le règlement reste visible dans l’historique, barré, avec le motif. Cette action est inscrite au journal.', 'ouvert' => $actionEnErreur === 'cancel']); ?>
    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?><?= $retourChamp ?><input type="hidden" name="action" value="cancel">
        <?php if ($actionEnErreur === 'cancel'): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <label class="g-form-row">Reçu <select class="g-select" name="receipt"><?php foreach ($valides as $p): ?><option value="<?= e($p['receipt']) ?>"<?= old('receipt') === $p['receipt'] ? ' selected' : '' ?>><?= e($p['receipt'] . ' · ' . $fcfa($p['amount']) . ' · ' . date('d/m/Y', strtotime($p['received_on']))) ?></option><?php endforeach; ?></select></label>
        <label class="g-form-row">Motif de l’annulation <input class="g-input" name="reason" maxlength="500" required value="<?= e(old('reason')) ?>" placeholder="Chèque rejeté, erreur de saisie…"></label>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Retour</button><button class="g-btn g-btn-danger"><?= gestion_icone('alert', 15) ?> Confirmer l’annulation</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
