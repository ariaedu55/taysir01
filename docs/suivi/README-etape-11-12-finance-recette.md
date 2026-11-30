# Étapes 11 et 12 terminées — Finance, puis recette d’ensemble

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-2.md](../plan-refonte-gestion-2.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 11 » et « 12 »)

## Étape 11 — Finance

**Soldes et échéances** :

- mini-cartes cliquables : devis, encaissé, reste à encaisser, en retard ;
- jauge du taux encaissé sur l’ensemble ;
- recherche ;
- tableau : client et dossier (avatar teinté selon la situation), devis, encaissé en barre de progression, solde (« Soldé » en vert), retard en pastille, prochaine échéance ;
- **toute la ligne mène à la finance du dossier**.

**Finance d’un dossier** :

- **Boutons en haut**, chacun dans sa modale : « Établir le devis » (ou « Modifier » tant qu’aucun règlement n’est saisi), « Ajouter une échéance », « Enregistrer un règlement ».
- **Mini-cartes dans leur section** : devis, encaissé (avec le nombre de règlements), reste à encaisser, en retard, prochaine échéance. S’y ajoute une jauge « % réglé » dans l’en-tête.
- **Échéancier** : chaque échéance a son état, calculé en imputant les règlements dans l’ordre des dates (payée, partiellement payée, partielle en retard, en retard, à venir), avec le reste dû.
- **Historique des paiements** en tableau :
  - date, montant, mode, numéro de reçu, saisi par ;
  - les règlements annulés restent barrés, avec leur motif ;
  - un clic sur la ligne ouvre le reçu PDF ;
  - l’administrateur annule un règlement par une modale qui demande le motif.
- La modale de règlement propose d’office le montant en retard, sinon la prochaine échéance, sinon le solde.
- En cas d’erreur, la modale de l’action concernée se rouvre avec la saisie.

## Étape 12 — Recette d’ensemble

| Contrôle | MySQL 8.4 | MariaDB 10.11.15 |
|---|---|---|
| Robot de recette | **265/265** | **265/265** |
| Répétition des migrations 011 → 029 → 011 → 029 | **19/19** | **19/19** |
| Robot agenda | conforme | — |

- Navigateur, bureau 1366 × 860 : chaque page refaite a été ouverte et ses modales testées.
- Mobile 375 × 812 : pas de défilement horizontal. Les filtres des dossiers passent sur deux colonnes.

**Données de démonstration créées en local** (base de développement uniquement) :

- l’établissement « Lycée Faidherbe » ;
- la visite de « Fatou Ndiaye » ;
- le rendez-vous RDV-2026-000001 d’« Ibrahima Sarr ».

## Reste à faire

- Validation par l’utilisateur, puis un seul commit et la mise en ligne (migrations 028 et 029).
- Pages laissées pour une passe suivante, à la demande de l’utilisateur : Messages et la partie Administration.
- Test réel des notifications push : en attente de Chrome.
