# Refonte de la gestion, lot 6 : Visiteurs et Clients (repris de l'ancien système)

## Étape 28 : menu par responsabilités (terminée)
- **Visiteurs** : Ajouter un visiteur (modale ouverte), Liste des visiteurs, Tous les rendez-vous, Agenda.
- **Clients** : Ajouter un client, Liste des clients, Demandes (dossiers), Messages.
- « Clients et familles » devient « Liste des clients » et « Accueil de l'agence » devient « Visiteurs ». Chaque lien garde son module d'accès, donc chaque rôle ne voit que sa partie.

## Étape 29 : formulaire visiteur (terminée)
- Migration 033 : colonne JSON `details` sur `reception_visits` et sur `people`. `App\Services\FicheDetails` définit les champs.
- Champs du formulaire visiteur :
  - numéro du visiteur, numéro du parent ;
  - adresse, profession, entreprise ou école ;
  - classe ;
  - commentaire, pour noter le motif.
- Ces informations sont affichées sur la carte de la visite. Elles sont reprises sur la fiche client quand la visite est transformée en fiche.

## Étape 30 : formulaire client (terminée)
- Champs ajoutés :
  - téléphone 2, adresse, ville, profession, entreprise ;
  - niveau d'étude, établissement, filière demandée, université ;
  - destination, type de visa (liste), date de visite ;
  - commentaire.
- Ces informations sont affichées dans la section « Informations du client » de la fiche.
- L'espace client n'est pas touché : ces informations sont internes à l'agence.

## Suite
L'affichage des listes (4 colonnes, modale de détail, recherche dynamique, pagination AJAX) est prévu dans `docs/plan-refonte-affichage.md`.
