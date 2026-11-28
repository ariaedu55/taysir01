# Mon profil

## Plan

1. Ouvrir « Mon profil » depuis les navigations de l’équipe et de l’espace client.
2. Permettre au compte connecté de modifier son prénom, son nom, son e-mail et son téléphone. Mettre à jour les coordonnées de la fiche personne liée si elle existe.
3. Demander le mot de passe actuel pour modifier l’adresse de connexion ou changer le mot de passe. Invalider les anciens liens de réinitialisation.
4. Vérifier le formulaire, les droits par espace, les erreurs de saisie et la connexion avec les nouvelles informations.

## Évolution de la page

Présenter les coordonnées et l’activité du compte dès l’ouverture. Placer les deux formulaires sur une page « Modifier mon profil ». Vérifier les compteurs avec deux comptes de périmètres différents avant de publier.

## Résultat

- « Mon profil » ouvre `/gestion/profil/` depuis la barre supérieure de l’équipe et `/mon-espace/profil/` depuis la navigation client, y compris sur téléphone. Les huit postes utilisent le même formulaire que les clients.
- Le prénom, le nom, l’adresse e-mail de connexion et le téléphone sont modifiables. Les coordonnées de la fiche personne liée suivent celles du compte client. Le rôle, le type de compte et l’agence sont gérés par les parcours existants.
- L’adresse e-mail est unique. Son changement demande le mot de passe actuel et remet son état de vérification à zéro. Le changement de mot de passe demande le mot de passe actuel et la confirmation du nouveau.
- Les deux opérations sensibles renouvellent la session courante et invalident les anciens liens de réinitialisation. Le changement de mot de passe déclenche la notification existante. Les entrées d’audit consignent l’opération sans coordonnées ni secrets.
- Les formulaires et le bouton de navigation ont été vérifiés dans Chrome à 320, 375, 768 et 1 440 px avec un compte client et un compte administrateur de recette.
- Les 252 contrôles du robot ont réussi sur MariaDB de recette, dont l’accès pour les huit postes, le cloisonnement entre espaces, la protection CSRF, l’unicité de l’e-mail et la reconnexion avec le nouveau mot de passe.

## Résultat de la page de synthèse

- « Mon profil » présente le nom, le prénom, l’adresse e-mail et le téléphone. L’équipe retrouve aussi son poste et son agence. La page client affiche le type de compte.
- Les indicateurs ouvrent les listes correspondantes. Le client voit ses demandes et rendez-vous, et le parent voit aussi les dossiers partagés. L’équipe voit ses dossiers, prospects, rendez-vous ou devis selon les droits déjà appliqués dans chaque module.
- « Modifier mon profil » ouvre les deux formulaires à l’adresse `/profil/modifier/` de l’espace connecté. Après une sauvegarde réussie, la synthèse affiche les informations à jour. Une erreur ramène au formulaire concerné.
- Les 254 contrôles MariaDB ont réussi. Le passage de la synthèse aux formulaires puis le retour ont été vérifiés dans Chrome à 320, 375, 768 et 1 440 px pour un client et un administrateur de recette.
