# Étapes 6 et 7 terminées — fondations, puis Établissements, Campagnes et Prospects

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-2.md](../plan-refonte-gestion-2.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 6 » et « 7 »)

## Étape 6 — fondations

- **Modale commune** (`partials/g-modal-debut.php` et `g-modal-fin.php`, `gestion-refonte.js`).
  - Un bouton `data-modal="id"` l’ouvre au-dessus de la page.
  - Échap, la croix ou un clic sur le voile la ferment.
  - Elle se rouvre d’elle-même si l’enregistrement échoue.
  - Sur mobile, elle s’ouvre en feuille du bas.
- **Tableaux** (`gestion-refonte.css`) :
  - lignes séparées, une sur deux teintée ;
  - survol bleu clair et flèche « › » en bout de ligne ;
  - nombres alignés à droite ;
  - cellule avec avatar.
  - **Toute la ligne est cliquable** (`tr[data-href]`), y compris au clavier avec Entrée ; Ctrl+clic ouvre un nouvel onglet.

## Étape 7 — prospection

- **Menu** : Prospection regroupe désormais Prospects, Établissements et Campagnes, chacun sur sa page. Le bouton « Établissements et campagnes » est supprimé. Seule l’entrée de la page affichée est en surbrillance.
- **Établissements** : fiche complète, comme dans l’ancien système (type, ville, adresse, contact et fonction, téléphone, notes, état).
  - mini-cartes : total, actifs, prospects collectés, transmis, actifs sans prospect ;
  - recherche et filtres ;
  - tableau cliquable ;
  - « Ajouter un établissement » en modale.
- **Fiche d’un établissement** :
  - contact cliquable pour appeler ;
  - indicateurs : prospects, à rappeler, intéressés, transmis, campagnes ;
  - tableau des prospects (ligne vers la fiche du prospect) ;
  - répartition par campagne ;
  - « Modifier » en modale.
- **Campagnes** :
  - mini-cartes cliquables : en cours, à venir, terminées, prospects collectés ;
  - tableau cliquable vers les prospects de la campagne ;
  - **objectif de collecte** affiché en barre de progression ;
  - « Créer une campagne » et « Modifier » en modale.
- **Prospects** :
  - « Ajouter un prospect » en modale, avec un lien pour créer l’établissement s’il manque ;
  - tableau avec avatar, établissement et niveau, campagne et agence ;
  - lignes cliquables.

  Un établissement désactivé n’est plus proposé à la saisie.
- **Clients et familles** : nouveau nom de l’entrée « Personnes » (choix de l’utilisateur ; le personnel reste dans « Équipe »).

## Contrôles

- Navigateur (1366 × 860) : ajout d’un établissement par la modale, ligne cliquée vers sa fiche, page Campagnes, modale prospect.
- Robot de recette : **265/265** (MySQL 8.4). La nouvelle page figure dans la matrice des droits.

## Étape suivante

Étape 8 : Accueil agence et Clients et familles.
