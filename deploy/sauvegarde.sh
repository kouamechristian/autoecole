#!/usr/bin/env bash
# =====================================================================================
#  Sauvegarde quotidienne : base de données + fichiers téléversés (pièces des élèves, photos, logos)
#
#    bash deploy/sauvegarde.sh [dossier_de_destination]
#
#  Par défaut, les sauvegardes vont dans ../../private/sauvegardes (dossier « private » du site ISPConfig,
#  hors de la racine web) et sont conservées 14 jours (variable JOURS).
#  À planifier dans ISPConfig : Sites > Tâches cron, chaque nuit, par exemple à 2 h 30.
#  Pensez aussi à copier régulièrement ces sauvegardes HORS du serveur.
# =====================================================================================
set -euo pipefail

cd "$(dirname "$0")/.."
RACINE="$(pwd)"
DEST="${1:-$RACINE/../../private/sauvegardes}"
JOURS="${JOURS:-14}"
DATE="$(date +%Y-%m-%d_%H%M)"
PHP="${PHP:-php}"
mkdir -p "$DEST"

# Lecture de DATABASE_URL dans .env.local (même source que l'application)
URL="$(grep -E '^DATABASE_URL=' .env.local | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//')"
[ -n "$URL" ] || { echo "DATABASE_URL introuvable dans .env.local" >&2; exit 1; }
eval "$("$PHP" -r '
    $u = parse_url($argv[1]);
    printf("HOTE=%s\nPORT=%s\nUTILISATEUR=%s\nMOTDEPASSE=%s\nBASE=%s\n",
        escapeshellarg($u["host"] ?? "127.0.0.1"), escapeshellarg((string) ($u["port"] ?? 3306)),
        escapeshellarg(urldecode($u["user"] ?? "")), escapeshellarg(urldecode($u["pass"] ?? "")),
        escapeshellarg(ltrim($u["path"] ?? "", "/")));
' "$URL")"

# Mot de passe passé par un fichier temporaire (jamais visible dans la liste des processus)
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
chmod 600 "$CNF"
printf '[client]\nuser=%s\npassword=%s\nhost=%s\nport=%s\n' "$UTILISATEUR" "$MOTDEPASSE" "$HOTE" "$PORT" > "$CNF"

DUMP="$(command -v mariadb-dump || command -v mysqldump)"
"$DUMP" --defaults-extra-file="$CNF" --single-transaction --routines --no-tablespaces "$BASE" | gzip > "$DEST/base_$DATE.sql.gz"
tar --force-local -czf "$DEST/fichiers_$DATE.tar.gz" -C "$RACINE/var" uploads

# Rotation
find "$DEST" -maxdepth 1 -type f \( -name 'base_*.sql.gz' -o -name 'fichiers_*.tar.gz' \) -mtime +"$JOURS" -delete

echo "Sauvegarde terminée : $DEST/base_$DATE.sql.gz et $DEST/fichiers_$DATE.tar.gz"
