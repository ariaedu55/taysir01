<?php
/**
 * Notifications du compte (équipe et client) et appareils qui reçoivent les notifications push.
 *
 * @var list<array> $notifications
 * @var string      $base      /gestion/notifications/ ou /mon-espace/notifications/
 * @var bool        $pushPret  Firebase configuré par l'administrateur
 * @var list<array> $appareils
 */
require_once BASE_PATH . '/app/Views/gestion/icones.php';

$nonLues = count(array_filter($notifications, static fn (array $n): bool => $n['read_at'] === null));
$icones = ['alerte' => ['alert', 'is-alerte'], 'action' => ['clock', 'is-action'], 'info' => ['bell', 'is-info']];
$quand = static function (string $date): string {
    $t = strtotime($date . ' UTC');
    $ecart = time() - $t;

    return match (true) {
        $ecart < 3600 => 'il y a ' . max(1, intdiv($ecart, 60)) . ' min',
        $ecart < 86400 => 'il y a ' . intdiv($ecart, 3600) . ' h',
        $ecart < 172800 => 'hier',
        default => date('d/m/Y', $t),
    };
};
?>
<main id="contenu" class="notif-page<?= str_starts_with($base, '/mon-espace') ? ' client-wrap' : '' ?>">
    <?php if (str_starts_with($base, '/mon-espace')): ?><h1 class="notif-h1">Notifications</h1><?php endif; ?>
    <?php partial('flash'); ?>

    <section class="notif-device" data-push-device data-push-ready="<?= $pushPret ? '1' : '0' ?>" aria-labelledby="notif-appareil">
        <span class="notif-device-icon" aria-hidden="true"><?= gestion_icone('bell', 22) ?></span>
        <div>
            <h2 id="notif-appareil">Notifications sur cet appareil</h2>
            <p data-push-status><?= $pushPret
                ? 'Recevez une alerte sur ce téléphone ou cet ordinateur, même quand le site est fermé : nouvelle étape de dossier, pièce demandée, rendez-vous, rappel.'
                : 'Les notifications push ne sont pas encore activées par l’agence. Vous les retrouvez ici et par e-mail.' ?></p>
        </div>
        <?php if ($pushPret): ?>
            <div class="notif-device-actions">
                <button class="notif-btn is-primary" type="button" data-push-enable><?= gestion_icone('bell', 16) ?> Activer sur cet appareil</button>
                <button class="notif-btn is-soft" type="button" data-push-disable hidden>Désactiver sur cet appareil</button>
            </div>
        <?php endif; ?>
    </section>

    <section class="notif-list-card" aria-labelledby="notif-liste">
        <div class="notif-head">
            <h2 id="notif-liste">Vos notifications <?= $nonLues > 0 ? '<span class="notif-count">' . $nonLues . ' non lue' . ($nonLues > 1 ? 's' : '') . '</span>' : '' ?></h2>
            <?php if ($nonLues > 0): ?>
                <form method="post" action="<?= e(url($base . 'tout-lire/')) ?>"><?= csrf_field() ?><button class="notif-btn is-soft" type="submit"><?= gestion_icone('check', 15) ?> Tout marquer comme lu</button></form>
            <?php endif; ?>
        </div>
        <?php if ($notifications === []): ?>
            <p class="notif-empty">Aucune notification pour l’instant. Vous serez prévenu ici à chaque étape importante.</p>
        <?php else: ?>
            <ul class="notif-list">
                <?php foreach ($notifications as $n): ?>
                    <?php [$icone, $classe] = $icones[$n['level']] ?? $icones['info']; ?>
                    <li class="notif-item <?= e($classe) ?><?= $n['read_at'] === null ? ' is-unread' : '' ?>">
                        <a href="<?= e(url($base . (int) $n['id'] . '/')) ?>">
                            <span class="notif-icon" aria-hidden="true"><?= gestion_icone($icone, 18) ?></span>
                            <span class="notif-text"><strong><?= e($n['title']) ?></strong><span><?= e($n['body']) ?></span></span>
                            <span class="notif-when"><?= e($quand($n['created_at'])) ?><?= $n['read_at'] === null ? '<span class="sr-only"> · non lue</span>' : '' ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php if ($appareils !== []): ?>
        <section class="notif-list-card" aria-labelledby="notif-appareils">
            <div class="notif-head"><h2 id="notif-appareils">Appareils qui reçoivent les notifications</h2></div>
            <ul class="notif-devices">
                <?php foreach ($appareils as $a): ?>
                    <li><span><strong><?= e((string) ($a['label'] ?: 'Appareil')) ?></strong><small>Activé le <?= e(date('d/m/Y', strtotime($a['created_at'] . ' UTC'))) ?></small></span>
                        <form method="post" action="<?= e(url('/notifications/appareils/retirer/')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="notif-btn is-warn" type="submit">Retirer</button></form></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
