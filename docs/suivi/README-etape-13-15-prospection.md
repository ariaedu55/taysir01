# Étapes 13 à 15 terminées — téléphones et niveaux, explorateur en cascade, prospection

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-3.md](../plan-refonte-gestion-3.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes 13 à 15)

## Étape 13 — téléphones et niveaux

- **Deux numéros** pour un prospect : celui de l’élève et celui du parent, ainsi que le nom du parent (migration 030).
- La bibliothèque **intl-tel-input 24.6.0** (CDN jsDelivr) affiche le drapeau et l’indicatif du pays (Sénégal par défaut), puis vérifie le numéro selon le pays.
  - Le numéro est envoyé au **format international E.164**, et le serveur le normalise aussi (`FormInput::e164`). Vérifié : `+221771234567`, `+221765554433`.
  - Ce champ est aussi utilisé à l’accueil, pour les rendez-vous, les fiches clients et les établissements.
- **Niveau en liste**, regroupée par cycle : collège (6e à 3e), lycée, BTS, DUT, BUT, licences, masters, MBA, classes préparatoires, écoles d’ingénieurs et de commerce, formation professionnelle, doctorat, autre.
- L’import accepte aussi les colonnes « téléphone parent » et « nom du parent ».

## Étape 14 — l’explorateur

- Un clic sur une ligne ouvre le tableau suivant dans un **panneau plein écran** qui s’empile sur le précédent, avec un fil d’Ariane.
  - « Retour », Échap ou le bouton « précédent » du navigateur reviennent d’un cran ; la croix ferme tout.
- Chaque tableau a **sa propre recherche**, filtrée en temps réel par une requête AJAX lancée après 250 ms. Elle porte sur toutes les pages de résultats, pas seulement sur celle qui est affichée.
- La **pagination est dynamique** : 25 lignes à la fois, « Précédent » et « Suivant » chargent la suite en AJAX. Les pages et la barre de sélection restent visibles en bas du panneau.
- **Fiche** : la vue détaillée est chargée en HTML dans le panneau. Après une action, la page revient avec la fiche rouverte.

## Étape 15 — Prospects, Établissements, Campagnes

| Page | Cascade |
|---|---|
| Prospects | campagnes → établissements de la campagne → niveaux → prospects → fiche |
| Établissements | établissements → fiche de l’établissement et ses campagnes → niveaux → prospects → fiche |
| Campagnes | campagnes → fiche de la campagne et ses établissements → niveaux → prospects → fiche |

- **Prospects** : chaque mini-carte ouvre directement la liste concernée (non attribués ou relances, à rappeler, intéressés, transmis).
  - Le tableau d’un niveau ne montre que l’utile : élève et son téléphone, parent et son téléphone, niveau et établissement, suivi, commerciale, relance.
  - L’attribution groupée par cases à cocher est conservée.
- **Fiche du prospect** : en-tête, puis trois blocs (élève, parent, collecte et suivi), avec des liens pour appeler ou écrire sur WhatsApp.
  - Viennent ensuite l’historique, les rendez-vous, l’enregistrement d’un appel et la proposition d’un rendez-vous ou la transmission.
- **Établissements** et **Campagnes** : les boutons « Campagnes » et « Prospects » sont supprimés.
  - Le tableau a une recherche en temps réel.
  - La fiche de l’établissement ou de la campagne (contact, indicateurs, « Modifier » en modale) s’affiche au-dessus de la suite de la cascade.
- **Droits** : les données passent toujours par le périmètre du compte.
  - L’administrateur voit tout, la prospection ses collectes, la commerciale ses prospects attribués.
  - Seuls l’administrateur et la prospection modifient ou attribuent.
- **Responsive** :
  - sur tablette (641 à 768 px), les tableaux restent de vrais tableaux et les colonnes secondaires sont masquées ;
  - sur téléphone, chaque ligne devient une carte en deux colonnes, avec le libellé au-dessus de la valeur.

  Cette correction vaut pour tous les tableaux de la gestion.

## Contrôles

- Navigateur, en largeur bureau, tablette (768 × 1024) et téléphone (375 × 812) :
  - cascade complète jusqu’à la fiche, puis un appel enregistré depuis la fiche, avec retour sur la fiche rouverte ;
  - fiche de l’établissement et fiche de la campagne en en-tête ;
  - pagination « 1–25 puis 26–31 sur 31 » et recherche temps réel, sur 30 prospects de test ajoutés puis supprimés.
- Robot de recette : **269/269**. Les contrôles de la prospection lisent désormais les points d’accès JSON, et quatre routes ont été ajoutées à la matrice des droits.
