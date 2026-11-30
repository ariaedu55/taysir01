# Étapes 20 à 24 terminées — menu par services, orientation et traitement, dépenses, équipes, paramètres

**Date** : 30/11/2026 · **Plan** : [docs/plan-refonte-gestion-4.md](../plan-refonte-gestion-4.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes 20 à 24)

## Étape 20 — menu organisé par sections

| Section | Entrées |
|---|---|
| (haut) | Ma journée |
| Prospection | Prospects, Établissements, Campagnes |
| Accueil et clients | Accueil agence, Clients et familles, Agenda, Rendez-vous, Messages |
| Dossiers | Tous les dossiers |
| **Service orientation** | Élèves à orienter, Élèves orientés, Rendez-vous d’orientation |
| **Service traitement** | Clients en traitement, Pièces à vérifier |
| Finance | Soldes et échéances, **Dépenses** |
| Pilotage | Tableau de pilotage |
| **Gestion des équipes** | Membres et postes |
| **Paramètres** | Paramètres (une seule entrée) |

- Chaque section n’apparaît qu’aux postes concernés :
  - Service orientation : administrateur et orientation ;
  - Service traitement : administrateur et traitement ;
  - Finance : administrateur et comptable.
- Les onze liens de réglage ont quitté le menu. Une page de réglage ouverte allume « Paramètres » et affiche un bouton « ← Paramètres ».

## Étape 21 — Service orientation et Service traitement

Ces pages reprennent la page Dossiers (mini-cartes comptées sur le service, filtres, tableau cliquable) avec un filtre propre :

- **Élèves à orienter** : confiés à l’orientation, pas encore transmis au traitement ;
- **Élèves orientés** : passés par l’orientation, transmis au traitement ou clos ;
- **Rendez-vous d’orientation** : motifs « choisir une filière » et « choisir un métier » ;
- **Clients en traitement** : confiés au traitement, encore ouverts ;
- **Pièces à vérifier** : une pièce déposée attend la vérification.

## Étape 22 — Dépenses (nouveau module, absent du nouveau système)

- Migration 031 (`expenses`) : motif, catégorie, montant, date, mode de paiement, personne concernée, dossier lié, notes, saisie et annulation tracées. Une dépense n’est jamais supprimée.
- Page **Dépenses** (administrateur, comptable) :
  - « Ajouter une dépense » en modale ;
  - mini-cartes : dépensé ce mois, mois précédent, depuis janvier, encaissé ce mois, **résultat du mois** (encaissé moins dépensé, en rouge s’il est négatif) ;
  - répartition du mois par catégorie, où chaque catégorie filtre la liste ;
  - liste avec recherche en temps réel et pages chargées en AJAX ;
  - fiche de la dépense en panneau, avec « Annuler la dépense » qui demande un motif.
- Catégories : loyer et charges, salaires, transport, frais consulaires, frais de dossier école, publicité, prospection, fournitures, énergie et internet, autre.

## Étape 23 — Gestion des équipes et Paramètres

- **Gestion des équipes** : section propre du menu (« Membres et postes »), page renommée « Gestion des équipes ».
- **Paramètres** : une page de cartes regroupées par thème. Seules les cartes permises au compte s’affichent.
  - Démarches et documents : démarches et pièces, modèles de messages.
  - Communication : e-mails envoyés, réglages SMTP, notifications push, pop-ups d’accueil, assistant IA.
  - Données et sécurité : fiches à rapprocher, journal d’audit, durées de conservation.

## Étape 24 — Recette

| Contrôle | MySQL 8.4 | MariaDB 10.11.15 |
|---|---|---|
| Robot de recette | **281/281** | **281/281** |
| Répétition des migrations 011 → 031 → 011 → 031 | **19/19** | **19/19** |

Ajouts au robot :

- les huit nouvelles pages dans la matrice des droits ;
- la saisie d’une dépense, sa présence dans la liste, son annulation avec motif, deux lignes au journal, et le refus (403) pour la secrétaire.

Données de démonstration locales : la dépense « Loyer de novembre ».
