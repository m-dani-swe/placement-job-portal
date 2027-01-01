#!/usr/bin/env bash
# Backs up the database and proves the dump can be restored.
# Credentials come from a MySQL options file, never from the command line.
#
#   BACKUP_DIR   where dumps are kept          (default /var/backups/portal)
#   MYSQL_CNF    options file with [client]    (default /etc/portal/backup.cnf)
#   DB_NAME      database to back up           (default placement_job_portal)
#   VERIFY_DB    scratch database, overwritten (default portal_restore_check)
#   KEEP_DAYS    how long dumps are kept       (default 14)
set -euo pipefail
umask 077

BACKUP_DIR="${BACKUP_DIR:-/var/backups/portal}"
MYSQL_CNF="${MYSQL_CNF:-/etc/portal/backup.cnf}"
DB_NAME="${DB_NAME:-placement_job_portal}"
VERIFY_DB="${VERIFY_DB:-portal_restore_check}"
KEEP_DAYS="${KEEP_DAYS:-14}"

if [ "$VERIFY_DB" = "$DB_NAME" ]; then
    echo "VERIFY_DB must not be the live database" >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"
file="$BACKUP_DIR/$DB_NAME-$(date +%Y%m%d-%H%M%S).sql.gz"
sql() { mysql --defaults-extra-file="$MYSQL_CNF" -N "$@"; }

mysqldump --defaults-extra-file="$MYSQL_CNF" --single-transaction --no-tablespaces "$DB_NAME" | gzip > "$file.part"
gzip -t "$file.part"
mv "$file.part" "$file"

# Restore into the scratch database and check that the data is really there.
sql -e "DROP DATABASE IF EXISTS \`$VERIFY_DB\`; CREATE DATABASE \`$VERIFY_DB\`;"
gunzip -c "$file" | sql "$VERIFY_DB"

count() { sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$1';"; }
live_tables=$(count "$DB_NAME")
restored_tables=$(count "$VERIFY_DB")
migrations=$(sql -e "SELECT COUNT(*) FROM migrations;" "$VERIFY_DB")
users=$(sql -e "SELECT COUNT(*) FROM users;" "$VERIFY_DB")
sql -e "DROP DATABASE \`$VERIFY_DB\`;"

if [ "$restored_tables" -ne "$live_tables" ] || [ "$migrations" -eq 0 ] || [ "$users" -eq 0 ]; then
    echo "BACKUP CHECK FAILED: $file (tables $restored_tables/$live_tables, migrations $migrations, users $users)" >&2
    exit 1
fi

find "$BACKUP_DIR" -name "$DB_NAME-*.sql.gz" -mtime +"$KEEP_DAYS" -delete
echo "Backup verified: $file ($restored_tables tables, $users users)"
