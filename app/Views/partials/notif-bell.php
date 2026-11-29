<?php
/**
 * Cloche des notifications (en-têtes équipe et client) et, si l'administrateur a configuré Firebase, la configuration
 * PUBLIQUE de l'abonnement push (jamais le compte de service).
 *
 * @var string $base /gestion/notifications/ ou /mon-espace/notifications/
 */
use App\Core\Auth;
use App\Core\Session;
use App\Services\Notifications;
use App\Services\Push\PushSettings;

$moi = Auth::user();
$nonLues = $moi ? Notifications::unreadCount((int) $moi['id']) : 0;
$push = $moi ? PushSettings::webConfig() : null;
?>
<a class="notif-bell" href="<?= e(url($base)) ?>" aria-label="Notifications<?= $nonLues > 0 ? ' : ' . $nonLues . ' non lue' . ($nonLues > 1 ? 's' : '') : '' ?>">
    <?= gestion_icone('bell', 20) ?>
    <?php if ($nonLues > 0): ?><span class="notif-bell-count" aria-hidden="true"><?= $nonLues > 99 ? '99+' : $nonLues ?></span><?php endif; ?>
</a>
<?php if ($push !== null): ?>
    <script type="application/json" id="taysir-push-config"><?= json_encode($push + [
        'register' => url('/notifications/appareils/'),
        'unregister' => url('/notifications/appareils/retirer/'),
        'serviceWorker' => url('/sw-push.js'),
        'csrf' => Session::csrfToken(),
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script type="module" src="<?= e(asset('js/push.js')) ?>"></script>
<?php endif; ?>
