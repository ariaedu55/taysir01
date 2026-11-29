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

## Étape 2 — Notifications push

À préciser avec les éléments fournis par l’utilisateur :

- service choisi ;
- clés du projet ;
- appareils visés (navigateur, téléphone) ;
- événements à notifier ;
- profils concernés (client, 8 postes).

Le plan détaillé sera écrit ici avant tout code :

- décisions ;
- tables ;
- consentement de l’utilisateur ;
- désabonnement ;
- journal ;
- tests.

## État

- 28/11/2026 : phase consignée. Le modèle SMTP est prêt (`config/mail.local.example.php`). En attente des paramètres SMTP, puis des éléments pour les notifications push.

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