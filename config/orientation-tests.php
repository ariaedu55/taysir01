<?php

return [
    'domains' => [
        ['Sciences et numérique', 'Analyser des données ou résoudre un problème logique', 'Mathématiques, informatique, sciences appliquées', 'Développeur, analyste de données, technicien systèmes'],
        ['Santé et accompagnement', 'Écouter, expliquer ou aider une personne à progresser', 'Sciences de la santé, psychologie, sciences de l’éducation', 'Infirmier, éducateur, formateur'],
        ['Création et communication', 'Créer un visuel ou raconter une idée clairement', 'Communication, design, lettres', 'Graphiste, rédacteur, chargé de communication'],
        ['Gestion et commerce', 'Organiser une activité ou suivre un budget', 'Gestion, économie, commerce', 'Comptable, logisticien, chargé de clientèle'],
        ['Technique et environnement', 'Construire, réparer ou travailler sur le terrain', 'Génie civil, agronomie, maintenance industrielle', 'Technicien de maintenance, conducteur de travaux, technicien agricole'],
        ['Droit et vie publique', 'Examiner des règles ou défendre une proposition', 'Droit, sciences politiques, administration publique', 'Juriste, chargé de projet public, assistant administratif'],
    ],
    'activities' => [
        ['Comparer des mesures pour expliquer un résultat', 'Préparer un atelier de prévention', 'Imaginer une campagne visuelle', 'Construire le budget d’un projet', 'Fabriquer un prototype et le tester', 'Comparer des arguments pour écrire une proposition'],
        ['Essayer plusieurs méthodes jusqu’à trouver la solution', 'Comprendre un besoin en discutant avec la personne', 'Apprendre en produisant un texte, une vidéo ou un visuel', 'Planifier les étapes et répartir les ressources', 'Apprendre en manipulant des outils ou du matériel', 'Étudier des exemples et leurs règles'],
        ['Comprendre comment les algorithmes arrivent à un résultat', 'Comprendre ce qui facilite la santé ou l’apprentissage', 'Comprendre comment un message atteint son public', 'Comprendre comment une organisation prend ses décisions', 'Comprendre comment les équipements ou les milieux fonctionnent', 'Comprendre les institutions et les droits'],
        ['Faire parler des chiffres ou des informations', 'Accompagner des personnes dans un moment difficile', 'Transformer des idées en contenus clairs et originaux', 'Coordonner une équipe, des délais ou un budget', 'Intervenir sur un objet, un chantier ou un terrain', 'Négocier un accord ou expliquer une décision'],
    ],
    'tests' => [
        'filiere' => ['Quelle filière ?', 'quelle-filiere', 'Comparez des voies d’études selon vos matières, votre manière d’apprendre et vos projets.', [
            'Quel type d’exercice travailleriez-vous volontiers chaque semaine ?',
            'Quel projet choisiriez-vous pour un semestre ?',
            'Dans quelle situation vous sentez-vous le plus à l’aise pour apprendre ?',
            'Quel sujet accepteriez-vous d’approfondir même s’il devient exigeant ?',
            'Quelle activité voudriez-vous retrouver dans votre prochaine formation ?',
        ]],
        'secteur' => ['Quel secteur ?', 'quel-secteur', 'Explorez les domaines d’activité qui correspondent aux problèmes que vous aimez résoudre.', [
            'Quel problème aimeriez-vous résoudre à l’échelle d’une organisation ?',
            'À quel type de projet collectif aimeriez-vous contribuer ?',
            'Quelle activité voudriez-vous observer lors d’une visite professionnelle ?',
            'Quelle contribution aimeriez-vous apporter à votre communauté ?',
            'Quelle activité aimeriez-vous retrouver dans des organisations différentes ?',
        ]],
        'metier' => ['Quel métier ?', 'quel-metier', 'Explorez des métiers à partir des tâches que vous aimeriez exercer au quotidien.', [
            'Quelle tâche aimeriez-vous accomplir au début d’une journée de travail ?',
            'Quelle responsabilité aimeriez-vous prendre dans une équipe ?',
            'Quelle tâche aimeriez-vous essayer pendant une journée d’immersion ?',
            'Quel type de difficulté vous motive à chercher une solution ?',
            'Quelle activité aimeriez-vous pratiquer régulièrement même après plusieurs mois ?',
        ]],
    ],
];
