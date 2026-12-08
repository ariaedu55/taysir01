# Taysir Orientation Voyage

Site et plateforme de Taysir Orientation Voyage (Dakar) : orientation scolaire, études à l'étranger, visas et voyages.
Il comprend un espace client (demandes, rendez-vous, documents) et un back-office pour l'équipe.

- PHP 8.4 natif, architecture MVC sans framework (`app/`), contrôleur frontal `public/index.php`.
- MySQL / MariaDB (`database/migrations/`), aucune dépendance Composer.
- CSS et JavaScript natifs (`public/assets/`), images en WebP.

## Suivi des étapes

Plan en cours : [docs/plan-push-et-pop-ups.md](docs/plan-push-et-pop-ups.md). Journal des fichiers modifiés : [docs/suivi/README-fichiers-modifies.md](docs/suivi/README-fichiers-modifies.md).

| Étape | État | Fiche de fin d’étape |
|---|---|---|
| 1. Test réel des notifications push (navigateur de l’utilisateur) | En attente de Chrome | — |
| 2. Conception des pop-ups d’accueil | Terminée, à valider | [README-etape-2-conception-pop-ups.md](docs/suivi/README-etape-2-conception-pop-ups.md) |
| 3. Réalisation des pop-ups d’accueil (migration 028) | Terminée, à valider | [README-etape-3-pop-ups-realises.md](docs/suivi/README-etape-3-pop-ups-realises.md) |
| 4. Vérification d’ensemble et mise en ligne | À faire après l’étape 1 | — |
| 5. Corrections de design de l’espace de gestion (10 points) | Terminée, à valider | [README-etape-5-design-gestion.md](docs/suivi/README-etape-5-design-gestion.md) |
| 6-7. Modales, tableaux, Établissements, Campagnes, Prospects | Terminée, à valider | [README-etape-7-prospection.md](docs/suivi/README-etape-7-prospection.md) |
| 8. Accueil agence (guichet) et Clients et familles | Terminée, à valider | [README-etape-8-accueil-clients.md](docs/suivi/README-etape-8-accueil-clients.md) |
| 9. Dossiers (mini-cartes, filtres, tableau) | Terminée, à valider | [README-etape-9-dossiers.md](docs/suivi/README-etape-9-dossiers.md) |
| 10. Rendez-vous (modales, mini-cartes, tableau) | Terminée, à valider | [README-etape-10-rendez-vous.md](docs/suivi/README-etape-10-rendez-vous.md) |
| 11-12. Finance (synthèse, dossier, historique) et recette d’ensemble | Terminée, à valider | [README-etape-11-12-finance-recette.md](docs/suivi/README-etape-11-12-finance-recette.md) |
| 13-15. Téléphones et niveaux, explorateur en cascade, prospection | Terminée, à valider | [README-etape-13-15-prospection.md](docs/suivi/README-etape-13-15-prospection.md) |
| 16-19. Agenda séparé, Soldes et échéances en cascade, responsive, recette | Terminée, à valider | [README-etape-16-19-agenda-finance-responsive.md](docs/suivi/README-etape-16-19-agenda-finance-responsive.md) |
| 20-24. Menu par services, orientation et traitement, dépenses, gestion des équipes, paramètres | Terminée, à valider | [README-etape-20-24-menu-depenses-parametres.md](docs/suivi/README-etape-20-24-menu-depenses-parametres.md) |
| 25-27. Gestion du personnel (ajout direct, liste, révoqués) | Terminée, à valider | [README-etape-25-27-personnel.md](docs/suivi/README-etape-25-27-personnel.md) |
| 28-30. Visiteurs et Clients (menu par responsabilités, formulaires de l’ancien système, migration 033) | Terminée, à valider | [plan-refonte-gestion-6.md](docs/plan-refonte-gestion-6.md) |
| 31. Refonte de l’affichage des listes (4 colonnes, modale de détail, recherche dynamique) | Terminée, à valider (toutes les listes, recette d’ensemble faite) ([31.1](docs/suivi/README-etape-31-1-liste-visiteurs.md), [31.2](docs/suivi/README-etape-31-2-liste-clients.md), [31.3](docs/suivi/README-etape-31-3-dossiers.md), [31.4](docs/suivi/README-etape-31-4-rendez-vous.md), [31.5](docs/suivi/README-etape-31-5-finance.md), [31.6](docs/suivi/README-etape-31-6-personnel-journal-mails.md), [31.7](docs/suivi/README-etape-31-7-recette.md)) | [plan-refonte-affichage.md](docs/plan-refonte-affichage.md) |
| 32. Recette du parcours complet (prospection → clôture, paiements, espace client, assistants) | Terminée, à valider : 4 défauts bloquants corrigés, 10 améliorations proposées ([32](docs/suivi/README-etape-32-recette-parcours.md)) | [plan-recette-parcours-complet.md](docs/plan-recette-parcours-complet.md) |
| 33. Invitation du client depuis sa fiche, alerte des démarches non publiées | Terminée, à valider ; démarches à relire et publier par l’agence ([33](docs/suivi/README-etape-33-invitation-demarches.md)) | [README-etape-32-recette-parcours.md](docs/suivi/README-etape-32-recette-parcours.md) |

Deuxième passe de la gestion : [docs/plan-refonte-gestion-2.md](docs/plan-refonte-gestion-2.md) (étapes 6 à 12, terminées, à valider).

Troisième passe : [docs/plan-refonte-gestion-3.md](docs/plan-refonte-gestion-3.md) (étapes 13 à 19, terminées, à valider).
Quatrième passe : [docs/plan-refonte-gestion-4.md](docs/plan-refonte-gestion-4.md) (étapes 20 à 24, terminées, à valider).
Cinquième passe : [docs/plan-refonte-gestion-5.md](docs/plan-refonte-gestion-5.md) (gestion du personnel, étapes 25 à 27, terminées, à valider).

Quand une étape est validée, son état passe à « Validée le JJ/MM/AAAA ».

## Arborescence

| Dossier | Contenu |
| --- | --- |
| `app/` | noyau MVC, contrôleurs, modèles, services, vues |
| `config/` | configuration (`*.local.php` par environnement, non versionnés) |
| `database/` | migrations, contenus éditoriaux, imports WordPress, articles de départ (`seeds/`) |
| `public/` | seule racine web : `index.php` et les ressources statiques |
| `routes/` | routes du site |
| `bin/` | scripts : administrateur, e-mails, images, déploiement |
| `deploy/` | configuration Nginx et tâches planifiées du VPS |
| `storage/` | sessions, documents des clients, journaux (non versionné) |
| `docs/` | documentation de chaque chantier |

## Installation locale (WAMP)

```bash
php database/migrate.php
php database/seed.php
php bin/create-admin.php --email=admin@example.test --prenom=Admin --nom=Taysir
php -S 127.0.0.1:8080 -t public
```

Sous WAMP en ligne de commande, ajouter `-n -d extension_dir=C:/wamp64/bin/php/php8.4.15/ext -d extension=pdo_mysql -d extension=mbstring -d extension=openssl -d extension=fileinfo`.

## Déploiement sur le VPS Taysir

| Élément | Configuration |
| --- | --- |
| Site | [taysir.goo-bridge.com](https://taysir.goo-bridge.com/) |
| IP et accès SSH | **62.171.190.193**, port 22, compte `root` avec la clé déjà autorisée |
| Dépôt | [ariaedu55/taysir01](https://github.com/ariaedu55/taysir01), branche `main` |
| Code et racine web | `/home/jomas/taysir` et `/home/jomas/taysir/public` |
| Compte applicatif | `jomas` exécute Git et PHP pour le site |
| PHP | `/usr/local/apps/php84/bin/php`, service `php-fpm84` |
| Base | MariaDB 10.11, base `jomas_taysir` |
| Virtual host Nginx | `/usr/local/apps/nginx/etc/conf.d/taysir.goo-bridge.com.conf` |

### 1. Préparer et publier la révision depuis le poste de travail

Depuis la racine du projet, en PowerShell ou Git Bash :

```bash
git status --short --branch
git fetch origin main
git diff --check
git log --oneline origin/main..HEAD
git diff --name-status origin/main..HEAD
git diff --name-only origin/main..HEAD -- database/migrations/
```

Commiter les fichiers du lot après la recette locale, puis relire les commandes ci-dessus. Inclure les ressources statiques utilisées et garder hors de Git les fichiers `.env`, les configurations `config/*.local.php`, les clés privées et les données de `storage/`. Tester les migrations sur une base de recette isolée lorsqu’un fichier SQL est ajouté. Une migration déjà appliquée doit rester intacte. Ajouter un nouveau fichier numéroté pour la corriger.

```bash
git push origin HEAD:refs/heads/main
git rev-parse HEAD
git ls-remote origin refs/heads/main
```

Noter le SHA complet renvoyé par `git rev-parse HEAD`. Il doit correspondre à celui de `refs/heads/main`. En cas de divergence, arrêter la publication et réconcilier les commits avant de relancer un push normal.

### 2. Se connecter par clé SSH

Depuis le poste de travail :

```powershell
ssh -o BatchMode=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=10 root@62.171.190.193
```

SSH utilise la clé déjà disponible sur le poste ou chargée dans l’agent SSH. `BatchMode=yes` interrompt la connexion si l’authentification par clé échoue. Pour une clé dans un chemin différent, ajouter `-i "C:\chemin\vers\la-cle-privee" -o IdentitiesOnly=yes`. Si la clé est protégée par une phrase secrète, la charger localement avec `ssh-add`. Sur un nouveau poste, utiliser `ssh -o StrictHostKeyChecking=ask root@62.171.190.193` pour la première connexion et comparer l’empreinte affichée à celle obtenue auprès de l’hébergeur ou dans sa console avant de l’accepter. Reprendre ensuite la commande stricte ci-dessus.

Pour quitter le VPS à la fin, utiliser `exit`.

### 3. Contrôler le serveur et préparer le lot

Les commandes suivantes se lancent dans **la même session Bash sur le VPS**. Remplacer le texte de `cible` par le SHA noté à l’étape 1.

```bash
site=/home/jomas/taysir
php=/usr/local/apps/php84/bin/php
nginx=/usr/local/apps/nginx/sbin/nginx
nginx_config=/usr/local/apps/nginx/etc/nginx.conf
vhost=/usr/local/apps/nginx/etc/conf.d/taysir.goo-bridge.com.conf
url=https://taysir.goo-bridge.com
cible='COLLER_LE_SHA_COMPLET'

site_git() { sudo -u jomas -H git -C "$site" "$@"; }
site_php() { sudo -u jomas -H "$php" "$@"; }
http() { curl -sS --max-time 10 -o /dev/null -w '%{http_code}' "$url$1"; }

cd "$site" || exit 1
exec 9>/run/lock/taysir-cutover.lock
flock -n 9 || { echo 'Un autre déploiement est en cours.'; exit 1; }
[[ "$cible" =~ ^[0-9a-f]{40}$ ]] || { echo 'Renseigner le SHA de publication.'; exit 1; }
test "$(site_git symbolic-ref --short HEAD)" = main || exit 1
test -z "$(site_git status --porcelain --untracked-files=no)" || {
    echo 'Le VPS contient des modifications suivies à examiner.'; exit 1;
}
avant=$(site_git rev-parse HEAD) || exit 1
site_git fetch --no-tags origin refs/heads/main || exit 1
test "$(site_git rev-parse FETCH_HEAD)" = "$cible" || {
    echo 'GitHub ne pointe plus sur la révision attendue.'; exit 1;
}
site_git merge-base --is-ancestor "$avant" "$cible" || exit 1
systemctl is-active --quiet php-fpm84 || exit 1
for config in app database mail; do
    sudo -u jomas -H test -r "$site/config/$config.local.php" || exit 1
done

migration_active() {
    site_php -r 'require "app/bootstrap.php";
        echo App\Core\Database::connection()->query("SELECT MAX(name) FROM migrations")->fetchColumn(), PHP_EOL;'
}
schema_avant=$(migration_active)
test -n "$schema_avant" || exit 1
printf 'Commit en service : %s\nMigration en service : %s\n' "$avant" "$schema_avant"
site_git log --oneline "$avant..$cible"
site_git diff --name-status "$avant" "$cible" -- database/migrations/
```

Si la dernière commande liste des migrations, effectuer l’étape 4 avant de déployer. Si elle ne liste aucun fichier et que le lot change uniquement le code, passer à l’étape 5. Conserver le SHA et la migration de départ dans le journal de déploiement. En cas de coupure SSH pendant la maintenance, retrouver le dossier de sauvegarde et vérifier l’état du serveur avant de reprendre.

### 4. Sauvegarder et suspendre les écritures si le lot contient des migrations

Prévoir une fenêtre. Suspendre uniquement les tâches Taysir de la crontab de `jomas` avec `crontab -u jomas -e`. Repérer les commandes `/home/jomas/taysir/bin/` et commenter temporairement les lignes actives. Attendre la fin des tâches déjà lancées. Arrêter aussi toute écriture lancée manuellement pendant la fenêtre.

Cette maintenance cible le contrôleur PHP de Taysir. Le reste du VPS continue à fonctionner.

```bash
umask 077
backup_dir=$(mktemp -d /root/taysir-bascule-XXXXXXXX) || exit 1
printf '%s\n' "$avant" > "$backup_dir/revision-avant.txt"
printf '%s\n' "$schema_avant" > "$backup_dir/migration-avant.txt"
cp -p "$vhost" "$backup_dir/vhost-avant.conf" || exit 1

(
    awk '
        { print }
        /^[[:space:]]*location[[:space:]]*=[[:space:]]*\/index\.php[[:space:]]*\{/ {
            print "        return 503;"
            found++
        }
        END { if (found != 1) exit 1 }
    ' "$backup_dir/vhost-avant.conf" > "$backup_dir/vhost-maintenance.conf" &&
    cat "$backup_dir/vhost-maintenance.conf" > "$vhost" &&
    "$nginx" -t -c "$nginx_config" &&
    "$nginx" -s reload -c "$nginx_config"
) || {
    cp -p "$backup_dir/vhost-avant.conf" "$vhost"
    "$nginx" -t -c "$nginx_config" && "$nginx" -s reload -c "$nginx_config"
    exit 1
}
```

Attendre que `http /connexion/` affiche **503**. Si le serveur continue à répondre 200, arrêter la procédure et vérifier Nginx. Exécuter ensuite le bloc de sauvegarde. Le dossier et les clés de chiffrement restent sur le VPS, sous `/root`.

```bash
test "$(http /connexion/)" = 503 || { echo 'Maintenance inactive.'; exit 1; }
(
    set -euo pipefail
    install -d -m 700 /root/taysir-backup-keys
    key_file=$(mktemp /root/taysir-backup-keys/taysir-XXXXXXXX)
    openssl rand -hex 32 > "$key_file"
    printf '%s\n' "$key_file" > "$backup_dir/emplacement-cle.txt"
    gpg_options=(--batch --quiet --pinentry-mode loopback --passphrase-file "$key_file")

    site_php -r '
        $c = require "config/database.local.php";
        if ($c["name"] !== "jomas_taysir" || !in_array($c["host"], ["127.0.0.1", "localhost"], true)) {
            exit(2);
        }
        $command = ["/usr/local/apps/mariadb1011/bin/mysqldump", "--no-defaults",
            "--single-transaction", "--quick", "--skip-lock-tables", "--skip-add-locks",
            "--default-character-set=utf8mb4", "--host=" . $c["host"], "--port=" . $c["port"],
            "--user=" . $c["user"], $c["name"]];
        $process = proc_open($command, [1 => STDOUT, 2 => STDERR], $pipes, null,
            array_replace(getenv(), ["MYSQL_PWD" => $c["password"]]));
        exit(is_resource($process) ? proc_close($process) : 1);' |
        gzip -c | gpg "${gpg_options[@]}" --symmetric --cipher-algo AES256 --output "$backup_dir/base.sql.gz.gpg"

    files=(config storage/uploads)
    if [[ -f .env ]]; then files+=(.env); fi
    if [[ -d storage/secrets ]]; then files+=(storage/secrets); fi
    tar -czf - "${files[@]}" |
        gpg "${gpg_options[@]}" --symmetric --cipher-algo AES256 --output "$backup_dir/fichiers.tar.gz.gpg"

    gpg "${gpg_options[@]}" --decrypt "$backup_dir/base.sql.gz.gpg" | gzip -t
    gpg "${gpg_options[@]}" --decrypt "$backup_dir/fichiers.tar.gz.gpg" | tar -tzf - >/dev/null
    cd "$backup_dir"
    sha256sum base.sql.gz.gpg fichiers.tar.gz.gpg > SHA256SUMS
    sha256sum -c SHA256SUMS
)
backup_status=$?
if [[ "$backup_status" -eq 0 ]]; then
    printf 'Sauvegardes vérifiées dans %s\n' "$backup_dir"
else
    echo 'Sauvegarde en échec. Corriger avant de déployer.'
fi
```

Continuer après les deux lignes `OK` et le message « Sauvegardes vérifiées ». Conserver ces chemins dans le journal privé d’exploitation. La vérification des archives complète la répétition de restauration sur une base isolée.

### 5. Déployer le SHA prévu

```bash
(
    set -euo pipefail
    changements_sql=$(site_git diff --name-only "$avant" "$cible" -- database/migrations/)
    if [[ -n "$changements_sql" ]]; then
        test "$backup_status" -eq 0
        test "$(http /connexion/)" = 503
        (cd "$backup_dir" && sha256sum -c SHA256SUMS)
    fi
    site_git merge --ff-only "$cible"
    test "$(site_git rev-parse HEAD)" = "$cible"
    if [[ -n "$changements_sql" ]]; then
        site_php database/migrate.php | tee "$backup_dir/migrations.log"
        schema_cible=$(site_git ls-tree --name-only "$cible:database/migrations" | grep -E '^[0-9]{3}_.+\.sql$' | sort | tail -1)
        test -n "$schema_cible"
        test "$(migration_active)" = "$schema_cible"
    fi
    sudo -u jomas -H mkdir -p storage/{cache,logs,mails,sessions,uploads/requests}
    find public -type d -exec chmod 755 {} +
    find public -type f -exec chmod 644 {} +
    systemctl reload php-fpm84
    systemctl is-active --quiet php-fpm84
    printf 'En service : %s\n' "$(site_git rev-parse HEAD)"
    migration_active
)
```

Les commandes ci-dessus déploient le SHA vérifié. Le raccourci `bash /home/jomas/taysir/bin/deploy-goo-bridge.sh` récupère, lui, la tête de `main` au moment du lancement. Il applique aussi les migrations et prépare les droits, avec les réglages Webuzo. Les étapes de sauvegarde et les contrôles HTTPS restent à faire autour de ce raccourci.

Si une commande échoue pendant les migrations, garder le site en maintenance et passer à l’étape 7 avant de relancer quoi que ce soit.

### 6. Rouvrir le site et le vérifier

Après un lot avec migrations, restaurer la configuration Nginx du site et vérifier son rechargement :

```bash
cp -p "$backup_dir/vhost-avant.conf" "$vhost" &&
    "$nginx" -t -c "$nginx_config" &&
    "$nginx" -s reload -c "$nginx_config"
```

Attendre que l’ancienne configuration de maintenance ait fini de se vider, puis vérifier :

```bash
for path in / /connexion/ /destination/ /rendez_vous_orientation/ /assets/css/app.css; do
    printf '%s %s\n' "$(http "$path")" "$path"
done
for path in /mon-espace/ /gestion/; do
    curl -sS --max-time 10 -o /dev/null -w "%{http_code} %{redirect_url} $path\n" "$url$path"
done
site_git rev-parse HEAD
migration_active
```

Attendre **200** pour les pages et le CSS, et une redirection vers `/connexion/` pour les espaces privés en visiteur. Tester aussi les pages modifiées et, avec des comptes de recette autorisés, la connexion côté client et côté équipe. Une fois les contrôles réussis, réactiver les tâches Taysir suspendues. Si une version ajoute des tâches, reporter les lignes pertinentes de [deploy/crontab-goo-bridge](deploy/crontab-goo-bridge) dans la crontab existante de `jomas`. Le fichier modèle sert de référence, car la crontab peut contenir d’autres sites.

Noter le SHA en service, la dernière migration, l’emplacement de la sauvegarde et les résultats HTTPS. Quitter la session pour libérer le verrou.

### 7. Traiter un échec ou revenir à la version précédente

- **Code seul.** Examiner les journaux PHP et Nginx, puis privilégier un commit d’annulation sur GitHub. Pour remettre immédiatement le SHA précédent après un déploiement sans migration ni modification du stockage, rester dans la session, vérifier les conditions ci-dessous et recharger PHP-FPM. Le correctif ou l’annulation doit aussi être publié sur GitHub avant le prochain déploiement.

  ```bash
  test -z "$(site_git status --porcelain --untracked-files=no)" &&
      test "$(site_git rev-parse HEAD)" = "$cible" &&
      test "$(migration_active)" = "$schema_avant" &&
      test -z "$(site_git diff --name-only "$avant" "$cible" -- database/migrations/)" &&
      site_git reset --keep "$avant" &&
      systemctl reload php-fpm84
  ```

- **Migration interrompue.** Garder le site en maintenance. Lire `migrations.log`, noter le fichier, l’instruction en échec et la dernière migration enregistrée. MariaDB peut avoir appliqué certaines modifications même si le fichier est absent de la table `migrations`. Après avoir comparé le schéma effectif avec le SQL, utiliser l’option `--reprendre=fichier.sql:N` documentée par `database/migrate.php`. Le numéro `N` doit être confirmé avant la reprise.
- **Restauration après migration.** Utiliser le commit, la sauvegarde de base et les pièces du même point de restauration. Vérifier l’empreinte et déchiffrer les archives vers un emplacement privé. Restaurer et contrôler d’abord dans une base et un dossier séparés. Si des écritures ont déjà repris, prendre une copie de l’état courant et réconcilier les nouvelles opérations avant de remplacer les données. Voir [la procédure de restauration](docs/mise-en-service-9c.md#retour-arrière).
- **Journaux utiles.** `/home/jomas/taysir/storage/logs/php-error.log`, `/usr/local/apps/nginx/var/log/taysir.goo-bridge.com.err` et `journalctl -u php-fpm84 --since "20 minutes ago"`.

### Installation sur un serveur vierge

Préparer MariaDB et le compte SQL dédié, cloner le dépôt sous le compte applicatif, remplir les trois fichiers `config/*.local.php` depuis leurs modèles, puis pointer Nginx vers `public/` et configurer HTTPS. Sur une base neuve, lancer `database/migrate.php`, `database/seed.php` et créer le premier administrateur avec `bin/create-admin.php`. Tester la connexion et l’envoi SMTP avant d’ajouter les tâches correspondantes à la crontab. Pour les chemins, paquets et paramètres de la première installation, suivre [le guide VPS](docs/deploiement-vps.md#installation-initiale-sur-le-vps-ubuntu-ou-debian-nginx-php-84-mysql) et [le modèle Nginx Webuzo](deploy/nginx-goo-bridge.conf).
