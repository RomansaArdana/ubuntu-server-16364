#!/bin/bash
# /usr/local/bin/backup-db.sh
# Automated daily MariaDB backup using root unix_socket (no hardcoded DB password)
set -euo pipefail

BACKUP_DIR="/var/backups/db"
TIMESTAMP=$(date +"%Y-%m-%d_%H-%M-%S")
DB_NAME="db_inventaris"

# Dump database consistently without table locks & compress with gzip
mysqldump --single-transaction --routines --triggers "$DB_NAME" | gzip > "${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

# Retention policy: delete backups older than 7 days
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +7 -delete
