# Horaires et équipe de la vitrine

## Plan

Centraliser les horaires affichés et ajouter leur édition dans les paramètres. Gérer les profils publics indépendamment des comptes de connexion. Réutiliser les fiches sur l’accueil et la page Équipe. Vérifier les parcours avec deux portraits fictifs sur une base de recette.

## Résultat

Dans **Gestion → Paramètres → Site vitrine**, l’administrateur règle les heures d’ouverture et de fermeture ou indique un jour fermé. L’accueil, Contact, Rendez-vous et la FAQ lisent le même horaire. Les créneaux de réservation continuent à être gérés dans l’agenda.

Dans **Équipe de la vitrine**, l’administrateur renseigne le nom, le rôle, la description, les missions, le portrait et l’ordre d’affichage. Décocher la publication remet le profil en brouillon et retire son portrait public. Les deux premiers profils publiés figurent sur l’accueil. La page `/equipe/`, accessible depuis les menus ordinateur et mobile, affiche tous les profils publiés avec leurs biographies et leurs missions. Les JPEG, PNG et WebP de 5 Mo maximum sont réencodés en WebP par PHP GD avant stockage.

La migration `034_vitrine.sql` a été appliquée à la base WAMP locale. Pour transférer la fonctionnalité sur un autre environnement, appliquer les migrations et activer PHP GD avec le support WebP. Les portraits de recette sont conservés hors de la racine publique.

## Vérifications

- En recette isolée, un administrateur a modifié les horaires. La même valeur s’est affichée sur les quatre pages. Une fermeture antérieure à l’ouverture a été refusée.
- Deux fiches fictives ont été créées en passant par le formulaire de gestion. Les essais couvrent l’envoi multipart, le brouillon, la publication, l’ordre et la dépublication. Les visiteurs ne peuvent pas lire un portrait de brouillon. Un conseiller est refusé sur les réglages et une modification sans jeton CSRF reçoit un 419.
- L’accueil, la page Équipe et la navigation ont été contrôlés dans le navigateur intégré à 1 280 et 390 pixels. Les portraits se chargent et les deux présentations tiennent dans la largeur. Les cartes et le formulaire administrateur ont été vérifiés après connexion.

## Portraits de recette

[Amina Sarr](recette-vitrine/amina.webp) et [Malick Ndiaye](recette-vitrine/malick.webp) sont des personnages fictifs. Les portraits ont été générés avec ImageGen, puis recadrés et compressés en deux fichiers WebP.

> Generate a clean horizontal diptych of TWO separate editorial staff portraits for an orientation agency in Dakar. Exact center vertical split, no gutter, equal halves, each independently crop-able as portrait. Left: fictional Senegalese adult woman orientation advisor, natural braids, ivory blazer, warm subtle smile, softly lit light sand studio backdrop. Right: fictional Senegalese adult man international admissions advisor, dark charcoal overshirt, short natural hair, gentle confident smile, muted pale sage studio backdrop. Modern editorial photography, naturally textured skin, chest-up, each face centered within its half, natural soft window light, no text, no logos, no props, no border.
