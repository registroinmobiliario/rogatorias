# Registro Inmobiliario de Jujuy - Drupal 11 Stack

Base de infraestructura para **Drupal 11** con dos entornos alineados:

- **Desarrollo local:** Ubuntu 24.04 nativo + DDEV + PHP 8.3 + MariaDB 10.11 + Nginx + Redis 7.
- **Producción:** Docker Compose Standalone en red interna del organismo, sin SSL dentro del contenedor, gestionado por `.env`.

La idea es que DDEV sea un espejo razonable de producción, manteniendo diferencias mínimas: credenciales simples en local, credenciales fuertes en producción, Redis sin password en DDEV y con password en producción.

---

## Estructura incluida

```text
.
├── docker-compose.yml
├── Dockerfile
├── .env.example
├── backup-script.sh
├── .gitignore
├── README.md
├── install.sh
├── docker/
│   ├── backup/Dockerfile
│   ├── nginx/nginx.conf
│   ├── php/conf.d/drupal.ini
│   ├── php/php-fpm.d/www.conf
│   └── supervisord.conf
├── .ddev/
│   ├── config.yaml
│   └── docker-compose.redis.yaml
├── web/sites/default/
│   ├── settings.docker.example.php
│   └── files/.gitkeep
├── private-files/.gitkeep
└── backups/.gitkeep
```

---

## Requisitos

### Local

- Ubuntu 24.04 nativo.
- Docker Engine instalado.
- DDEV instalado.
- Proyecto Drupal Composer con docroot `web/`.

### Producción

- Docker Engine.
- Docker Compose Plugin.
- Acceso solo desde red interna o reverse proxy interno.
- Sin exposición pública directa.
- SSL/TLS gestionado fuera del contenedor, por balanceador, reverse proxy o firewall institucional.

---

## Instalación automatizada interactiva

El paquete incluye un instalador interactivo para preparar:

- Entorno local de pruebas con DDEV.
- Entorno de producción con Docker Compose Standalone.
- Diagnóstico rápido del host/proyecto.

Ejecutar desde la raíz del proyecto:

```bash
chmod +x install.sh
./install.sh
```

El instalador realiza, según la opción elegida:

- Validación de herramientas disponibles.
- Creación de directorios persistentes.
- Generación segura de `.env` con claves aleatorias.
- Configuración de `settings.docker.php`.
- Inclusión opcional en `settings.php`.
- Creación opcional de un proyecto Drupal 11 base si no existe `composer.json`.
- Inicio de DDEV para local.
- Build y `up -d` para producción.
- Prueba de `healthz`.
- Backup manual de prueba, opcional, en producción.

> El script no pisa un `.env` existente sin preguntar. Si decidís regenerarlo, primero crea un backup con fecha y hora.

---

## Uso en un proyecto Drupal existente

Copiar estos archivos en la raíz del proyecto Drupal Composer, donde existen `composer.json`, `composer.lock` y la carpeta `web/`.

Ejemplo:

```bash
cd /ruta/al/proyecto-drupal
unzip registro-inmobiliario-jujuy-drupal11-stack.zip
cp -a registro-inmobiliario-jujuy/. .
```

---

## Configuración de Drupal

Copiar el archivo de ejemplo:

```bash
cp web/sites/default/settings.docker.example.php web/sites/default/settings.docker.php
```

Luego agregar al final de `web/sites/default/settings.php`:

```php
if (file_exists($app_root . '/' . $site_path . '/settings.docker.php')) {
  include $app_root . '/' . $site_path . '/settings.docker.php';
}
```

> Si ya existe configuración de base de datos en `settings.php`, revisar que no duplique `$databases`.

---

## Redis en Drupal

Instalar módulo Redis:

```bash
composer require drupal/redis
```

Luego habilitarlo:

```bash
drush en redis -y
drush cr
```

En producción Redis usa password desde `.env`.

En DDEV, Redis queda disponible como:

```text
redis:6379
```

---

## Desarrollo local con DDEV

Modo recomendado con instalador:

```bash
./install.sh
# Elegir opción 1
```

Modo manual:

Iniciar el proyecto:

```bash
ddev start
```

Si preferís usar el addon oficial de Redis en lugar del compose incluido:

```bash
rm .ddev/docker-compose.redis.yaml
ddev add-on get ddev/ddev-redis
ddev restart
```

Verificar servicios:

```bash
ddev describe
ddev ssh
php -v
```

Ubuntu 24.04 con Docker nativo tiene buen rendimiento de filesystem. No se recomienda Mutagen/NFS salvo que se detecte un problema real.

---

## Producción

Modo recomendado con instalador:

```bash
./install.sh
# Elegir opción 2
```

Modo manual:

Crear `.env`:

```bash
cp .env.example .env
chmod 600 .env
```

Generar hash salt:

```bash
openssl rand -base64 48
```

Pegar el resultado en:

```dotenv
DRUPAL_HASH_SALT=
```

Crear directorios persistentes:

```bash
mkdir -p web/sites/default/files private-files backups
sudo chown -R 1000:1000 web/sites/default/files private-files backups
```

Construir e iniciar:

```bash
docker compose build --pull
docker compose up -d
```

Verificar:

```bash
docker compose ps
docker compose logs -f app
curl -I http://127.0.0.1:8080/healthz
curl -I http://127.0.0.1:8080/
```

---

## Exposición de red

Por defecto la app escucha solo en localhost:

```dotenv
APP_BIND_IP=127.0.0.1
APP_PORT=8080
```

Para permitir acceso desde una IP interna específica del organismo:

```dotenv
APP_BIND_IP=192.168.90.88
APP_PORT=8080
```

Evitar `0.0.0.0` salvo que exista firewall, reverse proxy o control explícito de acceso.

La red `jujuy_net` está marcada como interna. Esto reduce exposición lateral. Si Drupal necesita salida hacia servicios externos, SMTP, API institucional o SSO, evaluar una red adicional controlada o un proxy de egreso.

---

## Backups

El servicio `backup` ejecuta diariamente:

- Dump comprimido de MariaDB.
- Backup `.tar.gz` de `web/sites/default/files`.
- Checksums SHA256.
- Rotación por días, por defecto 7 días.

Ejecutar backup manual:

```bash
docker compose exec backup bash /usr/local/bin/backup-script.sh
```

Ver archivos generados:

```bash
ls -lah backups/db backups/files backups/checksums
```

Restaurar DB manualmente:

```bash
gunzip -c backups/db/ARCHIVO.sql.gz | docker compose exec -T db mariadb \
  -u"$DRUPAL_DB_USER" \
  -p"$DRUPAL_DB_PASSWORD" \
  "$DRUPAL_DB_NAME"
```

Restaurar archivos públicos:

```bash
tar -xzf backups/files/ARCHIVO.tar.gz -C web/sites/default/files
sudo chown -R 1000:1000 web/sites/default/files
```

---

## Permisos recomendados

```bash
sudo chown -R 1000:1000 web/sites/default/files private-files backups
find web/sites/default/files private-files backups -type d -exec chmod 750 {} \;
find web/sites/default/files private-files backups -type f -exec chmod 640 {} \;
```

---

## Comandos útiles

Logs:

```bash
docker compose logs -f app
docker compose logs -f db
docker compose logs -f redis
docker compose logs -f backup
```

Entrar al contenedor app:

```bash
docker compose exec app sh
```

Limpiar caché Drupal:

```bash
docker compose exec app vendor/bin/drush cr
```

Estado Drupal:

```bash
docker compose exec app vendor/bin/drush status
```

Verificar Redis:

```bash
docker compose exec redis redis-cli -a "$REDIS_PASSWORD" ping
```

---

## Checklist antes de producción

- [ ] Cambiar todas las claves en `.env`.
- [ ] Revisar `APP_BIND_IP`.
- [ ] Configurar `DRUPAL_TRUSTED_HOST_PATTERNS` con el FQDN real.
- [ ] Configurar IPs reales del reverse proxy en `DRUPAL_REVERSE_PROXY_ADDRESSES`.
- [ ] Probar backup manual.
- [ ] Probar restauración en ambiente de test.
- [ ] Validar permisos de `sites/default/files`.
- [ ] Validar logs de app/db/redis/backup.
- [ ] Habilitar monitoreo externo o institucional.
- [ ] Confirmar que SSL/TLS se gestiona fuera del contenedor.

---

## Nota de seguridad

Este stack evita exponer MariaDB y Redis al host. Solo la app publica el puerto configurado por `.env`. Las credenciales reales deben vivir solo en `.env`, con permisos restrictivos y fuera del repositorio.

---

## Troubleshooting

### Error al crear Drupal 11 con `composer:2`: falta `ext-gd`

Si aparece un error similar a:

```text
Drupal core requires ext-gd * -> it is missing from your system
```

la causa es que la imagen genérica `composer:2` no trae la extensión PHP `gd`. El instalador de este paquete fue ajustado para crear el proyecto Drupal 11 con `--no-install` y dejar la instalación real de dependencias para DDEV o para el Dockerfile de producción, donde sí están las extensiones requeridas.

Si el intento anterior dejó una carpeta temporal, podés limpiarla así:

```bash
rm -rf .tmp-drupal11-create
```

Luego ejecutá nuevamente:

```bash
./install.sh
```
