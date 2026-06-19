#!/usr/bin/env bash
set -Eeuo pipefail

log() {
  printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S %z')" "$*"
}

fail() {
  log "ERROR: $*"
  exit 1
}

require_env() {
  local var_name="$1"
  if [[ -z "${!var_name:-}" ]]; then
    fail "Variable requerida no definida: ${var_name}"
  fi
}

require_env DRUPAL_DB_HOST
require_env DRUPAL_DB_NAME
require_env DRUPAL_DB_USER
require_env DRUPAL_DB_PASSWORD

BACKUP_DIR="${BACKUP_DIR:-/backups}"
FILES_SOURCE_DIR="${FILES_SOURCE_DIR:-/var/www/html/web/sites/default/files}"
DRUPAL_DB_PORT="${DRUPAL_DB_PORT:-3306}"
BACKUP_RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"

TIMESTAMP="$(date '+%Y%m%d_%H%M%S')"

DB_BACKUP_DIR="${BACKUP_DIR}/db"
FILES_BACKUP_DIR="${BACKUP_DIR}/files"
CHECKSUM_DIR="${BACKUP_DIR}/checksums"

DB_BACKUP_FILE="${DB_BACKUP_DIR}/${DRUPAL_DB_NAME}_${TIMESTAMP}.sql.gz"
FILES_BACKUP_FILE="${FILES_BACKUP_DIR}/drupal_files_${TIMESTAMP}.tar.gz"
CHECKSUM_FILE="${CHECKSUM_DIR}/SHA256SUMS_${TIMESTAMP}.txt"

TMP_DIR="$(mktemp -d)"
MYSQL_CNF="$(mktemp)"

cleanup() {
  rm -rf "${TMP_DIR}" "${MYSQL_CNF}"
}
trap cleanup EXIT

umask 077

mkdir -p "${DB_BACKUP_DIR}" "${FILES_BACKUP_DIR}" "${CHECKSUM_DIR}"
chmod 700 "${BACKUP_DIR}" "${DB_BACKUP_DIR}" "${FILES_BACKUP_DIR}" "${CHECKSUM_DIR}" || true

cat > "${MYSQL_CNF}" <<EOF
[client]
host=${DRUPAL_DB_HOST}
port=${DRUPAL_DB_PORT}
user=${DRUPAL_DB_USER}
password=${DRUPAL_DB_PASSWORD}
default-character-set=utf8mb4
EOF

chmod 600 "${MYSQL_CNF}"

if command -v mariadb-dump >/dev/null 2>&1; then
  DUMP_BIN="mariadb-dump"
elif command -v mysqldump >/dev/null 2>&1; then
  DUMP_BIN="mysqldump"
else
  fail "No se encontró mariadb-dump ni mysqldump"
fi

log "Iniciando backup de base de datos: ${DRUPAL_DB_NAME}"

"${DUMP_BIN}" \
  --defaults-extra-file="${MYSQL_CNF}" \
  --single-transaction \
  --quick \
  --routines \
  --triggers \
  --events \
  --hex-blob \
  "${DRUPAL_DB_NAME}" | gzip -9 > "${DB_BACKUP_FILE}.tmp"

mv "${DB_BACKUP_FILE}.tmp" "${DB_BACKUP_FILE}"

log "Backup DB generado: ${DB_BACKUP_FILE}"

if [[ -d "${FILES_SOURCE_DIR}" ]]; then
  log "Sincronizando archivos públicos de Drupal para backup: ${FILES_SOURCE_DIR}"

  FILES_STAGE="${TMP_DIR}/files-stage"
  mkdir -p "${FILES_STAGE}"

  rsync -a --delete --numeric-ids \
    "${FILES_SOURCE_DIR}/" \
    "${FILES_STAGE}/"

  log "Comprimiendo archivos públicos"

  tar -czf "${FILES_BACKUP_FILE}.tmp" -C "${FILES_STAGE}" .
  mv "${FILES_BACKUP_FILE}.tmp" "${FILES_BACKUP_FILE}"

  log "Backup de archivos generado: ${FILES_BACKUP_FILE}"
else
  log "Directorio de archivos no encontrado, se omite backup de files: ${FILES_SOURCE_DIR}"
fi

log "Generando checksums"

{
  sha256sum "${DB_BACKUP_FILE}"
  if [[ -f "${FILES_BACKUP_FILE}" ]]; then
    sha256sum "${FILES_BACKUP_FILE}"
  fi
} > "${CHECKSUM_FILE}"

chmod 600 "${CHECKSUM_FILE}"

log "Aplicando rotación: mantener últimos ${BACKUP_RETENTION_DAYS} días"

find "${DB_BACKUP_DIR}" \
  -type f \
  -name '*.sql.gz' \
  -mtime +"${BACKUP_RETENTION_DAYS}" \
  -print \
  -delete

find "${FILES_BACKUP_DIR}" \
  -type f \
  -name '*.tar.gz' \
  -mtime +"${BACKUP_RETENTION_DAYS}" \
  -print \
  -delete

find "${CHECKSUM_DIR}" \
  -type f \
  -name 'SHA256SUMS_*.txt' \
  -mtime +"${BACKUP_RETENTION_DAYS}" \
  -print \
  -delete

log "Backup finalizado correctamente"
