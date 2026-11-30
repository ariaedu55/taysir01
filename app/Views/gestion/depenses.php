<?php
/**
 * Dépenses (/gestion/depenses/), docs/plan-refonte-gestion-4.md, étape 22 : saisie en modale, mini-cartes
 * (mois, mois précédent, année, résultat du mois), répartition par catégorie, liste dans l'explorateur.
 *
 * @var array  $indicateurs
 * @var string $today
 */
use App\Models\CaseFinance;
use App\Models\Expense;

$errors = errors();
$n = static fn (int $m): string => number_format($m, 0, ',', "\u{202F}");
$resultat = $indicateurs['encaisse'] - $indicateurs['mois'];
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$libelleMois = $moisFr[(int) substr($today, 5, 2) - 1] . ' ' . substr($today, 0, 4);
$categorie = isset(Expense::CATEGORIES[$_GET['categorie'] ?? '']) ? (string) $_GET['categorie'] : '';
$config = [
    'racine' => 'depenses',
    'contexte' => $categorie !== '' ? ['categorie' => $categorie] : [],
    'niveaux' => ['depenses' => [
        'titre' => 'Dépenses', 'source' => url('/gestion/api/finance/depenses'), 'recherche' => 'Motif, personne concernée ou dossier', 'vide' => 'Aucune dépense enregistrée.',
        'colonnes' => [
            ['cle' => 'depense', 'libelle' => 'Dépense', 'type' => 'perso'],
            ['cle' => 'date', 'libelle' => 'Date', 'type' => 'texte'],
            ['cle' => 'montant', 'libelle' => 'Montant', 'type' => 'texte'],
            ['cle' => 'etat', 'libelle' => 'État', 'type' => 'badge'],
        ],
        'fiche' => url('/gestion/depenses/{id}/') . '?fragment=1',
    ]],
    'icones' => App\Services\ProspectionExplorateur::icones() + ['receipt' => gestion_icone('receipt', 18)],
];
if (ctype_digit((string) ($_GET['fiche'] ?? ''))) {
    $config['ouvrirFiche'] = ['url' => url('/gestion/depenses/' . (int) $_GET['fiche'] . '/') . '?fragment=1', 'chemin' => ['Dépense']];
}
$max = max([1, ...array_map('intval', $indicateurs['parCategorie'])]);
?>
<div class="g-actions-page">
    <button class="g-btn g-btn-primary" type="button" data-modal="modale-depense"><?= gestion_icone('plus', 16) ?> Ajouter une dépense</button>
    <a class="g-btn" href="<?= e(url('/gestion/finance/')) ?>"><?= gestion_icone('wallet', 16) ?> Soldes et échéances</a>
</div>

<section class="g-kpis" aria-label="Dépenses">
    <div class="g-kpi is-ech"><span class="g-kpi-icon"><?= gestion_icone('receipt') ?></span><strong><?= e($n($indicateurs['mois'])) ?></strong><span class="g-kpi-label">Dépensé en <?= e($libelleMois) ?> (FCFA) · <?= (int) $indicateurs['nombre'] ?> dépense<?= $indicateurs['nombre'] > 1 ? 's' : '' ?></span></div>
    <div class="g-kpi is-neutre"><span class="g-kpi-icon"><?= gestion_icone('clock') ?></span><strong><?= e($n($indicateurs['precedent'])) ?></strong><span class="g-kpi-label">Mois précédent (FCFA)</span></div>
    <div class="g-kpi is-rdv"><span class="g-kpi-icon"><?= gestion_icone('chart') ?></span><strong><?= e($n($indicateurs['annee'])) ?></strong><span class="g-kpi-label">Depuis janvier (FCFA)</span></div>
    <div class="g-kpi is-ok"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= e($n($indicateurs['encaisse'])) ?></strong><span class="g-kpi-label">Encaissé ce mois (FCFA)</span></div>
    <div class="g-kpi is-<?= $resultat >= 0 ? 'ok' : 'urgent' ?>"><span class="g-kpi-icon"><?= gestion_icone($resultat >= 0 ? 'chart' : 'alert') ?></span><strong><?= $resultat < 0 ? '−' : '' ?><?= e($n(abs($resultat))) ?></strong><span class="g-kpi-label">Résultat du mois (FCFA)</span></div>
</section>
<?php if ($erreur = $errors['annulation'] ?? null): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>

<div class="g-depenses">
    <section aria-labelledby="liste-depenses">
        <div class="g-section-titre"><h2 id="liste-depenses"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('queue', 18) ?></span>Toutes les dépenses<?= $categorie !== '' ? ' · ' . e(Expense::CATEGORIES[$categorie]) : '' ?></h2><?php if ($categorie !== ''): ?><a class="g-btn g-btn-sm" href="<?= e(url('/gestion/depenses/')) ?>">Toutes les catégories</a><?php endif; ?></div>
        <?php partial('explorateur', ['config' => $config]); ?>
    </section>
    <aside class="g-card" aria-labelledby="repartition">
        <h3 class="g-bloc-titre" id="repartition"><span class="g-head-icon is-fin"><?= gestion_icone('chart', 16) ?></span>Répartition de <?= e($libelleMois) ?></h3>
        <?php if ($indicateurs['parCategorie'] === []): ?><p class="g-empty">Aucune dépense ce mois-ci.</p><?php else: ?>
            <ul class="g-repartition">
                <?php foreach ($indicateurs['parCategorie'] as $cle => $total): ?>
                    <li><a href="<?= e(g_filtre('/gestion/depenses/', ['categorie' => $cle])) ?>">
                        <span><?= e(Expense::CATEGORIES[$cle] ?? $cle) ?></span><strong><?= e($n((int) $total)) ?></strong>
                        <span class="g-repartition-barre"><span style="width: <?= (int) round(100 * (int) $total / $max) ?>%"></span></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

<?php partial('g-modal-debut', ['id' => 'modale-depense', 'titre' => 'Ajouter une dépense', 'icone' => 'receipt', 'taille' => 'large',
    'intro' => 'Une dépense enregistrée ne se supprime pas : en cas d’erreur, elle s’annule avec un motif.', 'ouvert' => isset($errors['depense'])]); ?>
<form method="post" action="<?= e(url('/gestion/depenses/')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['depense'])): ?><p class="g-field-error" role="alert"><?= e($errors['depense']) ?></p><?php endif; ?>
    <div class="g-form-2col">
        <label class="g-form-row g-wide">Motif <input class="g-input" name="label" maxlength="190" required value="<?= e(old('label')) ?>" placeholder="Loyer de novembre, frais de visa d’un client…"></label>
        <label class="g-form-row">Catégorie <select class="g-select" name="category" required><option value="">Choisir…</option><?php foreach (Expense::CATEGORIES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('category') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select></label>
        <label class="g-form-row">Montant en FCFA <input class="g-input" name="amount" type="number" min="1" max="1000000000" required value="<?= e(old('amount')) ?>"></label>
        <label class="g-form-row">Date <input class="g-input" name="date" type="date" max="<?= e($today) ?>" required value="<?= e(old('date', $today)) ?>"></label>
        <label class="g-form-row">Mode de paiement <select class="g-select" name="method"><option value="">Non précisé</option><?php foreach (CaseFinance::METHODS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('method') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select></label>
        <label class="g-form-row">Personne concernée (facultatif) <input class="g-input" name="beneficiary" maxlength="150" value="<?= e(old('beneficiary')) ?>" placeholder="Fournisseur, employé, client…"></label>
        <label class="g-form-row">Dossier lié (facultatif) <input class="g-input" name="reference" maxlength="30" value="<?= e(old('reference')) ?>" placeholder="TAY-2026-000123" spellcheck="false"></label>
        <label class="g-form-row g-wide">Notes (facultatif) <textarea class="g-input" name="notes" rows="2" maxlength="500"><?= e(old('notes')) ?></textarea></label>
    </div>
    <div class="g-modal-actions">
        <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
        <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer la dépense</button>
    </div>
</form>
<?php partial('g-modal-fin'); ?>
