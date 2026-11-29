<?php

/*
 * Import des réglages Firebase (même stockage privé que la page /gestion/notifications-push/), en secours de la page.
 * N'affiche jamais la clé privée du compte de service.
 *
 * Usage : php bin/push-config.php --service-account=chemin/compte.json --api-key=… --project-id=… --messaging-sender-id=…
 *         --app-id=… --vapid=… [--auth-domain=…] [--storage-bucket=…] [--measurement-id=…] [--activer]
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Push\PushSettings;

if (PHP_SAPI !== 'cli') {
    exit("À lancer en ligne de commande.\n");
}
$options = getopt('', ['service-account:', 'api-key:', 'auth-domain:', 'project-id:', 'storage-bucket:', 'messaging-sender-id:', 'app-id:', 'measurement-id:', 'vapid:', 'activer']);
$actuel = PushSettings::read();
$web = $actuel['web'] ?? [];
foreach (['api-key' => 'apiKey', 'auth-domain' => 'authDomain', 'project-id' => 'projectId', 'storage-bucket' => 'storageBucket',
    'messaging-sender-id' => 'messagingSenderId', 'app-id' => 'appId', 'measurement-id' => 'measurementId'] as $option => $champ) {
    if (isset($options[$option]) && is_string($options[$option])) {
        $web[$champ] = trim($options[$option]);
    }
}
$compte = null;
if (isset($options['service-account']) && is_string($options['service-account'])) {
    $contenu = @file_get_contents($options['service-account']);
    if ($contenu === false) {
        fwrite(STDERR, "Fichier du compte de service introuvable.\n");
        exit(1);
    }
    try {
        $compte = PushSettings::parseServiceAccount($contenu);
    } catch (DomainException $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");
        exit(1);
    }
}
PushSettings::save($web, is_string($options['vapid'] ?? null) ? trim($options['vapid']) : (string) ($actuel['vapid'] ?? ''), $compte,
    isset($options['activer']) ? true : !empty($actuel['enabled']));
$sa = PushSettings::serviceAccount();
printf("Réglages enregistrés. Projet : %s · compte de service : %s · prêtes : %s\n",
    $web['projectId'] ?? '—', $sa['client_email'] ?? 'aucun', PushSettings::enabled() ? 'oui' : 'non');
