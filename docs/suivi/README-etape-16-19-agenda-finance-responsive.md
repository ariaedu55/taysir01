# Étapes 16 à 19 terminées — Agenda, Soldes et échéances, responsive, recette

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-3.md](../plan-refonte-gestion-3.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes 16 à 19)

## Étape 16 — l’Agenda a sa propre page

- Nouvelle entrée de menu **Agenda** (`/gestion/agenda/`) :
  - vue jour ou semaine ;
  - « Nouveau rendez-vous », « Mes disponibilités », « Durées par motif », « Liste des rendez-vous » ;
  - un clic sur un rendez-vous ouvre sa modale de traitement.
- **Rendez-vous** : mini-cartes, « Nouveau rendez-vous », « Ouvrir l’agenda » et le tableau seul. Les cartes « Aujourd’hui » et « Cette semaine » mènent à l’agenda.
- La modale de traitement est commune aux deux pages (`partials/rdv-traitement.php`).
- Après une action, on revient sur la page d’où l’on vient (agenda ou liste).

## Étape 17 — Soldes et échéances

- **Mini-cartes cliquables** : devis (tous les dossiers), encaissé (dossiers soldés), reste à encaisser, en retard. S’y ajoute la jauge du taux encaissé.
- **Trois lectures** au choix, avec recherche en temps réel et pagination dans chacune :
  - **par dossier** : client, service et établissement, encaissé en barre, solde, retard ; l’échéance et le devis sont masqués sur tablette ;
  - **par établissement de l’élève** : celui de sa fiche de demande, à défaut celui de sa prospection. Le tableau donne le nombre de dossiers, les montants et le nombre de dossiers en retard ; un clic ouvre les dossiers de l’établissement ;
  - **par service** (admission, visa…), avec la même cascade.
- Un clic sur un dossier charge sa **finance complète** dans un panneau : mini-cartes, échéancier avec état, historique des paiements, boutons devis, échéance et règlement en modales.
  - Après un enregistrement, la page revient avec la finance du dossier rouverte.
  - Une erreur s’affiche en tête de page.

## Étape 18 — responsive tablette et téléphone

- **Tableaux, partout dans la gestion** :
  - sur tablette (641 à 768 px), un vrai tableau, avec les colonnes secondaires masquées et la colonne principale lisible ;
  - sur téléphone, des cartes en deux colonnes, avec le libellé au-dessus de la valeur.
- **Fiches** :
  - en-tête compact sur téléphone ;
  - blocs sur trois, deux ou une colonne selon la largeur ;
  - boutons et sélecteurs de lecture qui passent à la ligne proprement.
- Défauts corrigés au passage :
  - une ancienne règle poussait toutes les cellules dans la colonne de droite sur téléphone ;
  - la colonne « Mis à jour » des dossiers était écrasée sur tablette ;
  - le compteur du module s’affichait sur trois entrées du menu.
- Vérifié en 1366 × 860, 768 × 1024 et 375 × 812 :
  - Prospects, Établissements, Campagnes ;
  - fiche du prospect ;
  - Agenda, Rendez-vous, Dossiers ;
  - Soldes et finance d’un dossier.

## Étape 19 — recette

| Contrôle | MySQL 8.4 | MariaDB 10.11.15 |
|---|---|---|
| Robot de recette | **273/273** | **273/273** |
| Répétition des migrations 011 → 030 → 011 → 030 | **19/19** | **19/19** |
| Robot agenda | conforme | — |

Ajouts au robot :

- les pages `/gestion/agenda/` et les points d’accès JSON de la prospection et de la finance, avec les droits attendus, dans la matrice ;
- des contrôles qui lisent désormais les données là où elles sont chargées (JSON, page Agenda).

## Reste à faire

- Validation par l’utilisateur, puis un seul commit et la mise en ligne (migrations 028, 029 et 030).
- Pages laissées pour une passe suivante : Messages et Administration.
- Test réel des notifications push : en attente de Chrome.
