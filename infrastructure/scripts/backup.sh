#!/bin/sh
# Every night (cron): database, uploaded pictures and the two .env files -> /www/backup/projects/realestate/daily.
# Keeps 14 days. Only removes files it made itself. Mails the platform owner when a part fails.
set -u
umask 077
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
DIR=${BACKUP_DIR:-/www/backup/projects/realestate/daily}
DAY=$(date +%Y%m%d-%H%M)
mkdir -p "$DIR"

fail() {
    echo "$(date '+%F %T') FAILED: $1"
    docker exec realestate-app-1 php artisan saas:alert "Backup failed" "$1"
    exit 1
}

docker exec realestate-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --quick --routines --no-tablespaces "$MYSQL_DATABASE"' > "$DIR/db-$DAY.sql.part" || fail "database"
tail -n 1 "$DIR/db-$DAY.sql.part" | grep -q "Dump completed" || fail "database file is not complete"
gzip "$DIR/db-$DAY.sql.part" && mv "$DIR/db-$DAY.sql.part.gz" "$DIR/db-$DAY.sql.gz" || fail "database (gzip)"
docker exec realestate-app-1 tar -cz -C /var/www/html/public uploads > "$DIR/uploads-$DAY.tar.gz" || fail "pictures"
tar -tzf "$DIR/uploads-$DAY.tar.gz" > /dev/null || fail "pictures file cannot be read"
tar -czf "$DIR/env-$DAY.tar.gz" -C "$ROOT" application/.env .env.docker || fail "settings"

find "$DIR" -maxdepth 1 -type f \( -name 'db-*' -o -name 'uploads-*.tar.gz' -o -name 'env-*.tar.gz' \) -mtime +14 -delete
echo "$(date '+%F %T') ok $(du -sh "$DIR" | cut -f1)"
