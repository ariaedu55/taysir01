<?php

/*
 * Notifications : livraison des notifications push en attente, et, avec --regles, surveillance préventive
 * (app/Services/Surveillance.php). Une seule exécution à la fois (verrou).
 *
 * Tâches planifiées (deploy/crontab-goo-bridge) :
 *   chaque minute       : php bin/surveillance.php --planifie
 *   toutes les 15 min   : php bin/surveillance.php --planifie --regles
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Notifications;
use App\Services\Surveillance;

if (PHP_SAPI !== 'cli') {
    exit("À lancer en ligne de commande.\n");
}
$lock = fopen(BASE_PATH . '/storage/cache/surveillance.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}
$planifie = in_array('--planifie', $argv, true);

if (in_array('--regles', $argv, true)) {
    $resultats = (new Surveillance())->run();
    $total = array_sum(array_filter($resultats, static fn (int $n): bool => $n > 0));
    $erreurs = array_keys(array_filter($resultats, static fn (int $n): bool => $n < 0));
    if (!$planifie || $total > 0 || $erreurs !== []) {
        printf("[%s] Surveillance : %d notification(s)%s\n", gmdate('Y-m-d H:i'), $total, $erreurs !== [] ? ' · règles en erreur : ' . implode(', ', $erreurs) : '');
        foreach ($resultats as $regle => $n) {
            if (!$planifie && $n !== 0) {
                printf("  %-22s %d\n", $regle, $n);
            }
        }
    }
}
[$envoyees, $echecs] = Notifications::deliver(100);
if (!$planifie || $envoyees + $echecs > 0) {
    printf("[%s] Push : %d envoyée(s), %d échec(s)\n", gmdate('Y-m-d H:i'), $envoyees, $echecs);
}
