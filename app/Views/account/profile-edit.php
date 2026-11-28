<?php
use App\Models\User;
use App\Services\Access;

require_once BASE_PATH . '/app/Views/gestion/icones.php';

$staff = Access::isStaff($account);
$errors = errors();
?>
<?php if (!$staff): ?><main id="contenu" class="client-wrap profile-main"><?php endif; ?>
<div class="profile-page">
    <?php if (!$staff): ?>
        <h1>Modifier mon profil</h1>
        <?php partial('flash'); ?>
    <?php endif; ?>
    <a class="profile-back" href="<?= e(url($profilePath)) ?>"><?= gestion_icone('collapse', 17) ?> Retour à mon profil</a>

    <?php if ($errors !== []): ?>
        <div class="profile-errors" role="alert">
            <p><strong>Vérifiez les champs suivants.</strong></p>
            <ul>
                <?php foreach ($errors as $field => $message): ?>
                    <li><a href="#champ-<?= e($field) ?>"><?= e($message) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <section class="profile-panel" id="coordonnees" aria-labelledby="profil-coordonnees">
            <h2 id="profil-coordonnees"><span class="profile-icon"><?= gestion_icone('user', 19) ?></span> Mes coordonnées</h2>
            <form class="profile-form" method="post" action="<?= e(url($profilePath . 'modifier/')) ?>">
                <?= csrf_field() ?>
                <div class="field-row">
                    <?php partial('form-field', ['name' => 'first_name', 'label' => 'Prénom', 'required' => true, 'autocomplete' => 'given-name', 'value' => $account['first_name']]); ?>
                    <?php partial('form-field', ['name' => 'last_name', 'label' => 'Nom', 'required' => true, 'autocomplete' => 'family-name', 'value' => $account['last_name']]); ?>
                </div>
                <?php partial('form-field', ['name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'required' => true, 'autocomplete' => 'username', 'value' => $account['email']]); ?>
                <?php partial('form-field', ['name' => 'phone', 'label' => 'Téléphone', 'type' => 'tel', 'autocomplete' => 'tel', 'value' => $account['phone'] ?? '']); ?>
                <?php partial('form-field', ['name' => 'email_password', 'label' => 'Mot de passe actuel', 'type' => 'password', 'autocomplete' => 'current-password',
                    'hint' => 'Si vous changez d’e-mail, confirmez avec votre mot de passe actuel. Vous utiliserez ensuite la nouvelle adresse pour vous connecter.']); ?>
                <button class="button profile-save" type="submit">Enregistrer mes coordonnées</button>
            </form>
        </section>

        <section class="profile-panel" id="mot-de-passe" aria-labelledby="profil-mot-de-passe">
            <h2 id="profil-mot-de-passe"><span class="profile-icon is-security"><?= gestion_icone('lock', 19) ?></span> Mot de passe</h2>
            <form class="profile-form" method="post" action="<?= e(url($profilePath . 'mot-de-passe/')) ?>">
                <?= csrf_field() ?>
                <input class="sr-only" type="text" name="username" value="<?= e($account['email']) ?>" autocomplete="username" tabindex="-1" aria-hidden="true" readonly>
                <?php partial('form-field', ['name' => 'current_password', 'label' => 'Mot de passe actuel', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']); ?>
                <?php partial('form-field', ['name' => 'password', 'label' => 'Nouveau mot de passe', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password',
                    'hint' => 'Utilisez au moins ' . User::PASSWORD_MIN . ' caractères.']); ?>
                <?php partial('form-field', ['name' => 'password_confirmation', 'label' => 'Confirmer le nouveau mot de passe', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password']); ?>
                <button class="button profile-save" type="submit">Modifier mon mot de passe</button>
            </form>
        </section>
    </div>
</div>
<?php if (!$staff): ?></main><?php endif; ?>
