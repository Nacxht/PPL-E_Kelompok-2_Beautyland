#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
ENV_FILE="$ROOT_DIR/.env"
MIGRATIONS_DIR="$SCRIPT_DIR/migrations"

if [ ! -f "$ENV_FILE" ]; then
  echo "Error: File .env tidak ditemukan di $ENV_FILE"
  echo "Salin .env.example menjadi .env terlebih dahulu."
  exit 1
fi

if ! command -v mysql >/dev/null 2>&1; then
  echo "Error: Perintah 'mysql' tidak ditemukan di PATH."
  echo "Pastikan MySQL/MariaDB client sudah terpasang."
  exit 1
fi

if [ ! -d "$MIGRATIONS_DIR" ]; then
  echo "Error: Folder migrasi tidak ditemukan di $MIGRATIONS_DIR"
  exit 1
fi

trim() {
  local s="$1"
  s="${s#"${s%%[![:space:]]*}"}"
  s="${s%"${s##*[![:space:]]}"}"
  printf '%s' "$s"
}

DB_HOST="localhost"
DB_NAME="beautyland"
DB_USER="root"
DB_PASS=""

while IFS= read -r raw_line || [ -n "$raw_line" ]; do
  line="${raw_line%$'\r'}"
  trimmed="$(trim "$line")"

  if [ -z "$trimmed" ] || [[ "$trimmed" == \#* ]] || [[ "$trimmed" != *=* ]]; then
    continue
  fi

  key="$(trim "${trimmed%%=*}")"
  val="$(trim "${trimmed#*=}")"

  if [[ "$val" == \"*\" && "$val" == *\" ]] && [ "${#val}" -ge 2 ]; then
    val="${val:1:${#val}-2}"
  elif [[ "$val" == \'*\' && "$val" == *\' ]] && [ "${#val}" -ge 2 ]; then
    val="${val:1:${#val}-2}"
  fi

  case "$key" in
    DB_HOST) [ -n "$val" ] && DB_HOST="$val" ;;
    DB_NAME) [ -n "$val" ] && DB_NAME="$val" ;;
    DB_USER) [ -n "$val" ] && DB_USER="$val" ;;
    DB_PASS) DB_PASS="$val" ;;
  esac
done < "$ENV_FILE"

if [ -n "$DB_PASS" ]; then
  export MYSQL_PWD="$DB_PASS"
else
  unset MYSQL_PWD || true
fi

MYSQL_ARGS=(
  -h "$DB_HOST"
  -u "$DB_USER"
  --default-character-set=utf8mb4
)

echo "Membuat database '$DB_NAME' jika belum ada (host: $DB_HOST, user: $DB_USER)..."
mysql "${MYSQL_ARGS[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

shopt -s nullglob
migration_files=("$MIGRATIONS_DIR"/*.sql)
shopt -u nullglob

if [ "${#migration_files[@]}" -eq 0 ]; then
  echo "Tidak ada file .sql di $MIGRATIONS_DIR"
  exit 1
fi

IFS=$'\n' sorted_files=($(printf '%s\n' "${migration_files[@]}" | sort))
unset IFS

for file in "${sorted_files[@]}"; do
  echo "Menjalankan migrasi: $(basename "$file")"
  mysql "${MYSQL_ARGS[@]}" "$DB_NAME" < "$file"
done

echo "Semua migrasi berhasil dijalankan."
