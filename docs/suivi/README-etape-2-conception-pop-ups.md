# Étape 2 terminée — conception des pop-ups d’accueil

**Date** : 29/11/2026 · **Plan** : [docs/plan-push-et-pop-ups.md](../plan-push-et-pop-ups.md#étape-2--concevoir-les-pop-ups-daccueil)

## Ce qui a été décidé

- **Quand** : à la première page de la journée dans l’espace (client ou équipe), juste après la connexion. Le contenu est calculé côté serveur et inclus dans la page : aucun délai de chargement. Le lien `?point-du-jour` permet de le revoir.
- **Quoi** : de 1 à 7 cartes, de la plus urgente à la plus légère.
  - **Alerte** : pièce à corriger, pièce expirée, paiement en retard, tâche en retard, e-mails en échec.
  - **Rappel** : rendez-vous, échéance de paiement.
  - **Action** : pièces à déposer, réponse attendue, dossiers à prendre, pièces à vérifier.
  - **Dossier** : avancement en pourcentage.
  - **Notifications non lues**, **annonce** de l’administrateur, **conseil** du jour.
- **Pour qui** : selon le rôle et les droits de chacun. Le client voit ses dossiers ; chaque poste de l’équipe ne voit que son périmètre.
- **Design** : celui de la charte, détaillé dans le plan.

## Étape suivante

Étape 3 : réalisation.
