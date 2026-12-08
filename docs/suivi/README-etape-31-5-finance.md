# Étape 31.5 : Soldes et échéances, Dépenses

Plan : `docs/plan-refonte-affichage.md`, étape 5.

## Constat
Ces deux pages utilisaient déjà la navigation en panneaux de la prospection, avec recherche en temps réel, pagination AJAX et fiche ouverte par-dessus la liste. Il restait trop de colonnes.

## Ce qui change
- **Soldes, par dossier** : Client (avec la référence et le service en dessous), Encaissé (barre), Solde, En retard.
  - Retirées : « Devis », « Service et établissement » et « Prochaine échéance ». Ces informations sont dans la fiche finance du dossier.
- **Soldes, par établissement ou par service** : le groupe, Encaissé, Solde, En retard. La colonne « Dossiers » est retirée.
- **Dépenses** : Dépense, Date, Montant, État. « Personne concernée » et « Saisie par » sont visibles dans la fiche de la dépense.

## Fichiers
- `app/Views/gestion/finance-synthese.php`, `app/Views/gestion/depenses.php` (colonnes)
- `app/Controllers/Gestion/FinanceApiController.php` (sous-titre du client)

## Contrôles
- Les deux pages s'affichent avec 4 colonnes.
- Robot : 288/288.
