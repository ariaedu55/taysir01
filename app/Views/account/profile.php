<?php
use App\Models\User;
use App\Services\Access;

require_once BASE_PATH . '/app/Views/gestion/icones.php';

$staff = Access::isStaff($account);
$initials = mb_strtoupper(mb_substr($account['first_name'], 0, 1) . mb_substr($account['last_name'], 0, 1));
$label = $staff ? Access::libelle($account['role']) : User::PROFILES[$account['profile']];
?>
<?php if (!$staff): ?><main id="contenu" class="client-wrap profile-main"><?php endif; ?>
<div class="profile-page">
    <?php if (!$staff): ?>
        <h1>Mon profil</h1>
        <?php partial('flash'); ?>
    <?php endif; ?>

    <div class="profile-identity">
        <span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <div class="profile-identity-text">
            <p class="profile-name"><?= e($account['first_name'] . ' ' . $account['last_name']) ?></p>
            <p><?= e($label) ?><?= $staff ? ' · ' . e($coquille['agence']) : '' ?></p>
        </div>
        <a class="button profile-edit-link" href="<?= e(url($profilePath . 'modifier/')) ?>"><?= gestion_icone('user', 17) ?> Modifier mon profil</a>
    </div>

    <section class="profile-panel" aria-labelledby="profil-coordonnees">
        <h2 id="profil-coordonnees"><span class="profile-icon"><?= gestion_icone('user', 19) ?></span> Mes coordonnées</h2>
        <dl class="profile-details">
            <div><dt>Prénom</dt><dd><?= e($account['first_name']) ?></dd></div>
            <div><dt>Nom</dt><dd><?= e($account['last_name']) ?></dd></div>
            <div><dt>Adresse e-mail</dt><dd><?= e($account['email']) ?></dd></div>
            <div><dt>Téléphone</dt><dd><?= e($account['phone'] ?: 'Non renseigné') ?></dd></div>
        </dl>
    </section>

    <?php if ($activity !== []): ?>
        <section class="profile-activity" aria-labelledby="profil-activite">
            <h2 id="profil-activite"><?= $staff ? 'Activité de mon espace' : 'Mon activité' ?></h2>
            <ul class="profile-stats">
                <?php foreach ($activity as [$title, $count, $icon, $color, $href]): ?>
                    <li>
                        <a href="<?= e(url($href)) ?>" class="profile-stat is-<?= e($color) ?>">
                            <span class="profile-stat-head">
                                <span class="profile-stat-icon"><?= gestion_icone($icon, 20) ?></span>
                                <strong><?= e(number_format($count, 0, ',', ' ')) ?></strong>
                                <?= gestion_icone('chevron', 16) ?>
                            </span>
                            <span><?= e($title) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
<?php if (!$staff): ?></main><?php endif; ?>
