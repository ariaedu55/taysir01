# Journal des fichiers modifiés

Chaque ligne indique l’étape, le fichier et la raison. Plan : [docs/plan-push-et-pop-ups.md](../plan-push-et-pop-ups.md).

| Date | Étape | Fichier | Nature | Pourquoi |
|---|---|---|---|---|
| 29/11/2026 | Plan | `docs/plan-push-et-pop-ups.md` | créé | Plan des étapes 1 à 4 |
| 29/11/2026 | Plan | `docs/suivi/README-fichiers-modifies.md` | créé | Ce journal |
| 29/11/2026 | 2 | `docs/suivi/README-etape-2-conception-pop-ups.md` | créé | Fin de l’étape 2 |
| 29/11/2026 | 3 | `database/migrations/028_pop_ups.sql` | créé | Table `popup_messages` (modèles de l’administrateur) |
| 29/11/2026 | 3 | `database/rollback/028_pop_ups.down.sql` | créé | Retour arrière, refusé s’il existe des modèles |
| 29/11/2026 | 3 | `app/Services/PopUps.php` | créé | Choix des cartes selon la situation (client, équipe), une fois par jour |
| 29/11/2026 | 3 | `config/pop-ups.php` | créé | Conseils d’expert par démarche et conseils du jour par poste |
| 29/11/2026 | 3 | `app/Views/partials/pop-ups.php` | créé | Fenêtre modale en carrousel, incluse dans la page (affichage instantané) |
| 29/11/2026 | 3 | `public/assets/css/pop-ups.css` | créé | Design des pop-ups et de la page d’administration |
| 29/11/2026 | 3 | `public/assets/js/pop-ups.js` | créé | Carrousel : boutons, points, clavier, focus, glissement mobile |
| 29/11/2026 | 3 | `public/assets/js/pop-ups-admin.js` | créé | Aperçu en direct du pop-up en cours d’écriture |
| 29/11/2026 | 3 | `app/Controllers/Gestion/PopUpController.php` | créé | Page `/gestion/pop-ups/` : publier, modifier, mettre en pause, supprimer |
| 29/11/2026 | 3 | `app/Views/gestion/pop-ups.php` | créé | Formulaire, aperçu et liste des modèles |
| 29/11/2026 | 3 | `app/Views/layouts/espace.php` | modifié | Feuille `pop-ups.css` et partial des pop-ups (espace équipe) |
| 29/11/2026 | 3 | `app/Views/layouts/client.php` | modifié | Feuille `pop-ups.css` et partial des pop-ups (espace client) |
| 29/11/2026 | 3 | `app/Views/gestion/icones.php` | modifié | Icônes `bulb`, `megaphone`, `sparkle` |
| 29/11/2026 | 3 | `app/Services/Access.php` | modifié | Module `pop-ups` (administrateur), chemin et entrée de menu |
| 29/11/2026 | 3 | `app/Services/Audit.php` | modifié | Libellé du journal `pop_up` |
| 29/11/2026 | 3 | `routes/web.php` | modifié | GET et POST `/gestion/pop-ups` |
| 29/11/2026 | 3 | `bin/recette.php` | modifié | Contrôle des pop-ups et entrée de la matrice des droits |
| 29/11/2026 | 3 | `bin/repetition-mise-en-service.php` | modifié | Répétition des migrations étendue à 028 |
| 29/11/2026 | 3 | `docs/suivi/README-etape-3-pop-ups-realises.md` | créé | Fin de l’étape 3 |
| 29/11/2026 | 3 | `README.md` | modifié | Section « Suivi des étapes » |
| 29/11/2026 | 5 | `docs/plan-push-et-pop-ups.md` | modifié | Ajout de l’étape 5 (corrections de design) |
| 29/11/2026 | 5 | `public/assets/css/gestion.css` | modifié | Volets dépliants, pilotage, agenda, journal, modèles de messages, prospects, équipe, grille en trois |
| 29/11/2026 | 5 | `public/assets/js/gestion.js` | modifié | Boutons `data-ouvrir` (formulaires ouverts à la demande) |
| 29/11/2026 | 5 | `public/assets/css/profile.css` | modifié | Mini-cartes du profil sur une seule ligne |
| 29/11/2026 | 5 | `app/Views/gestion/dossier.php` | modifié | Colonnes rééquilibrées, bouton « Remettre dans la file » |
| 29/11/2026 | 5 | `app/Views/gestion/pilotage.php` | modifié | Graphiques de même largeur, axe abrégé, zéros masqués |
| 29/11/2026 | 5 | `app/Controllers/Gestion/RendezVousController.php` | modifié | Vue semaine (`?vue=semaine`) |
| 29/11/2026 | 5 | `app/Views/gestion/rendez-vous.php` | modifié | Bascule Jour / Semaine, sept colonnes, « Aujourd’hui » |
| 29/11/2026 | 5 | `app/Views/gestion/journal.php` | modifié | Objet, auteur et détail lisibles |
| 29/11/2026 | 5 | `app/Services/Audit.php` | modifié | Libellés des actions manquantes |
| 29/11/2026 | 5 | `app/Views/gestion/e-mails.php` | modifié | Libellés des types d’e-mail, clé technique masquée |
| 29/11/2026 | 5 | `app/Views/gestion/messages-modeles.php` | modifié | Liste avec aperçu, formulaires repliés |
| 29/11/2026 | 5 | `app/Views/gestion/prospects.php` | modifié | Formulaire d’ajout à la demande, filtres en grille |
| 29/11/2026 | 5 | `app/Views/gestion/finance-synthese.php` | modifié | Montants insécables |
| 29/11/2026 | 5 | `app/Views/gestion/conservation.php` | modifié | Grille en trois colonnes |
| 29/11/2026 | 5 | `app/Views/gestion/equipe.php` | modifié | Icône sur le bouton « Gérer » |
| 29/11/2026 | 5 | `docs/suivi/README-etape-5-design-gestion.md` | créé | Fin de l’étape 5 |
| 29/11/2026 | 5 | `README.md` | modifié | Étape 5 dans « Suivi des étapes » |
| 29/11/2026 | Plan 2 | `docs/plan-refonte-gestion-2.md` | créé | Plan des étapes 6 à 12 (retours de l’utilisateur) |
| 29/11/2026 | 6 | `app/Views/partials/g-modal-debut.php` | créé | Ouverture d’une modale commune (`<dialog>`), rouverte d’office en cas d’erreur |
| 29/11/2026 | 6 | `app/Views/partials/g-modal-fin.php` | créé | Fermeture de la modale |
| 29/11/2026 | 6 | `public/assets/css/gestion-refonte.css` | créé | Modales, barre d’actions, mini-cartes cliquables, tableaux lisibles à lignes cliquables |
| 29/11/2026 | 6 | `public/assets/js/gestion-refonte.js` | créé | Ouverture et fermeture des modales, lignes `tr[data-href]` cliquables et au clavier |
| 29/11/2026 | 6 | `app/Views/layouts/espace.php` | modifié | Chargement de `gestion-refonte.css` et `gestion-refonte.js` |
| 29/11/2026 | 7 | `database/migrations/029_etablissements_accueil.sql` | créé | Fiche complète des établissements, campagnes (description, objectif), accueil (type, conseiller, horaires) |
| 29/11/2026 | 7 | `database/rollback/029_etablissements_accueil.down.sql` | créé | Retour arrière de 029 |
| 29/11/2026 | 7 | `app/Models/ProspectCatalog.php` | créé | Listes avec indicateurs, fiche établissement, création et modification |
| 29/11/2026 | 7 | `app/Controllers/Gestion/ProspectionCatalogueController.php` | créé | Pages Établissements et Campagnes (lecture, enregistrement) |
| 29/11/2026 | 7 | `app/Views/gestion/prospection-etablissements.php` | créé | Liste des établissements : mini-cartes, filtres, tableau cliquable, modale d’ajout |
| 29/11/2026 | 7 | `app/Views/gestion/prospection-etablissement.php` | créé | Fiche d’un établissement : contact, indicateurs, prospects, campagnes, modale de modification |
| 29/11/2026 | 7 | `app/Views/partials/prospection-ecole-form.php` | créé | Formulaire d’établissement (modale) |
| 29/11/2026 | 7 | `app/Views/gestion/prospection-campagnes.php` | réécrit | Page Campagnes seule : mini-cartes, tableau cliquable, objectif, modale |
| 29/11/2026 | 7 | `app/Views/gestion/prospects.php` | modifié | Bouton combiné supprimé, ajout en modale, tableau avec avatar et lignes cliquables |
| 29/11/2026 | 7 | `app/Models/Prospect.php` | modifié | Établissements inactifs non proposés à la saisie |
| 29/11/2026 | 7 | `app/Services/Access.php` | modifié | Menu Prospection : Prospects, Établissements, Campagnes ; « Personnes » devient « Clients et familles » |
| 29/11/2026 | 7 | `app/Services/Coquille.php` | modifié | Une seule entrée active quand plusieurs partagent un module |
| 29/11/2026 | 7 | `app/Services/Audit.php` | modifié | Libellés `etablissement` et `campagne` |
| 29/11/2026 | 7 | `routes/web.php` | modifié | Routes Établissements (liste, fiche, enregistrement) et Campagnes |
| 29/11/2026 | 7 | `bin/recette.php` | modifié | Catalogue lu sur la page Établissements, matrice des droits |
| 29/11/2026 | 7 | `public/assets/css/gestion-refonte.css` | modifié | Styles de la prospection (fiche, filtres, listes) |
| 29/11/2026 | 7 | `docs/suivi/README-etape-7-prospection.md` | créé | Fin de l’étape 7 |
| 29/11/2026 | 8 | `app/Models/Reception.php` | modifié | Motifs de visite, conseiller, rendez-vous lié, heures de prise en charge et de fin, historique, arrivée d’un rendez-vous |
| 29/11/2026 | 8 | `app/Controllers/Gestion/ReceptionController.php` | modifié | Guichet : journée locale, rendez-vous du jour, arrivée, conseiller prévenu, modale rouverte en cas d’erreur |
| 29/11/2026 | 8 | `app/Views/gestion/accueil-agence.php` | réécrit | Mini-cartes, file d’attente en cartes (attente en direct), rendez-vous du jour, historique, modales |
| 29/11/2026 | 8 | `routes/web.php` | modifié | POST `/gestion/accueil/arrivee/{id}` |
| 29/11/2026 | 8 | `app/Models/Person.php` | modifié | Vues filtrées et compteurs des mini-cartes |
| 29/11/2026 | 8 | `app/Controllers/Gestion/PersonneController.php` | modifié | Titre « Clients et familles », vues, création en modale |
| 29/11/2026 | 8 | `app/Views/gestion/personnes.php` | réécrit | Mini-cartes cliquables, tableau à lignes cliquables, modale « Nouvelle fiche » |
| 29/11/2026 | 8 | `app/Views/partials/personne-form.php` | créé | Formulaire de fiche client commun (modale et page dédiée) |
| 29/11/2026 | 8 | `app/Views/gestion/personne-nouvelle.php` | modifié | Utilise le formulaire commun |
| 29/11/2026 | 8 | `app/Views/gestion/personne.php` | modifié | Retour « Clients et familles » |
| 29/11/2026 | 8 | `public/assets/css/gestion-refonte.css` | modifié | Guichet, avatars des cellules, grille des mini-cartes |
| 29/11/2026 | 8 | `public/assets/js/gestion-refonte.js` | modifié | Durées d’attente en direct (`data-depuis`) |
| 29/11/2026 | 8 | `docs/suivi/README-etape-8-accueil-clients.md` | créé | Fin de l’étape 8 |
| 29/11/2026 | 9 | `app/Models/ServiceRequest.php` | modifié | Filtres établissement, responsable, période, pièces, paiement ; liste des établissements ; compteur des pièces à vérifier |
| 29/11/2026 | 9 | `app/Controllers/Gestion/DossierController.php` | modifié | Lecture des nouveaux filtres, compteurs des mini-cartes (à prendre, à vérifier, retard de paiement) |
| 29/11/2026 | 9 | `app/Views/gestion/dossiers.php` | réécrit | Mini-cartes cliquables, filtres en grille, tableau à lignes cliquables avec avancement des pièces |
| 29/11/2026 | 9 | `public/assets/css/gestion-refonte.css` | modifié | Grille des filtres, sept mini-cartes par ligne |
| 29/11/2026 | 9 | `docs/suivi/README-etape-9-dossiers.md` | créé | Fin de l’étape 9 |
| 29/11/2026 | 10 | `app/Controllers/Gestion/RendezVousController.php` | modifié | Indicateurs (à confirmer, jour, semaine, honorés, absents, annulés), rendez-vous pris par l’équipe |
| 29/11/2026 | 10 | `app/Views/gestion/rendez-vous.php` | réécrit | Boutons en haut, mini-cartes, agenda cliquable, tableau, traitement en modale ; durées et disponibilités en modales |
| 29/11/2026 | 10 | `routes/web.php` | modifié | POST `/gestion/rendez-vous/nouveau` |
| 29/11/2026 | 10 | `app/Services/Audit.php` | modifié | Libellé `rendez_vous_cree` |
| 29/11/2026 | 10 | `public/assets/css/gestion-refonte.css` | modifié | Lignes qui ouvrent une modale, agenda cliquable, disponibilités |
| 29/11/2026 | 10 | `public/assets/js/gestion-refonte.js` | modifié | Entrée au clavier sur les lignes à modale |
| 29/11/2026 | 10 | `docs/suivi/README-etape-10-rendez-vous.md` | créé | Fin de l’étape 10 |
| 29/11/2026 | 11 | `app/Models/CaseFinance.php` | modifié | Nom de la personne qui a saisi ou annulé chaque règlement, historique trié par date |
| 29/11/2026 | 11 | `app/Controllers/Gestion/FinanceController.php` | modifié | Saisie rendue en cas d’erreur pour rouvrir la bonne modale |
| 29/11/2026 | 11 | `app/Views/gestion/finance.php` | réécrit | Boutons en haut, mini-cartes, jauge, échéancier avec état, historique des paiements, modales (devis, échéance, règlement, annulation) |
| 29/11/2026 | 11 | `app/Views/gestion/finance-synthese.php` | réécrit | Mini-cartes cliquables, jauge globale, tableau avec barre d’encaissement, lignes cliquables |
| 29/11/2026 | 11 | `public/assets/css/gestion-refonte.css` | modifié | Styles de la finance, règlements annulés |
| 29/11/2026 | 12 | `bin/repetition-mise-en-service.php` | modifié | Répétition des migrations étendue à 029 |
| 29/11/2026 | 12 | `public/assets/css/gestion-refonte.css` | modifié | Filtres des dossiers sur deux colonnes sur téléphone |
| 29/11/2026 | 12 | `docs/suivi/README-etape-11-12-finance-recette.md` | créé | Fin des étapes 11 et 12 |
| 29/11/2026 | Plan 3 | `docs/plan-refonte-gestion-3.md` | créé | Plan des étapes 13 à 19 (téléphones et niveaux, explorateur en cascade, agenda, finance, responsive) |
| 29/11/2026 | 13 | `database/migrations/030_prospects_parents.sql` | créé | `parent_name` et `parent_phone` sur `prospects` |
| 29/11/2026 | 13 | `database/rollback/030_prospects_parents.down.sql` | créé | Retour arrière de 030 |
| 29/11/2026 | 13 | `app/Services/FormInput.php` | modifié | `e164()` : numéro international normalisé (Sénégal par défaut, « 00 » → « + ») |
| 29/11/2026 | 13 | `app/Services/ProspectImport.php` | modifié | Parent (nom, téléphone), numéros en E.164, colonnes d’import « téléphone parent » et « nom du parent » |
| 29/11/2026 | 13 | `app/Models/Prospect.php` | modifié | Liste des niveaux de la 6e au doctorat, enregistrement du parent |
| 29/11/2026 | 13 | `app/Controllers/Gestion/ProspectController.php` | modifié | Champs du parent, niveau obligatoire dans la liste |
| 29/11/2026 | 13 | `public/assets/js/telephone.js` | créé | intl-tel-input 24.6.0 (CDN jsDelivr) : indicatif, validation, envoi au format E.164 |
| 29/11/2026 | 13 | `app/Views/layouts/espace.php` | modifié | Chargement de `telephone.js` |
| 29/11/2026 | 13 | `app/Views/gestion/prospects.php` | modifié | Téléphones de l’élève et du parent, nom du parent, niveau en liste groupée |
| 29/11/2026 | 13 | `app/Views/gestion/accueil-agence.php`, `rendez-vous.php`, `partials/prospection-ecole-form.php`, `partials/personne-form.php` | modifiés | Champs téléphoniques internationaux |
| 29/11/2026 | 13 | `public/assets/css/gestion-refonte.css` | modifié | Style des champs téléphoniques |
| 29/11/2026 | 14 | `app/Services/Explorateur.php` | créé | Recherche, page, découpe et réponse JSON communes de l’explorateur |
| 29/11/2026 | 14 | `public/assets/js/explorateur.js` | créé | Cascade en panneaux plein écran, recherche temps réel AJAX, pagination, sélection, fiches, en-têtes, retour navigateur |
| 29/11/2026 | 14 | `public/assets/css/explorateur.css` | créé | Panneaux, outils, pagination collante, cartes sur téléphone, colonnes secondaires masquées sur tablette |
| 29/11/2026 | 14 | `app/Views/partials/explorateur.php` | créé | Conteneur, configuration JSON et ressources |
| 29/11/2026 | 14 | `app/Controllers/Gestion/EspaceController.php` | modifié | Vue seule avec `?fragment=1` |
| 29/11/2026 | 15 | `app/Controllers/Gestion/ProspectionApiController.php` | créé | JSON campagnes, établissements, niveaux, prospects |
| 29/11/2026 | 15 | `app/Services/ProspectionExplorateur.php` | créé | Niveaux, colonnes, sélection, icônes de la cascade |
| 29/11/2026 | 15 | `app/Views/gestion/prospects.php` | réécrit | Mini-cartes, boutons, explorateur |
| 29/11/2026 | 15 | `app/Views/gestion/prospect.php` | réécrit | Fiche détaillée en page ou en panneau |
| 29/11/2026 | 15 | `app/Controllers/Gestion/ProspectController.php` | modifié | Liste allégée, retour sur la fiche rouverte |
| 29/11/2026 | 15 | `app/Models/Prospect.php` | modifié | Compteurs à rappeler et intéressés |
| 29/11/2026 | 15 | `app/Views/gestion/prospection-etablissements.php` | modifié | Deux boutons supprimés, explorateur |
| 29/11/2026 | 15 | `app/Views/gestion/prospection-etablissement.php` | modifié | Fiche en en-tête de panneau |
| 29/11/2026 | 15 | `app/Views/gestion/prospection-campagnes.php` | modifié | Deux boutons supprimés, explorateur |
| 29/11/2026 | 15 | `app/Views/gestion/prospection-campagne.php` | créé | Fiche de la campagne |
| 29/11/2026 | 15 | `app/Controllers/Gestion/ProspectionCatalogueController.php` | modifié | Fiche campagne, retours avec panneau rouvert |
| 29/11/2026 | 15 | `app/Services/Coquille.php` | modifié | Compteur sur la première entrée d’un module |
| 29/11/2026 | 15 | `routes/web.php` | modifié | Routes JSON et fiche campagne |
| 29/11/2026 | 15 | `bin/recette.php` | modifié | Contrôles sur les points JSON, matrice des droits |
| 29/11/2026 | 15 | `public/assets/css/gestion-refonte.css` | modifié | Fiches détaillées, tableaux tablette et téléphone |
| 29/11/2026 | 15 | `docs/suivi/README-etape-13-15-prospection.md` | créé | Fin des étapes 13 à 15 |
| 29/11/2026 | 16 | `app/Controllers/Gestion/RendezVousController.php` | modifié | Action `agenda`, vue paramétrable, retours vers l’agenda |
| 29/11/2026 | 16 | `app/Views/gestion/rendez-vous-agenda.php` | créé | Page Agenda (jour, semaine, disponibilités, durées, traitement) |
| 29/11/2026 | 16 | `app/Views/gestion/rendez-vous.php` | modifié | Liste seule, mini-cartes vers l’agenda |
| 29/11/2026 | 16 | `app/Views/partials/rdv-traitement.php` | créé | Modales de traitement communes |
| 29/11/2026 | 16 | `app/Services/Access.php` | modifié | Entrée Agenda, chemins de l’agenda et des points d’accès JSON |
| 29/11/2026 | 16 | `routes/web.php` | modifié | GET `/gestion/agenda` |
| 29/11/2026 | 17 | `app/Controllers/Gestion/FinanceApiController.php` | créé | JSON par dossier, par établissement de l’élève, par service |
| 29/11/2026 | 17 | `app/Views/gestion/finance-synthese.php` | réécrit | Mini-cartes cliquables, trois lectures dans l’explorateur |
| 29/11/2026 | 17 | `app/Views/gestion/finance.php` | modifié | Retour sur Soldes et échéances, panneau rouvert |
| 29/11/2026 | 17 | `app/Controllers/Gestion/FinanceController.php` | modifié | Redirection de retour vers le panneau |
| 29/11/2026 | 17 | `routes/web.php` | modifié | Routes JSON de la finance |
| 29/11/2026 | 18 | `public/assets/css/gestion-refonte.css` | modifié | Tableaux tablette et téléphone, en-têtes compacts, colonnes secondaires |
| 29/11/2026 | 18 | `app/Views/gestion/dossiers.php` | modifié | Colonne « Mis à jour » secondaire sur tablette |
| 29/11/2026 | 19 | `bin/recette.php` | modifié | Matrice (agenda, points d’accès JSON), contrôles déplacés vers l’agenda et le JSON |
| 29/11/2026 | 19 | `bin/repetition-mise-en-service.php` | modifié | Répétition jusqu’à 030 |
| 29/11/2026 | 19 | `docs/suivi/README-etape-16-19-agenda-finance-responsive.md` | créé | Fin des étapes 16 à 19 |
| 30/11/2026 | Plan 4 | `docs/plan-refonte-gestion-4.md` | créé | Plan des étapes 20 à 24 (menu par services, orientation, traitement, dépenses, équipes, paramètres) |
| 30/11/2026 | 20 | `app/Services/Access.php` | modifié | Menu par sections de service, modules `service-orientation`, `service-traitement`, `parametres`, liste des modules de réglage, chemins |
| 30/11/2026 | 20 | `app/Services/Coquille.php` | modifié | Une page de réglage allume « Paramètres » |
| 30/11/2026 | 20 | `app/Views/layouts/espace.php` | modifié | Bouton « ← Paramètres » sur les pages de réglage |
| 30/11/2026 | 21 | `app/Models/ServiceRequest.php` | modifié | Filtres de service (à orienter, orientés, en traitement) |
| 30/11/2026 | 21 | `app/Controllers/Gestion/DossierController.php` | modifié | Pages de service, mini-cartes comptées sur le service |
| 30/11/2026 | 21 | `app/Views/gestion/dossiers.php` | modifié | Racine de page de service, texte d’explication |
| 30/11/2026 | 21 | `app/Controllers/Gestion/RendezVousController.php` | modifié | Rendez-vous d’orientation |
| 30/11/2026 | 21 | `routes/web.php` | modifié | Routes orientation, traitement, dépenses, paramètres |
| 30/11/2026 | 22 | `database/migrations/031_depenses.sql` | créé | Table `expenses` |
| 30/11/2026 | 22 | `database/rollback/031_depenses.down.sql` | créé | Retour arrière de 031 |
| 30/11/2026 | 22 | `app/Models/Expense.php` | créé | Saisie, annulation, recherche, indicateurs, résultat du mois |
| 30/11/2026 | 22 | `app/Controllers/Gestion/DepenseController.php` | créé | Page, saisie, fiche, annulation, JSON de la liste |
| 30/11/2026 | 22 | `app/Views/gestion/depenses.php` | créé | Mini-cartes, répartition, explorateur, modale de saisie |
| 30/11/2026 | 22 | `app/Views/gestion/depense.php` | créé | Fiche de la dépense, annulation en modale |
| 30/11/2026 | 22 | `app/Services/Audit.php` | modifié | Libellé `depense` |
| 30/11/2026 | 23 | `app/Controllers/Gestion/ParametresController.php` | créé | Page Paramètres (cartes permises au compte) |
| 30/11/2026 | 23 | `app/Views/gestion/parametres.php` | créé | Cartes des réglages par thème |
| 30/11/2026 | 23 | `app/Controllers/Gestion/EquipeController.php` | modifié | Titre « Gestion des équipes » |
| 30/11/2026 | 23 | `public/assets/css/gestion-refonte.css` | modifié | Dépenses, Paramètres, retour aux paramètres |
| 30/11/2026 | 24 | `bin/recette.php` | modifié | Matrice (8 pages), contrôle des dépenses |
| 30/11/2026 | 24 | `bin/repetition-mise-en-service.php` | modifié | Répétition jusqu’à 031 |
| 30/11/2026 | 24 | `docs/suivi/README-etape-20-24-menu-depenses-parametres.md` | créé | Fin des étapes 20 à 24 |
| 30/11/2026 | Plan 5 | `docs/plan-refonte-gestion-5.md` | créé | Plan des étapes 25 à 27 (gestion du personnel), avec les accès par rôle de l’ancien système |
| 30/11/2026 | 25 | `database/migrations/032_personnel.sql` | créé | Photo, révocation tracée, anonymisation sur `users` |
| 30/11/2026 | 25 | `database/rollback/032_personnel.down.sql` | créé | Retour arrière de 032 |
| 30/11/2026 | 25 | `app/Models/Personnel.php` | créé | Accès par rôle, création avec mot de passe, photo privée, révocation, réintégration, suppression ou anonymisation |
| 30/11/2026 | 25 | `app/Controllers/Gestion/EquipeController.php` | réécrit | Ajout direct, modification, révocation, révoqués, suppression, photo ; invitation retirée |
| 30/11/2026 | 25 | `app/Views/gestion/equipe.php` | réécrit | Liste du personnel, modales d’ajout, de modification et de révocation |
| 30/11/2026 | 27 | `app/Views/gestion/equipe-revoques.php` | créé | Personnel révoqué : réintégrer, supprimer |
| 30/11/2026 | 25 | `app/Views/partials/personnel-avatar.php` | créé | Photo ou initiales d’un membre |
| 30/11/2026 | 25 | `app/Services/Access.php` | modifié | Section « Gestion du personnel » (ajouter, liste, révoqués) |
| 30/11/2026 | 25 | `app/Services/Audit.php` | modifié | Libellés `membre_ajoute`, `membre_supprime`, `mot_de_passe_membre` |
| 30/11/2026 | 25 | `routes/web.php` | modifié | Ajouter, révoqués, photo |
| 30/11/2026 | 25 | `public/assets/js/gestion-refonte.js` | modifié | Mot de passe généré ou affiché, accès du rôle, aperçu de la photo |
| 30/11/2026 | 25 | `public/assets/css/gestion-refonte.css` | modifié | Formulaire du personnel, photo, missions |
| 30/11/2026 | 27 | `bin/recette.php` | modifié | Révocation (`revoquer`), trois contrôles du personnel, matrice |
| 30/11/2026 | 27 | `bin/repetition-mise-en-service.php` | modifié | Répétition jusqu’à 032 |
| 30/11/2026 | 27 | `docs/suivi/README-etape-25-27-personnel.md` | créé | Fin des étapes 25 à 27 |

## Lot 6 : Visiteurs et Clients (étapes 28 à 30)
- `app/Services/Access.php` : sections Visiteurs et Clients
- `database/migrations/033_fiches_details.sql` (nouveau)
- `app/Services/FicheDetails.php` (nouveau)
- `app/Views/partials/fiche-details-champs.php` (nouveau)
- `app/Models/Reception.php`, `app/Models/Person.php` : colonne details, reprise à la conversion
- `app/Controllers/Gestion/ReceptionController.php`, `app/Controllers/Gestion/PersonneController.php` : lecture des champs
- `app/Views/gestion/accueil-agence.php`, `personne.php`, `personnes.php`, `partials/personne-form.php` : formulaires et affichage
- Renommage « Clients et familles » → « Liste des clients » (8 occurrences dans app/)
- `docs/plan-refonte-gestion-6.md`, `docs/plan-refonte-affichage.md` (nouveaux)

## Étape 31.1 : socle des listes dynamiques et Visiteurs
- `public/assets/js/liste-dynamique.js` (nouveau), `app/Views/layouts/espace.php` (chargement du script)
- `app/Views/partials/liste-pagination.php` (nouveau)
- `app/Views/gestion/accueil-liste.php` et `accueil-visite.php` (nouveaux), `accueil-agence.php` (réécrite)
- `app/Models/Reception.php` (`rechercher`, `trouver`, `PERIODES`), `app/Controllers/Gestion/ReceptionController.php` (`liste`, `detail`)
- `routes/web.php` : GET `/gestion/accueil/liste` et `/gestion/accueil/{id}`
- `public/assets/css/gestion-refonte.css` : styles des listes et du détail
- `bin/recette.php` : matrice des droits

## Étape 31.2 : Liste des clients
- `app/Views/gestion/personnes.php` (réécrite), `personnes-liste.php` et `personne-modale.php` (nouveaux), `personne.php`
- `app/Controllers/Gestion/PersonneController.php`, `routes/web.php`
- `public/assets/css/gestion-refonte.css` (nom en noir dans les tableaux), `bin/recette.php`

## Étape 31.3 : Dossiers et pages des services
- `app/Views/gestion/dossiers.php` (réécrite), `dossiers-liste.php` et `dossier-modale.php` (nouveaux), `dossier.php`
- `app/Controllers/Gestion/DossierController.php`, `app/Models/ServiceRequest.php`
- `public/assets/js/liste-dynamique.js`

## Étape 31.4 : Rendez-vous
- `app/Views/gestion/rendez-vous.php`, `rendez-vous-liste.php` (nouveau)
- `app/Controllers/Gestion/RendezVousController.php`

## Étape 31.5 : Soldes et Dépenses
- `app/Views/gestion/finance-synthese.php`, `app/Views/gestion/depenses.php`
- `app/Controllers/Gestion/FinanceApiController.php`

## Étape 31.6 : Personnel, Journal et E-mails
- `app/Controllers/Gestion/EspaceController.php`, `EquipeController.php`, `MessageController.php`, `app/Models/MailOutbox.php`
- `app/Views/gestion/equipe.php`, `journal.php`, `e-mails.php`, `equipe-liste.php`, `journal-liste.php`, `e-mails-liste.php`
- `bin/recette.php`

## Étape 31.7 : Recette d’ensemble
- `docs/suivi/README-etape-31-7-recette.md` (nouveau), `README.md`

## Étape 32 : Recette du parcours complet
- `app/Services/Access.php`, `routes/web.php`, `app/Controllers/Gestion/ReceptionController.php`, `app/Views/gestion/accueil-agence.php` (liste des visiteurs ouverte aux postes qui reçoivent)
- `app/Models/Reception.php` (fusion d’une fiche avec un compte)
- `app/Controllers/Gestion/FinanceController.php`, `app/Views/gestion/finance.php` (solde encaissable après clôture)
- `app/Services/Assistant/WorkspaceAnswers.php` (réponses d’Alia)
- `bin/recette.php`, `docs/plan-recette-parcours-complet.md` (nouveau), `docs/suivi/README-etape-32-recette-parcours.md` (nouveau), `README.md`

## Étape 33 : Invitation du client et démarches non publiées
- `app/Controllers/Gestion/PersonneController.php`, `app/Models/User.php`, `app/Services/Notifier.php`, `app/Models/MailOutbox.php`, `routes/web.php`
- `app/Views/gestion/personne.php`, `app/Views/gestion/e-mails-liste.php`, `app/Views/gestion/dossier.php`
- `app/Controllers/PasswordController.php`, `app/Views/auth/reset.php`
- `bin/recette.php`, `docs/suivi/README-etape-33-invitation-demarches.md` (nouveau), `README.md`
