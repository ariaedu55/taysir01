<?php
/**
 * Modèles de pop-ups d'accueil (/gestion/pop-ups/), administrateur. Aperçu en direct du pop-up en cours d'écriture.
 *
 * @var list<array> $modeles
 * @var array|null  $edition
 * @var string      $today
 */
use App\Controllers\Gestion\PopUpController;

$errors = errors();
$v = static fn (string $cle, string $defaut = ''): string => (string) old($cle, (string) ($edition[$cle] ?? $defaut));
$champ = static fn (string $nom): string => isset($errors[$nom]) ? '<p class="g-field-error">' . e($errors[$nom]) . '</p>' : '';
$tons = ['info' => ['bleu', 'megaphone', 'Annonce'], 'conseil' => ['violet', 'bulb', 'Conseil'], 'succes' => ['vert', 'sparkle', 'Bonne nouvelle'], 'attention' => ['orange', 'alert', 'Important']];
$ton = $tons[$v('tone', 'info')] ?? $tons['info'];
?>
<link rel="stylesheet" href="<?= e(asset('css/pop-ups.css')) ?>">
<div class="pp-admin">
    <section class="g-card" aria-labelledby="pp-form-titre">
        <div class="g-card-head">
            <h2 id="pp-form-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('megaphone', 18) ?></span><?= $edition ? 'Modifier le pop-up' : 'Nouveau pop-up' ?></h2>
            <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/?point-du-jour')) ?>"><?= gestion_icone('eye', 15) ?> Voir mon point du jour</a>
        </div>
        <p class="g-muted">Les pop-ups de situation (dossiers, pièces, rendez-vous, paiements, tâches) sont automatiques. Ajoutez ici une annonce ou un conseil : il s’ajoute au point du jour du public choisi, entre les dates indiquées.</p>
        <form method="post" action="<?= e(url('/gestion/pop-ups/')) ?>" class="g-grid" novalidate data-pp-form>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($edition): ?><input type="hidden" name="id" value="<?= (int) $edition['id'] ?>"><?php endif; ?>
            <label class="g-form-row">Titre <input class="g-input" name="title" value="<?= e($v('title')) ?>" maxlength="120" required data-pp-champ="titre" placeholder="Rentrée 2027 : les inscriptions sont ouvertes"><?= $champ('title') ?></label>
            <label class="g-form-row">Message <textarea class="g-input" name="body" rows="4" maxlength="600" required data-pp-champ="texte" placeholder="Deux phrases claires suffisent."><?= e($v('body')) ?></textarea><?= $champ('body') ?></label>
            <div class="g-form-grid g-form-2">
                <label class="g-form-row">Public
                    <select class="g-select" name="audience"><?php foreach (PopUpController::AUDIENCES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $v('audience', 'clients') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select><?= $champ('audience') ?>
                </label>
                <label class="g-form-row">Ton
                    <select class="g-select" name="tone" data-pp-champ="ton"><?php foreach (PopUpController::TONS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $v('tone', 'info') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?></select><?= $champ('tone') ?>
                </label>
                <label class="g-form-row">Bouton (facultatif) <input class="g-input" name="button_label" value="<?= e($v('button_label')) ?>" maxlength="60" data-pp-champ="bouton" placeholder="Prendre rendez-vous"></label>
                <label class="g-form-row">Adresse du bouton <input class="g-input" name="button_url" value="<?= e($v('button_url')) ?>" maxlength="255" placeholder="/rendez_vous_orientation/" spellcheck="false"><?= $champ('button_url') ?></label>
                <label class="g-form-row">Début (facultatif) <input class="g-input" type="date" name="starts_on" value="<?= e($v('starts_on')) ?>"><?= $champ('starts_on') ?></label>
                <label class="g-form-row">Fin (facultatif) <input class="g-input" type="date" name="ends_on" value="<?= e($v('ends_on')) ?>"><?= $champ('ends_on') ?></label>
            </div>
            <div class="g-toolbar">
                <button class="g-btn g-btn-success" type="submit"><?= $edition ? 'Enregistrer les modifications' : 'Publier le pop-up' ?></button>
                <?php if ($edition): ?><a class="g-btn" href="<?= e(url('/gestion/pop-ups/')) ?>">Annuler</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="pp-apercu" aria-label="Aperçu">
        <p class="pp-apercu-titre">Aperçu</p>
        <article class="pp-carte pp-carte-apercu is-<?= e($ton[0]) ?>" data-pp-apercu>
            <div class="pp-halo">
                <span class="pp-icone"><?php foreach ($tons as $cle => [$c, $icone]): ?><span data-pp-icone="<?= e($cle) ?>"<?= $ton === $tons[$cle] ? '' : ' hidden' ?>><?= gestion_icone($icone, 30) ?></span><?php endforeach; ?></span>
                <span class="pp-etiquette" data-pp-etiquette><?= e($ton[2]) ?></span>
            </div>
            <div class="pp-corps">
                <h2 class="pp-titre" data-pp-titre><?= e($v('title') ?: 'Titre du pop-up') ?></h2>
                <p class="pp-texte" data-pp-texte><?= e($v('body') ?: 'Votre message apparaîtra ici.') ?></p>
                <span class="pp-action" data-pp-bouton<?= $v('button_label') === '' ? ' hidden' : '' ?>><span><?= e($v('button_label')) ?></span><?= gestion_icone('arrow', 18) ?></span>
            </div>
        </article>
    </section>
</div>

<section class="g-card" aria-labelledby="pp-liste-titre">
    <div class="g-card-head"><h2 id="pp-liste-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('queue', 18) ?></span>Pop-ups publiés</h2></div>
    <?php if ($modeles === []): ?>
        <p class="g-empty">Aucun pop-up pour l’instant. Les pop-ups automatiques s’affichent déjà selon la situation de chacun.</p>
    <?php else: ?>
        <ul class="pp-liste">
            <?php foreach ($modeles as $m):
                [$c] = $tons[$m['tone']] ?? $tons['info'];
                $enCours = $m['active'] && ($m['starts_on'] === null || $m['starts_on'] <= $today) && ($m['ends_on'] === null || $m['ends_on'] >= $today);
                $etat = !$m['active'] ? 'En pause' : ($enCours ? 'Diffusé' : ($m['ends_on'] !== null && $m['ends_on'] < $today ? 'Terminé' : 'Programmé'));
            ?>
                <li class="pp-ligne is-<?= e($c) ?>">
                    <span class="pp-ligne-icone"><?= gestion_icone($tons[$m['tone']][1] ?? 'megaphone', 18) ?></span>
                    <div class="pp-ligne-texte">
                        <strong><?= e($m['title']) ?></strong>
                        <span><?= e(PopUpController::AUDIENCES[$m['audience']] ?? $m['audience']) ?> · <?= e($etat) ?>
                            <?php if ($m['starts_on'] || $m['ends_on']): ?> · <?= $m['starts_on'] ? 'du ' . e(date('d/m/Y', strtotime($m['starts_on']))) : '' ?> <?= $m['ends_on'] ? 'au ' . e(date('d/m/Y', strtotime($m['ends_on']))) : '' ?><?php endif; ?></span>
                    </div>
                    <div class="pp-ligne-actions">
                        <a class="g-btn g-btn-sm" href="<?= e(url('/gestion/pop-ups/?modifier=' . (int) $m['id'])) ?>">Modifier</a>
                        <form method="post" action="<?= e(url('/gestion/pop-ups/')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button class="g-btn g-btn-sm<?= $m['active'] ? ' g-btn-warning' : ' g-btn-success' ?>" type="submit"><?= $m['active'] ? 'Mettre en pause' : 'Reprendre' ?></button></form>
                        <form method="post" action="<?= e(url('/gestion/pop-ups/')) ?>" onsubmit="return confirm('Supprimer ce pop-up ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button class="g-btn g-btn-sm g-btn-danger" type="submit">Supprimer</button></form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<script src="<?= e(asset('js/pop-ups-admin.js')) ?>" defer></script>
