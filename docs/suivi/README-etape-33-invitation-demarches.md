# Étape 33 : invitation du client et démarches non publiées

Suite de la recette du parcours complet ([étape 32](README-etape-32-recette-parcours.md)), améliorations A et B, demandées le 8 décembre 2026.

## A. Inviter le client à créer son espace
- **Problème.** Un client enregistré par l'accueil, la prospection ou un conseiller qui crée ensuite son compte reçoit une fiche neuve. Il ne voit pas son dossier tant que l'administrateur n'a pas fusionné les fiches.
- **Solution.** La fiche client a maintenant un bouton vert **« Inviter à créer son espace »**.
  - Le compte client est créé tout de suite, relié à la fiche, donc à ses dossiers et rendez-vous.
  - Le client reçoit un e-mail « Votre espace client Taysir est prêt » avec un lien valable 72 heures pour choisir son mot de passe.
  - La page du lien affiche « Activez votre espace ». Après validation, le client est connecté et voit son dossier : « Votre espace est activé ».
  - Tant que le client ne s'est jamais connecté, le bouton devient **« Renvoyer l'invitation »**. Ensuite, il disparaît : le client utilise « Mot de passe oublié ».
- **Garde-fous.**
  - Seuls l'administrateur, la secrétaire, le conseiller, l'orientation et le traitement peuvent inviter, et seulement dans leur périmètre. La comptabilité et la prospection ne le peuvent pas.
  - Il faut une adresse e-mail valide sur la fiche.
  - Si un compte existe déjà avec cette adresse, rien n'est créé, et le message renvoie vers « Fiches à rapprocher ».
  - L'invitation est inscrite au journal (`client_invite`).
  - Le contenu de l'e-mail est effacé après l'envoi, comme celui du mot de passe oublié, car il contient le lien.
- **Testé dans le navigateur.**
  - Le conseiller crée la fiche « Moussa Invitation », ouvre un dossier et envoie l'invitation.
  - Le lien de l'e-mail mène à « Activez votre espace ». Après le choix du mot de passe, l'espace s'ouvre avec le dossier TAY-2026-000004, sans aucune fusion.

## B. Démarches non publiées
- **Constat.**
  - Les démarches d'admission, de logement, de prise en charge, de billet et d'hôtel, ainsi que les démarches générales et Canada du visa, existent (3 à 5 étapes), mais elles sont en **brouillon** et n'ont jamais été vérifiées.
  - Seule « Visa études · France » est publiée.
  - Un dossier ouvert avec « Démarche automatique » n'avait donc ni étapes ni pièces, sans le dire.
- **Ce qui change.**
  - À l'ouverture du dossier, un message orange l'indique : « Aucune démarche publiée ne correspond à ce service et à ce pays ».
  - Dans le dossier, la section **Pièces attendues** affiche le même avertissement. L'administrateur y trouve un lien vers *Paramètres → Modèles de procédure* ; les autres postes sont invités à le signaler.
- **Ce qui reste à faire par l'agence.** Relire chaque démarche, la marquer vérifiée (avec ses sources), puis la publier. Ce contenu engage l'agence, je ne l'ai donc pas publié à sa place. À faire aussi en ligne après la mise à jour.

## Contrôles
- Robot `bin/recette.php` : 317 contrôles, 317 réussis. Le nouveau contrôle « 33 » vérifie qu'un seul compte est relié, que le lien est émis et que la comptabilité est refusée.
- Comptes de test ajoutés dans `storage/recette-comptes-locaux.md` (hors dépôt).

## Fichiers modifiés
- `app/Controllers/Gestion/PersonneController.php`, `app/Models/User.php`, `app/Services/Notifier.php`, `app/Models/MailOutbox.php`
- `app/Views/gestion/personne.php`, `app/Views/gestion/e-mails-liste.php`
- `app/Controllers/PasswordController.php`, `app/Views/auth/reset.php`
- `app/Views/gestion/dossier.php`, `routes/web.php`, `bin/recette.php`
- cette fiche, le journal et `README.md`
