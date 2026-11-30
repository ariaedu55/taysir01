<?php
/**
 * Fiche d'une campagne (en-tête de l'explorateur, ?fragment=1), docs/plan-refonte-gestion-3.md, étape 15 :
 * période, état, objectif, indicateurs et modification en modale.
 *
 * @var array $campagne  ligne de ProspectCatalog::campaigns()
 * @var string $today
 * @var bool $manage
 * @var list<array> $agencies
 * @var array $me
 */
use App\Models\ProspectCatalog;

$etats = ['en-cours' => ['En cours', 'green'], 'a-venir' => ['À venir', 'blue'], 'terminee' => ['Terminée', 'grey']];
[$libelle, $ton] = $etats[ProspectCatalog::etatCampagne($campagne, $today)];
$objectif = (int) ($campagne['target'] ?? 0);
$pct = $objectif > 0 ? min(100, (int) round(100 * (int) $campagne['collected'] / $objectif)) : null;
$id = (int) $campagne['id'];
?>
<header class="g-card g-fiche-tete">
    <span class="g-avatar is-num is-ok g-fiche-avatar" aria-hidden="true"><?= gestion_icone('flag', 22) ?></span>
    <div>
        <h2><?= e($campagne['name']) ?> <?= g_badge($libelle, $ton) ?></h2>
        <p class="g-muted">Du <?= e(g_date($campagne['starts_on'])) ?><?= $campagne['ends_on'] ? ' au ' . e(g_date($campagne['ends_on'])) : ', sans date de fin' ?> · agence <?= e($campagne['agency']) ?></p>
    </div>
    <?php if ($pct !== null): ?>
        <div class="g-finance-jauge"><div class="g-progression<?= $pct >= 100 ? ' is-ok' : '' ?>"><span><span style="width: <?= $pct ?>%"></span></span><small><?= (int) $campagne['collected'] ?> / <?= $objectif ?> prospects</small></div></div>
    <?php endif; ?>
    <?php if ($manage): ?><button class="g-btn g-btn-sm g-btn-primary g-fiche-modifier" type="button" data-modal="modale-campagne-<?= $id ?>"><?= gestion_icone('doc', 14) ?> Modifier</button><?php endif; ?>
    <?php if ($campagne['description']): ?><p class="g-quote g-fiche-notes"><?= nl2br(e($campagne['description'])) ?></p><?php endif; ?>
</header>
<section class="g-kpis" aria-label="Indicateurs de la campagne">
    <div class="g-kpi is-rdv"><span class="g-kpi-icon"><?= gestion_icone('users') ?></span><strong><?= (int) $campagne['collected'] ?></strong><span class="g-kpi-label">Prospects collectés</span></div>
    <div class="g-kpi is-neutre"><span class="g-kpi-icon"><?= gestion_icone('building') ?></span><strong><?= (int) $campagne['schools'] ?></strong><span class="g-kpi-label">Établissements</span></div>
    <div class="g-kpi is-ok"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= (int) $campagne['interesses'] ?></strong><span class="g-kpi-label">Intéressés</span></div>
    <div class="g-kpi is-fin"><span class="g-kpi-icon"><?= gestion_icone('send') ?></span><strong><?= (int) $campagne['transmis'] ?></strong><span class="g-kpi-label">Transmis à l’accueil</span></div>
</section>

<?php if ($manage): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-campagne-' . $id, 'titre' => 'Modifier la campagne', 'icone' => 'flag', 'taille' => 'large']); ?>
    <form method="post" action="<?= e(url('/gestion/prospects/campagnes/')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="g-form-2col">
            <label class="g-form-row g-wide">Nom <input class="g-input" name="name" maxlength="150" required value="<?= e($campagne['name']) ?>"></label>
            <label class="g-form-row">Début <input class="g-input" type="date" name="start" required value="<?= e($campagne['starts_on']) ?>"></label>
            <label class="g-form-row">Fin (facultative) <input class="g-input" type="date" name="end" value="<?= e($campagne['ends_on'] ?? '') ?>"></label>
            <label class="g-form-row">Objectif de prospects <input class="g-input" name="target" inputmode="numeric" maxlength="6" value="<?= e((string) ($campagne['target'] ?? '')) ?>"></label>
            <input type="hidden" name="agency" value="<?= (int) $campagne['agency_id'] ?>">
            <label class="g-form-row g-wide">Description <textarea class="g-input" name="description" rows="2" maxlength="500"><?= e($campagne['description'] ?? '') ?></textarea></label>
        </div>
        <div class="g-modal-actions">
            <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
            <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer</button>
        </div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
