# Plan — menu organisé par services, dépenses, gestion des équipes, page Paramètres (30/11/2026)

Suivi : [docs/suivi/README-fichiers-modifies.md](suivi/README-fichiers-modifies.md), fiches `docs/suivi/README-etape-N-….md`, section « Suivi des étapes » du [README](../README.md). Chaque étape est contrôlée (navigateur et robot de recette) avant la suivante.

## Constat (comparaison avec l’ancien système)

| Ancien système | Nouveau système avant ce lot |
|---|---|
| Service Orientation : liste des étudiants, étudiants orientés, rendez-vous | Le poste « orientation » reçoit des dossiers, mais sans section propre : tout est mêlé dans « Dossiers » |
| Service Traitement : liste des clients | Même chose : mêlé dans « Dossiers » |
| Dépenses : ajouter, lister | **Absent** |
| Gestion du personnel | « Équipe » rangé dans « Administration », avec les réglages |
| Réglages | Onze liens de réglage affichés dans le menu |

## Étape 20 — Menu organisé par sections

| Section | Entrées | Qui la voit |
|---|---|---|
| (haut) | Ma journée | tous |
| Prospection | Prospects, Établissements, Campagnes | administrateur, prospection, commerciale |
| Accueil et clients | Accueil agence, Clients et familles, Agenda, Rendez-vous, Messages | selon les droits de chaque page |
| Dossiers | Tous les dossiers | postes qui voient les dossiers |
| Service orientation | Élèves à orienter, Élèves orientés, Rendez-vous d’orientation | administrateur, orientation |
| Service traitement | Clients en traitement, Pièces à vérifier | administrateur, traitement |
| Finance | Soldes et échéances, Dépenses | administrateur, comptable |
| Pilotage | Tableau de pilotage | administrateur |
| Gestion des équipes | Membres et postes | administrateur |
| Paramètres | Paramètres (une seule entrée) | administrateur |

- Une page de réglage ouverte allume l’entrée « Paramètres » du menu.
- Le menu ne garde aucun lien de réglage.

## Étape 21 — Service orientation et Service traitement

- **Élèves à orienter** (`/gestion/orientation/`) : dossiers confiés à l’orientation (dans sa file ou à une personne) et pas encore transmis au traitement.
- **Élèves orientés** (`/gestion/orientation/orientes/`) : dossiers passés par l’orientation et transmis au traitement, ou clos.
- **Rendez-vous d’orientation** (`/gestion/orientation/rendez-vous/`) : les rendez-vous dont le motif est l’orientation (filières, métiers).
- **Clients en traitement** (`/gestion/traitement/`) : dossiers confiés au traitement, encore ouverts.
- **Pièces à vérifier** (`/gestion/traitement/pieces/`) : dossiers dont une pièce déposée attend la vérification.
- Ces pages réutilisent la page Dossiers (mini-cartes, filtres, tableau cliquable), avec un titre et un filtre propres.

## Étape 22 — Dépenses

- Migration 031 : table `expenses`.
  - Agence, catégorie, libellé, montant, date et mode de paiement.
  - Personne concernée, dossier lié (facultatif) et notes.
  - Saisie, et annulation avec son motif. Une dépense n’est jamais supprimée.
- Catégories :
  - loyer, salaires, transport, frais consulaires, frais de dossier école ;
  - publicité et communication, prospection et campagnes ;
  - fournitures, électricité, eau et internet, autre.
- Page `/gestion/depenses/` (administrateur, comptable) :
  - bouton « Ajouter une dépense » en modale ;
  - mini-cartes : ce mois, mois précédent, cette année, **résultat du mois** (encaissé moins dépensé) ;
  - répartition du mois par catégorie ;
  - liste dans l’explorateur : recherche en temps réel, pages chargées en AJAX ;
  - fiche de la dépense en panneau, avec l’annulation en modale.

## Étape 23 — Gestion des équipes et Paramètres

- **Gestion des équipes** : section propre du menu, page « Équipe » renommée « Gestion des équipes ».
- **Paramètres** (`/gestion/parametres/`) : une page qui regroupe les réglages en cartes.
  - Démarches et documents : démarches et pièces, modèles de messages.
  - Communication : e-mails, réglages e-mail, notifications push, pop-ups d’accueil, assistant IA.
  - Données et sécurité : journal d’audit, durées de conservation, fiches à rapprocher.

  Seules les cartes permises au compte s’affichent.

## Étape 24 — Recette

- Contrôles du robot :
  - nouvelles pages dans la matrice des droits ;
  - dépenses : saisie, annulation, refus à la secrétaire.
- Répétition des migrations jusqu’à 031, sur MySQL et sur MariaDB.
- Fiches de suivi, README, un seul commit à la validation.
