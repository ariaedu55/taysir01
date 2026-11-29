<?php

declare(strict_types=1);

$hour = env('AGENDA_RAPPEL_HEURE', '09:00');

return [
    'rappel_heure' => is_string($hour) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $hour) ? $hour : '09:00',
    // Surveillance préventive (app/Services/Surveillance.php, bin/surveillance.php) : seuils en jours, heure du résumé
    'surveillance' => [
        'piece_equipe_jours' => 14,    // pièce toujours manquante : alerte à l'équipe
        'expiration_jours' => 30,      // pièce validée qui expire bientôt
        'attente_client_jours' => 5,   // dossier en attente du client
        'inactif_jours' => 10,         // dossier ouvert sans mise à jour
        'resume_heure' => '08',        // résumé quotidien de l'équipe, heure de l'agence
    ],
];
