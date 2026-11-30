# Étape 31.3 : Dossiers et pages des services

Plan : `docs/plan-refonte-affichage.md`, étape 3. Elle s'appuie sur le socle de l'étape 31.1.

## Pages concernées
Elles partagent une seule vue : Dossiers (`/gestion/dossiers/`), Élèves à orienter, Élèves orientés, Clients en traitement et Pièces à vérifier.

## Ce qui change
- Les huit filtres, le bouton « Filtrer » et le sélecteur noir « Tout mon périmètre » sont retirés.
- Barre unique, en temps réel :
  - recherche par nom, référence, e-mail ou téléphone ;
  - filtre Statut ;
  - filtre Service, sur la page Dossiers seulement ;
  - filtre Responsable : « Tout mon périmètre, Mes dossiers, À prendre » pour un membre qui prend des dossiers, sinon le choix d'une personne.
- Mini-cartes cliquables : nouveaux, en cours, en attente du client, terminés, à prendre, pièces à vérifier, paiement en retard. Elles posent le filtre en AJAX ; un second clic l'enlève.
- Tableau en 4 colonnes : Client et dossier, Démarche, Statut (avec « À prendre »), Pièces (barre de progression). Les responsables sont visibles dans le dossier.
- 30 dossiers par page, pagination AJAX.
- Un clic sur la ligne ouvre le dossier complet en modale (`dossier-modale.php`), avec un bouton « Pleine page ». Les liens directs gardent la page entière.

## Fichiers
- `app/Views/gestion/dossiers.php` (réécrite), `dossiers-liste.php` et `dossier-modale.php` (nouveaux), `dossier.php` (lien de retour masqué en modale)
- `app/Controllers/Gestion/DossierController.php` : pagination, lignes servies avec `?liste=1` sur l'adresse de chaque page, ce qui garde les droits de chaque service ; fiche en fragment
- `app/Models/ServiceRequest.php` : recherche texte `q` dans `filtresPlus`
- `public/assets/js/liste-dynamique.js` : une mini-carte peut poser plusieurs filtres ; la fiche peut être rouverte par l'adresse avec une référence

## Contrôles
- Les 5 pages répondent sans erreur.
- La recherche « recette » trouve les 2 dossiers.
- La mini-carte « Pièces à vérifier » filtre (1 dossier), puis libère le filtre au second clic (2 dossiers).
- Le dossier s'ouvre en modale, avec `?fiche=` dans l'adresse.
- Robot : 288/288.
