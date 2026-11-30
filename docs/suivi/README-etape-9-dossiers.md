# Étape 9 terminée — Dossiers

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-2.md](../plan-refonte-gestion-2.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 9 »)

## Ce qui change

- **Mini-cartes cliquables**, chacune filtre la liste :
  - tous les dossiers, nouveaux, en cours, en attente du client, terminés ;
  - **à prendre** (postes qui reçoivent des dossiers) ;
  - **pièces à vérifier** ;
  - **paiement en retard** (postes qui ont accès à la finance).
- **Filtres en grille**, à appliquer avec « Filtrer » ou à retirer d’un coup avec « Effacer » :
  - statut, service, pays, motif ;
  - **établissement** : celui de la fiche de demande et ceux des résultats d’admission du périmètre ;
  - **responsable** ;
  - **ouvert depuis** : 7 jours, 30 jours, 3 mois ou 1 an ;
  - **pièces** : incomplètes ou à vérifier.

  Les vues « Tout mon périmètre », « Mes dossiers » et « À prendre » sont conservées.
- **Tableau** :
  - avatar et référence ;
  - service en gras, avec pays et motif dessous ;
  - statut en pastille ;
  - responsables ;
  - **avancement des pièces en barre** (vert quand tout est reçu) ;
  - toute la ligne est cliquable vers le dossier.
- Bouton « Ouvrir un dossier » en haut : il mène aux fiches clients, car un dossier s’ouvre toujours depuis la fiche de la personne.

## Contrôles

- Navigateur (1366 × 860) : liste, filtre par mini-carte (« Pièces à vérifier »).
- Chaque filtre répond 200 avec le bon nombre de dossiers : retard de paiement, établissement, responsable, période, pièces incomplètes, vue combinée.

## Étape suivante

Étape 10 : Rendez-vous.
