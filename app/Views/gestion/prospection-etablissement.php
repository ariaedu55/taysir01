<?php
/**
 * Fiche d'un établissement de prospection (/gestion/prospects/etablissements/{id}/).
 *
 * @var array $ecole  avec 'liste' (prospects) et 'parCampagne'
 * @var bool $manage
 * @var list<array> $agencies
 * @var array $me
 */
use App\Models\Prospect;
use App\Models\ProspectCatalog;

$liste = $ecole['liste'];
$parEtat = array_count_values(array_column($liste, 'state'));
$tons = ['nouveau' => 'blue', 'contacte' => 'amber', 'interesse' => 'green', 'a-rappeler' => 'amber', 'non-interesse' => 'grey', 'transmis' => 'green'];
?>
<?php if (empty($fragment)): ?>
<div class="g-actions-page">
    <a class="g-btn" href="<?= e(url('/gestion/prospects/etablissements/?ecole=' . $ecole['id'])) ?>"><?= gestion_icone('collapse', 15) ?> Établissements</a>
</div>
<?php endif; ?>

<header class="g-card g-fiche-tete">
    <span class="g-avatar is-num is-rdv g-fiche-avatar" aria-hidden="true"><?= gestion_icone('building', 22) ?></span>
    <div>
        <h2><?= e($ecole['name']) ?> <?= $ecole['active'] ? g_badge('Actif', 'green') : g_badge('Inactif', 'grey') ?></h2>
        <p class="g-muted"><?= e(ProspectCatalog::TYPES[$ecole['school_type'] ?? ''] ?? 'Type à préciser') ?> · <?= e($ecole['city']) ?><?= $ecole['address'] ? ' · ' . e($ecole['address']) : '' ?> · agence <?= e($ecole['agency']) ?></p>
    </div>
    <dl class="g-fiche-contact">
        <div><dt>Contact</dt><dd><?= e($ecole['contact_name'] ?: '—') ?><?= $ecole['contact_role'] ? ' · ' . e($ecole['contact_role']) : '' ?></dd></div>
        <div><dt>Téléphone</dt><dd><?= $ecole['phone'] ? '<a href="tel:' . e(preg_replace('/\s+/', '', $ecole['phone'])) . '">' . e($ecole['phone']) . '</a>' : '—' ?></dd></div>
    </dl>
    <?php if ($manage): ?><button class="g-btn g-btn-sm g-btn-primary g-fiche-modifier" type="button" data-modal="modale-ecole-<?= (int) $ecole['id'] ?>"><?= gestion_icone('doc', 14) ?> Modifier</button><?php endif; ?>
    <?php if ($ecole['notes']): ?><p class="g-quote g-fiche-notes"><?= nl2br(e($ecole['notes'])) ?></p><?php endif; ?>
</header>

<section class="g-kpis" aria-label="Indicateurs de l’établissement">
    <div class="g-kpi is-rdv"><span class="g-kpi-icon"><?= gestion_icone('users') ?></span><strong><?= count($liste) ?></strong><span class="g-kpi-label">Prospects</span></div>
    <div class="g-kpi is-ech"><span class="g-kpi-icon"><?= gestion_icone('phone') ?></span><strong><?= (int) ($parEtat['a-rappeler'] ?? 0) ?></strong><span class="g-kpi-label">À rappeler</span></div>
    <div class="g-kpi is-ok"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= (int) ($parEtat['interesse'] ?? 0) ?></strong><span class="g-kpi-label">Intéressés</span></div>
    <div class="g-kpi is-fin"><span class="g-kpi-icon"><?= gestion_icone('send') ?></span><strong><?= (int) ($parEtat['transmis'] ?? 0) ?></strong><span class="g-kpi-label">Transmis à l’accueil</span></div>
    <div class="g-kpi is-pro"><span class="g-kpi-icon"><?= gestion_icone('flag') ?></span><strong><?= count($ecole['parCampagne']) ?></strong><span class="g-kpi-label">Campagnes</span></div>
</section>

<?php if (empty($fragment)): ?>
<div class="g-grid g-grid-2">
    <section aria-labelledby="ecole-prospects">
        <div class="g-section-titre"><h2 id="ecole-prospects"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('users', 18) ?></span>Prospects de l’établissement</h2></div>
        <div class="g-table-wrap">
            <?php if ($liste === []): ?>
                <p class="g-table-vide">Aucun prospect collecté dans cet établissement pour l’instant.</p>
            <?php else: ?>
                <table class="g-table">
                    <thead><tr><th>Prospect</th><th>Niveau</th><th>Campagne</th><th>Suivi</th><th>Commerciale</th></tr></thead>
                    <tbody>
                        <?php foreach ($liste as $p): ?>
                            <tr data-href="<?= e(url('/gestion/prospects/' . $p['id'] . '/')) ?>">
                                <td class="g-cell-main"><div class="g-cell-perso"><span class="g-avatar is-sm" aria-hidden="true"><?= e(mb_substr($p['first_name'], 0, 1) . mb_substr($p['last_name'], 0, 1)) ?></span><span><strong><?= e($p['first_name'] . ' ' . $p['last_name']) ?></strong><small><?= e($p['phone'] ?: '—') ?></small></span></div></td>
                                <td data-label="Niveau"><?= e($p['level']) ?></td>
                                <td data-label="Campagne"><?= e($p['campaign']) ?></td>
                                <td data-label="Suivi"><?= g_badge(Prospect::STATES[$p['state']] ?? $p['state'], $tons[$p['state']] ?? 'grey') ?></td>
                                <td data-label="Commerciale"><?= e($p['assignee'] ?: 'Non attribué') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
    <section aria-labelledby="ecole-campagnes">
        <div class="g-section-titre"><h2 id="ecole-campagnes"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('flag', 18) ?></span>Par campagne</h2></div>
        <div class="g-card">
            <?php if ($ecole['parCampagne'] === []): ?><p class="g-empty">Aucune campagne n’a encore touché cet établissement.</p><?php else: ?>
                <ul class="g-liste-simple">
                    <?php foreach ($ecole['parCampagne'] as $c): ?>
                        <li><a href="<?= e(g_filtre('/gestion/prospects/', ['campagne' => $c['id'], 'etablissement' => $ecole['id']])) ?>"><strong><?= e($c['name']) ?></strong><small><?= e(g_date($c['starts_on'])) ?><?= $c['ends_on'] ? ' au ' . e(g_date($c['ends_on'])) : '' ?></small></a><span class="g-count"><?= (int) $c['n'] ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php endif; ?>

<?php if ($manage): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-ecole-' . (int) $ecole['id'], 'titre' => 'Modifier l’établissement', 'icone' => 'building', 'taille' => 'large', 'ouvert' => isset(errors()['etablissement'])]); ?>
    <?php partial('prospection-ecole-form', ['ecole' => $ecole, 'agencies' => $agencies, 'me' => $me]); ?>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
