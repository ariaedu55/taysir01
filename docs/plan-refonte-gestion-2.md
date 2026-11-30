# Plan — refonte de la gestion, deuxième passe (retours de l’utilisateur du 29/11/2026)

Suivi : [docs/suivi/README-fichiers-modifies.md](suivi/README-fichiers-modifies.md), une fiche `docs/suivi/README-etape-N-….md` par étape terminée, et l’état dans la section « Suivi des étapes » du [README](../README.md). **Chaque étape est contrôlée (navigateur et robot de recette) avant de passer à la suivante.** La partie Administration et la page Messages attendent une passe ultérieure.

## Principes communs (s’appliquent à toutes les pages traitées)

- **Boutons d’action en haut de page**, toujours visibles. Un clic ouvre le formulaire dans une **fenêtre modale** au-dessus de la page (position fixe, voile, fermeture par Échap, par la croix ou par un clic sur le voile, focus gardé). Aucun formulaire de création n’est affiché en dur dans la page. Si l’enregistrement échoue, la page revient avec la modale rouverte et les erreurs.
- **Mini-cartes indicatives** dans leur propre section en tête de page : icône et chiffre sur la même ligne, libellé dessous, surface teintée. Un clic sur une mini-carte filtre la liste quand c’est utile.
- **Tableaux lisibles** :
  - en-tête collant sur fond doux ;
  - lignes séparées, survol teinté ;
  - colonnes alignées, nombres à droite et insécables ;
  - pastilles d’état ;
  - avatar ou icône en première colonne ;
  - **toute la ligne est cliquable** vers le détail (et accessible au clavier : Entrée).
  - Sur mobile, chaque ligne devient une carte.
- Charte : Poppins seule, texte noir, aucune bordure colorée ni dégradé. Boutons : bleu pour l’usage courant, vert pour valider, orange pour avertir, rouge seulement pour le danger.

## Étape 6 — Fondations : modale et tableaux

- Composant **modale** commun :
  - partial `partials/g-modal.php` (balise `<dialog>`) ;
  - styles dans `gestion.css` ;
  - script `gestion.js` : boutons `data-modal="id"`, réouverture automatique en cas d’erreur.
- Style de tableau commun `g-table` (refonte) et **lignes cliquables** : `tr[data-href]`.
- Contrôle : page de démonstration interne, robot.

## Étape 7 — Prospection : Établissements, Campagnes, Prospects

- **Menu Prospection** : trois entrées, « Prospects », « Établissements » et « Campagnes ». Le bouton « Établissements et campagnes » est supprimé.
- **Établissements** (`/gestion/prospects/etablissements/`), avec la migration 029 qui ajoute à `prospect_schools` le type, l’adresse, le téléphone, le contact, l’état actif et les dates (repris de l’ancien système) :
  - mini-cartes : établissements, actifs, prospects collectés, sans prospect ;
  - tableau : nom, type, ville, contact, prospects, campagnes ;
  - ligne cliquable vers la fiche de l’établissement (coordonnées, prospects liés, campagnes, bouton « Modifier ») ;
  - bouton « Ajouter un établissement » (modale).
- **Campagnes** (`/gestion/prospects/campagnes/`) :
  - mini-cartes : en cours, à venir, terminées, prospects collectés ;
  - tableau : nom, période, état, prospects, établissements, taux transmis ;
  - ligne cliquable vers les prospects de la campagne ;
  - bouton « Créer une campagne » (modale).
- **Prospects** :
  - formulaire d’ajout en modale ;
  - tableau refait (ligne cliquable vers la fiche) ;
  - filtre établissement conservé.

## Étape 8 — Accueil agence et Clients et familles

- **Accueil agence**, le guichet de l’agence : accueillir les visiteurs sans rendez-vous et ceux qui arrivent pour un rendez-vous, suivre l’attente, orienter vers le bon conseiller et créer la fiche client. Migration 029 : type de visite, conseiller destinataire, heures de prise en charge et de fin.
  - mini-cartes : visites du jour, en attente (avec l’attente moyenne), reçues, terminées, rendez-vous du jour, nouvelles fiches ;
  - **file d’attente** en cartes, avec la durée d’attente en direct et les actions « Recevoir », « Terminer » et « Créer ou rattacher la fiche » (modale) ;
  - **rendez-vous du jour** avec « Arrivé » (enregistre la visite liée) ;
  - historique des visites terminées ;
  - bouton « Enregistrer une visite » (modale) avec type de visite (renseignement, frais d’étude de dossier, versement, visa, logement, assurance, billet…) et conseiller.
- **Clients et familles** (nouveau nom de « Personnes ») :
  - mini-cartes : fiches, avec compte client, avec dossier ouvert, prospects ;
  - tableau refait, ligne cliquable ;
  - « Nouvelle fiche » en modale.

## Étape 9 — Dossiers

- Mini-cartes par statut : nouveaux, en cours, en attente du client, terminés. S’y ajoutent : à prendre, pièces à vérifier, en retard de paiement. Chaque carte filtre la liste.
- Filtres :
  - les existants : vue, statut, service, pays, motif ;
  - **établissement** visé (admissions, d’après les résultats saisis) ;
  - **conseiller responsable** ;
  - **période d’ouverture** ;
  - **pièces incomplètes**.
- Tableau refait :
  - référence ;
  - personne (avatar) ;
  - démarche, pays ;
  - statut ;
  - responsables ;
  - avancement des pièces en barre ;
  - date de mise à jour.

  Toute la ligne est cliquable.

## Étape 10 — Rendez-vous

- Mini-cartes : à confirmer, aujourd’hui, cette semaine, honorés ce mois, absents ce mois, annulés ou reportés. Chaque carte filtre la liste.
- Barre d’outils en haut :
  - « Nouveau rendez-vous » (modale, pour l’accueil) ;
  - « Mes disponibilités » (modale) ;
  - « Durées par motif » (modale, administrateur).
- Agenda jour / semaine conservé.
- Liste refaite en tableau clair :
  - date et heure, personne, motif, mode, responsable, état ;
  - ligne cliquable vers le panneau de traitement du rendez-vous (confirmer, déplacer, annuler, compte rendu) en modale.

## Étape 11 — Finance

- **Soldes et échéances** :
  - mini-cartes conservées et cliquables ;
  - tableau refait (dossier, personne, devis, encaissé, solde en barre de progression, retard, prochaine échéance) ;
  - ligne cliquable vers la finance du dossier.
- **Finance d’un dossier** :
  - section de mini-cartes : devis, encaissé, solde, en retard, prochaine échéance ;
  - boutons en haut : « Établir le devis », « Ajouter une échéance », « Enregistrer un règlement », chacun en modale ;
  - **échéancier**, avec l’état de chaque échéance : payée, partielle, à venir, en retard ;
  - **historique des paiements** en tableau : date, montant, mode, reçu, saisi par, annulation ;
  - reçus accessibles.

## Étape 12 — Recette d’ensemble et suivi

- Robot de recette sur MySQL et MariaDB, mise à jour des contrôles touchés.
- Fiches de fin d’étape et README.
- Un seul commit à la fin, sur validation de l’utilisateur.
