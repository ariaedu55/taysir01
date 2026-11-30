# Étapes 25 à 27 terminées — gestion du personnel

**Date** : 30/11/2026 · **Plan** : [docs/plan-refonte-gestion-5.md](../plan-refonte-gestion-5.md) (avec la carte des accès par rôle relevée dans l’ancien système) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes 25 à 27)

## Menu

La section **Gestion du personnel** contient trois entrées : **Ajouter un membre**, **Liste du personnel** et **Personnel révoqué**.

## Étape 25 — Ajouter un membre (plus d’invitation)

- Le bouton « Ajouter un membre », en haut de la liste (et l’entrée du menu), ouvre une modale avec :
  - la **photo de profil** et son aperçu ;
  - le prénom et le nom ;
  - l’**e-mail** ;
  - le téléphone avec l’indicatif (facultatif) ;
  - le **mot de passe** avec sa confirmation, et les boutons « Générer » et « Afficher » ;
  - le **rôle** : le résumé de ses accès s’affiche dès qu’on le choisit.
- Le compte est **actif tout de suite**. Il n’y a plus d’invitation par e-mail ; le membre change son mot de passe depuis « Mon profil ».
- Le mot de passe compte 10 caractères au moins, avec des lettres et des chiffres.
- La photo (JPEG, PNG ou WebP, 2 Mo au plus) est contrôlée sur son contenu. Elle est rangée dans un dossier privé et n’est servie qu’aux membres de l’équipe connectés.
- Migration 032 : `photo`, `deactivated_at`, `deactivated_by`, `deactivation_reason` et `anonymized_at` sur `users`.

## Étape 26 — Liste du personnel

- On n’y voit que les membres actifs.
- Mini-cartes : membres actifs, administrateurs, connectés cette semaine, révoqués.
- Tableau : photo ou initiales, nom et e-mail, rôle et missions, téléphone, dernière connexion, dossiers en cours.
- Un clic sur la ligne ouvre **Modifier** : photo, rôle (avec ses accès), téléphone, nouveau mot de passe, missions ponctuelles.
- Le bouton **« Révoquer »** demande un motif. **Il n’y a pas de bouton « Supprimer » dans cette liste.**
- On ne peut pas se révoquer soi-même, ni révoquer le dernier administrateur. Les dossiers du membre révoqué retournent dans la file de leur poste.

## Étape 27 — Personnel révoqué

- Tableau : membre, rôle, date de révocation, auteur, motif.
- **« Réintégrer »** rend l’accès au membre.
- **« Supprimer »**, avec confirmation :
  - un compte sans historique est supprimé ;
  - un compte avec un historique (connexions, dossiers, règlements…) est **anonymisé** : nom, e-mail, téléphone et photo effacés, connexion impossible, mais traçabilité gardée. Il disparaît des listes.

## Contrôles

- Navigateur :
  - un membre ajouté par la modale, avec le résumé du rôle qui s’affiche ;
  - le cycle complet sur ce membre : révocation, présence dans les révoqués, réintégration, révocation, suppression. Le journal garde les cinq actions.
- Robot de recette : **286/286** sur MySQL 8.4 et sur MariaDB 10.11.15. Trois contrôles ont été ajoutés :
  - ajout avec photo et connexion immédiate, refus d’un mot de passe trop faible, refus (403) pour la secrétaire ;
  - révocation, liste des révoqués, connexion refusée au membre révoqué, auto-révocation impossible ;
  - réintégration, puis suppression ou anonymisation.
- Répétition des migrations jusqu’à 032 : **19/19** sur les deux moteurs.
