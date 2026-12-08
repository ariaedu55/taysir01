# Étape 31.6 : Personnel, Journal et E-mails

Plan : `docs/plan-refonte-affichage.md`, étape 6.

## Socle
`EspaceController::listeDynamique()` : recherche `?q`, filtre, 30 lignes par page. Avec `?liste=1` sur l'adresse de la page, seules les lignes sont renvoyées, ce qui garde les droits de la page.

## Liste du personnel (/gestion/equipe/)
- Recherche par nom, e-mail ou téléphone, et filtre par rôle.
- Mini-cartes « Membres actifs » et « Administrateurs » : elles filtrent la liste.
- Tableau en 4 colonnes : Membre, Rôle (avec les missions), Dernière connexion, et le bouton « Révoquer ». Le téléphone et le nombre de dossiers sont retirés.
- La ligne ouvre la modale de modification.

## Journal d'audit (/gestion/journal/)
- Les onglets sont remplacés par une recherche (auteur, objet, adresse IP) et une liste de toutes les actions.
- Tableau en 4 colonnes : Date, Action, Auteur, Objet.
- La ligne ouvre une modale avec le rôle de l'auteur, l'adresse IP et le détail.
- Pagination AJAX sur les 500 dernières lignes.

## E-mails (/gestion/e-mails/)
- Les onglets sont remplacés par des mini-cartes par statut, une recherche (destinataire, objet, référence) et un filtre de statut.
- Tableau en 4 colonnes : Date, Type, Destinataire, Statut.
- La ligne ouvre une modale avec l'objet, les essais, l'erreur et le bouton « Renvoyer ».

## Fichiers
- `app/Controllers/Gestion/EspaceController.php` (`listeDynamique`), `EquipeController.php`, `MessageController.php`
- `app/Views/gestion/equipe.php`, `journal.php`, `e-mails.php` ; `equipe-liste.php`, `journal-liste.php`, `e-mails-liste.php` (nouveaux)
- `app/Models/MailOutbox.php` : 500 e-mails au lieu de 200
- `bin/recette.php` : matrice des droits complétée avec `/gestion/parametres/horaires/` et `/gestion/parametres/equipe-vitrine/`, pages ajoutées par un autre commit

## Contrôles
- Les trois pages répondent sans erreur.
- Le filtre « admin » renvoie 1 membre.
- Journal : 99 lignes sur 4 pages ; « Suivant » charge la page 2 en AJAX, et la ligne ouvre la modale de détail.
- Robot : 316/316.
