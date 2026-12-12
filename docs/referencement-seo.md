# Référencement de Taysir Orientation Voyage

## Plan

1. Relever les routes publiques, les redirections héritées et les pages réservées.
2. Associer les recherches prioritaires aux pages qui y répondent et harmoniser les balises.
3. Générer le sitemap depuis les catalogues publics et vérifier les directives HTTP.

## Mots-clés ciblés

Les expressions correspondent aux contenus et services existants de Taysir. Les volumes de recherche et les positions actuelles n’ont pas été mesurés.

| Page | Recherche principale | Recherches associées |
| --- | --- | --- |
| Accueil | orientation scolaire au Sénégal | agence d’orientation à Dakar, conseil pour étudier à l’étranger |
| Après le bac | que faire après le bac au Sénégal | formations post-bac, poursuite d’études au Sénégal |
| Universités | universités au Sénégal | études universitaires, universités publiques et privées |
| Écoles supérieures | écoles supérieures au Sénégal | formation professionnelle, BTS et licences professionnelles |
| Destinations | étudier à l’étranger depuis le Sénégal | destinations d’études, choix d’un pays pour étudier |
| France | étudier en France depuis le Sénégal | Campus France Sénégal, procédure Études en France |
| Canada | étudier au Canada depuis le Sénégal | études au Canada, préparer son départ |
| Autres destinations | étudier en Belgique, au Maroc, en Turquie, etc. | préparer ses études dans le pays affiché |
| Quelle filière ? | test d’orientation pour choisir une filière | quelle formation choisir, choix d’une filière après le bac |
| Quel métier ? | test d’orientation professionnelle | quel métier choisir, explorer les métiers |
| Quel secteur ? | test pour choisir un secteur d’activité | secteurs professionnels, quel domaine choisir |
| Métiers | fiches métiers et formations | missions d’un métier, compétences et parcours |
| Rendez-vous | rendez-vous d’orientation à Dakar | conseiller d’orientation, accompagnement étudiant |
| Demande d’admission | aide au dossier d’admission universitaire | choix des établissements, dossier de candidature |
| Demande de visa | aide au visa étudiant depuis le Sénégal | préparer un dossier de visa, accompagnement visa |
| Demande de logement | aide au logement étudiant à l’étranger | dossier de logement, préparer son arrivée |
| Offres d’emploi | offres d’emploi au Sénégal | recherche d’emploi, opportunités professionnelles |
| Offres de stage | offres de stage au Sénégal | stage étudiant, première expérience professionnelle |
| Salon collégien | forum d’orientation pour collégiens | salon collégien, découverte des filières |
| Contact | contact Taysir Orientation Voyage | adresse Taysir Dakar, horaires de l’agence |

## Résultat

- Les titres et descriptions des 19 pages prioritaires sont définis dans `config/seo.php`. Les autres fiches utilisent leurs propres données. Les fiches de destinations affichent « Étudier » dans leur titre principal et utilisent leur visuel de couverture pour les partages.
- Le gabarit public génère des URL canoniques absolues, les balises Open Graph et les données structurées de l’agence sur l’accueil. Les URL canoniques suivent `app.url`. Sur le VPS, ce paramètre doit rester aligné avec l’adresse publique finale.
- `/sitemap.xml` reprend les pages publiques, les catalogues publiés et les articles visibles. Les brouillons, alias et espaces privés en sont exclus. `/robots.txt` indique l’URL du sitemap. Les parcours sensibles utilisent l’en-tête HTTP `X-Robots-Tag: noindex`.
- Vérification HTTP locale le 12 décembre 2026 avec MySQL. Les 138 URL du sitemap ont répondu 200 et chacune présente une seule balise H1, une canonique identique à celle du sitemap et aucun en-tête `X-Robots-Tag`. Le sitemap est un XML valide sans doublons. L’alias France répond 301. La connexion porte l’en-tête `noindex` et l’espace de gestion redirige la visite anonyme vers la connexion.
- Après déploiement, contrôler les deux endpoints sur le domaine final, puis soumettre `/sitemap.xml` dans les propriétés vérifiées de Google Search Console et Bing Webmaster Tools. Suivre les impressions et les clics par requête pour affiner les contenus.
