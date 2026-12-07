# Mise en production sur un serveur ISPConfig

Ce guide installe l'application sur un site ISPConfig (Apache ou nginx, PHP-FPM, MariaDB/MySQL).
Les fichiers utiles sont dans le dossier `deploy/` du projet.

| Fichier | Rôle |
|---|---|
| `deploy/env.prod.exemple` | Modèle de configuration de production, à copier en `.env.local` sur le serveur |
| `deploy/deployer.sh` | Installation et mises à jour (dépendances, base, fichiers CSS/JS, cache) |
| `deploy/sauvegarde.sh` | Sauvegarde quotidienne de la base et des fichiers téléversés |
| `deploy/apache-directives.conf` | Directives à coller dans ISPConfig si le serveur utilise Apache |
| `deploy/nginx-directives.conf` | Directives à coller dans ISPConfig si le serveur utilise nginx |
| `deploy/htaccess-racine` | Solution de secours Apache si la racine du site ne peut pas être changée |

## 1. Prérequis sur le serveur

- **PHP 8.2 ou plus récent**, en PHP-FPM, avec les extensions : `ctype`, `iconv`, `intl`, `mbstring`, `pdo_mysql`,
  `dom`, `xml`, `gd`, `fileinfo`. Le script de déploiement les vérifie.
- **MariaDB 10.4+ ou MySQL 8**.
- **Composer** et **Git** accessibles en SSH (sinon, voir « Sans accès SSH » plus bas).
- Accès Internet sortant depuis le serveur (téléchargement des bibliothèques JavaScript au déploiement).

## 2. Dans ISPConfig

### 2.1 Site web — *Sites > Site web > Ajouter*

- **Domaine** : le vôtre (ex. `nouvelle-autoecole.ci`), sous-domaine automatique `www.`.
- **PHP** : *PHP-FPM*, version **8.2 ou plus**.
- **SSL** et **Let's Encrypt SSL** : cochés (HTTPS obligatoire : le site gère des données personnelles).
- **Onglet Redirection** : rediriger HTTP vers HTTPS (*Rewrite HTTP to HTTPS*).
- **Onglet Options** :
  - *Apache Directives* (serveur Apache) : coller le contenu de `deploy/apache-directives.conf` ;
  - ou *nginx Directives* (serveur nginx) : coller le contenu de `deploy/nginx-directives.conf`.
- **Paramètres PHP personnalisés** (*Custom php.ini settings*) :

  ```ini
  memory_limit = 256M
  upload_max_filesize = 6M
  post_max_size = 8M
  max_execution_time = 60
  date.timezone = Africa/Abidjan
  ```

  Les pièces des élèves font jusqu'à 5 Mo ; la génération des PDF a besoin de mémoire.

### 2.2 Base de données — *Sites > Bases de données*

1. *Utilisateurs de base de données* : créer un utilisateur (ex. `c1autoecole`) avec un mot de passe fort.
2. *Bases de données* : créer la base (ex. `c1autoecole`), type MySQL, jeu de caractères **utf8mb4**,
   rattachée au site et à cet utilisateur.
3. Noter la **version exacte** du serveur de base (affichée par `mysql --version` ou phpMyAdmin), ex. `10.11.6-MariaDB`.

### 2.3 Accès SSH — *Sites > Utilisateur shell*

Créer un utilisateur shell pour le site (jailkit si votre serveur l'impose, avec Git, PHP et Composer disponibles).

## 3. Installation

Connectez-vous en SSH. Le projet va **dans le dossier `web` du site** (la racine visible sera `web/public`).

```bash
cd /var/www/clients/clientX/webY/web      # chemin affiché dans ISPConfig
rm -f index.html robots.txt favicon.ico   # page par défaut d'ISPConfig (laisser les dossiers error/ et stats/)
git init -q
git remote add origin https://github.com/kouamechristian/autoecole.git
git fetch -q origin
git checkout -t origin/main
```

> Le dossier `web/` n'est pas vide (dossiers `error/`, `stats/` gérés par ISPConfig) : c'est pourquoi on utilise
> `git init` + `git checkout` plutôt que `git clone`.
> Si le dépôt GitHub est **privé**, créez une *clé de déploiement* (GitHub > Settings > Deploy keys) pour l'utilisateur
> shell, et utilisez l'adresse `git@github.com:kouamechristian/autoecole.git`.

Configuration de production :

```bash
cp deploy/env.prod.exemple .env.local
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"    # copier le résultat dans APP_SECRET
nano .env.local                                      # APP_SECRET, DATABASE_URL, DEFAULT_URI, ECOLE_WHATSAPP…
chmod 600 .env.local
```

Déploiement puis données de départ :

```bash
bash deploy/deployer.sh            # ajouter PHP=/usr/bin/php8.3 si la commande « php » n'est pas la bonne version
php bin/console app:installer      # première agence, catégories de permis A-D, compte super administrateur
```

`app:installer` pose quelques questions (agence, e-mail et mot de passe du super administrateur). Il ne crée
**aucune donnée de démonstration** ; la commande `app:donnees-demo` est d'ailleurs bloquée en production.

Ouvrez ensuite `https://votre-domaine/login`, puis dans le back-office :

1. *Administration → Agences* : vérifier les coordonnées, ajouter le **logo** ;
2. *Offre → Catégories de permis* : vérifier les âges minimaux ;
3. *Offre → Forfaits* : saisir les **vraies formules et leurs tarifs** ;
4. *Administration → Équipe* : créer les comptes (gérant, secrétaires, moniteurs, comptable) ; chacun reçoit un
   mot de passe provisoire qu'il changera à sa première connexion.

## 4. Mises à jour

Après chaque nouvelle version poussée sur GitHub :

```bash
cd /var/www/clients/clientX/webY/web
bash deploy/deployer.sh
```

Le script récupère le code, installe les dépendances, applique les migrations de base, recompile les fichiers
CSS/JS et vide le cache. **Important** : il compile `.env.local` dans `.env.local.php`. Si vous modifiez
`.env.local` plus tard, relancez `bash deploy/deployer.sh` (ou `composer dump-env prod`) pour que ce soit pris en compte.

## 5. Sauvegardes

*Sites > Tâches cron > Ajouter*, pour le site :

- **Planification** : minute `30`, heure `2`, tous les jours ;
- **Commande** : `bash /var/www/clients/clientX/webY/web/deploy/sauvegarde.sh`

Chaque nuit : la base (`base_AAAA-MM-JJ.sql.gz`) et le dossier `var/uploads` (pièces d'identité, photos, logos ;
`fichiers_….tar.gz`) dans `/var/www/clients/clientX/webY/private/sauvegardes`, conservés 14 jours.
**Copiez régulièrement ces fichiers hors du serveur** (autre machine, stockage externe).

Restauration :

```bash
gunzip < base_2026-12-08_0230.sql.gz | mysql -u c1autoecole -p c1autoecole
tar -xzf fichiers_2026-12-08_0230.tar.gz -C /var/www/clients/clientX/webY/web/var
```

## 6. Sans accès SSH (SFTP seulement)

Préparez une copie complète sur un poste avec PHP 8.2+ et Composer :

```bash
composer install --no-dev --optimize-autoloader
php bin/console importmap:install
APP_ENV=prod php bin/console asset-map:compile
```

Envoyez tout le dossier par SFTP dans `web/` (y compris `vendor/` et `public/assets/`, sans `.git/` ni `var/`),
créez `.env.local` sur le serveur, puis lancez les migrations et l'installation depuis une tâche cron temporaire
ou demandez-le à votre hébergeur :
`php bin/console doctrine:migrations:migrate --no-interaction` puis `php bin/console app:installer`.

## 7. Vérifications après la mise en ligne

- `https://votre-domaine/` affiche le site public, `/formations`, `/contact`… fonctionnent (sinon : directives
  Apache/nginx de l'étape 2.1 non appliquées) ;
- `https://votre-domaine/.env` et `https://votre-domaine/composer.json` renvoient une erreur 404 ou 403 ;
- connexion au back-office, création d'un compte, génération d'une fiche d'inscription PDF ;
- le fichier `var/log/prod-AAAA-MM-JJ.log` n'est créé qu'en cas d'erreur : surveillez-le les premiers jours ;
- une sauvegarde manuelle `bash deploy/sauvegarde.sh` fonctionne.

## 8. Sécurité — à ne pas oublier

- Ne jamais lancer `app:donnees-demo` ni créer les comptes de `docs/comptes-demo.md` en production (bloqué).
- `.env.local` et `.env.local.php` contiennent les mots de passe : droits `600`, jamais dans Git.
- Désactiver (et non supprimer) les comptes des personnes qui quittent l'auto-école.
- La carte de la page Contact et les polices viennent de Google ; Bootstrap et les icônes de jsDelivr.
