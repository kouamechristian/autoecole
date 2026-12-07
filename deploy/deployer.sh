#!/usr/bin/env bash
# =====================================================================================
#  Déploiement / mise à jour en production (à lancer sur le serveur, depuis la racine du projet)
#
#    bash deploy/deployer.sh
#
#  Prérequis : .env.local rempli (voir deploy/env.prod.exemple), PHP 8.2+ en ligne de commande, Composer.
#  Variables facultatives :
#    PHP=/usr/bin/php8.3          binaire PHP à utiliser (même version que le site dans ISPConfig)
#    COMPOSER=/usr/local/bin/composer
#    SANS_GIT=1                   ne pas faire « git pull » (fichiers envoyés par SFTP)
# =====================================================================================
set -euo pipefail

PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-composer}"
cd "$(dirname "$0")/.."
RACINE="$(pwd)"

etape() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
erreur() { printf '\033[1;31mERREUR : %s\033[0m\n' "$1" >&2; exit 1; }

etape "Vérifications"
[ -f .env.local ] || erreur ".env.local est absent : copiez deploy/env.prod.exemple en .env.local et complétez-le."
grep -q '^APP_ENV=prod' .env.local || erreur ".env.local doit contenir APP_ENV=prod."
grep -q 'A_REMPLACER' .env.local && erreur "APP_SECRET n'est pas défini dans .env.local."
"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || erreur "PHP 8.2 minimum requis (version actuelle : $("$PHP" -r 'echo PHP_VERSION;'))."
MODULES="$("$PHP" -m)"
for ext in ctype iconv intl mbstring pdo_mysql dom xml gd fileinfo; do
    grep -qix "$ext" <<< "$MODULES" || erreur "extension PHP manquante : $ext (à activer dans la configuration PHP du serveur)."
done
echo "PHP $("$PHP" -r 'echo PHP_VERSION;') et extensions : OK"

if [ "${SANS_GIT:-0}" != "1" ] && [ -d .git ]; then
    etape "Récupération du code (git pull)"
    git pull --ff-only
fi

etape "Dépendances PHP (sans les outils de développement)"
APP_ENV=prod "$COMPOSER" install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress --no-scripts

etape "Configuration compilée (.env.local.php, plus rapide)"
APP_ENV=prod "$COMPOSER" dump-env prod

etape "Dossiers de travail"
mkdir -p var/cache var/log var/uploads
chmod -R u+rwX var

etape "Base de données : migrations"
"$PHP" bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod

etape "Fichiers CSS / JavaScript (AssetMapper)"
"$PHP" bin/console importmap:install --env=prod
rm -rf public/assets
"$PHP" bin/console asset-map:compile --env=prod

etape "Cache"
"$PHP" bin/console cache:clear --env=prod --no-debug
"$PHP" bin/console cache:warmup --env=prod --no-debug

etape "Contrôle final"
"$PHP" bin/console doctrine:schema:validate --skip-sync --env=prod
"$PHP" bin/console about --env=prod | grep -E "Environment|Debug|PHP version" || true

printf '\n\033[1;32mDéploiement terminé dans %s.\033[0m\n' "$RACINE"
echo "Première installation ? Lancez ensuite : $PHP bin/console app:installer --env=prod"
