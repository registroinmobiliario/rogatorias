#!/usr/bin/env bash
set -Eeuo pipefail

# ==========================================================
# Registro Inmobiliario de Jujuy - Instalador Interactivo
# Drupal 11 + DDEV local + Docker Compose producción
# ==========================================================

PROJECT_NAME="Registro Inmobiliario de Jujuy"
DEFAULT_TZ="America/Argentina/Jujuy"
REQUIRED_DOCROOT="web"

if [[ -t 1 ]]; then
  BOLD='\033[1m'
  RED='\033[0;31m'
  GREEN='\033[0;32m'
  YELLOW='\033[1;33m'
  BLUE='\033[0;34m'
  NC='\033[0m'
else
  BOLD=''; RED=''; GREEN=''; YELLOW=''; BLUE=''; NC=''
fi

log() { printf "%b[%s]%b %s\n" "${BLUE}" "$(date '+%Y-%m-%d %H:%M:%S')" "${NC}" "$*"; }
ok() { printf "%bOK%b %s\n" "${GREEN}" "${NC}" "$*"; }
warn() { printf "%bAVISO%b %s\n" "${YELLOW}" "${NC}" "$*"; }
err() { printf "%bERROR%b %s\n" "${RED}" "${NC}" "$*" >&2; }

abort() {
  err "$*"
  exit 1
}

on_error() {
  local line_no="$1"
  err "La instalación se interrumpió en la línea ${line_no}. Revisá el mensaje anterior."
}
trap 'on_error $LINENO' ERR

print_header() {
  clear 2>/dev/null || true
  cat <<EOF
${BOLD}${PROJECT_NAME}${NC}
Instalador interactivo para:
  1) Entorno local de pruebas con DDEV
  2) Entorno de producción con Docker Compose Standalone

Este script no publica MariaDB ni Redis al host.
En producción solo publica la app según APP_BIND_IP y APP_PORT del archivo .env.
EOF
}

pause() {
  read -r -p "Presioná ENTER para continuar..." _ || true
}

command_exists() {
  command -v "$1" >/dev/null 2>&1
}

ask() {
  local prompt="$1"
  local default_value="${2:-}"
  local value

  if [[ -n "${default_value}" ]]; then
    read -r -p "${prompt} [${default_value}]: " value || true
    printf '%s' "${value:-$default_value}"
  else
    read -r -p "${prompt}: " value || true
    printf '%s' "$value"
  fi
}

yes_no() {
  local prompt="$1"
  local default_answer="${2:-N}"
  local answer
  local suffix

  if [[ "${default_answer^^}" == "S" || "${default_answer^^}" == "Y" ]]; then
    suffix="S/n"
  else
    suffix="s/N"
  fi

  read -r -p "${prompt} [${suffix}]: " answer || true
  answer="${answer:-$default_answer}"

  case "${answer,,}" in
    s|si|sí|y|yes) return 0 ;;
    *) return 1 ;;
  esac
}

require_command() {
  local cmd="$1"
  local help_text="$2"

  if ! command_exists "$cmd"; then
    err "No se encontró el comando requerido: ${cmd}"
    printf '%s\n' "${help_text}"
    return 1
  fi
}

compose_cmd() {
  if docker compose version >/dev/null 2>&1; then
    printf 'docker compose'
  elif command_exists docker-compose; then
    printf 'docker-compose'
  else
    return 1
  fi
}


read_env_value() {
  local key="$1"
  local file="${2:-.env}"
  [[ -f "$file" ]] || return 1
  awk -F= -v key="$key" '
    $1 == key {
      sub("^[^=]*=", "")
      print
      exit
    }
  ' "$file"
}

random_secret() {
  local bytes="${1:-36}"
  if command_exists openssl; then
    openssl rand -base64 "${bytes}" | tr -d '\n'
  else
    date +%s%N | sha256sum | awk '{print $1}'
  fi
}

ensure_project_root() {
  [[ -f "docker-compose.yml" ]] || abort "Ejecutá este script desde la raíz del paquete/proyecto, donde está docker-compose.yml."
  [[ -f ".env.example" ]] || abort "No se encontró .env.example. El paquete está incompleto."
  [[ -f "Dockerfile" ]] || abort "No se encontró Dockerfile. El paquete está incompleto."
}

ensure_directories() {
  mkdir -p \
    web/sites/default/files \
    private-files \
    backups \
    backups/db \
    backups/files \
    backups/checksums

  if command_exists chmod; then
    chmod 750 web/sites/default/files private-files backups 2>/dev/null || true
  fi

  ok "Directorios persistentes verificados."
}

set_env_value() {
  local key="$1"
  local value="$2"
  local file="${3:-.env}"
  local tmp
  tmp="$(mktemp)"

  awk -v key="$key" -v val="$value" '
    BEGIN { found=0 }
    $0 ~ "^" key "=" {
      print key "=" val
      found=1
      next
    }
    { print }
    END {
      if (found == 0) {
        print key "=" val
      }
    }
  ' "$file" > "$tmp"

  mv "$tmp" "$file"
}

create_or_update_env() {
  local mode="$1"

  if [[ -f ".env" ]]; then
    warn "Ya existe .env."
    if yes_no "¿Querés conservar el .env actual sin modificarlo?" "S"; then
      chmod 600 .env 2>/dev/null || true
      ok ".env existente conservado."
      return 0
    fi

    local backup_name=".env.backup.$(date '+%Y%m%d_%H%M%S')"
    cp .env "$backup_name"
    warn "Se generó backup del .env anterior: ${backup_name}"
  fi

  cp .env.example .env
  chmod 600 .env 2>/dev/null || true

  local db_name db_user app_bind_ip app_port trusted_hosts reverse_proxy_addresses backup_cron retention_days
  db_name="$(ask "Nombre de base de datos Drupal" "rij_drupal")"
  db_user="$(ask "Usuario de base de datos Drupal" "rij_user")"

  if [[ "$mode" == "production" ]]; then
    app_bind_ip="$(ask "IP donde escuchará la app. Recomendado localhost o IP interna específica" "127.0.0.1")"
    app_port="$(ask "Puerto HTTP interno de la app" "8080")"
    trusted_hosts="$(ask "Trusted host patterns Drupal separados por coma" "^localhost$,^registro-inmobiliario\.intranet\.jujuy\.gob\.ar$")"
    reverse_proxy_addresses="$(ask "IPs de reverse proxy separadas por coma" "127.0.0.1")"
    backup_cron="$(ask "Horario cron de backup diario" "0 2 * * *")"
    retention_days="$(ask "Días de retención de backups" "7")"
  else
    app_bind_ip="127.0.0.1"
    app_port="8080"
    trusted_hosts="^registro-inmobiliario-jujuy.ddev.site$,^localhost$"
    reverse_proxy_addresses="127.0.0.1"
    backup_cron="0 2 * * *"
    retention_days="7"
  fi

  set_env_value "TZ" "$DEFAULT_TZ"
  set_env_value "DRUPAL_ENVIRONMENT" "$mode"
  set_env_value "DRUPAL_DB_NAME" "$db_name"
  set_env_value "DRUPAL_DB_USER" "$db_user"
  set_env_value "DRUPAL_DB_PASSWORD" "$(random_secret 32)"
  set_env_value "MARIADB_ROOT_PASSWORD" "$(random_secret 40)"
  set_env_value "REDIS_PASSWORD" "$(random_secret 32)"
  set_env_value "DRUPAL_HASH_SALT" "$(random_secret 48)"
  set_env_value "APP_BIND_IP" "$app_bind_ip"
  set_env_value "APP_PORT" "$app_port"
  set_env_value "DRUPAL_TRUSTED_HOST_PATTERNS" "$trusted_hosts"
  set_env_value "DRUPAL_REVERSE_PROXY_ADDRESSES" "$reverse_proxy_addresses"
  set_env_value "BACKUP_CRON" "$backup_cron"
  set_env_value "BACKUP_RETENTION_DAYS" "$retention_days"

  ok ".env generado con credenciales aleatorias."
}

ensure_settings_docker() {
  local example="web/sites/default/settings.docker.example.php"
  local target="web/sites/default/settings.docker.php"
  local settings="web/sites/default/settings.php"
  local include_block

  [[ -f "$example" ]] || {
    warn "No existe ${example}; se omite configuración automática de Drupal."
    return 0
  }

  if [[ ! -f "$target" ]]; then
    cp "$example" "$target"
    chmod 640 "$target" 2>/dev/null || true
    ok "Se creó ${target}."
  else
    warn "Ya existe ${target}; no se pisa."
  fi

  if [[ -f "$settings" ]]; then
    if grep -q "settings.docker.php" "$settings"; then
      ok "settings.php ya incluye settings.docker.php."
    else
      warn "settings.php no incluye settings.docker.php."
      if yes_no "¿Querés agregar el include al final de settings.php?" "S"; then
        cp "$settings" "${settings}.backup.$(date '+%Y%m%d_%H%M%S')"
        include_block=$(cat <<'PHP'

// Docker/DDEV environment overrides.
if (file_exists($app_root . '/' . $site_path . '/settings.docker.php')) {
  include $app_root . '/' . $site_path . '/settings.docker.php';
}
PHP
)
        printf '%s\n' "$include_block" >> "$settings"
        ok "Include agregado a ${settings}."
      fi
    fi
  else
    warn "No existe ${settings}. Drupal lo crea durante site:install. Luego agregá el include a settings.docker.php si corresponde."
  fi
}

create_drupal_project_if_missing() {
  if [[ -f "composer.json" ]]; then
    ok "composer.json encontrado. Se usará el proyecto Drupal existente."
    return 0
  fi

  warn "No se encontró composer.json en la raíz."
  if ! yes_no "¿Querés crear un proyecto Drupal 11 base en este directorio? Requiere internet." "S"; then
    warn "Se continúa sin crear Drupal. Algunas acciones de build/install pueden fallar hasta que copies el proyecto Drupal Composer."
    return 0
  fi

  local tmp_dir=".tmp-drupal11-create"
  rm -rf "$tmp_dir"

  if command_exists composer; then
    log "Creando proyecto Drupal 11 con Composer local..."
    composer create-project drupal/recommended-project:^11 "$tmp_dir" --no-install --no-interaction
  else
    require_command docker "Instalá Docker o Composer para poder crear el proyecto Drupal base." || return 1
    log "Creando proyecto Drupal 11 con imagen composer:2..."
    docker run --rm \
      -u "$(id -u):$(id -g)" \
      -v "$PWD:/app" \
      -w /app \
      composer:2 \
      create-project drupal/recommended-project:^11 "$tmp_dir" --no-install --no-interaction
  fi

  log "Copiando Drupal base sin pisar archivos existentes del stack..."
  cp -an "$tmp_dir"/. .
  rm -rf "$tmp_dir"

  ok "Proyecto Drupal 11 base creado."
}

install_local_ddev() {
  print_header
  printf '\n%bInstalación local de pruebas con DDEV%b\n\n' "$BOLD" "$NC"

  require_command docker "Instalá Docker Engine y volvé a ejecutar el script." || return 1
  require_command ddev "Instalá DDEV y volvé a ejecutar el script. Ejemplo: curl -fsSL https://ddev.com/install.sh | bash" || return 1

  ensure_directories
  create_drupal_project_if_missing
  create_or_update_env "local"
  ensure_settings_docker

  if [[ -f ".ddev/docker-compose.redis.yaml" ]]; then
    ok "Redis para DDEV ya está configurado mediante .ddev/docker-compose.redis.yaml."
  else
    warn "No se encontró .ddev/docker-compose.redis.yaml."
    if yes_no "¿Querés instalar el addon oficial de Redis para DDEV?" "S"; then
      ddev add-on get ddev/ddev-redis
    fi
  fi

  log "Iniciando DDEV..."
  ddev start

  if [[ -f "composer.json" ]]; then
    if yes_no "¿Querés ejecutar composer install dentro de DDEV?" "S"; then
      ddev composer install
    fi

    if yes_no "¿Querés instalar drush y módulo Redis para Drupal?" "S"; then
      ddev composer require drush/drush drupal/redis --no-interaction
    fi
  fi

  if yes_no "¿Querés ejecutar site:install en DDEV? Esto reinicia la DB local." "N"; then
    local site_name admin_user admin_pass
    site_name="$(ask "Nombre del sitio" "Registro Inmobiliario de Jujuy")"
    admin_user="$(ask "Usuario administrador Drupal" "admin")"
    admin_pass="$(ask "Password administrador Drupal" "Admin1234.local")"

    ddev drush site:install standard -y \
      --db-url="mysql://db:db@db:3306/db" \
      --site-name="$site_name" \
      --account-name="$admin_user" \
      --account-pass="$admin_pass"

    ddev drush en redis -y || warn "No se pudo habilitar Redis. Revisá que drupal/redis esté instalado."
    ddev drush cr || true
  fi

  log "Verificando estado DDEV..."
  ddev describe

  ok "Entorno local preparado."
  printf '\nComandos útiles:\n'
  printf '  ddev start\n'
  printf '  ddev describe\n'
  printf '  ddev drush status\n'
  printf '  ddev launch\n'
}

install_production_compose() {
  print_header
  printf '\n%bInstalación de producción con Docker Compose%b\n\n' "$BOLD" "$NC"

  require_command docker "Instalá Docker Engine y Docker Compose Plugin antes de continuar." || return 1
  local compose
  compose="$(compose_cmd)" || abort "No se encontró Docker Compose. Instalá docker compose plugin."

  ensure_directories
  create_drupal_project_if_missing
  create_or_update_env "prod"
  ensure_settings_docker

  warn "Revisión de seguridad antes de producción:"
  printf '  - Revisá .env y confirmá APP_BIND_IP.\n'
  printf '  - Evitá 0.0.0.0 salvo que exista firewall/reverse proxy interno.\n'
  printf '  - Validá DRUPAL_TRUSTED_HOST_PATTERNS con el FQDN real.\n'
  printf '  - Probá restauración de backup en TEST antes de depender de la rotación.\n\n'

  log "Validando docker-compose.yml..."
  $compose config >/tmp/rij-compose-config.$$.yml
  rm -f /tmp/rij-compose-config.$$.yml
  ok "docker-compose.yml válido."

  if yes_no "¿Querés construir las imágenes ahora?" "S"; then
    $compose build --pull
  else
    warn "Build omitido por decisión del usuario."
  fi

  if yes_no "¿Querés levantar el stack de producción ahora?" "S"; then
    $compose up -d
    $compose ps

    log "Probando healthcheck HTTP de app..."
    local app_bind_ip app_port
    app_bind_ip="$(read_env_value APP_BIND_IP .env)"
    app_port="$(read_env_value APP_PORT .env)"
    app_bind_ip="${app_bind_ip:-127.0.0.1}"
    app_port="${app_port:-8080}"

    local health_url="http://${app_bind_ip}:${app_port}/healthz"
    if command_exists curl; then
      curl -fsS "$health_url" && printf '\n'
      ok "Healthcheck respondió correctamente: ${health_url}"
    else
      warn "curl no está instalado. Verificá manualmente: ${health_url}"
    fi
  else
    warn "No se levantó el stack. Podés hacerlo luego con: ${compose} up -d"
  fi

  if yes_no "¿Querés ejecutar un backup manual de prueba?" "N"; then
    $compose exec backup bash /usr/local/bin/backup-script.sh
    ls -lah backups/db backups/files backups/checksums || true
  fi

  ok "Preparación de producción finalizada."
  printf '\nComandos útiles:\n'
  printf '  %s ps\n' "$compose"
  printf '  %s logs -f app\n' "$compose"
  printf '  %s exec app vendor/bin/drush status\n' "$compose"
  printf '  %s exec backup bash /usr/local/bin/backup-script.sh\n' "$compose"
}

show_status() {
  print_header
  printf '\n%bDiagnóstico rápido%b\n\n' "$BOLD" "$NC"

  printf 'Directorio actual: %s\n' "$PWD"
  printf 'Usuario actual: %s UID=%s GID=%s\n' "$(id -un)" "$(id -u)" "$(id -g)"
  printf '\nHerramientas:\n'

  for cmd in docker ddev composer openssl curl awk; do
    if command_exists "$cmd"; then
      printf '  %-12s OK  %s\n' "$cmd" "$(command -v "$cmd")"
    else
      printf '  %-12s NO\n' "$cmd"
    fi
  done

  if docker compose version >/dev/null 2>&1; then
    printf '  %-12s OK  docker compose plugin\n' "compose"
  elif command_exists docker-compose; then
    printf '  %-12s OK  docker-compose legacy\n' "compose"
  else
    printf '  %-12s NO\n' "compose"
  fi

  printf '\nArchivos:\n'
  for file in docker-compose.yml Dockerfile .env.example .env .ddev/config.yaml composer.json composer.lock web/sites/default/settings.php web/sites/default/settings.docker.php; do
    if [[ -e "$file" ]]; then
      printf '  %-45s OK\n' "$file"
    else
      printf '  %-45s NO\n' "$file"
    fi
  done

  printf '\nDirectorios persistentes:\n'
  for dir in web/sites/default/files private-files backups; do
    if [[ -d "$dir" ]]; then
      printf '  %-30s OK\n' "$dir"
    else
      printf '  %-30s NO\n' "$dir"
    fi
  done

  printf '\n'
}

main_menu() {
  ensure_project_root

  while true; do
    print_header
    cat <<EOF

Elegí una opción:

  1) Preparar entorno local de pruebas con DDEV
  2) Preparar entorno de producción con Docker Compose
  3) Diagnóstico rápido del proyecto/host
  4) Salir

EOF
    local option
    read -r -p "Opción: " option || true

    case "${option}" in
      1) install_local_ddev; pause ;;
      2) install_production_compose; pause ;;
      3) show_status; pause ;;
      4) exit 0 ;;
      *) warn "Opción inválida."; pause ;;
    esac
  done
}

main_menu "$@"
