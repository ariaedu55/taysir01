<?php
/**
 * Paramètres (/gestion/parametres/), docs/plan-refonte-gestion-4.md, étape 23 : réglages regroupés par thème.
 *
 * @var list<array> $groupes  [titre, intro, cartes[libellé, description, icône, chemin, module]]
 */
$tons = ['Démarches et documents' => 'ori', 'Communication' => 'rdv', 'Données et sécurité' => 'neutre'];
?>
<p class="g-muted g-explorateur-aide">Tous les réglages de la plateforme sont réunis ici. Le menu ne garde que le travail quotidien.</p>
<?php foreach ($groupes as [$titre, $intro, $cartes]): ?>
    <section class="g-parametres" aria-label="<?= e($titre) ?>">
        <div class="g-section-titre"><h2><?= e($titre) ?></h2><span class="g-muted"><?= e($intro) ?></span></div>
        <div class="g-parametres-cartes">
            <?php foreach ($cartes as [$libelle, $description, $icone, $chemin]): ?>
                <a class="g-card g-parametre is-<?= e($tons[$titre] ?? 'neutre') ?>" href="<?= e(url($chemin)) ?>">
                    <span class="g-kpi-icon" aria-hidden="true"><?= gestion_icone($icone, 20) ?></span>
                    <span><strong><?= e($libelle) ?></strong><small><?= e($description) ?></small></span>
                    <?= gestion_icone('chevron', 16) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
