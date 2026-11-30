<?php
/**
 * Fiche d'une dépense (/gestion/depenses/{id}/, en panneau avec ?fragment=1), docs/plan-refonte-gestion-4.md, étape 22.
 *
 * @var array $depense
 */
use App\Models\CaseFinance;
use App\Models\Expense;

$annulee = $depense['cancelled_at'] !== null;
$id = (int) $depense['id'];
?>
<header class="g-card g-fiche-tete">
    <span class="g-avatar is-num is-<?= $annulee ? 'neutre' : 'fin' ?> g-fiche-avatar" aria-hidden="true"><?= gestion_icone('receipt', 22) ?></span>
    <div>
        <h2><?= e($depense['label']) ?> <?= $annulee ? g_badge('Annulée', 'grey') : g_badge('Enregistrée', 'green') ?></h2>
        <p class="g-muted"><?= e(Expense::CATEGORIES[$depense['category']] ?? $depense['category']) ?> · <?= e(date('d/m/Y', strtotime($depense['spent_on']))) ?> · agence <?= e($depense['agency']) ?></p>
    </div>
    <p class="g-depense-montant<?= $annulee ? ' is-annule' : '' ?>"><?= e(number_format((int) $depense['amount'], 0, ',', "\u{202F}")) ?>&nbsp;FCFA</p>
</header>

<div class="g-fiche-blocs">
    <section class="g-card" aria-label="Paiement">
        <h3 class="g-bloc-titre"><span class="g-head-icon is-fin"><?= gestion_icone('wallet', 16) ?></span>Paiement</h3>
        <dl class="g-dl-net">
            <div><dt>Mode</dt><dd><?= e(CaseFinance::METHODS[$depense['method'] ?? ''] ?? 'Non précisé') ?></dd></div>
            <div><dt>Personne concernée</dt><dd><?= e($depense['beneficiary'] ?: '—') ?></dd></div>
            <div><dt>Dossier lié</dt><dd><?= $depense['reference'] ? '<a href="' . e(url('/gestion/dossiers/' . $depense['reference'] . '/')) . '">' . e($depense['reference']) . '</a>' : '—' ?></dd></div>
        </dl>
    </section>
    <section class="g-card" aria-label="Traçabilité">
        <h3 class="g-bloc-titre"><span class="g-head-icon is-neutre"><?= gestion_icone('lock', 16) ?></span>Traçabilité</h3>
        <dl class="g-dl-net">
            <div><dt>Saisie par</dt><dd><?= e($depense['author']) ?></dd></div>
            <div><dt>Le</dt><dd><?= e(g_date($depense['created_at'], true)) ?></dd></div>
            <?php if ($annulee): ?>
                <div><dt>Annulée par</dt><dd><?= e($depense['canceller'] ?? '—') ?>, <?= e(g_date($depense['cancelled_at'], true)) ?></dd></div>
                <div><dt>Motif</dt><dd><?= e($depense['cancel_reason']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>
    <section class="g-card" aria-label="Notes">
        <h3 class="g-bloc-titre"><span class="g-head-icon is-rdv"><?= gestion_icone('doc', 16) ?></span>Notes</h3>
        <p class="g-muted"><?= $depense['notes'] ? nl2br(e($depense['notes'])) : 'Aucune note.' ?></p>
        <?php if (!$annulee): ?><button class="g-btn g-btn-danger g-btn-sm" type="button" data-modal="modale-annuler-<?= $id ?>"><?= gestion_icone('alert', 14) ?> Annuler la dépense</button><?php endif; ?>
    </section>
</div>

<?php if (!$annulee): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-annuler-' . $id, 'titre' => 'Annuler la dépense', 'icone' => 'alert', 'intro' => 'La dépense reste visible dans la liste, marquée « Annulée », avec le motif. Cette action est inscrite au journal.']); ?>
    <form method="post" action="<?= e(url('/gestion/depenses/' . $id . '/annuler/')) ?>">
        <?= csrf_field() ?>
        <label class="g-form-row">Motif de l’annulation <input class="g-input" name="reason" maxlength="300" required placeholder="Saisie en double, erreur de montant…"></label>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Retour</button><button class="g-btn g-btn-danger"><?= gestion_icone('alert', 15) ?> Confirmer l’annulation</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
