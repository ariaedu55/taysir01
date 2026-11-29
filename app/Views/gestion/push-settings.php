<?php
/**
 * Notifications push (/gestion/notifications-push/), administrateur. Le compte de service n'est jamais réaffiché :
 * seuls son adresse et son projet sont montrés.
 *
 * @var array       $web     Configuration web Firebase (publique)
 * @var string      $vapid   Clé VAPID publique
 * @var bool        $enabled Case « activer » cochée
 * @var bool        $ready   Tout est prêt (configuration, clé VAPID, compte de service)
 * @var array|null  $compte  client_email et project_id du compte de service enregistré
 * @var string|null $updatedAt
 * @var array       $stats
 */
use App\Services\Push\PushSettings;

$errors = errors();
$val = static fn (string $champ): string => old('web_' . $champ, (string) ($web[$champ] ?? ''));
$libelles = ['apiKey' => 'apiKey', 'authDomain' => 'authDomain', 'projectId' => 'projectId', 'storageBucket' => 'storageBucket',
    'messagingSenderId' => 'messagingSenderId', 'appId' => 'appId', 'measurementId' => 'measurementId (facultatif)'];
$file = $stats['file'] ?? [];
?>
<div class="g-grid g-grid-2">
    <section class="g-card g-form-card is-ok" aria-labelledby="fcm-titre">
        <div class="g-card-head"><h2 id="fcm-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('bell', 18) ?></span>Firebase Cloud Messaging</h2></div>
        <?php if (isset($errors['reglages'])): ?><p class="g-field-error" role="alert"><?= e($errors['reglages']) ?></p><?php endif; ?>
        <form method="post" action="<?= e(url('/gestion/notifications-push/')) ?>" enctype="multipart/form-data" autocomplete="off" novalidate class="g-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <label class="g-form-row g-inline-check"><input type="checkbox" name="enabled" value="1"<?= $enabled ? ' checked' : '' ?>> Activer les notifications push</label>
            <p class="g-subhead">Configuration de l’application web (Firebase › Paramètres du projet › Général)</p>
            <div class="g-form-grid g-form-2">
                <?php foreach ($libelles as $champ => $libelle): ?>
                    <label class="g-form-row"><?= e($libelle) ?> <input class="g-input" name="web_<?= e($champ) ?>" value="<?= e($val($champ)) ?>" maxlength="200" spellcheck="false"></label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['web'])): ?><p class="g-field-error"><?= e($errors['web']) ?></p><?php endif; ?>
            <label class="g-form-row">Clé VAPID publique (Cloud Messaging › Certificats Web Push)
                <input class="g-input" name="vapid" value="<?= e(old('vapid', $vapid)) ?>" maxlength="200" spellcheck="false">
            </label>
            <?php if (isset($errors['vapid'])): ?><p class="g-field-error"><?= e($errors['vapid']) ?></p><?php endif; ?>
            <label class="g-form-row">Compte de service (fichier JSON, Paramètres › Comptes de service › Générer une clé privée)
                <input class="g-input" type="file" name="service_account" accept="application/json,.json">
            </label>
            <p class="g-muted g-form-note"><?= $compte !== null
                ? 'Compte enregistré : ' . e($compte['client_email']) . ' (projet ' . e($compte['project_id']) . '). Laissez vide pour le garder.'
                : 'Aucun compte de service enregistré. Le fichier contient une clé privée : il est stocké dans un dossier privé du serveur et n’est jamais réaffiché.' ?></p>
            <?php if (isset($errors['service_account'])): ?><p class="g-field-error"><?= e($errors['service_account']) ?></p><?php endif; ?>
            <div><button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 16) ?> Enregistrer les réglages</button></div>
        </form>
    </section>

    <div class="g-grid">
        <section class="g-card is-rdv" aria-labelledby="push-etat">
            <div class="g-card-head"><h2 id="push-etat"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('chart', 18) ?></span>État</h2>
                <?= g_badge($ready ? 'Prêtes' : ($enabled ? 'Incomplètes' : 'Désactivées'), $ready ? 'green' : 'amber') ?></div>
            <dl class="g-chiffres">
                <div><dt>Appareils abonnés</dt><dd><?= (int) $stats['appareils'] ?></dd></div>
                <div><dt>Comptes équipés</dt><dd><?= (int) $stats['comptes'] ?></dd></div>
                <div><dt>Envoyées</dt><dd><?= (int) ($file['envoye'] ?? 0) ?></dd></div>
                <div><dt>En attente / en échec</dt><dd><?= (int) ($file['en-attente'] ?? 0) ?> / <?= (int) ($file['echec'] ?? 0) ?></dd></div>
            </dl>
            <?php if (!empty($stats['erreur'])): ?><p class="g-muted g-form-note">Dernière erreur : <?= e((string) $stats['erreur']) ?></p><?php endif; ?>
            <?php if ($updatedAt): ?><p class="g-muted g-form-note">Modifié le <?= e(g_date((string) $updatedAt, true)) ?>.</p><?php endif; ?>
        </section>
        <section class="g-card is-ok" aria-labelledby="push-essais">
            <div class="g-card-head"><h2 id="push-essais"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('send', 18) ?></span>Essais</h2></div>
            <?php if (isset($errors['test'])): ?><p class="g-field-error" role="alert"><?= e($errors['test']) ?></p><?php endif; ?>
            <div class="g-case-tools">
                <form method="post" action="<?= e(url('/gestion/notifications-push/')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="connexion">
                    <button class="g-btn" type="submit"<?= $compte === null ? ' disabled' : '' ?>><?= gestion_icone('lock', 16) ?> Tester la connexion à Firebase</button></form>
                <form method="post" action="<?= e(url('/gestion/notifications-push/')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="essai">
                    <button class="g-btn g-btn-primary" type="submit"<?= $ready ? '' : ' disabled' ?>><?= gestion_icone('bell', 16) ?> M’envoyer une notification d’essai</button></form>
            </div>
            <p class="g-muted g-form-note">Pour recevoir l’essai, activez d’abord les notifications sur cet appareil depuis la page <a href="<?= e(url('/gestion/notifications/')) ?>">Notifications</a>.</p>
        </section>
    </div>
</div>
