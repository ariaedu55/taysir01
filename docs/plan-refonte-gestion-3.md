# Plan — refonte de la gestion, troisième passe (retours de l’utilisateur du 29/11/2026)

Suivi :

- [docs/suivi/README-fichiers-modifies.md](suivi/README-fichiers-modifies.md) ;
- une fiche `docs/suivi/README-etape-N-….md` par étape ;
- la section « Suivi des étapes » du [README](../README.md).

Chaque étape est contrôlée (navigateur bureau, tablette et téléphone, puis robot de recette) avant la suivante.

## Principe : l’explorateur en cascade

Les listes de la prospection et de la finance deviennent des **tableaux en cascade** sur une seule page.

- **Ouverture** : un clic sur une ligne ouvre le tableau suivant dans un **panneau plein écran** posé au-dessus du précédent. Chaque nouveau panneau s’empile, avec un fil d’Ariane et un bouton « Retour ». Échap ramène au panneau précédent.
- **Recherche propre à chaque tableau**, filtrée en temps réel pendant la saisie (requête AJAX après 250 ms sans frappe). Elle couvre toutes les pages de résultats, pas seulement celle qui est affichée.
- **Pagination dynamique** : « Précédent » et « Suivant » chargent les 25 lignes suivantes en AJAX, sans recharger la page. Le total s’affiche (« 26–50 sur 132 »).
- **Données** : chaque niveau lit un point d’accès JSON (`/gestion/api/…`) qui respecte le périmètre et les droits du compte. Le serveur n’envoie que la page demandée.
- **Dernier niveau** : la fiche détaillée (prospect, finance d’un dossier) est chargée en HTML dans le panneau. Ses actions renvoient sur la même page, panneau rouvert.

## Étape 13 — Prospects : téléphones de l’élève et du parent, indicatif, niveaux

- Migration 030 :
  - `prospects.parent_name` et `prospects.parent_phone`. Le téléphone de l’élève reste sur sa fiche.
  - `prospects.level` reste à 80 caractères : les anciens niveaux en texte libre restent valides.
- Bibliothèque **intl-tel-input**, version figée, chargée depuis le CDN jsDelivr :
  - drapeau et indicatif du pays, Sénégal par défaut, avec détection ;
  - validation du numéro selon le pays ;
  - enregistrement au **format international E.164** (`+221771234567`), contrôlé aussi côté serveur.
- **Niveau en liste**, regroupée par cycle, de la 6e au doctorat :
  - Collège : 6e, 5e, 4e, 3e ;
  - Lycée : Seconde, Première, Terminale ;
  - Bac + 1 à + 3 : BTS, DUT, BUT, Licence ;
  - Bac + 4 et + 5 : Master ;
  - Écoles : classes préparatoires, école d’ingénieurs, école de commerce ;
  - Bac + 8 : Doctorat ;
  - Autre.
  Les anciens niveaux en texte libre restent lisibles.
- Formulaire d’ajout, fiche du prospect et import : les deux téléphones et le niveau.

## Étape 14 — L’explorateur (composant commun)

- Fichiers :
  - `public/assets/js/explorateur.js` : pile de panneaux, rendu des tableaux, recherche, pagination, chargement de fiche ;
  - `public/assets/css/explorateur.css` ;
  - `app/Services/Explorateur.php` : pagination et recherche communes des points d’accès JSON.
- Accessibilité :
  - un panneau est un `role="dialog"` ;
  - focus placé sur la recherche à l’ouverture ;
  - lignes activables au clavier ;
  - annonce du nombre de résultats.
- Sur téléphone, les lignes deviennent des cartes.

## Étape 15 — Prospects, Établissements, Campagnes

- **Prospects** :
  - les mini-cartes et les boutons « Ajouter un prospect » et « Importer » restent en haut ;
  - le tableau principal liste les **campagnes** : période, état, établissements, prospects, à rappeler, intéressés, transmis, objectif ;
  - la cascade se déroule ainsi : campagne, puis **établissements** touchés par la campagne, puis **niveaux** de cet établissement, puis **prospects** du niveau (nom, téléphones, suivi, commerciale, prochaine relance) ;
  - un clic sur un prospect ouvre sa **fiche complète** : identité, élève et parent, contexte (campagne, établissement, niveau), suivi, historique, rendez-vous, actions ;
  - l’attribution groupée (cases à cocher) est gardée au niveau des prospects ;
  - les mini-cartes « Non attribués », « Relances » et « Transmis » ouvrent directement la liste filtrée.
- **Établissements** :
  - les boutons « Campagnes » et « Prospects » sont supprimés ;
  - tableau en recherche temps réel ;
  - un clic ouvre la **fiche de l’établissement** en panneau : contact, indicateurs, puis la même cascade (campagnes, niveaux, prospects, fiche) limitée à cet établissement.
- **Campagnes** : recherche temps réel, et la même cascade depuis une campagne (établissements, niveaux, prospects, fiche). « Créer » et « Modifier » restent en modale.
- Ce que chacun voit dépend de ses droits :
  - l’administrateur voit tout ;
  - la prospection voit ses collectes ;
  - la commerciale voit ses prospects attribués ;
  - seuls l’administrateur et la prospection gèrent établissements et campagnes.

## Étape 16 — Agenda séparé des rendez-vous

- Nouvelle entrée de menu **Agenda** et page `/gestion/agenda/` :
  - vue jour ou semaine ;
  - « Mes disponibilités » et « Durées par motif » ;
  - clic sur un rendez-vous : sa modale de traitement.
- **Rendez-vous** : mini-cartes, « Nouveau rendez-vous », et le tableau seul (sans l’agenda).
- La modale de traitement d’un rendez-vous devient un partial commun aux deux pages.

## Étape 17 — Soldes et échéances

- Trois lectures dans l’explorateur, au choix par onglets :
  - **Par dossier** : client, dossier, devis, encaissé (barre), solde, retard, prochaine échéance ;
  - **Par établissement**, celui de l’élève : établissement, dossiers, devis, encaissé, solde, retard ; un clic ouvre les dossiers de l’établissement ;
  - **Par service** (admission, visa…), avec la même cascade.
- Un clic sur un dossier charge sa **finance complète** dans le panneau : mini-cartes, échéancier, historique des paiements, boutons en modales. Après un enregistrement, la page revient avec le panneau rouvert.
- La recherche est en temps réel. Les mini-cartes sont cliquables : en retard, solde à encaisser, soldés.
- Mise en page refaite pour la tablette et le téléphone : tableaux en cartes, mini-cartes sur deux colonnes, boutons pleine largeur.

## Étape 18 — Responsive tablette et téléphone

Contrôle à 768 × 1024 et à 375 × 812 de Prospects, Établissements, Campagnes, Agenda, Rendez-vous, Soldes et finance d’un dossier, puis correction :

- largeurs maximales ;
- grilles de mini-cartes ;
- tableaux en cartes ;
- espacements ;
- barres d’outils qui passent à la ligne.

## Étape 19 — Recette

- Robot de recette sur MySQL et MariaDB, avec des contrôles ajoutés :
  - points d’accès JSON et droits ;
  - téléphones au format E.164 ;
  - niveaux.
- Répétition des migrations jusqu’à 030.
- Fiches de suivi, README, un seul commit à la validation.
