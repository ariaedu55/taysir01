# Déploiement sur VPS

## Awa, tests d’orientation et contenus publics

### Plan

Sauvegarder la base de production, publier les modifications sur `main`, appliquer les migrations 035 et 036, puis vérifier les parcours publics, les routes de gestion, les médias et la synthèse d’Awa.

### Préparation

La recette WAMP a validé 325 contrôles. La sauvegarde SQL de production a été créée et vérifiée avant déploiement. Le nouveau parcours accepte des images de 10 Mo avec une limite globale de requête de 20 Mo.

### Résultat

Le commit `2a99040` est sur GitHub et en production. Les migrations 035 et 036 ont été appliquées et PHP-FPM est actif. Les pages publiques, les trois tests et leurs ressources répondent en HTTPS. Awa a répondu à une question publique fictive et la route vocale des tests a renvoyé un WAV valide. Les éditeurs et le registre des tests exigent une connexion. Le fichier `.env` est protégé. Les parcours avec écriture ont été vérifiés sur la base de recette WAMP.

## Mise en production du référencement

### Plan

Publier les réglages SEO sur `main`, sauvegarder la base avant le déploiement, puis contrôler les URL canoniques, le sitemap et les directives d’indexation sur le VPS.

### Résultat

Le code SEO du commit `0ffc6de` a été déployé le 12 décembre 2026. La sauvegarde SQL compressée a été vérifiée avant la mise à jour. La base était à jour et PHP-FPM est actif. En production, le sitemap répertorie 138 URL uniques et six pages publiques de référence ont renvoyé une URL canonique HTTPS correcte. La connexion porte l’en-tête `noindex`, la gestion exige une connexion et l’ancienne URL de la France redirige en 301.

## Publication des mises à jour de gestion

### Plan

Comparer la branche locale à GitHub et au VPS. Vérifier les commits de gestion, lancer la recette sur une base fictive, sauvegarder la base du site, puis publier et contrôler la version en ligne.

### Résultat

Les commits `b77851f` et `fc3b421` ont été publiés sur `main` et déployés après vérification de la sauvegarde. La base était à jour et PHP-FPM est actif. La recette locale a réussi ses 318 contrôles. Les pages publiques testées répondent en HTTPS, les écrans de gestion modifiés redirigent les visiteurs non connectés et le fichier `.env` reste protégé. Les parcours authentifiés ont été vérifiés sur la base fictive.

## Mise à jour du 8 décembre 2026

### Plan

Vérifier le dépôt et les fichiers exclus, publier le code sur `main`, sauvegarder la base avant migration et mettre à jour le VPS. Vérifier la configuration OpenRouter et les parcours publics après déploiement.

### Résultat

Le commit `85cb024` a été publié sur `main` et déployé sur `taysir.goo-bridge.com`. La sauvegarde de la base a été vérifiée avant l’application de la migration `034_vitrine.sql`. PHP-FPM est actif et PHP GD prend en charge WebP.

Le `.env` privé du VPS fournit la clé initiale d’OpenRouter. Un test isolé exécuté avec le compte du site a confirmé que l’enregistrement depuis la gestion prend la priorité, et qu’une désactivation explicite continue de bloquer l’assistant public malgré la présence de la clé dans le `.env`.

Les pages principales et les nouveaux assets ont répondu en HTTPS. Les réglages de gestion et l’espace client redirigent les visiteurs non connectés. Le `.env` et le stockage privé sont inaccessibles par HTTP. Une demande fictive a produit un flux de texte DeepSeek puis un WAV Gemini. Une seconde utilisation du même ticket a reçu un HTTP 409. Les profils fictifs de recette ne figurent pas sur le site public.

## Plan

Initialiser le dépôt Git sur `main` et vérifier la destination GitHub. Inclure le code, les médias statiques, les migrations et une copie des articles publics qui permet d’installer le site sur une base neuve. Garder les fichiers locaux de configuration, les exports WordPress bruts et les données d’exploitation hors du dépôt. Documenter l’installation, la mise à jour et la sauvegarde du VPS, puis vérifier une installation propre avant l’envoi.

## Configuration du dépôt GitHub et du déploiement (22 novembre 2026)

Dépôt : `https://github.com/ariaedu55/taysir01` (branche `main`). **Il est public** : tout ce qui est versionné est visible de tous.

### Constat

- Git est initialisé, avec la remote `origin`, mais il n'y a encore aucun commit.
- `.gitignore` exclut déjà :
  - les configurations locales (`config/*.local.php`) ;
  - le contenu de `storage/` (sessions, documents des clients, journaux) ;
  - l'export WordPress brut.
- **`git add` échoue** sur les 9 PNG orphelins (anciens logos et drapeaux) que Windows rend illisibles. Leurs versions WebP sont utilisées à la place.
- **`database/seed.php` attend `database/seeds/articles.json`, qui n'existe pas.** Sur un VPS neuf, les 81 articles (métiers, blog, formations) resteraient vides, car ils viennent de l'export WordPress, qui n'est pas versionné.

### Plan

1. **`.gitignore`** : exclure les 9 PNG orphelins.
2. **`.gitattributes`** : fins de ligne LF (scripts shell compris) et fichiers binaires déclarés (images, polices, PDF).
3. **`database/seeds/articles.json`** : copie des articles publiés depuis la base locale. C'est du contenu public, sans donnée personnelle. Il permet d'installer le site sur une base neuve.
4. **Dossiers de `storage/`** : un `.gitkeep` dans chacun, pour qu'ils existent après un clonage, sans leur contenu.
5. **Fichiers de déploiement** :
   - `deploy/nginx.conf` : racine `public/`, PHP-FPM, `storage/` et fichiers cachés refusés, cache long des images et polices, compression ;
   - `deploy/crontab` : envoi des e-mails en file d'attente ;
   - `bin/deploy.sh` : mise à jour en une commande (`git pull`, migrations, droits, rechargement de PHP-FPM) ;
   - `README.md` : présentation, installation locale, renvoi vers ce guide ;
   - ce guide : installation initiale sur le VPS, mises à jour, sauvegardes.
6. **Audit avant le commit** :
   - aucun fichier de configuration locale, de session, de document client ni d'export ;
   - aucun mot de passe ni jeton ;
   - aucun fichier de plus de 2 Mo.
7. **Commit et envoi** sur `main`.

## Installation initiale sur le VPS (Ubuntu ou Debian, Nginx, PHP 8.4, MySQL)

Les commandes supposent le site dans `/var/www/taysir` et l'utilisateur web `www-data`. Elles sont à adapter si besoin.

1. **Paquets** :
   ```bash
   sudo apt update
   sudo apt install nginx mysql-server git certbot python3-certbot-nginx \
       php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-gd php8.4-curl php8.4-xml
   ```
   PHP 8.4 n'est pas dans les dépôts d'origine de toutes les versions d'Ubuntu ; ajouter au besoin le PPA `ondrej/php`. Les extensions `openssl` et `fileinfo` sont incluses dans PHP.
2. **Base de données** : créer une base `utf8mb4` et un compte dédié, avec un mot de passe fort, que vous choisissez :
   ```sql
   CREATE DATABASE taysir_orientation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'taysir'@'localhost' IDENTIFIED BY '…';
   GRANT ALL PRIVILEGES ON taysir_orientation.* TO 'taysir'@'localhost';
   ```
3. **Code** :
   ```bash
   sudo git clone https://github.com/ariaedu55/taysir01.git /var/www/taysir
   ```
4. **Configuration locale**, jamais versionnée :
   ```bash
   cd /var/www/taysir
   cp config/app.local.example.php config/app.local.php
   cp config/database.local.example.php config/database.local.php
   cp config/mail.local.example.php config/mail.local.php
   ```
   - `app.local.php` : `url` = `https://taysir-orientation.com`, `debug` = `false`.
   - `database.local.php` : le compte créé à l'étape 2.
   - `mail.local.php` : les identifiants SMTP.
   - Protéger ces fichiers : `chmod 640 config/*.local.php && chown root:www-data config/*.local.php`.
5. **Base et contenu** :
   ```bash
   php database/migrate.php
   php database/seed.php
   php bin/create-admin.php
   ```
   `seed.php` charge les 81 articles publics de `database/seeds/articles.json`. `create-admin.php` crée le premier compte administrateur.
6. **Droits** : `bash bin/deploy.sh` prépare `storage/` et vérifie la configuration. Dans le cas d'une première installation, la mise à jour du code ne change rien.
7. **Nginx et HTTPS** : suivre l'en-tête de `deploy/nginx.conf`, puis `certbot --nginx`.
8. **Tâches planifiées** : `sudo crontab -u www-data deploy/crontab`.

## Mise à jour

1. Sur le poste de développement, envoyer le code sur GitHub : `git push origin main`.
2. Sur le VPS :
   ```bash
   cd /var/www/taysir
   bash bin/deploy.sh
   ```
   Le script récupère `main` (avance rapide uniquement), vérifie la présence des fichiers `config/*.local.php`, applique les nouvelles migrations, remet les droits de `storage/` et recharge PHP-FPM.

## À sauvegarder sur le VPS

Ces éléments ne sont pas dans le dépôt :
- la base de données : `mysqldump taysir_orientation | gzip > sauvegarde-$(date +%F).sql.gz` ;
- `storage/uploads/`, qui contient les documents envoyés par les clients ;
- `config/*.local.php`.

## Hors du dépôt, volontairement

| Élément | Raison |
| --- | --- |
| `config/*.local.php` | mots de passe de la base et SMTP |
| `storage/*` (sessions, documents des clients, journaux, cache) | données d'exécution et données personnelles |
| `storage/exports/` (export WordPress, 922 Mo) | source des imports seulement, avec des documents personnels de clients ; à ne jamais mettre en ligne |
| 9 anciens PNG (logos, drapeaux) | remplacés par leur version WebP |

Toutes les images utilisées par le site (`public/assets/images/`, 35,6 Mo en WebP) sont versionnées : elles sont statiques et nécessaires au fonctionnement.

## Résultat (22 novembre 2026)

- **Premier commit** `82e699d` envoyé sur `main` : 944 fichiers, 37,4 Mo, dont 688 images WebP. Aucun fichier de plus de 1 Mo.
- **Ajouts pour le déploiement** :
  - `README.md` ;
  - `deploy/nginx.conf` et `deploy/crontab` ;
  - `bin/deploy.sh` ;
  - `database/seeds/articles.json`, avec 81 articles (59 publiés, 22 archivés) ;
  - un `.gitkeep` dans chaque dossier de `storage/` ;
  - `.gitattributes` complété (LF et fichiers binaires).
- **Audit avant envoi** :
  - aucun `config/*.local.php`, aucune session, aucun document client, aucun export ni journal ;
  - aucun mot de passe ni jeton ;
  - les seules adresses e-mail sont publiques : agence, universités, entreprises des offres d'emploi.
- **Vérification par un clonage neuf depuis GitHub** :
  - 944 fichiers, 688 WebP et aucun PNG ou JPEG ;
  - dossiers `storage/` présents et vides, aucune configuration locale ;
  - `bin/deploy.sh` en fins de ligne LF ;
  - 40 Mo hors `.git`.

## Déploiement sur le VPS de l'utilisateur : taysir.goo-bridge.com (22 novembre 2026)

### Constat

- **DNS** : `taysir.goo-bridge.com` résout bien vers `62.171.190.193`, chez Google comme chez Cloudflare.
- **Serveur** : Ubuntu 24.04 géré par le panneau **Webuzo**.
  - Nginx en façade sur `62.171.190.193:80/443`, Apache en arrière (`127.0.0.1:8081`).
  - PHP-FPM par utilisateur : PHP 8.4.28 actif, avec pdo_mysql, mbstring, gd, fileinfo, openssl et curl.
  - MariaDB 10.11.
- **Sites existants**, gérés par l'utilisateur Webuzo `jomas` : sugar-paper.com, sesam-tech.com, samapiece.com, infra.goo-bridge.com, colobanes.com, e.foutapoidslourds.com.
- **Virtual hosts** : `webuzoVH.conf` est régénéré par le panneau et ne doit pas être modifié à la main. Le CLI `webuzo` ne sait pas créer de domaine : il faut passer par l'API du panneau, ce qui demande une clé d'API.
- **Précédents** : le serveur a déjà un virtual host Nginx autonome (`conf.d/sesam-tech.com.conf.disabled`) et `acme.sh` pour les certificats.

### Plan

1. **Code** : `/home/jomas/taysir`, cloné depuis GitHub par l'utilisateur `jomas`. La racine web est `/home/jomas/taysir/public`.
2. **Base** : `jomas_taysir`, avec un compte dédié `jomas_taysir` et un mot de passe aléatoire écrit uniquement dans `config/database.local.php` sur le serveur. Puis les migrations et les 81 articles.
3. **Configuration** :
   - `app.local.php` : `url` = `https://taysir.goo-bridge.com`, `debug` = `false` ;
   - `mail.local.php` : pilote `log` tant que les identifiants SMTP ne sont pas fournis. Les e-mails sont mis en file sans être envoyés.
4. **Nginx** : `conf.d/taysir.goo-bridge.com.conf`, autonome et indépendant du panneau.
   - En HTTP : seulement le défi ACME et la redirection vers HTTPS.
   - En HTTPS : PHP 8.4 directement par la socket `fpm-jomas`, sans Apache, cache long des fichiers statiques, compression.
   - Le cache proxy de Webuzo n'est pas utilisé, pour ne jamais servir à un visiteur la page d'un autre (espace client).
5. **HTTPS** : certificat Let's Encrypt via `acme.sh` (méthode webroot), renouvelé automatiquement, avec rechargement de Nginx.
6. **Vérifications** :
   - `nginx -t` avant chaque rechargement ;
   - pages publiques, formulaires et connexion à la base ;
   - les sites existants répondent toujours comme avant.
7. **`bin/deploy.sh`** : variables pour le binaire PHP et le service PHP-FPM, afin de convenir à Webuzo. Le changement est envoyé sur GitHub.

### Résultat (22 novembre 2026)

Le site est en ligne : **https://taysir.goo-bridge.com**.

| Élément | Valeur |
| --- | --- |
| Code | `/home/jomas/taysir`, clone de `main` (utilisateur `jomas`) |
| Racine web | `/home/jomas/taysir/public` |
| PHP | 8.4.28, PHP-FPM `/usr/local/apps/php84/var/fpm-jomas.sock` (exécuté par `jomas`) |
| Base | MariaDB 10.11, base et compte `jomas_taysir`, mot de passe aléatoire dans `config/database.local.php` uniquement |
| Configuration | `config/{app,database,mail}.local.php`, en 640, `jomas:jomas` |
| Virtual host | `/usr/local/apps/nginx/etc/conf.d/taysir.goo-bridge.com.conf`, copie de `deploy/nginx-goo-bridge.conf` |
| Certificat | Let's Encrypt via `acme.sh` (root), dans `/etc/ssl/taysir/`. Valable jusqu'au 20 février 2027, renouvelé par la tâche cron d'acme.sh, qui recharge Nginx |
| Droits | racine du site en 711 ; `app`, `config`, `storage`, `.git`… en 750 ; seul `public/` est lisible par Nginx (`nobody`) |

**Ce qui a été fait :**
- **Base** : 6 migrations appliquées, 81 articles chargés.
- **Administrateur** : pas encore créé. C'est à faire par vous, avec votre propre mot de passe.
- **E-mails** : pilote `log`. Ils sont mis en file sans être envoyés tant que les identifiants SMTP ne sont pas fournis.

**Vérifications :**
- **DNS** : `taysir.goo-bridge.com` → `62.171.190.193`, chez Google et chez Cloudflare.
- **Redirection** : HTTP renvoie vers HTTPS (301).
- **Pages** : 20 pages publiques en 200 en HTTPS ; une page inconnue renvoie 404 ; `/mon-espace/` et `/admin/` redirigent vers la connexion.
- **Base lue** : 39 fiches métiers, 81 publications du blog, la fiche « Médecin ».
- **Images** : aucune image cassée sur l'accueil ; l'affichage est vérifié dans le navigateur.
- **Protections** : `.htaccess`, `.user.ini`, `.env` et `.git/config` sont refusés (403), et `config/` ou `storage/` ne sont pas accessibles. Des robots sondaient déjà ces fichiers quelques minutes après la mise en ligne, et ont été bloqués.
- **En-têtes** :
  - cookie de session `secure`, `HttpOnly`, `SameSite=Lax` ;
  - pages en `no-store` ;
  - HSTS, nosniff et SAMEORIGIN ;
  - CSS compressé en gzip, avec un cache d'une semaine.
- **Sites existants** : sugar-paper.com, sesam-tech.com, infra.goo-bridge.com, colobanes.com et e.foutapoidslourds.com répondent 200. samapiece.com n'a plus d'enregistrement DNS, et son journal est arrêté depuis le 19 novembre : c'était déjà le cas avant cette intervention. Le serveur le sert toujours (200 par l'IP).

**Mettre à jour le site**, en root sur le VPS :
```bash
bash /home/jomas/taysir/bin/deploy-goo-bridge.sh
```

Pour la mise en service des migrations 011 à 024 et de la nouvelle interface, suivre l’[ordre de mise à jour et de restauration](mise-en-service-9c.md) avant de lancer la commande.

**Créer le compte administrateur**, sur le VPS :
```bash
cd /home/jomas/taysir
sudo -u jomas /usr/local/apps/php84/bin/php bin/create-admin.php
```

**Activer l'envoi des e-mails** : compléter `config/mail.local.php` à partir de `config/mail.local.example.php` (SMTP). Ajouter ensuite la tâche planifiée `bin/send-mails.php`, toutes les minutes, pour l'utilisateur `jomas` (depuis Webuzo, onglet « Cron Jobs »).

Le domaine n'apparaît pas dans le panneau Webuzo, car il a été configuré sans clé d'API. Il ne faut pas le recréer dans Webuzo : le virtual host ferait doublon.

## Mise en ligne de l’espace équipe 1B (27 novembre 2026)

- GitHub `main` et le VPS utilisent le commit `403c4dd`. La branche de publication contient la 1B et ses correctifs de préproduction. Les travaux sur l’assistant restent dans leur branche de travail.
- Une sauvegarde compressée de `jomas_taysir` a été créée et contrôlée avant le déploiement. Elle est accessible à root dans `/root/taysir-deploy-Gu6z4c/jomas_taysir.sql.gz`.
- Les migrations 007 à 010 sont appliquées et le service PHP-FPM est actif. L’accueil, la connexion, les destinations, le blog et le formulaire de rendez-vous répondent en HTTPS. `/admin/` redirige vers `/gestion/`, les espaces privés demandent une connexion et la maquette répond 404.
- Le robot exécuté sur le VPS avec un compte SQL temporaire et une base fictive a réussi ses 83 contrôles. Le dossier et la base de recette ont été supprimés, puis le compte SQL temporaire a été retiré.
- La production compte zéro administrateur actif. La création du premier compte se fait avec `bin/create-admin.php` sous l’utilisateur du site, comme indiqué plus haut.
