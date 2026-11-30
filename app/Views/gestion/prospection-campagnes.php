<?php
/**
 * Campagnes de prospection (/gestion/prospects/campagnes/), docs/plan-refonte-gestion-2.md, étape 7.
 *
 * @var list<array> $campagnes  Liste filtrée
 * @var list<array> $toutes
 * @var string $etat, $today
 * @var bool $manage
 * @var list<array> $agencies
 * @var array $me
 */
use App\Models\ProspectCatalog;

$root = '/gestion/prospects/campagnes/';
$etats = array_count_values(array_map(static fn (array $c): string => ProspectCatalog::etatCampagne($c, $today), $toutes));
$collectes = array_sum(array_map(static fn (array $c): int => (int) $c['collected'], $toutes));
$libelles = ['en-cours' => ['En cours', 'green'], 'a-venir' => ['À venir', 'blue'], 'terminee' => ['Terminée', 'grey']];
$erreur = errors()['campagne'] ?? null;
$admin = $me['role'] === 'admin';
?>
<div class="g-actions-page">
    <?php if ($manage): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-campagne" data-modal-valeurs="<?= e(json_encode(['id' => '', 'name' => '', 'end' => '', 'description' => '', 'target' => ''])) ?>"><?= gestion_icone('plus', 16) ?> Créer une campagne</button><?php endif; ?>
</div>

<section class="g-kpis" aria-label="Indicateurs des campagnes">
    <a class="g-kpi is-ok" href="<?= e(g_filtre($root, ['etat' => 'en-cours'])) ?>"<?= $etat === 'en-cours' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('flag') ?></span><strong><?= (int) ($etats['en-cours'] ?? 0) ?></strong><span class="g-kpi-label">En cours</span></a>
    <a class="g-kpi is-rdv" href="<?= e(g_filtre($root, ['etat' => 'a-venir'])) ?>"<?= $etat === 'a-venir' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('calendar') ?></span><strong><?= (int) ($etats['a-venir'] ?? 0) ?></strong><span class="g-kpi-label">À venir</span></a>
    <a class="g-kpi is-neutre" href="<?= e(g_filtre($root, ['etat' => 'terminees'])) ?>"<?= $etat === 'terminees' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= (int) ($etats['terminee'] ?? 0) ?></strong><span class="g-kpi-label">Terminées</span></a>
    <a class="g-kpi is-pro" href="<?= e(url($root)) ?>"<?= $etat === '' ? ' aria-current="true"' : '' ?>><span class="g-kpi-icon"><?= gestion_icone('users') ?></span><strong><?= $collectes ?></strong><span class="g-kpi-label">Prospects collectés</span></a>
</section>

<?php
// Étape 15 : liste en temps réel ; un clic sur une campagne ouvre sa fiche puis ses établissements, niveaux et prospects
$niveaux = App\Services\ProspectionExplorateur::niveaux($me, 'campagnes');
$niveaux['etablissements']['intertitre'] = 'Établissements touchés par la campagne';
$config = ['racine' => 'campagnes', 'contexte' => $etat !== '' ? ['etat' => $etat] : [], 'niveaux' => $niveaux];
if (ctype_digit((string) ($_GET['campagne'] ?? ''))) {
    $config['ouvrirNiveau'] = ['cle' => 'etablissements', 'contexte' => ['campagne' => (int) $_GET['campagne']], 'chemin' => ['Campagne'], 'id' => (int) $_GET['campagne']];
}
if (ctype_digit((string) ($_GET['fiche'] ?? ''))) {
    $config['ouvrirFiche'] = ['url' => url('/gestion/prospects/' . (int) $_GET['fiche'] . '/') . '?fragment=1&depuis=campagnes', 'chemin' => ['Fiche du prospect']];
}
?>
<section aria-label="Liste des campagnes">
    <?php partial('explorateur', ['config' => $config]); ?>
</section>

<?php if ($manage): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-campagne', 'titre' => 'Campagne de prospection', 'icone' => 'flag', 'taille' => 'large',
        'intro' => 'Une campagne regroupe la collecte de prospects sur une période (rentrée, salon, tournée des lycées…).', 'ouvert' => $erreur !== null]); ?>
    <form method="post" action="<?= e(url($root)) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e(old('id')) ?>">
        <?php if ($erreur): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <div class="g-form-2col">
            <label class="g-form-row g-wide">Nom <input class="g-input" name="name" maxlength="150" required value="<?= e(old('name')) ?>" placeholder="Terminales 2027 · Dakar"></label>
            <label class="g-form-row">Début <input class="g-input" type="date" name="start" required value="<?= e(old('start', $today)) ?>"></label>
            <label class="g-form-row">Fin (facultative) <input class="g-input" type="date" name="end" value="<?= e(old('end')) ?>"></label>
            <label class="g-form-row">Objectif de prospects (facultatif) <input class="g-input" name="target" inputmode="numeric" maxlength="6" value="<?= e(old('target')) ?>" placeholder="200"></label>
            <?php if ($admin && count($agencies) > 1): ?>
                <label class="g-form-row">Agence <select class="g-select" name="agency"><?php foreach ($agencies as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) $a['id'] === (int) $me['agency_id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></label>
            <?php else: ?><input type="hidden" name="agency" value="<?= (int) ($me['agency_id'] ?? ($agencies[0]['id'] ?? 0)) ?>"><?php endif; ?>
            <label class="g-form-row g-wide">Description <textarea class="g-input" name="description" rows="2" maxlength="500" placeholder="Public visé, lieux, équipe sur le terrain…"><?= e(old('description')) ?></textarea></label>
        </div>
        <div class="g-modal-actions">
            <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
            <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer la campagne</button>
        </div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
