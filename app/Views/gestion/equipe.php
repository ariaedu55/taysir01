<?php
/**
 * Liste du personnel (/gestion/equipe/), docs/plan-refonte-gestion-5.md, étapes 25 et 26 : bouton « Ajouter un membre »
 * en haut (modale : nom, e-mail, mot de passe, rôle, photo), mini-cartes, tableau cliquable vers la modification,
 * révocation avec motif. Pas de suppression ici : elle se fait depuis « Personnel révoqué ».
 *
 * @var list<array> $members
 * @var int $revoques
 * @var array $missions, $postes, $missionLabels
 * @var list<array> $agences
 * @var bool $ouvrirAjout
 * @var array $me
 */
use App\Models\Personnel;

$errors = errors();
$admins = count(array_filter($members, static fn (array $m): bool => $m['role'] === 'admin'));
$semaine = count(array_filter($members, static fn (array $m): bool => $m['last_login_at'] !== null && strtotime($m['last_login_at']) >= strtotime('-7 days')));
$champMdp = static fn (string $prefixe, bool $requis): string => '<div class="g-mdp">'
    . '<label class="g-form-row">' . ($requis ? 'Mot de passe' : 'Nouveau mot de passe (facultatif)') . ' <input class="g-input" type="password" name="password" autocomplete="new-password" minlength="10" maxlength="200"' . ($requis ? ' required' : '') . ' data-mdp="' . $prefixe . '"></label>'
    . '<label class="g-form-row">Confirmation <input class="g-input" type="password" name="password_confirmation" autocomplete="new-password" maxlength="200"' . ($requis ? ' required' : '') . ' data-mdp-confirmation="' . $prefixe . '"></label>'
    . '<div class="g-mdp-outils"><button class="g-btn g-btn-sm" type="button" data-generer-mdp="' . $prefixe . '">' . gestion_icone('lock', 14) . ' Générer</button><button class="g-btn g-btn-sm" type="button" data-voir-mdp="' . $prefixe . '">' . gestion_icone('eye', 14) . ' Afficher</button>'
    . '<small class="g-muted">10 caractères au moins, lettres et chiffres. Communiquez-le au membre en main propre.</small></div></div>';
$descriptions = e((string) json_encode(Personnel::ACCES, JSON_UNESCAPED_UNICODE));
?>
<div class="g-actions-page">
    <button class="g-btn g-btn-primary" type="button" data-modal="modale-ajout-membre"><?= gestion_icone('plus', 16) ?> Ajouter un membre</button>
    <a class="g-btn" href="<?= e(url('/gestion/equipe/revoques/')) ?>"><?= gestion_icone('lock', 16) ?> Personnel révoqué<?= $revoques > 0 ? ' (' . $revoques . ')' : '' ?></a>
</div>

<div data-liste="<?= e(url('/gestion/equipe/')) ?>">
<section class="g-kpis" aria-label="Personnel">
    <button class="g-kpi is-rdv" type="button" data-liste-poser="role="><span class="g-kpi-icon"><?= gestion_icone('team') ?></span><strong><?= count($members) ?></strong><span class="g-kpi-label">Membres actifs</span></button>
    <button class="g-kpi is-jour" type="button" data-liste-poser="role=admin"><span class="g-kpi-icon"><?= gestion_icone('lock') ?></span><strong><?= $admins ?></strong><span class="g-kpi-label">Administrateurs</span></button>
    <div class="g-kpi is-ok"><span class="g-kpi-icon"><?= gestion_icone('check') ?></span><strong><?= $semaine ?></strong><span class="g-kpi-label">Connectés cette semaine</span></div>
    <a class="g-kpi is-neutre" href="<?= e(url('/gestion/equipe/revoques/')) ?>"><span class="g-kpi-icon"><?= gestion_icone('close') ?></span><strong><?= (int) $revoques ?></strong><span class="g-kpi-label">Révoqués</span></a>
</section>

<section aria-labelledby="liste-personnel">
    <div class="g-section-titre"><h2 id="liste-personnel"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('team', 18) ?></span>Liste du personnel</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <input type="hidden" name="liste" value="1">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher un membre</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, e-mail ou téléphone" autocomplete="off"></label>
        <label><span class="sr-only">Rôle</span><select class="g-select" name="role"><option value="">Tous les rôles</option><?php foreach ($postes as $cle => $lib): ?><option value="<?= e($cle) ?>"<?= $role === $cle ? ' selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></label>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/equipe-liste.php'; ?>
    </div>
</section>
</div>

<?php partial('g-modal-debut', ['id' => 'modale-ajout-membre', 'titre' => 'Ajouter un membre du personnel', 'icone' => 'team', 'taille' => 'large',
    'intro' => 'Le compte est actif dès l’enregistrement, avec le mot de passe choisi ici. Le membre pourra le changer depuis « Mon profil ».', 'ouvert' => $ouvrirAjout || isset($errors['ajout'])]); ?>
<form method="post" action="<?= e(url('/gestion/equipe/')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['ajout'])): ?><p class="g-field-error" role="alert"><?= e($errors['ajout']) ?></p><?php endif; ?>
    <div class="g-membre-form">
        <div class="g-photo-choix">
            <span class="g-photo-apercu" data-apercu-cible="photo-ajout"><?= gestion_icone('user', 34) ?></span>
            <label class="g-btn g-btn-sm">Photo de profil<input class="sr-only" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-apercu="photo-ajout"></label>
            <small class="g-muted">JPEG, PNG ou WebP, 2 Mo au plus.</small>
        </div>
        <div class="g-form-2col">
            <label class="g-form-row">Prénom <input class="g-input" name="first_name" maxlength="80" required value="<?= e(old('first_name')) ?>"></label>
            <label class="g-form-row">Nom <input class="g-input" name="last_name" maxlength="80" required value="<?= e(old('last_name')) ?>"></label>
            <label class="g-form-row">E-mail <input class="g-input" name="email" type="email" maxlength="190" required autocomplete="off" value="<?= e(old('email')) ?>"></label>
            <label class="g-form-row">Téléphone (facultatif) <input class="g-input" name="phone" type="tel" maxlength="30" data-telephone value="<?= e(old('phone')) ?>"></label>
            <div class="g-wide"><?= $champMdp('ajout', true) ?></div>
            <label class="g-form-row">Rôle
                <select class="g-select" name="role" required data-role-description="role-ajout">
                    <option value="">Choisir le rôle</option>
                    <?php foreach ($postes as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= old('role') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php if (count($agences) > 1): ?>
                <label class="g-form-row">Agence <select class="g-select" name="agency_id"><?php foreach ($agences as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></label>
            <?php endif; ?>
            <p class="g-wide g-role-acces" data-role-acces="role-ajout" data-descriptions="<?= $descriptions ?>" hidden></p>
        </div>
    </div>
    <div class="g-modal-actions">
        <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
        <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Ajouter le membre</button>
    </div>
</form>
<?php partial('g-modal-fin'); ?>

<?php foreach ($members as $m): $id = (int) $m['id']; $soi = $id === (int) $me['id']; $erreur = $errors['member_' . $id] ?? null; ?>
    <?php partial('g-modal-debut', ['id' => 'modifier-membre-' . $id, 'titre' => $m['first_name'] . ' ' . $m['last_name'], 'icone' => 'user', 'taille' => 'large', 'ouvert' => $erreur !== null]); ?>
    <form method="post" action="<?= e(url('/gestion/equipe/' . $id . '/')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="modifier">
        <?php if ($erreur): ?><p class="g-field-error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <div class="g-membre-form">
            <div class="g-photo-choix">
                <span class="g-photo-apercu" data-apercu-cible="photo-<?= $id ?>"><?php if ($m['photo']): ?><img src="<?= e(url('/gestion/equipe/' . $id . '/photo/')) ?>" alt=""><?php else: ?><?= gestion_icone('user', 34) ?><?php endif; ?></span>
                <label class="g-btn g-btn-sm">Changer la photo<input class="sr-only" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-apercu="photo-<?= $id ?>"></label>
                <small class="g-muted"><?= e($m['email']) ?><br><?= e($m['agency'] ?? '') ?></small>
            </div>
            <div class="g-form-2col">
                <label class="g-form-row">Rôle
                    <select class="g-select" name="role"<?= $soi ? ' disabled' : '' ?> data-role-description="role-<?= $id ?>">
                        <?php foreach ($postes as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $m['role'] === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
                    </select>
                    <?php if ($soi): ?><small class="g-muted">Vous ne pouvez pas changer votre propre rôle.</small><?php endif; ?>
                </label>
                <label class="g-form-row">Téléphone <input class="g-input" name="phone" type="tel" maxlength="30" data-telephone value="<?= e($m['phone'] ?? '') ?>"></label>
                <p class="g-wide g-role-acces" data-role-acces="role-<?= $id ?>" data-descriptions="<?= $descriptions ?>"><?= e(Personnel::ACCES[$m['role']] ?? '') ?></p>
                <div class="g-wide"><?= $champMdp('m' . $id, false) ?></div>
            </div>
        </div>
        <div class="g-modal-actions">
            <button class="g-btn" type="button" data-modal-fermer>Fermer</button>
            <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer</button>
        </div>
    </form>
    <div class="g-missions">
        <h3 class="g-bloc-titre"><span class="g-head-icon is-ori"><?= gestion_icone('flag', 16) ?></span>Missions ponctuelles</h3>
        <p class="g-muted">Une mission donne, en plus du rôle, les droits d’un autre poste. Elle est datée et inscrite au journal.</p>
        <form method="post" action="<?= e(url('/gestion/equipe/' . $id . '/')) ?>" class="g-mission-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="mission">
            <select class="g-select" name="mission" aria-label="Mission"><?php foreach ($missionLabels as $cle => [$libelle]): ?><option value="<?= e($cle) ?>"><?= e($libelle) ?></option><?php endforeach; ?></select>
            <button class="g-btn g-btn-sm" type="submit">Attribuer ou retirer</button>
        </form>
        <?php if (!empty($missions[$id])): ?><p><?php foreach ($missions[$id] as $mi): ?><?= g_badge(($missionLabels[$mi['mission']][0] ?? $mi['mission']) . ' · depuis le ' . date('d/m/Y', strtotime($mi['granted_at'])), 'violet') ?> <?php endforeach; ?></p><?php endif; ?>
    </div>
    <?php partial('g-modal-fin'); ?>

    <?php if (!$soi): ?>
        <?php partial('g-modal-debut', ['id' => 'revoquer-membre-' . $id, 'titre' => 'Révoquer ' . $m['first_name'] . ' ' . $m['last_name'], 'icone' => 'lock',
            'intro' => 'Le membre ne pourra plus se connecter. Ses dossiers en cours retournent dans la file de leur poste. Vous pourrez le réintégrer ou le supprimer depuis « Personnel révoqué ».']); ?>
        <form method="post" action="<?= e(url('/gestion/equipe/' . $id . '/')) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="revoquer">
            <label class="g-form-row">Motif de la révocation <input class="g-input" name="reason" maxlength="300" placeholder="Fin de contrat, départ, suspension…"></label>
            <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Annuler</button><button class="g-btn g-btn-warning" type="submit"><?= gestion_icone('lock', 15) ?> Révoquer l’accès</button></div>
        </form>
        <?php partial('g-modal-fin'); ?>
    <?php endif; ?>
<?php endforeach; ?>
