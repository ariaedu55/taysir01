# Étape 3 terminée — pop-ups d’accueil réalisés

**Date** : 29/11/2026 · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 3 »)

## Fonctionnement

1. À la connexion, la première page de l’espace inclut `partials/pop-ups.php`. Le partial appelle `PopUps::aMontrer()`, qui ne renvoie des cartes qu’une fois par jour et par compte (clé de session `popups_vus`).
2. `PopUps::pour()` construit les cartes à partir de plusieurs sources :
   - **client** : dossiers, pièces, échéances, rendez-vous, notifications ;
   - **équipe** : agenda, files, pièces déposées, tâches, prospects, finance, messages, e-mails, notifications ;
   - les annonces actives pour ce public ;
   - un conseil tiré de `config/pop-ups.php`.

   Une erreur de calcul est seulement journalisée : la page s’affiche quand même, sans pop-up.
3. `pop-ups.js` anime le carrousel :
   - boutons « Précédent », « Suivant » puis « Terminer » en vert ;
   - points de navigation ;
   - flèches du clavier, Échap ;
   - focus gardé dans la fenêtre ;
   - glissement du doigt sur mobile.
4. L’administrateur publie ses annonces et conseils sur `/gestion/pop-ups/` (menu « Pop-ups d’accueil »).
   - Il choisit le public, le ton, un bouton facultatif et des dates.
   - Un aperçu se met à jour en direct.
   - Il peut mettre un modèle en pause ou le supprimer.
   - Seules les adresses internes au site sont acceptées pour le bouton.

## Vérifications

| Contrôle | Résultat |
|---|---|
| Robot de recette MySQL 8.4 | **264/264** |
| Robot de recette MariaDB 10.11.15 | **264/264** |
| Répétition des migrations 011 → 028 → 011 → 028 | **19/19** sur les deux moteurs |
| Navigateur, équipe (bureau) | 5 cartes : point du jour, retard de paiement, pièces à vérifier, notifications, conseil. Navigation par boutons et par clavier |
| Navigateur, client (bureau et mobile) | Pop-up dès l’arrivée après connexion, feuille du bas sur mobile, barre d’avancement à 72 % |
| Page d’administration | Publication, aperçu en direct, diffusion ciblée : le client voit l’annonce, pas l’équipe |

Le contrôle ajouté au robot vérifie :

- la publication d’un modèle, et le refus d’un lien externe ;
- l’affichage instantané chez le client, puis aucun nouvel affichage le même jour ;
- l’absence de l’annonce client dans l’espace équipe ;
- le refus (403) pour la secrétaire.

## Reste à faire

- **Étape 1 (test réel du push)** : en attente du navigateur Chrome de l’utilisateur.
- Mise en ligne : migration 028 à déployer selon la procédure du README.
