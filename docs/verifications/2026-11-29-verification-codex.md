# Vérification du travail de Codex (29/11/2026)

**Périmètre :**

- commits `b4283a5`, `b307e38` et `4153c62`, déjà poussés et en ligne ;
- la refonte de la page de rendez-vous, non commitée au début de la vérification.

| Demande de l’utilisateur | Constat | Ajustement |
| --- | --- | --- |
| Clé DeepSeek enregistrée par l’administrateur (`/gestion/assistant`) | La clé est dans `storage/secrets` (dossier 0700, fichier 0600), jamais versionnée ; le script de déploiement garde ces droits ; la page est réservée à l’administrateur (matrice 9A). | — |
| Refonte de la demande de rendez-vous | Bandeau illustré ; parcours en 3 étapes (projet, mode et date, coordonnées) avec retour possible ; choix illustrés et colorés ; motif présélectionné par l’adresse ; aide WhatsApp et horaires sur le côté ; récapitulatif. Contrôlé à 1440 et 375 px. | **Sur téléphone**, la bulle « Comment puis-je vous aider ? » de l’assistant masquait les choix du formulaire : bulle masquée et bouton réduit (72 → 56 px) sous 40rem. |
| Menu : « Après le bac » réduit à Universités et Écoles supérieures ; « Rendez-vous » retiré de « S’orienter » | Conforme (`config/site.php`). | — |
| Page profil pour tous les comptes, synthèse puis page de modification avec deux formulaires | **Synthèse :** coordonnées et activité adaptée au poste ou au profil client. **Modification :** coordonnées, avec le mot de passe actuel exigé pour changer d’e-mail, et mot de passe. Bouton « Mon profil » dans la barre de l’équipe et dans la navigation client. Transaction, verrouillage après échecs, session renouvelée, liens de réinitialisation révoqués. | Les chiffres et l’en-tête étaient en bleu nuit (`#264b9b`, `#19376f`) : texte noir, la couleur reste sur les icônes (charte). |

**Vérifications :**

- robot HTTP **253/253** sur MySQL 8.4 et sur MariaDB 10.11 ;
- robot agenda 12/12 ;
- aucune erreur de syntaxe ;
- contrôle à l’écran : page de rendez-vous, profil équipe et profil client, à 1440 et 375 px ;
- production avant cette mise à jour : pages publiques en 200, espaces privés redirigés vers la connexion, `profile.css` servie. `appointment.css` n’était pas encore en ligne, puisque la refonte n’était pas commitée.

**Fausse alerte écartée :** sur la page de connexion, l’avis « Connectez-vous pour accéder à votre espace » semblait chevaucher le sous-titre. Ce n’était que l’animation d’apparition en cours : la page est correcte au repos.
