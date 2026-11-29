# Phase 11 — Configuration des notifications

Phase ajoutée le 28/11/2026 à la demande de l’utilisateur, après la mise en service de la gestion (phases 1 à 10).

## Objectif

Configurer les notifications du système pour que chacun soit prévenu au bon moment, sans devoir ouvrir l’application :

- **e-mails**, avec les paramètres SMTP fournis par l’utilisateur ;
- **tâches automatiques** : envoi de la file d’e-mails, rappels de rendez-vous la veille, rappels d’échéances ;
- **notifications push**, dont les éléments seront fournis par l’utilisateur.

## Étape 1 — E-mails et tâches automatiques

1. **L’utilisateur** crée le fichier `/home/jomas/taysir/config/mail.local.php` sur le VPS. Il copie `config/mail.local.example.php` et le remplit : serveur, port, chiffrement, identifiant, mot de passe, adresse d’expédition. Ce fichier n’est jamais versionné.
2. **Ensuite, je** :
   - envoie un e-mail d’essai vers une boîte de test ;
   - contrôle la file `mail_outbox` ;
   - ajoute les deux lignes de [`deploy/crontab-goo-bridge`](../deploy/crontab-goo-bridge) à la crontab de `jomas` : file d’e-mails chaque minute, rappels toutes les quinze minutes. Je sauvegarde la crontab avant ;
   - vérifie un rappel de bout en bout ;
   - crée le premier administrateur (`bin/create-admin.php`), qui reçoit alors son invitation.

## Étape 2 — Notifications (application, push, e-mail) et surveillance préventive

Réalisée le 29/11/2026 avec le projet Firebase **taysir-ca43c** fourni par l’utilisateur.

### Décisions

- **Service** : Firebase Cloud Messaging, API HTTP v1. Le serveur signe un jeton OAuth avec la clé du compte de service, sans bibliothèque externe. Le jeton est gardé 55 minutes.
- **Trois canaux pour un même événement** :
  - la **notification dans l’application** est toujours créée : cloche avec compteur dans les en-têtes équipe et client, page « Notifications » ;
  - le **push** part sur chaque appareil abonné ;
  - l’**e-mail** passe par la file existante.
- **Secrets** : tout est stocké dans `storage/secrets/` (dossier 0700, fichiers 0600). Le dossier est ignoré par Git et séparé par base en recette.
  - Le compte de service n’est jamais réaffiché : la page ne montre que son adresse.
  - Les pages ne reçoivent que la configuration **publique** : apiKey, projectId, VAPID…
- **Consentement** : le navigateur ne demande l’autorisation qu’après un clic sur « Activer sur cet appareil ».
  - Chaque appareil peut être retiré, et un compte peut en avoir plusieurs.
  - Un jeton refusé par Google (appareil désinstallé) est supprimé automatiquement.
- **Fiabilité** :
  - l’envoi push se fait après la réponse à l’utilisateur, sans le ralentir ;
  - le cron reprend les envois manqués, avec 3 essais (5 min, puis 30 min) ;
  - un incident de notification ne bloque jamais l’action métier (try/catch).
- **Jamais en double** : clé unique (compte, `dedupe_key`). Une relance n’est envoyée qu’une fois par palier.

### Tables (migration 027, retour arrière fourni)

- `notifications` ;
- `push_devices` ;
- `push_outbox` ;
- `request_requirements.created_at` : date de la demande de pièce, pour les relances.

### Événements branchés (instantanés)

| Événement | Qui est prévenu |
|---|---|
| Nouvelle demande (formulaire, espace client) | Direction, responsable d’agence, secrétariat |
| Dossier attribué | Le conseiller attribué |
| Dossier mis à jour (statut, étape) | Client et tuteurs |
| Le client répond / envoie un message | Responsable(s) du dossier |
| Pièce demandée | Client et tuteurs |
| Pièce validée / à corriger | Client et tuteurs |
| Pièce déposée par le client | Responsable(s) du dossier |
| Demande de rendez-vous | Équipe agenda |
| Rendez-vous confirmé, déplacé, annulé, rappel | Client |
| Compte rendu partagé | Client |
| Échéance du dossier | Client ou équipe selon le destinataire |
| Message de contact | Secrétariat, direction |
| Tâche confiée | La personne désignée |
| Prospects attribués | Le commercial |
| Règlement enregistré | Client |

### Surveillance préventive (toutes les 15 minutes)

**Côté client** (application + push + e-mail) :

- pièce manquante : relance à J+3, puis à J+7 ;
- pièce à corriger ;
- pièce qui expire dans 30 jours, puis expirée ;
- dossier en attente de sa réponse depuis 5 jours ;
- échéance de paiement 3 jours avant ;
- retard de paiement (chaque semaine) ;
- rendez-vous dans 2 heures.

**Côté équipe** (application + push) :

- pièce toujours manquante après 14 jours ;
- rendez-vous à confirmer depuis 24 h ;
- dossier non pris en charge depuis 48 h ;
- file d’attente depuis 48 h ;
- dossier sans activité depuis 10 jours ;
- pièce déposée non vérifiée depuis 48 h ;
- tâche en retard ;
- prospect à rappeler ;
- e-mails en échec ;
- contact non traité ;
- retard de paiement, pour le comptable.

**Résumé quotidien** : un e-mail par membre de l’équipe à partir de 8 h, seulement s’il y a quelque chose à traiter.

Les seuils se règlent dans `config/gestion.php` (`surveillance`).

### Administration

- `/gestion/notifications-push/` (administrateur seulement) permet de :
  - saisir la configuration web Firebase ;
  - envoyer le fichier du compte de service ;
  - tester la connexion à Google ;
  - s’envoyer une notification d’essai ;
  - suivre les envois.
- En ligne de commande : `php bin/push-config.php --service-account=… --api-key=… --vapid=… --activer`.

### Résultat des tests

| Contrôle | MySQL 8.4 | MariaDB 10.11.15 |
|---|---|---|
| Robot de recette | **262/262** | **262/262** |
| Répétition des migrations 011 → 027 → 011 → 027 | **19/19** | **19/19** |
| Robot agenda | OK | — |

Six contrôles ont été ajoutés au robot :

1. réglages privés et 403 pour le secrétariat ;
2. appareil enregistré, push livré, jeton invalide retiré, cloche ;
3. ouverture d’une notification et « tout lire », avec 404 pour un autre client ;
4. relance J+3 par application, push et e-mail, sans doublon à la relance ;
5. matrice des droits pour `/gestion/notifications/` ;
6. matrice des droits pour `/gestion/notifications-push/`.

**Essais réels** :

- jeton OAuth Google obtenu avec le compte de service fourni ;
- l’API FCM reconnaît un jeton invalide.

**Navigateur** : la page d’administration et la page des notifications s’affichent correctement.

L’essai sur un vrai téléphone reste à faire en ligne, en HTTPS : le navigateur intégré bloque l’autorisation des notifications.

### Mise en service sur le VPS

1. Pousser, puis déployer. La migration 027 s’applique avec les autres.
2. Ajouter les deux lignes cron de `deploy/crontab-goo-bridge` :
   - `surveillance.php --planifie` chaque minute ;
   - `--planifie --regles` toutes les 15 minutes.
3. Sur `/gestion/notifications-push/`, saisir la configuration et envoyer le fichier JSON du compte de service. Le secret local ne part pas avec Git.
4. Cliquer sur « Tester la connexion à Firebase ».
5. Activer les notifications sur un téléphone depuis « Notifications », puis « M’envoyer une notification d’essai ».

## État

- 28/11/2026 : phase consignée. Le modèle SMTP est prêt (`config/mail.local.example.php`). 
- 29/11/2026 : SMTP saisi dans la gestion, puis notifications push et surveillance préventive livrées (étape 2).

## Mise à jour du 29/11/2026 — SMTP saisi dans la gestion

À la demande de l’utilisateur, les paramètres SMTP ne se mettent plus dans un fichier : l’administrateur les saisit dans **Administration › Réglages e-mail** (`/gestion/reglages-e-mail/`), comme la clé de l’assistant.

- **Champs :**
  - activer l’envoi réel ;
  - serveur, port, chiffrement (STARTTLS, SSL/TLS ou aucun) ;
  - identifiant et mot de passe ;
  - adresse et nom d’expédition ;
  - boîte de l’agence ;
  - moment de l’envoi : tout de suite, ou par la tâche planifiée.
- **Stockage :** fichier privé `storage/secrets/smtp.json` (dossier 0700, fichier 0600), jamais versionné et gardé par le script de déploiement. Ces réglages l’emportent sur `config/mail.php` et `config/mail.local.php` (application dans `config()`).
- **Mot de passe :** il n’est jamais réaffiché. Laisser le champ vide garde celui qui est enregistré.
- **« Envoyer un e-mail d’essai » :** envoi immédiat à l’administrateur ; en cas d’échec, la raison exacte s’affiche.
- **« Désactiver l’envoi réel » :** retour au journal.
- Chaque action est journalisée (`reglages_email`), sans le mot de passe.
- Robot : contrôle « SMTP » (hôte invalide refusé, mot de passe jamais affiché et gardé si vide, essai, désactivation, secrétaire 403) et matrice des droits ; **256/256** sur MySQL et MariaDB.

L’étape 1 devient : l’administrateur saisit le SMTP dans la gestion, puis envoie un e-mail d’essai. Ensuite, j’active la tâche planifiée (si l’envoi « par la tâche planifiée » est choisi) et les rappels. Le fichier `config/mail.local.php` n’est plus nécessaire.