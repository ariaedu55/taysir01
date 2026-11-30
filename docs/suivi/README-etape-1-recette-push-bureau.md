# Recette push sur ordinateur

## Plan

Vérifier l’accès à Firebase, préparer une recette avec un administrateur et un client fictifs, puis vérifier le déclenchement dans les deux sens. Une fois le navigateur de bureau abonné, rejouer les deux actions et confirmer la réception dans Windows ainsi que la destination du clic.

## Résultat du 29 novembre 2026

- La copie locale sur le port 18090 utilise une base MariaDB isolée et la configuration Firebase existante. Google a accepté le compte de service. Le SDK Web Firebase répond et les deux comptes fictifs peuvent accéder à leur page « Notifications ».
- Une réponse du client sur un dossier fictif a créé une notification `client-repond` pour l’administrateur. L’ajout d’une pièce attendue par l’administrateur a créé une notification `piece-demandee` pour le client.
- Le robot a réussi ses 273 contrôles sur une base distincte, dont la livraison simulée, le retrait d’un jeton invalide, la lecture réservée au destinataire et la relance sans doublon.
- Aucun appareil n’était inscrit lors de ces deux essais. L’application a donc enregistré les notifications sans créer d’envoi push. La réception Windows et l’ouverture au clic restent à vérifier après l’autorisation de Chrome ou d’Edge sur le poste.
