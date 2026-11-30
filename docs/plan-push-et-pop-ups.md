# Plan — test réel des notifications push et pop-ups d’accueil

Demandé le 29/11/2026. Le suivi se trouve dans [docs/suivi/](suivi/) :

- [README-fichiers-modifies.md](suivi/README-fichiers-modifies.md) : journal de chaque fichier créé ou modifié ;
- un fichier `README-etape-N-….md` à la fin de chaque étape ;
- la section « Suivi des étapes » du [README général](../README.md) quand une étape est validée.

## Étape 1 — Tester un vrai push, de bout en bout

1. Ouvrir le site dans le vrai navigateur de l’utilisateur (Chrome), se connecter avec un compte de recette.
2. Ouvrir « Notifications » et cliquer sur « Activer sur cet appareil ». La fenêtre d’autorisation de Chrome est cliquée par l’utilisateur.
3. Vérifier l’activation : appareil enregistré en base, jeton accepté par Firebase.
4. Simuler une notification. Elle doit apparaître sur l’ordinateur (centre de notifications Windows), puis s’ouvrir sur la bonne page au clic.
5. Corriger tout défaut trouvé, puis consigner le résultat.

## Étape 2 — Concevoir les pop-ups d’accueil

À chaque entrée dans son espace (première page de la journée), la personne voit **instantanément** une série de pop-ups qui résument sa situation. Le contenu est calculé côté serveur et inclus dans la page : aucun chargement à attendre.

**Client** (dans l’ordre d’urgence) :

| Type | Contenu |
|---|---|
| Alerte | Pièce à corriger, pièce expirée, paiement en retard |
| Rappel | Rendez-vous à venir (7 jours), échéance de paiement proche |
| Action | Pièces à déposer (liste), réponse attendue par le conseiller |
| Dossier | État de chaque dossier ouvert : étape, avancement, prochaine action |
| Notifications | Nombre de notifications non lues |
| Conseil | Conseil d’expert adapté à la démarche (visa, admission, logement, orientation), qui change chaque jour |
| Bienvenue | Pas encore de dossier : lancer une démarche ou prendre rendez-vous |
| Annonce | Message de l’agence publié par l’administrateur |

**Équipe**, selon le poste et les droits :

- rendez-vous du jour, rendez-vous à confirmer ;
- dossiers à prendre ;
- pièces à vérifier ;
- tâches du jour et en retard ;
- prospects à rappeler ;
- paiements en retard ;
- messages de contact, e-mails en échec ;
- alertes non lues ;
- conseil du jour du métier ;
- annonce interne.

**Modèles gérés par l’administrateur** : une page `/gestion/pop-ups/` permet de créer des annonces et des conseils. Chacun a un public (clients, équipe, tous), un ton, un bouton et des dates de diffusion, avec un aperçu.

**Design** (charte) :

- Poppins seule ;
- surfaces teintées par ton : bleu, vert, orange, rouge clairs ; jamais de bordure colorée ni de dégradé ; texte noir ;
- carte claire sur un voile sombre flouté, grande icône dans un disque teinté ;
- étiquette « 2 / 5 · Rappel », barre d’avancement pleine pour un dossier, points de navigation ;
- boutons « Précédent » / « Suivant » ; bouton principal bleu, orange pour une alerte ;
- animation d’entrée et de passage ; mouvement réduit respecté ;
- clavier : flèches, Échap, focus gardé dans la fenêtre ;
- sur mobile, feuille du bas avec glissement.

## Étape 3 — Réaliser

- Migration 028 : `popup_messages`.
- Service `app/Services/PopUps.php` pour la sélection selon la situation, et `config/pop-ups.php` pour les conseils.
- Partial, CSS et JS des pop-ups dans les deux espaces.
- Page d’administration des modèles, avec droits, menu et journal.

## Étape 4 — Vérifier et documenter

- Contrôles du robot de recette, puis vérification dans le navigateur (bureau et mobile, client et équipe).
- Fichier de fin d’étape, puis README général.

## Étape 5 — Corrections de design de l’espace de gestion (revue administrateur du 29/11/2026)

Parcours de toutes les pages du menu en administrateur, en largeur bureau, puis correction des dix défauts relevés :

1. **Fiche dossier** :
   - colonnes équilibrées : échéances et informations passent à gauche ;
   - vrais boutons « + » au lieu des triangles ▶ ;
   - « Remettre dans la file » devient un bouton.
2. **Pilotage** :
   - graphiques de même largeur ;
   - axe des mois abrégé, avec l’année au premier mois et en janvier ;
   - zéros masqués, valeur exacte au survol.
3. **Agenda** : titre au poids des cartes, bascule Jour / Semaine, vue de la semaine en sept colonnes avec le jour courant teinté, bouton « Aujourd’hui ».
4. **Journal d’audit** :
   - auteur sur une ligne ;
   - objet en français ;
   - détail en étiquettes lisibles ;
   - adresse IP à part ;
   - libellés de toutes les actions.
5. **E-mails** : libellés lisibles pour tous les types (rappels, résumé quotidien, essai…), et la clé technique de regroupement n’est plus affichée.
6. **Modèles de messages** : liste avec aperçu du texte, formulaire déplié seulement pour modifier ou créer.
7. **Prospects** : formulaire d’ajout ouvert par le bouton du haut, filtres sur une grille.
8. **Soldes et échéances** : montants insécables.
9. **Mon profil et durées de conservation** : grilles équilibrées, sans carte isolée.
10. **Équipe** : bouton « Gérer » teinté, aligné à droite de chaque membre.

Hors design : toutes les démarches de « Démarches et pièces » sont en brouillon. C’est à l’agence de les vérifier et de les publier.
