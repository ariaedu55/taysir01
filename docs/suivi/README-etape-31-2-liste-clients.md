# Étape 31.2 : Liste des clients

Plan : `docs/plan-refonte-affichage.md` (étape 2, partie Clients). Elle s'appuie sur le socle de l'étape 31.1.

## Ce qui change sur /gestion/personnes/
- Mini-cartes cliquables : toutes les fiches, avec compte client, avec un dossier ouvert, issues de la prospection, à rapprocher. Elles posent le filtre en AJAX.
- Recherche en temps réel par nom, téléphone ou e-mail, avec un seul filtre « Afficher ». Le bouton « Rechercher » et la pagination par rechargement de page sont retirés.
- Tableau en 4 colonnes : Client (nom et téléphone), Profil ou classe, Dossiers, Origine.
- Pagination AJAX de 30 lignes.
- Un clic sur la ligne ouvre la fiche client complète en modale (`personne-modale.php`) : informations du client, dossiers, rendez-vous, notes et actions. Un bouton « Pleine page » mène à la fiche complète.
- Les liens directs vers `/gestion/personnes/{id}/`, depuis les dossiers ou les notifications, gardent la fiche en pleine page.
- Correction pour tous les tableaux : le nom dans la première colonne est en noir, et non plus en gris.

## Fichiers
- `app/Views/gestion/personnes.php` (réécrite), `personnes-liste.php` et `personne-modale.php` (nouveaux), `personne.php` (lien de retour masqué en modale)
- `app/Controllers/Gestion/PersonneController.php` (`liste`, fiche en fragment)
- `routes/web.php` : GET `/gestion/personnes/liste`
- `public/assets/css/gestion-refonte.css`
- `bin/recette.php` : matrice des droits

## Contrôles
- Dans le navigateur :
  - liste affichée ;
  - la mini-carte « Avec un dossier ouvert » filtre bien, et la liste déroulante se met à jour ;
  - la fiche s'ouvre en modale avec les informations du client.
- Robot : 288/288.
