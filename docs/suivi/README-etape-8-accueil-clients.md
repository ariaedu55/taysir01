# Étape 8 terminée — Accueil agence et Clients et familles

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-2.md](../plan-refonte-gestion-2.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 8 »)

## Accueil agence : le guichet de l’agence

**À quoi sert la page** :

- accueillir chaque personne qui se présente, avec ou sans rendez-vous ;
- noter le motif de sa visite (la liste reprend celle de l’ancien système : renseignement, frais d’étude de dossier cabinet ou école, versements, CAQ, permis d’études, prise en charge, hébergement, assurance, billet… et ajoute entretien d’orientation, dépôt de pièces et rendez-vous prévu) ;
- l’orienter vers un conseiller, **prévenu aussitôt** par une notification sur l’application et sur son téléphone ;
- suivre l’attente ;
- créer ou rattacher sa fiche client, pour que son dossier et ses paiements soient suivis.

**Ce qui change à l’écran** :

- **Mini-cartes** : visites du jour, en attente (avec l’attente moyenne), en entretien, terminées, rendez-vous arrivés sur le nombre attendu, nouvelles fiches.
- **File d’attente** en cartes, une par personne :
  - motif, heure d’arrivée, durée d’attente **en direct**, conseiller et contact ;
  - bouton « Recevoir » qui enregistre l’heure de prise en charge, puis « Terminer » qui enregistre l’heure de fin ;
  - « Fiche client » si la fiche existe, sinon « Créer ou rattacher la fiche » en modale, avec les fiches ressemblantes.
- **Rendez-vous du jour** : un bouton « Arrivé » fait entrer la personne dans la file, liée à son rendez-vous et à son conseiller.
- **Historique** des quinze derniers jours en tableau : motif, attente, durée de l’entretien, conseiller, fiche. La ligne mène à la fiche client.
- « Enregistrer une visite » s’ouvre en modale. En cas d’erreur, la modale se rouvre avec la saisie.
- Migration 029 : `visit_type`, `assigned_to`, `appointment_id`, `received_at` et `ended_at` sur `reception_visits`.

## Clients et familles (ancien nom : « Personnes »)

- Nouveau nom dans le menu et sur les pages. Le personnel de l’agence reste dans « Équipe ».
- **Mini-cartes cliquables** qui filtrent la liste : fiches, avec compte client, avec un dossier ouvert, issues de la prospection, à rapprocher.
- **Tableau** :
  - avatar teinté avec les initiales ;
  - coordonnées sur deux lignes, profil ;
  - activité (dossiers, rendez-vous) ;
  - origine en pastille ;
  - toute la ligne est cliquable.
- **« Nouvelle fiche » en modale**. Le formulaire est commun avec la page `/gestion/personnes/nouvelle/`, qui reste disponible.

## Contrôles

- Navigateur (1366 × 860) :
  - une visite enregistrée par la modale, avec un conseiller : elle apparaît dans la file avec l’attente en direct ;
  - la modale de fiche propose la fiche ressemblante ;
  - la liste « Clients et familles » et sa modale s’affichent correctement.
- Défauts corrigés au passage : un liseré coloré contraire à la charte (remplacé par une surface teintée), des avatars illisibles (conflit de classe), une colonne qui débordait.
- Robot de recette : **265/265**.

## Étape suivante

Étape 9 : Dossiers.
