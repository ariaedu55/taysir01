# Plan de refonte de l'affichage des listes (gestion)

Le 30/11/2026, des captures montrent que plusieurs pages restent confuses :
- les dossiers et les services orientation et traitement ont huit filtres, un bouton « Filtrer » et aucune barre de recherche ;
- les tableaux ont trop de colonnes ;
- la date est écrasée lettre par lettre sur tablette ;
- certaines pages de détail sont des pages entières.

**Hors champ** (déjà bien faits, on n'y touche pas) : Prospects, Établissements, Campagnes, et les pages de prospection qui en dépendent.

## 1. Règles communes, à appliquer partout

1. **Quatre colonnes utiles au plus** par tableau. Tout le reste va dans le détail.
2. **La ligne entière est cliquable.** Elle ouvre une **modale de détail** en position absolue, par-dessus la liste, sans changer de page.
   - Le contenu est chargé en AJAX (`?fragment=1`, comme la fiche prospect).
   - Il se ferme avec la croix, Échap ou un clic sur le fond.
   - L'adresse se met à jour (`?fiche=ID`) pour que « Retour » referme la modale.
3. **En haut du tableau, une barre de recherche dynamique.**
   - Le filtre s'applique en temps réel, après 250 ms.
   - Deux ou trois filtres utiles au plus, en listes compactes sur la même ligne. Plus de bouton « Filtrer ».
4. **Pagination AJAX de 30 lignes**, avec les boutons « Précédent » et « Suivant ». La page ne se recharge jamais, donc la recherche saisie est conservée.
   - Socle réutilisé : `App\Services\Explorateur` (JSON `{lignes, total, page, pages}`) et `public/assets/js/explorateur.js`, avec un mode « liste simple + modale ».
5. **Mini-cartes**, dans leur propre section : un clic sur une carte applique le filtre correspondant, en AJAX.
6. **Responsive** :
   - sur tablette, les quatre colonnes tiennent sans retour à la ligne lettre par lettre (`white-space: nowrap` sur les dates et les montants) ;
   - sur téléphone, chaque ligne devient une carte de deux lignes.
7. **Les boutons d'action restent en haut de page**, et les formulaires s'ouvrent en modale.

## 2. Page par page

| Page | 4 colonnes affichées | Filtres conservés | Dans la modale de détail |
|---|---|---|---|
| Visiteurs (`/gestion/accueil/`) | Visiteur (nom + téléphone), Type de visite, Arrivée, État | État (en attente, en entretien, terminées), Jour | Toutes les informations de la visite (parent, adresse, classe, commentaire…), conseiller, temps d'attente, actions Recevoir, Terminer, Créer la fiche client |
| Liste des clients (`/gestion/personnes/`) | Client (nom + téléphone), Profil ou classe, Dossiers, Origine | Origine, Avec dossier | Fiche complète (informations du client, dossiers, rendez-vous, notes), actions Message, Ouvrir un dossier |
| Demandes / dossiers (`/gestion/dossiers/`) | Client et référence, Démarche, Statut, Pièces (barre) | Statut, Service, Responsable | Toute la fiche du dossier : pays, motif, établissement, finance, historique |
| Élèves à orienter / orientés, Clients en traitement, Pièces à vérifier | Mêmes quatre colonnes que les dossiers | Statut et Responsable seulement (le service est déjà fixé par la page) | Même modale que les dossiers |
| Tous les rendez-vous et rendez-vous d'orientation | Personne, Date et heure, Motif, Statut | Statut (onglets actuels), Période | Détail, actions Confirmer, Honorer, Reporter, Absent |
| Soldes et échéances (`finance.php`) | Client et dossier, Total, Payé, Reste | Échéance (en retard, à venir), Établissement | Échéancier, historique des paiements, saisir un règlement |
| Dépenses | Libellé, Catégorie, Date, Montant | Catégorie, Mois | Détail, justificatif, annuler |
| Liste du personnel | Membre (photo + nom), Rôle, Dernière connexion, Dossiers | Rôle | Modifier, missions, révoquer (modale déjà en place) |
| Journal d'audit, E-mails | Date, Auteur, Action, Objet | Action | Détail de l'événement |

## 3. Ordre de réalisation (une étape = une validation)

1. **Socle** : mode « liste + modale de détail » dans `explorateur.js` (recherche, filtres compacts, pagination AJAX, modale), et styles de la barre de filtres.
2. **Visiteurs**, puis **Liste des clients**.
3. **Dossiers** et les quatre pages de service (une seule vue partagée).
4. **Rendez-vous**.
5. **Soldes et échéances**, puis **Dépenses**.
6. **Personnel**, **Journal** et **E-mails**.
7. Recette d'ensemble (robot et navigateur, sur ordinateur, tablette et téléphone).

Chaque étape :
- passe le robot ;
- est notée dans `docs/suivi/README-fichiers-modifies.md` ;
- reçoit sa fiche dans `docs/suivi/` ;
- est inscrite dans le README.
