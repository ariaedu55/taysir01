# Gestion du contenu de la vitrine

## Plan

Repérer les sections illustrées et leurs sources. Relier les éditeurs aux fiches existantes, centraliser les médias, mettre à jour l’index public d’Awa et vérifier les parcours de publication.

## Résultat

**Gestion → Paramètres → Contenus publics** ouvre les éditeurs par rubrique. Les annonces, écoles, salons et avis utilisent la table des articles existante. Les universités, destinations, secteurs, sections d’accueil et pages d’activités utilisent des adaptations en base par-dessus le contenu historique. Les adresses existantes sont conservées. Décocher **Publier sur la vitrine** retire une fiche et la conserve comme brouillon modifiable.

- **Accueil** : titre du bandeau, sept diapositives avec leurs visuels, textes et lien, présentation des deux parcours, étapes de l’accompagnement, présentation des secteurs, galerie de témoignages, choix des écoles et logos des partenaires.
- **Universités et écoles** : présentation, couverture, galerie et rubriques de détail. Les universités ont également les champs de ville, sigle, ancien nom et contacts. Les écoles sélectionnées réutilisent leur fiche sur l’accueil.
- **Destinations** : pays, région, présentation, sections, galerie, source du guide, ville illustrée et aéroport. Le visuel commun alimente les cartes et la fiche. Une diapositive dédiée peut avoir sa propre photo.
- **Offres et activités** : stages, emplois, avis de recruteurs ou de professionnels, salons et forums. Les pages de rubrique permettent aussi de modifier leur bandeau, leur présentation, leurs liens et leur vidéo.

Les images importées dans la gestion sont converties en WebP via PHP GD et les brouillons restent privés. Publier seulement des visuels autorisés à paraître sur le site, en particulier pour les témoignages. Les éléments de mise en page et les animations continuent à être définis dans les gabarits. L’index d’Awa se reconstruit à la prochaine consultation s’il détecte un changement éditorial.

## Vérifications

Recette avec une base isolée et des données fictives : ouverture des onze éditeurs, publication et retrait d’une université avec galerie, protection du WebP après retrait, destination synchronisée entre l’accueil, l’annuaire et la fiche, école synchronisée, publication des stages, emplois, avis et salons, modification du Salon collégien, du bandeau, des étapes, des secteurs, des partenaires et des témoignages, et accès refusé au conseiller. Le moteur de recherche d’Awa retrouve une destination publiée et exclut une fiche dépubliée.

La migration `036_contenu_vitrine.sql` est appliquée sur WAMP. Le déploiement sur une autre installation nécessite d’appliquer les migrations et de disposer de PHP GD avec support WebP.
