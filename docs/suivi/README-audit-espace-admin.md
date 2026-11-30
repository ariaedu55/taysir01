# Audit de l’espace administrateur — 30 novembre 2026

## Objectif et périmètre

Vérifier l’espace de gestion avec le compte administrateur fictif de recette locale, parcourir ses principaux modules, relever les incohérences d’interface et proposer des ajustements justifiés. La règle d’affichage demandée est **au maximum quatre mini-cartes indicatives par page**, sauf « Ma journée », qui conserve son rôle de tableau d’accueil global.

L’examen a été effectué sur le site local `http://127.0.0.1:8080/` dans le navigateur intégré, après connexion à `/connexion/`. Les données visibles sont des données fictives de recette. La navigation et les formulaires ont été observés en lecture seule : aucun réglage n’a été enregistré, aucun élément supprimé, aucun e-mail envoyé et aucune notification push activée.

## Éclaircissement sur l’erreur de recette SQL

La capture phpMyAdmin confirme un serveur **MySQL Community Server 8.4.7** sur `127.0.0.1:3306`, avec le compte local `root@localhost`. Elle ne montre pas un serveur MariaDB.

L’erreur précédente venait de l’exécution du robot de recette dans le contexte de commande isolé : PDO indiquait que l’accès au socket TCP `127.0.0.1:3306` était interdit par les autorisations de cet environnement. Elle ne prouve ni que MySQL était arrêté, ni que `root` avait un mot de passe incorrect, ni qu’un refus MariaDB a eu lieu. Le site et la connexion administrateur fonctionnent dans le navigateur local. La recette complète n’est donc pas déclarée réussie sur cette base ; elle reste à lancer depuis un environnement autorisé à joindre le MySQL local.

## Résumé

- Les principaux modules de gestion sont accessibles depuis la navigation admin : prospection, visiteurs et rendez-vous, clients et dossiers, orientation, traitement, finance, pilotage, équipe, paramètres, communication et journalisation.
- Les pages utilisent une charte colorée cohérente, des pictogrammes, des états et des filtres. Le tableau « Ma journée » présente trois indicateurs ; il respecte l’exception demandée.
- L’audit initial a relevé neuf pages ou modèles de vue au-dessus du plafond. Les indicateurs secondaires ont été retirés des bandeaux concernés ; l’état détaillé reste accessible dans les filtres ou les sections métier.
- Les champs de recherche consultés ne paraissent pas excessifs : sur grand écran, la recherche générique est plafonnée à 26 rem ; sur petit écran, elle passe en largeur complète, ce qui est cohérent avec un formulaire mobile.
- L’historique des e-mails présente une incohérence de libellé en mode journal seul : l’en-tête annonce qu’aucun e-mail réel ne part, mais les lignes sont intitulées « Envoyé ».
- Le parcours a été observé dans le navigateur intégré à sa largeur courante. Un contrôle complet des mêmes écrans aux largeurs tablette et mobile reste à faire avant de conclure sur tout le responsive.

## Ajustements recommandés

| Priorité | Page(s) observée(s) | Constat | Ajustement recommandé | Pourquoi |
|---|---|---|---|---|
| P1 — ergonomie | `/gestion/prospects/` | 5 indicateurs : Prospects, Non attribués, À rappeler, Intéressés, Transmis à l’accueil. | Garder 4 indicateurs maximum ; placer le cinquième dans les filtres de liste ou une vue secondaire. | Le bandeau actuel accorde le même poids visuel à cinq états et allonge la zone avant les actions de prospection. |
| P1 — ergonomie | `/gestion/prospects/etablissements/` | 5 indicateurs : Établissements, Actifs, Prospects collectés, Transmis à l’accueil, Actifs sans prospect. | Conserver quatre indicateurs principaux et déplacer un indicateur de suivi dans la liste ou un filtre. | Une page de catalogue doit privilégier le volume et l’état des établissements ; les mesures de collecte détaillées peuvent rester accessibles sans occuper le premier plan. |
| P1 — ergonomie | `/gestion/prospects/etablissements/{id}/` | 5 indicateurs sur la fiche d’un établissement : prospects, rappels, intéressés, transmis, campagnes. | Réduire le bandeau à quatre ; afficher le nombre de campagnes dans la section correspondante. | Le nombre de campagnes est utile dans le détail, mais moins prioritaire que l’avancement des prospects sur cette fiche. |
| P1 — ergonomie | `/gestion/accueil/` | 5 indicateurs : visites du jour, attente, entretiens, terminées, rendez-vous arrivés. | Garder quatre états du guichet et afficher « rendez-vous arrivés » dans le bloc Rendez-vous du jour. | L’information sur les rendez-vous est déjà détaillée dans sa liste ; la répéter en mini-carte surcharge le bandeau d’accueil. |
| P1 — ergonomie | `/gestion/rendez-vous/` et `/gestion/orientation/rendez-vous/` | 6 indicateurs : à confirmer, aujourd’hui, semaine, honorés, absents, annulés/reportés. | Garder quatre indicateurs d’action immédiate ; déplacer les statistiques mensuelles (honorés, absents, annulés) dans des filtres ou un bilan. | La page doit d’abord aider à traiter les demandes et rendez-vous à venir. Les résultats mensuels sont secondaires pour l’action immédiate. |
| P1 — ergonomie | `/gestion/personnes/` | 5 indicateurs : fiches, comptes clients, dossiers ouverts, origine prospection, à rapprocher. | Garder quatre indicateurs ; faire de « À rapprocher » un filtre visible ou une alerte contextuelle. | Le rapprochement est une tâche ciblée, tandis que les autres chiffres décrivent la liste globale. |
| P1 — ergonomie | `/gestion/dossiers/`, `/gestion/orientation/`, `/gestion/traitement/`, `/gestion/traitement/pieces/` | Le bandeau partagé expose 7 catégories : tous, nouveaux, en cours, attente client, terminés, pièces à vérifier, paiement en retard. | Afficher au plus quatre raccourcis principaux selon le rôle ; garder les autres statuts dans les filtres ou les onglets. | Sept cartes avant la liste créent une forte densité et mélangent progression du dossier, contrôle de pièces et finance. Un ordre par rôle rendrait la tâche courante plus lisible. |
| P1 — ergonomie | `/gestion/depenses/` | 5 indicateurs : mois courant, mois précédent, depuis janvier, encaissé, résultat du mois. | Garder quatre indicateurs et déplacer une comparaison temporelle dans un sous-titre ou le détail financier. | La comparaison mois précédent / cumul annuel est informative, mais moins prioritaire que dépenses courantes, encaissements et résultat. |
| P1 — ergonomie | `/gestion/pilotage/` | 5 indicateurs dans le bandeau : dossiers ouverts ce mois, en cours, terminés, encaissé, reste à encaisser. | Limiter le bandeau à quatre ; conserver la cinquième mesure dans les graphiques ou la section finance. | Cette page reste une page contextuelle de pilotage ; elle ne relève pas de l’exception réservée à « Ma journée ». |
| P1 — clarté opérationnelle | `/gestion/e-mails/` et `/gestion/reglages-e-mail/` | Le mode affiché est « Journal seulement (aucun envoi) », mais trois lignes de l’historique portent le statut « Envoyé ». | Distinguer clairement `Journalisé / Simulation` de `Envoyé réellement`, et réserver le statut « Envoyé » à un envoi SMTP confirmé. | L’état actuel peut faire croire à l’équipe ou au client qu’un message a été reçu alors qu’il n’a été qu’inscrit dans le journal. |
| P2 — état push | `/gestion/notifications-push/` et `/gestion/notifications/` | La configuration Firebase est marquée « Prêtes », tandis que l’écran affiche 0 appareil abonné, 0 compte équipé et 0 envoi. | Présenter séparément « Configuration prête » et « Aucun appareil inscrit » ; vérifier ensuite le parcours d’activation sur un vrai appareil de recette. | « Prêtes » est exact pour la configuration, mais peut laisser croire que les notifications sont déjà effectivement reçues. Aucun test push n’a été envoyé pendant cet audit. |
| P2 — responsive à compléter | Pages de liste admin | Les recherches restent plafonnées à 26 rem sur grand écran et s’étendent sur mobile ; aucun champ observé ne justifie un rétrécissement général. | Garder ce comportement par défaut ; contrôler sur téléphone les retours à la ligne des filtres, tableaux, cartes et actions. | Une recherche mobile en largeur complète est adaptée. Le problème observé est surtout la quantité de mini-cartes, pas la largeur du champ de recherche. |

## Mise en œuvre des mini-cartes — 30 novembre 2026

Les bandeaux ci-dessous affichent maintenant quatre indicateurs au maximum. Les chiffres moins prioritaires restent consultables dans les filtres existants, le détail de la page ou le module spécialisé ; aucune donnée métier n’a été supprimée.

| Page / modèle | Indicateurs retenus | Indicateurs déplacés ou retirés du bandeau |
|---|---|---|
| Prospects | Total, non attribués (ou relances pour la commerciale), à rappeler, intéressés | Transmis à l’accueil reste une vue filtrable dans l’explorateur. |
| Établissements | Total, actifs, prospects collectés, actifs sans prospect | Transmis à l’accueil reste dans les lignes de campagne et de prospect. |
| Fiche établissement | Prospects, à rappeler, intéressés, transmis à l’accueil | Campagnes est visible dans la section de campagnes de la fiche. |
| Accueil visiteurs | Visites du jour, attente, entretiens, terminées | Le nombre de rendez-vous arrivés est maintenant présenté dans l’en-tête de la liste des rendez-vous du jour. |
| Rendez-vous et rendez-vous d’orientation | À confirmer, aujourd’hui, cette semaine, absents du mois | Honorés et annulés/reportés restent disponibles dans le filtre de statut. |
| Fiches personnes | Total, avec compte, avec dossier ouvert, à rapprocher | Issues de la prospection reste sélectionnable dans le filtre de liste. |
| Dossiers globaux | Tous, nouveaux, en cours, attente client | Les statuts supplémentaires restent disponibles dans le filtre et les pages spécialisées. |
| Orientation | À prendre pour les postes affectables, nouveaux, en cours, attente client | Pour les profils transversaux, « Tous » remplace « À prendre ». |
| Traitement | À prendre pour les postes affectables, pièces à vérifier, en cours, attente client | Les autres statuts restent dans le filtre ; la page Pièces à vérifier garde un bandeau adapté à cette file. |
| Dossiers orientés | Tous, en cours, attente client, terminés | Les nouveaux restent accessibles par le filtre de statut. |
| Dépenses | Dépensé ce mois, depuis janvier, encaissé ce mois, résultat du mois | Mois précédent retiré du bandeau ; la comparaison annuelle et la répartition restent dans la synthèse. |
| Pilotage | Dossiers ouverts ce mois, dossiers en cours, encaissé, reste à encaisser | Terminés ce mois reste dans les graphiques et bilans. |

### Vérification technique et navigation

Les vues modifiées sont : `prospects.php`, `prospection-etablissements.php`, `prospection-etablissement.php`, `accueil-agence.php`, `rendez-vous.php`, `rendez-vous-agenda.php`, `personnes.php`, `dossiers.php`, `depenses.php` et `pilotage.php`. Le filtre « Issues de la prospection » a été conservé même si sa mini-carte a été retirée.

La navigation et les règles de rôle sont centralisées dans `App\Services\Access` ; les routes appliquent le middleware `acces:<module>` côté serveur.

#### Parcours navigateur — 30 novembre 2026

Les vues ci-dessous ont été ouvertes avec le compte fictif `Recette Admin`, dans le navigateur intégré, sur une fenêtre étroite d’environ 500 px. Chaque route a rendu son titre et son contenu sans écran d’erreur. Les indicateurs ont été lus dans l’arbre d’accessibilité ; les pages Dépenses et Pilotage ont aussi été inspectées visuellement sur cette largeur.

| Route | Indicateurs observés | Résultat |
|---|---:|---|
| `/gestion/prospects/` | 4 | Total, non attribués, à rappeler, intéressés |
| `/gestion/prospects/etablissements/` | 4 | Établissements, actifs, prospects collectés, actifs sans prospect |
| Fiche d’un établissement (ouverte depuis sa ligne) | 4 | Prospects, à rappeler, intéressés, transmis à l’accueil ; les campagnes restent dans leur section dédiée |
| `/gestion/prospects/campagnes/` | 4 | En cours, à venir, terminées, prospects collectés |
| `/gestion/accueil/` | 4 | Visites du jour, attente, entretiens, terminées |
| `/gestion/rendez-vous/` et `/gestion/orientation/rendez-vous/` | 4 chacune | À confirmer, aujourd’hui, semaine, absents |
| `/gestion/personnes/` | 4 | Fiches, comptes, dossiers ouverts, à rapprocher |
| `/gestion/dossiers/`, `/gestion/orientation/`, `/gestion/orientation/orientes/` | 4 chacune | Raccourcis adaptés à la file de travail |
| `/gestion/traitement/` et `/gestion/traitement/pieces/` | 4 chacune | Raccourcis adaptés au contrôle des dossiers et pièces |
| `/gestion/depenses/` | 4 | Dépenses du mois, cumul annuel, encaissé, résultat |
| `/gestion/pilotage/` | 4 | Dossiers ouverts, dossiers en cours, encaissé, reste à encaisser |
| `/gestion/finance/` | 4 | Devis, encaissé, reste à encaisser, retard |
| `/gestion/agenda/` | 0 | Calendrier direct, sans mini-cartes superflues |
| `/gestion/` | 3 | Accueil global ; exception au plafond respectée |

Les quatre indicateurs restent lisibles sur mobile : les cartes s’adaptent en grille et les contrôles restent accessibles. Le parcours navigateur de ce passage était sur une fenêtre étroite ; tablette et grand écran restent à vérifier séparément.

Les pages d’administration suivantes ont également été ouvertes sans enregistrer de formulaire : `/gestion/e-mails/`, `/gestion/reglages-e-mail/`, `/gestion/notifications-push/`, `/gestion/assistant/`, `/gestion/doublons/`, `/gestion/modeles/`, `/gestion/messages-modeles/`, `/gestion/conservation/`, `/gestion/pop-ups/`, `/gestion/parametres/`, `/gestion/journal/`, `/gestion/notifications/`, `/gestion/equipe/`, `/gestion/equipe/revoques/`, `/gestion/equipe/ajouter/`, `/gestion/prospects/importer/`, `/gestion/personnes/nouvelle/` et `/gestion/profil/`.

#### Vérification des rôles

Les connexions et accès directs ont été essayés avec les comptes fictifs locaux. « Autorisé » signifie que la page métier s’est affichée ; « refusé » signifie que la page d’accès refusé est apparue après navigation directe.

| Rôle | Route autorisée vérifiée | Route refusée vérifiée | Résultat |
|---|---|---|---|
| Administrateur | Espace de gestion et pages de configuration admin | — | Conforme |
| Secrétaire | `/gestion/accueil/` | `/gestion/prospects/` | Conforme |
| Agent de prospection | `/gestion/prospects/` | `/gestion/finance/` | Conforme |
| Commerciale | `/gestion/prospects/` | `/gestion/dossiers/` | Conforme |
| Conseiller | `/gestion/dossiers/` | `/gestion/finance/` | Conforme |
| Orientation | `/gestion/orientation/` | `/gestion/traitement/` | Conforme |
| Traitement | `/gestion/traitement/` | `/gestion/orientation/` | Conforme |
| Comptable | `/gestion/finance/` | `/gestion/prospects/` | Conforme |
| Clients élève, étudiant, parent et particulier | `/mon-espace/` | `/gestion/prospects/` | Conforme |

#### Parcours des menus et pages par espace

J’ai cliqué sur chaque entrée principale visible dans le menu de chaque compte, puis vérifié le titre et le contenu initial. Les boutons d’ajout ouvrant un formulaire ou une fenêtre ont été observés sans soumettre de données. Les liens de profil et de notifications en haut des espaces équipe et client ont aussi été ouverts.

| Espace | Options visibles parcourues | Résultat |
|---|---|---|
| Administrateur | Tous les modules du menu latéral, notifications et profil | Toutes les entrées ont ouvert leur page ; formulaires d’ajout et pages de réglages laissés sans modification. |
| Secrétaire | Ma journée, visiteurs, rendez-vous, agenda, clients, dossiers, messages, site public, notifications, profil | Toutes les pages ouvrent leur contenu. Messages affiche un état vide explicite. |
| Agent de prospection | Ma journée, prospects, établissements, campagnes, site public, notifications, profil | Toutes les pages ouvrent leur contenu. |
| Commerciale | Prospects, établissements, campagnes, rendez-vous, agenda, site public, notifications, profil | Toutes les pages ouvrent leur contenu et le suivi commercial est adapté au rôle. |
| Conseiller | Rendez-vous, agenda, création et liste de clients, dossiers, site public, notifications, profil | Toutes les pages ouvrent leur contenu. |
| Orientation | Rendez-vous, agenda, clients, dossiers, files d’orientation, site public, notifications, profil | Toutes les pages ouvrent leur contenu. |
| Traitement | Clients, dossiers, traitement et pièces, site public, notifications, profil | Les pages de consultation et de traitement fonctionnent. Le lien de création est masqué, tandis que la liste des clients reste accessible. |
| Comptable | Clients, dossiers, finance, dépenses, site public, notifications, profil | Les pages de consultation et finance fonctionnent. Le lien de création est masqué, tandis que la liste des clients reste accessible. |
| Clients élève, étudiant, parent et particulier | Mon espace, demandes, rendez-vous (ancre dans les demandes), profil, notifications | Les cinq entrées ouvrent le contenu attendu pour chacun des quatre profils. |

**Correction effectuée et vérifiée :** `Access::navigation()` applique maintenant le droit de création dédié (`peutCreerPersonne`) à « Ajouter un client », au lieu du seul droit de consulter la liste. Les rôles Traitement et Comptable ne voient donc plus cette action, mais conservent « Liste des clients ». La règle serveur reste en place : un accès direct à la création est toujours refusé en 403. Une vérification de non-régression a été ajoutée à `bin/recette.php` pour confirmer ces deux liens de menu, en plus des refus de création déjà testés. « Voir le site » est un lien commun utile et ouvre bien l’accueil public.

Après correction, le navigateur a été utilisé pour se connecter aux espaces Comptable et Traitement : dans les deux menus, « Ajouter un client » est absent, « Liste des clients » reste visible et ouvre la liste, et l’adresse directe de création affiche le refus d’accès. L’espace administrateur conserve l’action de création. Ces essais confirment le fonctionnement des entrées de navigation et un échantillon de droits par rôle. Ils ne couvrent pas toutes les permissions fines sur chaque dossier, pièce, note, export et action. La matrice complète et les périmètres agence/affectation doivent être rejoués par le robot de recette dans un environnement pouvant joindre MySQL.

#### Vérifications techniques et constats restant à traiter

`php -l` passe sur `app/Services/Access.php` et `bin/recette.php`, et `git diff --check` ne relève pas d’erreur de formatage. Le premier lancement du robot depuis l’environnement isolé a été bloqué par les permissions réseau locales ; ce refus ne diagnostique ni MariaDB ni un mot de passe root incorrect. Relancé avec l’accès au MySQL local autorisé, `bin/recette.php` a terminé ses scénarios : les contrôles de périmètre, les refus directs de création pour le comptable et le traitement, ainsi que le nouveau contrôle des liens de menu sont passés. Le robot utilise sa base de recette temporaire et ne modifie pas les données métier locales.

Les formulaires, modifications d’état, imports, renvois d’e-mail et réglages push ont été parcourus en lecture seule ; aucune donnée métier n’a été créée, modifiée ou supprimée.

- **Historique e-mail :** l’écran précise « Envoi réel désactivé » et indique que les messages sont seulement écrits dans le journal, mais trois lignes portent le statut « Envoyé ». Ce libellé doit devenir « Journalisé » ou « Simulation » jusqu’à confirmation d’un envoi SMTP réel.
- **Notifications push :** la configuration Firebase affiche « Prêtes ». Cette indication décrit la configuration, pas la réception ; l’écran doit distinguer la configuration prête d’un appareil réellement inscrit et joignable. Aucun envoi push n’a été effectué pendant l’audit.
- **Étendue des permissions :** les refus de routes testés sont cohérents avec la matrice. Les cas de données hors périmètre par agence et affectation nécessitent le robot dédié ; ils ne sont pas déclarés revalidés ici.
- **Menu par rôle :** le seul lien visible qui provoque un refus est « Ajouter un client » pour Traitement et Comptable ; voir le parcours détaillé ci-dessus.

## Points cohérents à préserver

- La page principale `/gestion/` reste le tableau d’accueil global : trois indicateurs, nouveaux dossiers, tâches et rendez-vous du jour. Elle est l’exception prévue au plafond de quatre.
- `/gestion/prospects/campagnes/` présente quatre indicateurs, ce qui donne un bon exemple de densité cible.
- `/gestion/finance/` affiche quatre indicateurs et une synthèse claire ; même plafond respecté.
- `/gestion/agenda/` utilise directement le calendrier sans bandeau de cartes superflu.
- Les paramètres sont regroupés par thèmes, les durées de conservation précisent qu’elles restent à valider et qu’aucune suppression automatique n’est déclenchée.
- Les démarches non prêtes portent le statut « Brouillon » ; les indications « jamais vérifiée » rendent visible le besoin de validation par l’agence avant publication.
- Les écrans d’e-mails, de journal d’audit, de notifications et de profil sont présents dans la navigation admin et accessibles avec ce rôle.

## Limites et suite proposée

Cet audit est une revue d’interface et de cohérence sur les écrans admin parcourus, avec données locales fictives. Il ne remplace pas une recette fonctionnelle exhaustive de chaque formulaire, rôle, permission, envoi, notification, export ou scénario métier.

À compléter : contrôler ces pages sur tablette et grand écran, relancer la recette complète depuis le poste avec accès à `127.0.0.1:3306`, puis corriger séparément le statut « Envoyé » et clarifier l’état réel des appareils push. Le navigateur a été laissé sur `/gestion/` avec le compte fictif administrateur.
