<?php

declare(strict_types=1);

/*
 * Conseils des pop-ups d'accueil (app/Services/PopUps.php). Un conseil par jour et par personne, choisi selon
 * sa démarche en cours (clients) ou son poste (équipe), puis tourné chaque jour. Les annonces ponctuelles
 * se rédigent dans la gestion (/gestion/pop-ups/).
 */
return [
    'clients' => [
        'visa' => [
            ['Préparez votre dossier visa tôt', 'Comptez au moins deux mois avant la date de départ : les rendez-vous consulaires partent vite en été.'],
            ['Des relevés bancaires lisibles', 'Fournissez les relevés des trois derniers mois, tamponnés par la banque. Un solde stable rassure davantage qu’un dépôt de dernière minute.'],
            ['Un passeport valable assez longtemps', 'Vérifiez qu’il reste valable au moins six mois après la fin du séjour, avec deux pages vierges.'],
            ['Des traductions certifiées', 'Les documents qui ne sont ni en français ni en anglais doivent être traduits par un traducteur assermenté.'],
        ],
        'admission' => [
            ['Visez plusieurs établissements', 'Postulez dans trois à cinq écoles de niveaux différents pour sécuriser au moins une admission.'],
            ['Une lettre de motivation par école', 'Citez le programme, ses cours et vos projets : une lettre adaptée fait la différence face à un modèle général.'],
            ['Vos bulletins complets', 'Les établissements regardent les deux dernières années : rassemblez tous les bulletins et relevés de notes.'],
            ['Surveillez les dates limites', 'Les candidatures ferment souvent entre janvier et avril pour la rentrée de septembre.'],
        ],
        'logement' => [
            ['Réservez avant d’arriver', 'Un logement confirmé facilite le visa et vous évite les hôtels coûteux à l’arrivée.'],
            ['Le garant, une pièce clé', 'Prévoyez une attestation de garant ou une garantie de loyer : c’est la première demande des propriétaires.'],
            ['Méfiez-vous des annonces trop belles', 'Ne versez jamais d’argent sans contrat ni visite virtuelle : votre conseiller vérifie chaque offre.'],
        ],
        'prise-en-charge' => [
            ['Une attestation à jour', 'L’attestation de prise en charge doit dater de moins de trois mois, avec la pièce d’identité du garant.'],
            ['Des revenus justifiés', 'Joignez les trois dernières fiches de paie ou l’avis d’imposition du garant.'],
        ],
        'billet' => [
            ['Réservez au bon moment', 'Les tarifs sont souvent plus bas six à huit semaines avant le départ, hors vacances scolaires.'],
            ['Vérifiez vos bagages', 'Chaque compagnie a ses règles : contrôlez le poids autorisé avant de boucler la valise.'],
        ],
        'hotel' => [
            ['Choisissez une annulation souple', 'Tant que le visa n’est pas obtenu, préférez une réservation annulable sans frais.'],
        ],
        'general' => [
            ['Gardez vos documents à portée de main', 'Scannez une fois pour toutes passeport, diplômes et relevés : vous les déposerez en un clic dans votre espace.'],
            ['Activez les notifications', 'Recevez instantanément les demandes de pièces et les rappels de rendez-vous, même sans ouvrir le site.'],
            ['Un rendez-vous pour avancer vite', 'Un entretien d’orientation de 30 minutes clarifie votre projet et les étapes à venir.'],
            ['Répondez vite à votre conseiller', 'Chaque réponse rapide fait gagner plusieurs jours à votre dossier.'],
        ],
    ],
    'equipe' => [
        'admin' => [
            ['Un œil sur les files', 'Les dossiers sans responsable depuis 48 h sont signalés : une attribution rapide évite qu’un client attende.'],
            ['Le pilotage chaque lundi', 'Comparez les dossiers ouverts, terminés et les encaissements de la semaine pour ajuster les priorités.'],
            ['Des annonces ciblées', 'Publiez un pop-up pour les clients ou l’équipe depuis « Pop-ups d’accueil » : rentrée, fermeture, nouvelle offre.'],
        ],
        'secretaire' => [
            ['Confirmez dans la journée', 'Un rendez-vous confirmé le jour même réduit fortement les absences.'],
            ['Le premier contact compte', 'Répondez aux messages de contact sous 24 h, même pour annoncer un rappel.'],
        ],
        'conseiller' => [
            ['Un compte rendu après chaque entretien', 'Partagez un résumé au client : il retrouve les prochaines étapes dans son espace.'],
            ['Demandez les pièces en une fois', 'Une liste complète dès le début évite les allers-retours et les relances.'],
        ],
        'orientation' => [
            ['Partir des résultats et des envies', 'Croisez bulletins, centres d’intérêt et budget avant de proposer des filières.'],
        ],
        'traitement' => [
            ['Vérifiez les pièces sous 48 h', 'Une pièce validée ou refusée rapidement permet au client de corriger avant les échéances.'],
            ['Notez les dates d’expiration', 'Passeport, relevés et attestations expirent : la date saisie déclenche les relances automatiques.'],
        ],
        'comptable' => [
            ['Relancez avec bienveillance', 'Un message avant l’échéance évite la plupart des retards de paiement.'],
        ],
        'prospection' => [
            ['Attribuez vite les prospects', 'Un prospect contacté dans la semaine est bien plus réceptif.'],
        ],
        'commerciale' => [
            ['Planifiez vos relances', 'Fixez la prochaine date de rappel à chaque appel : elle remonte automatiquement dans votre journée.'],
        ],
        'general' => [
            ['Activez les notifications push', 'Recevez les alertes de vos dossiers sur votre téléphone ou votre ordinateur, en temps réel.'],
        ],
    ],
];
