# Tests d’orientation

## Bilan en un coup d’œil

### Plan

Mettre en avant la piste principale ou les pistes ex æquo, raccourcir l’explication d’Awa et vérifier le parcours complet dans le navigateur intégré.

### Résultat et recette

La piste principale est soulignée sur un fond vert clair. Les alternatives tiennent sur une ligne et la prochaine étape est isolée visuellement. L’explication automatique est limitée à deux phrases et à 260 caractères côté serveur. Le bilan conserve une explication courte si la synthèse est indisponible.

Dans le navigateur intégré à 390 pixels, un visiteur fictif a ouvert le test Métier depuis sa rubrique et passé les cinq questions avec une réponse écrite et quatre choix. Le test a bloqué une étape vide et conservé le texte lors du retour en arrière. Le bilan a mis en avant Sciences et numérique, avec Création et communication comme autre piste et une explication IA de 191 caractères. Aucun débordement horizontal n’a été détecté. Le bouton conseiller était visible. Son ouverture et la capture d’écran sur ordinateur ont été interrompues par le navigateur.

## Parcours conversationnel avec Awa

### Simplification du dialogue

L’introduction demande le nom, le téléphone et la situation actuelle, avec une seule case pour confirmer la lecture de la notice de suivi. Aucun accord de rappel n’est déduit de cette case. Awa produit automatiquement une synthèse à partir du niveau et des résultats calculés. Les pistes calculées restent disponibles si le service est indisponible.

Une barre de saisie commune regroupe le texte, le micro et le trombone. Les choix restent en haut, avec la question. La barre présente les pièces ajoutées et permet de les retirer. Les réponses écrites et les notes restent associées à leur question. Les pièces complémentaires sont accessibles dès l’introduction.

En recette dans le navigateur, une réponse écrite et quatre choix ont produit une synthèse OpenRouter sans option à activer. Le bouton Retour a conservé le texte. Le trombone a permis d’ajouter et de retirer une image fictive. Le bouton microphone était présent. La capture avec un microphone réel reste à vérifier.

### Plan

Ouvrir une bulle dédiée depuis chaque rubrique. Demander les coordonnées et le niveau avant le test, puis afficher une question à la fois. Relier les réponses écrites et vocales à leur question et conserver les documents comme compléments.

### Résultat

Le panneau d’Awa contient un indicateur de progression, des boutons Retour et Suivant et une zone de réponse commune. Chaque étape accepte un choix, un texte ou un fichier audio. Sur les navigateurs compatibles, la dictée remplit le champ de texte pour relecture, et l’enregistrement conserve une note audio par question. Les pièces complémentaires sont disponibles dès l’accueil de la bulle et restent facultatives.

Les textes qui correspondent clairement à une famille d’activités contribuent au bilan. Une note audio enregistrée est réservée au conseiller et peut compléter le bilan lors du suivi. En dictant une réponse, le participant peut utiliser la transcription modifiable pour contribuer immédiatement au résultat. Les documents et les images ne comptent jamais comme réponses.

Awa lit les questions fixes avec la voix Gemini configurée. Le serveur met ces extraits en cache. La lecture peut être coupée ou relancée et la synthèse du navigateur prend le relais si la voix du serveur est indisponible. Les questions lues sont les seuls contenus transmis à la synthèse vocale. Le chat général porte également le nom Awa.

### Vérifications

Dans le navigateur intégré, le bouton de la rubrique a ouvert la bulle sur les coordonnées. Après validation, une seule question était visible et le bouton Retour a conservé la réponse saisie. L’API vocale a renvoyé un WAV Gemini et refusé un numéro de question hors catalogue. La recette HTTP a réussi ses 325 contrôles, dont un envoi mixte avec texte libre, choix et note vocale rattachée à la question. La prise de son et la dictée restent à vérifier avec un microphone réel.

## Plan

Ajouter trois questionnaires distincts, un bilan immédiat et un registre administrateur. Tester les limites de fichiers et les autorisations sur une base isolée.

## Résultat

Le bouton **Commencer le test** ouvre le questionnaire de la rubrique **Quelle filière ?**, **Quel secteur ?** ou **Quel métier ?**. Cinq mises en situation rapprochent les préférences déclarées de six familles d’activités. Les trois pistes les plus citées s’affichent avec une démarche concrète pour les comparer. Un questionnaire sans préférence exprimée propose de poursuivre l’exploration. Ce bilan est indicatif et ne fixe aucune admissibilité.

Le nom et le téléphone sont obligatoires, et l’autorisation de rappel est facultative. Un participant peut ajouter une image JPEG, PNG ou WebP de 10 Mo, un document PDF de 3 Mo et une note vocale de 3 Mo. Sur un navigateur compatible, la note peut être enregistrée directement avec le microphone pendant 45 secondes. Les fichiers et le complément libre sont destinés à l’administrateur pour le suivi du test.

La synthèse facultative d’Alia réutilise le modèle OpenRouter configuré. Elle reçoit exclusivement des valeurs choisies dans le questionnaire ou calculées côté serveur. Le bilan calculé reste disponible si la synthèse est indisponible. Les coordonnées, la saisie libre et les fichiers restent sur Taysir.

**Gestion → Clients → Tests d’orientation** affiche les résultats par type. Chaque fiche contient le téléphone, l’autorisation de rappel, les réponses, le bilan et les pièces jointes. La lecture d’une fiche et le téléchargement des pièces sont réservés aux administrateurs et inscrits au journal. Le bilan public est associé à la session du navigateur. Les limites par fichier sont appliquées côté PHP et les fichiers sont remis en téléchargement depuis une route authentifiée.

Appliquer la migration `035_tests_orientation.sql` et prévoir `upload_max_filesize=10M`, `post_max_size=20M` et une limite de requête HTTP d’au moins 20 Mo sur l’environnement cible. Les fichiers occupent de l’espace dans la base et ses sauvegardes. La dictée au microphone demande HTTPS ou localhost.

## Vérifications

La migration a été appliquée à WAMP. La recette HTTP isolée a réussi 325 contrôles. Elle couvre les trois bilans, les formats joints testés, le refus d’un PDF de plus de 3 Mo et d’une image de plus de 10 Mo, et le téléchargement d’une image et d’un WAV par l’administrateur. Le navigateur intégré a affiché les champs de dépôt et le bouton d’enregistrement et a permis de naviguer entre Filière et Métier. Le dépôt du fichier audio a été testé avec un WAV de recette. La capture depuis un microphone réel reste à vérifier. Une requête OpenRouter distincte a généré une synthèse à partir d’un profil fictif.
