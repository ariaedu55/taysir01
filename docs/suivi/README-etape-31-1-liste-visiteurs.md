# Étape 31.1 : socle des listes dynamiques et page Visiteurs

Plan : `docs/plan-refonte-affichage.md` (étapes 1 et 2, partie Visiteurs).

## Socle commun
- `public/assets/js/liste-dynamique.js`, chargé sur toutes les pages de la gestion :
  - recherche en temps réel (250 ms) et filtres en listes, sans bouton « Filtrer » ;
  - mini-cartes qui posent un filtre ;
  - pagination AJAX « Précédent / Suivant » : la page ne se recharge pas, donc la recherche reste en place ;
  - un clic sur la ligne (ou Entrée) ouvre une modale de détail chargée en AJAX (`?fragment=1`) ;
  - l'adresse porte `?fiche=ID`, ce qui permet de rouvrir le détail par un lien.
- `app/Views/partials/liste-pagination.php` : partie commune pour la pagination.
- Styles dans `gestion-refonte.css` : barre de filtres, pied de liste, modale de détail, mini-cartes cliquables.

## Page Visiteurs (/gestion/accueil/)
- Mini-cartes cliquables : visites du jour, en attente, en entretien, terminées, rendez-vous arrivés.
- « Attendus en rendez-vous aujourd’hui » : affiché seulement s'il y en a, avec le bouton « Arrivé ».
- La file d'attente en cartes, l'historique à 8 colonnes, l'encart « Rôle du guichet » et les modales par visite sont retirés.
- Liste des visiteurs en 4 colonnes : Visiteur (nom et téléphone), Type de visite, Arrivée, État.
  - Recherche par nom, téléphone ou e-mail.
  - Filtres : état, période (aujourd'hui, 7 jours, 30 jours, tout).
  - 30 visites par page.
- Modale de détail (`accueil-visite.php`, route GET `/gestion/accueil/{id}/`) :
  - toutes les informations de la visite (dont le parent, l'adresse, la classe et le commentaire) ;
  - les boutons Recevoir et Terminer ;
  - créer ou rattacher la fiche client, ou l'ouvrir si elle existe.
- Lignes de la liste : `accueil-liste.php`, route GET `/gestion/accueil/liste/`. Recherche dans `Reception::rechercher()` et `Reception::trouver()`.

## Contrôles
- Dans le navigateur :
  - la recherche sans résultat affiche « Aucun visiteur » ;
  - le détail s'ouvre en modale ;
  - « Recevoir » fait passer la visite en entretien.
- Robot : 287/287. La matrice des droits contient maintenant `/gestion/accueil/liste/`.
