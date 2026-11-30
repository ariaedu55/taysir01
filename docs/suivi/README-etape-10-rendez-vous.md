# Étape 10 terminée — Rendez-vous

**Date** : 29/11/2026 · **Plan** : [docs/plan-refonte-gestion-2.md](../plan-refonte-gestion-2.md) · **Fichiers** : [README-fichiers-modifies.md](README-fichiers-modifies.md) (lignes « 10 »)

## Ce qui change

- **Boutons en haut**, chacun ouvre sa modale :
  - **« Nouveau rendez-vous »** (nouveau) : rendez-vous pris par téléphone ou au guichet, confirmé à l’heure choisie avec son responsable ; la personne reçoit l’e-mail de confirmation comme pour une réservation en ligne ;
  - « Mes disponibilités » : plages de la semaine et absences ;
  - « Durées par motif » (administrateur).

  Les anciens volets « + Durées par motif » et « + Mes disponibilités », qui étaient incompréhensibles, sont supprimés.
- **Mini-cartes** : à confirmer, aujourd’hui, cette semaine, honorés ce mois, absents ce mois, annulés ou reportés. Chacune filtre la liste ou ouvre la bonne vue de l’agenda.
- **Agenda** jour ou semaine : chaque rendez-vous est cliquable et ouvre son traitement.
- **Tableau** de tous les rendez-vous :
  - personne (avatar, référence, compte client) ;
  - date et heure, motif, mode ;
  - responsable (ou « À attribuer ») ;
  - statut, et « À replanifier » si le responsable est indisponible.

  Les pastilles de statut filtrent la liste.
- **Traitement en modale**, ouvert par un clic sur la ligne (ou Entrée) :
  - fiche du rendez-vous : motif, mode, téléphone, e-mail, souhait, message, heure pour la personne en visio ;
  - statut, responsable, début, fin ;
  - « Compte rendu » quand l’entretien a eu lieu.

  En cas d’erreur, la modale se rouvre.

## Contrôles

- Navigateur (1366 × 860) :
  - rendez-vous créé par la modale, confirmé le lendemain à 10 h 30, visible dans l’agenda et le tableau ;
  - un vrai clic sur la ligne ouvre bien sa modale.
- Défaut corrigé au passage : la mise en page d’une entrée d’agenda.
- Robot de recette : **265/265** ; robot de l’agenda : conforme.

## Étape suivante

Étape 11 : Finance.
