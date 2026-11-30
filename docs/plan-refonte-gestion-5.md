# Plan — gestion du personnel (30/11/2026)

Suivi : [docs/suivi/README-fichiers-modifies.md](suivi/README-fichiers-modifies.md), fiche `docs/suivi/README-etape-25-27-personnel.md`, section « Suivi des étapes » du [README](../README.md).

## Référence : rôles et accès dans l’ancien système

L’ancien système compte huit rôles du personnel. Un membre a un seul rôle, une photo, et un état « supprimé » qui correspond au personnel révoqué.

| Rôle | Ce que le rôle voyait dans l’ancien système | Équivalent dans le nouveau système |
|---|---|---|
| Administrateur | Tout. En plus : personnel, paramètres, statistiques, prospects et rattachement, visiteurs, conseil, comptabilité, dépenses, orientation, traitement, archives (contrats) | Toutes les sections, la gestion du personnel et les paramètres |
| Secrétaire | Statistiques, visiteurs | Accueil agence, clients et familles, agenda et rendez-vous, messages, dossiers (vue d’ensemble) |
| Agent de prospection | Statistiques, prospects | Prospects, établissements, campagnes, import |
| Commerciale | Statistiques, ses prospects, rendez-vous | Ses prospects attribués et leurs rendez-vous |
| Conseiller | Statistiques, service conseil | Dossiers qui lui sont confiés, clients et familles, agenda |
| Agent d’orientation | Statistiques, orientation (élèves, élèves orientés, rendez-vous) | Service orientation, dossiers confiés, agenda |
| Agent de traitement | Statistiques, traitement (liste des clients) | Service traitement, dossiers confiés, pièces à vérifier |
| Comptable | Statistiques, comptabilité (paiements, clients en règle), dépenses | Soldes et échéances, dépenses, exports, dossiers (vue d’ensemble) |

## Étape 25 — Ajouter un membre (plus d’invitation)

- Migration 032 sur `users` : `photo`, `deactivated_at`, `deactivated_by`, `deactivation_reason`, `anonymized_at`.
- Le bouton **« Ajouter un membre »**, toujours en haut de page, ouvre une modale avec :
  - prénom et nom ;
  - e-mail ;
  - **mot de passe**, avec confirmation et un bouton « Générer » ;
  - **rôle**, avec le résumé de ses accès qui s’affiche au choix ;
  - **photo de profil** (JPEG, PNG ou WebP, 2 Mo au plus) ;
  - téléphone (facultatif).
- **Le compte est actif tout de suite**, sans invitation par e-mail. Le membre pourra changer son mot de passe depuis « Mon profil ».
- La photo est rangée dans un dossier privé (`storage/uploads/personnel/`) et n’est servie qu’aux membres de l’équipe connectés.

## Étape 26 — Liste du personnel

- Seuls les membres actifs y figurent.
- Mini-cartes : membres actifs, administrateurs, connectés cette semaine, révoqués.
- Tableau : photo ou initiales, nom et e-mail, rôle, téléphone, dernière connexion, dossiers en cours.
- Un clic sur la ligne ouvre la modale **Modifier** :
  - rôle ;
  - missions ;
  - téléphone ;
  - photo ;
  - nouveau mot de passe.
- Le bouton **« Révoquer »** demande un motif et le confirme. **Il n’y a pas de bouton « Supprimer » dans cette liste.**
- La révocation est refusée pour son propre compte et pour le dernier administrateur. Les dossiers du membre retournent dans la file de leur poste.

## Étape 27 — Personnel révoqué

- Page **`/gestion/equipe/revoques/`** : membres désactivés, avec la date, le motif et l’auteur de la révocation.
- **« Réintégrer »** rend l’accès au membre.
- **« Supprimer définitivement »**, avec confirmation :
  - un compte sans aucun historique est supprimé ;
  - un compte qui a un historique (dossiers, journal, règlements…) est **anonymisé**. Son nom et son e-mail sont effacés et sa photo supprimée, mais la traçabilité des actions passées reste. Il disparaît des listes.
- **Menu** : la section « Gestion du personnel » contient « Ajouter un membre », « Liste du personnel » et « Personnel révoqué ».

## Recette

- Contrôles du robot : création avec mot de passe et connexion immédiate, photo, révocation (refusée pour soi-même), liste des révoqués, réintégration, suppression ou anonymisation, refus (403) pour un autre poste.
- Répétition des migrations jusqu’à 032, sur MySQL et MariaDB.
