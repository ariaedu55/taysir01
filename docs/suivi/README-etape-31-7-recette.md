# Étape 31.7 : recette d’ensemble sur téléphone et tablette

## Ce qui a été contrôlé
- Contrôle automatique à 375, 768 et 1024 px de largeur sur 12 pages (Visiteurs, Clients, Dossiers, Rendez-vous, Agenda, Soldes, Dépenses, Personnel, Journal, E-mails, Messages, Paramètres) : la page ne déborde pas, aucun tableau ne défile horizontalement et aucune cellule n’est écrasée.
- Contrôle à l’écran sur téléphone (375 × 812) :
  - Dossiers : mini-cartes 2 × 2, recherche, filtres et lignes en cartes empilées ; la modale du dossier s’ouvre sur toute la largeur et le bouton « Pleine page » fonctionne ;
  - Visiteurs : boutons du haut, mini-cartes, recherche, filtres d’état et de période, message quand la liste est vide ;
  - Liste des clients : mini-cartes qui filtrent, cartes des clients, modale de la fiche avec la section « Informations du client ».
- Le robot `bin/recette.php` passe en entier (316/316).

## Résultat
Aucun défaut trouvé, donc aucune correction. Le navigateur a été remis en affichage bureau.

## Dette
Pas de nouveaux tests automatiques (règle « tests reportés ») ; la recette finale du projet de gestion reste à faire avant la production.
