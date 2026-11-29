# Refonte de la demande de rendez-vous

## Plan

1. Reprendre l’illustration du rendez-vous d’orientation et créer un parcours public en trois temps. L’objet, le format et la date, puis les coordonnées.
2. Afficher les motifs et les modes sous forme de choix illustrés. Utiliser la couleur pour guider la sélection, les actions et les états.
3. Afficher un récapitulatif avant l’envoi et garder les liens vers l’agence à portée de main. Reprendre les champs natifs, les erreurs du serveur et l’option de réservation directe.
4. Vérifier les étapes, l’utilisation au clavier, les retours après erreur et l’envoi de bout en bout sur des données fictives.

## Résultat

- Bandeau illustré avec le visuel d’orientation existant. Les motifs et les modes disposent d’icônes colorées et d’un repère de sélection visible.
- Le parcours affiche une étape à la fois. Les étapes déjà visitées restent accessibles et le récapitulatif reprend le sujet, le mode et la date avant l’envoi. Le formulaire complet est disponible sans JavaScript.
- Les champs conservent leurs valeurs après une erreur du serveur. Le formulaire ouvre directement l’étape à corriger. Le samedi, le choix de l’après-midi est désactivé pour une demande d’horaire.
- Chrome vérifié à 320, 375, 768 et 1 440 px. Motif « Admission » présélectionné, navigation clavier, date du dimanche refusée pour une demande d’horaire et récapitulatif contrôlés. Une demande corrigée après une erreur et une réservation directe ont abouti sur MariaDB de recette.
- La recette fonctionnelle existante a réussi ses 241 contrôles. La page publique répond sur le serveur local en port 8080.
