#!/usr/bin/env bash
# Backup harian: database + gambar. Jalankan lewat cron, mis. setiap 02:30:
#   30 2 * * * /var/www/slides/deploy/backup.sh >> /var/log/slides-backup.log 2>&1
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/slides}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/slides}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"
cd "$APP_DIR"

# baca kredensial dari .env
env_get() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | tr -d '"'; }
DB_CONN="$(env_get DB_CONNECTION)"

case "$DB_CONN" in
  mysql|mariadb)
    MYSQL_PWD="$(env_get DB_PASSWORD)" mysqldump --single-transaction -h "$(env_get DB_HOST)" -u "$(env_get DB_USERNAME)" "$(env_get DB_DATABASE)" | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz" ;;
  sqlite)
    sqlite3 "${APP_DIR}/database/database.sqlite" ".backup '$BACKUP_DIR/db-$STAMP.sqlite'" && gzip "$BACKUP_DIR/db-$STAMP.sqlite" ;;
  *) echo "DB_CONNECTION=$DB_CONN tidak dikenali" >&2; exit 1 ;;
esac

tar -czf "$BACKUP_DIR/files-$STAMP.tar.gz" -C "$APP_DIR/storage/app" public   # gambar slide & logo
find "$BACKUP_DIR" -type f -mtime +"$KEEP_DAYS" -delete
echo "[$(date '+%F %T')] backup selesai: $BACKUP_DIR (*-$STAMP)"
