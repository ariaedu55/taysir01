<?php
/**
 * Pop-ups d'accueil (app/Services/PopUps.php) : inclus directement dans la page pour un affichage instantané,
 * à la première page de la journée dans l'espace client ou équipe. Fenêtre modale en carrousel.
 */
use App\Core\Auth;
use App\Services\PopUps;

require_once BASE_PATH . '/app/Views/gestion/icones.php';
$cartes = PopUps::aMontrer(Auth::user());
if ($cartes === []) {
    return;
}
$total = count($cartes);
?>
<div class="pp" data-popups>
    <div class="pp-voile" data-popups-fermer></div>
    <section class="pp-fenetre" role="dialog" aria-modal="true" aria-labelledby="pp-titre-0" aria-roledescription="carrousel" tabindex="-1">
        <header class="pp-haut">
            <span class="pp-compteur" aria-live="polite"><span data-popups-position>1</span> / <?= $total ?></span>
            <button class="pp-fermer" type="button" data-popups-fermer aria-label="Fermer le point du jour"><?= gestion_icone('close', 20) ?></button>
        </header>
        <div class="pp-piste">
            <?php foreach ($cartes as $i => $c): ?>
                <article class="pp-carte is-<?= e($c['ton']) ?><?= $i === 0 ? ' is-active' : '' ?>" data-popups-carte aria-roledescription="diapositive" aria-labelledby="pp-titre-<?= $i ?>"<?= $i === 0 ? '' : ' hidden' ?>>
                    <div class="pp-halo">
                        <span class="pp-icone"><?= gestion_icone($c['icone'], 30) ?></span>
                        <span class="pp-etiquette"><?= e($c['etiquette']) ?></span>
                    </div>
                    <div class="pp-corps">
                        <h2 class="pp-titre" id="pp-titre-<?= $i ?>"><?= e($c['titre']) ?></h2>
                        <?php if ($c['texte'] !== ''): ?><p class="pp-texte"><?= e($c['texte']) ?></p><?php endif; ?>
                        <?php if ($c['avancement'] !== null): ?>
                            <div class="pp-avancement">
                                <div class="pp-barre" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $c['avancement'] ?>" aria-label="Avancement du dossier">
                                    <span style="--pp-valeur: <?= (int) $c['avancement'] ?>%"></span>
                                </div>
                                <strong><?= (int) $c['avancement'] ?> %</strong>
                            </div>
                        <?php endif; ?>
                        <?php if ($c['details'] !== []): ?>
                            <ul class="pp-details">
                                <?php foreach ($c['details'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($c['bouton'] !== null): ?>
                            <a class="pp-action<?= $c['ton'] === 'rouge' || $c['ton'] === 'orange' ? ' is-avertir' : '' ?>" href="<?= e(url($c['bouton'][1])) ?>"><?= e($c['bouton'][0]) ?><?= gestion_icone('arrow', 18) ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <footer class="pp-bas">
            <button class="pp-nav" type="button" data-popups-precedent disabled>Précédent</button>
            <?php if ($total > 1): ?>
                <div class="pp-points" role="tablist" aria-label="Choisir une carte">
                    <?php foreach ($cartes as $i => $c): ?>
                        <button type="button" role="tab" class="pp-point is-<?= e($c['ton']) ?>" data-popups-point="<?= $i ?>" aria-label="<?= e(($i + 1) . ' : ' . $c['etiquette']) ?>"<?= $i === 0 ? ' aria-selected="true"' : ' aria-selected="false"' ?>></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <button class="pp-nav is-suivant" type="button" data-popups-suivant data-fin="Terminer"><?= $total > 1 ? 'Suivant' : 'Terminer' ?></button>
        </footer>
    </section>
</div>
<script src="<?= e(asset('js/pop-ups.js')) ?>" defer></script>
