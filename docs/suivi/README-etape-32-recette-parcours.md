# Étape 32 : recette du parcours complet (8 décembre 2026)

Plan : [../plan-recette-parcours-complet.md](../plan-recette-parcours-complet.md). Test fait dans le navigateur intégré, en local, en changeant de compte à chaque poste. Toutes les données sont fictives.

## Parcours suivi
| Étape | Compte | Résultat |
| --- | --- | --- |
| Prospect « Awa Parcours » saisi en campagne, puis attribué | Prospection | OK |
| Appel « Intéressée », rendez-vous proposé, transmission à l'accueil | Commerciale | OK |
| Rendez-vous confirmé et attribué au conseiller ; arrivée de la visiteuse | Secrétaire | OK |
| Notification « Une personne vous attend », Recevoir, rattachement à la fiche | Conseiller | **Bloqué (403), corrigé** |
| Ouverture du dossier TAY-2026-000003, pièces demandées, note visible | Conseiller | OK, mais aucune démarche publiée (voir B) |
| Création du compte client avec le même e-mail | Cliente | **Dossier invisible, corrigé par la fusion** |
| Fusion des deux fiches (dossier + compte) | Administrateur | **Refusée, corrigée** |
| Dépôt des pièces, refus du passeport, nouveau dépôt | Cliente / Conseiller | OK, la boucle de correction est claire |
| Échéance, candidature, note, transmission au traitement | Orientation | OK |
| Validation des pièces, admission obtenue | Traitement | OK |
| Devis 750 000 FCFA, deux échéances, règlement Wave, reçu PDF | Comptable | OK |
| Devis, solde, échéancier et reçu dans l'espace client | Cliente | OK |
| Clôture du dossier (Terminée) | Traitement | OK, sans alerte de solde (voir F) |
| Encaissement du solde après la clôture | Comptable | **Impossible, corrigé** |
| Assistant Alia (espace client et gestion) et assistant public | Tous | Amélioré (voir L) |

Robot `bin/recette.php` : 316 contrôles, 316 réussis, après les corrections.

## Défauts bloquants corrigés
1. **Visiteur introuvable pour le conseiller.** Il recevait « Une personne vous attend », mais le lien menait à une page 403. Un nouveau module `visiteurs` ouvre la liste et la fiche de visite (Recevoir, Terminer, rattacher) au conseiller, à l'orientation, au traitement et au comptable. L'ajout d'un visiteur et le bouton « Arrivé » restent à l'accueil.
2. **Dossier invisible pour le client.** Un client venu par la prospection ou l'accueil qui crée ensuite son compte reçoit une fiche neuve « à rapprocher ». La fusion était refusée dès qu'une fiche avait un compte. Elle est maintenant permise quand une seule des deux fiches a un compte : le compte suit la fiche conservée. Deux comptes ou un accès tuteur restent un cas à traiter à part.
3. **Solde impossible à encaisser après la clôture.** Un dossier « Terminé » masquait et refusait tout règlement. Le règlement reste possible tant qu'il reste un solde ; le devis et l'échéancier restent figés.
4. **Alia (espace connecté) répondait à côté.**
   - Un client qui n'a qu'un dossier reçoit le détail (pièces, devis, réglé, reste à payer) sans taper la référence.
   - Les questions sur le paiement sont reconnues (« payer », « reste », « montant », « prix »).
   - L'état des pièces s'affiche en clair (« validée », « à corriger »).
   - Les rendez-vous sont affichés avec leur date.
   - Côté gestion, Alia répond à « Comment clôturer un dossier ? », « Quelles pièces vérifier ? » et « Comment recevoir un visiteur ? ».

## Améliorations proposées (non faites, à décider)
- **A. Fait à l’étape 33 : inviter le client depuis sa fiche.**
  - Un bouton « Inviter à créer son espace » enverrait un lien par e-mail qui relie directement le compte à la fiche existante.
  - L'administrateur n'aurait plus à fusionner les fiches à la main.
  - L'écran de fusion n'indique pas non plus quelle fiche porte le compte ni les dossiers.
- **B. Fait à l’étape 33 (avertissement ; publication par l’agence) : démarches d’admission en brouillon.**
  - Toutes les démarches d'admission sont en brouillon. Le dossier s'ouvre donc sans étapes ni pièces, alors que l'écran recommande la « démarche automatique ».
  - À faire : les publier (Paramètres → Modèles de procédure), et avertir quand aucune démarche ne correspond.
- **C. Double saisie à l'accueil.**
  - La secrétaire ressaisit le visiteur, alors que le prospect et le rendez-vous existent déjà.
  - Proposer une recherche par téléphone qui préremplit le formulaire.
  - Reprendre aussi sur la fiche les informations de la visite (numéro du parent, niveau, commentaire) lors du rattachement.
- **D. Ma journée du conseiller** : ajouter un bloc « Ils vous attendent à l'accueil ». Aujourd'hui, seule la notification le signale.
- **E. Ma journée de la comptable** : afficher « Devis à établir » et « Soldes à encaisser » plutôt que les nouveaux dossiers.
- **F. Clôture d'un dossier** : avertir quand il reste un solde à encaisser.
- **G. Rendez-vous passés restés « Confirmé »** : rappeler de les marquer « Honoré » ou « Absent ».
- **H. Libellés à corriger.**
  - Le rendez-vous indique « proposé par la prospection » alors que la commerciale l'a proposé.
  - L'espace client affiche « Une pièce est attendue » alors que deux pièces sont attendues.
  - Sur « Pièces à vérifier », le bouton « Ouvrir un dossier » prête à confusion pour le traitement.
- **I. Fiche client** : le formulaire « Ouvrir un dossier » est en bas de page ; le placer derrière un bouton en haut de page, en modale, comme ailleurs.
- **L. Les deux assistants.**
  - Alia, dans les espaces connectés, fonctionne par règles (mots-clés et données du compte) et n'utilise pas d'IA générative. Pour une question générale (visa, études), elle renvoie un extrait brut de la base de connaissances.
  - L'assistant public, qui passe par OpenRouter avec recherche en ligne, répond bien et à jour, mais en 25 à 30 secondes.
  - Recommandation : envoyer les questions générales des espaces connectés vers l'assistant public, et garder les règles pour les données du compte.

## Données de test créées (locales)
- Prospect n° 33 ;
- fiche n° 45 (la fiche n° 46 y est fusionnée) ;
- rendez-vous RDV-2026-000002 et visite n° 5 ;
- dossier TAY-2026-000003 ;
- reçus DKR-2026-000002 et suivant ;
- compte client `qa-parcours@taysir.test`, dont le mot de passe est dans `storage/recette-comptes-locaux.md` (hors dépôt).

## Fichiers modifiés
`app/Services/Access.php`, `routes/web.php`, `app/Controllers/Gestion/ReceptionController.php`, `app/Views/gestion/accueil-agence.php`, `app/Models/Reception.php`, `app/Controllers/Gestion/FinanceController.php`, `app/Views/gestion/finance.php`, `app/Services/Assistant/WorkspaceAnswers.php`, `bin/recette.php`, `docs/plan-recette-parcours-complet.md`, cette fiche, le journal et `README.md`.
