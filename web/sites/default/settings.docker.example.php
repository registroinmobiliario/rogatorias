<?php

/**
 * Settings para Docker/DDEV gestionados por variables de entorno.
 *
 * Uso recomendado:
 * 1. Copiar este archivo como web/sites/default/settings.docker.php.
 * 2. Incluirlo al final de web/sites/default/settings.php:
 *
 *    if (file_exists($app_root . '/' . $site_path . '/settings.docker.php')) {
 *      include $app_root . '/' . $site_path . '/settings.docker.php';
 *    }
 *
 * Nota: si ya tenés settings.php productivo, revisá que no duplique $databases.
 */

$databases['default']['default'] = [
  'database' => getenv('DRUPAL_DB_NAME') ?: 'drupal',
  'username' => getenv('DRUPAL_DB_USER') ?: 'drupal',
  'password' => getenv('DRUPAL_DB_PASSWORD') ?: '',
  'host' => getenv('DRUPAL_DB_HOST') ?: 'db',
  'port' => getenv('DRUPAL_DB_PORT') ?: '3306',
  'driver' => 'mysql',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'prefix' => '',
  'collation' => 'utf8mb4_general_ci',
];

$settings['hash_salt'] = getenv('DRUPAL_HASH_SALT') ?: 'local-dev-only-change-me';

$settings['file_public_path'] = 'sites/default/files';
$settings['file_private_path'] = '/var/www/html/private';
$settings['file_temp_path'] = '/tmp/drupal';

$trusted_hosts = getenv('DRUPAL_TRUSTED_HOST_PATTERNS');
if ($trusted_hosts) {
  $settings['trusted_host_patterns'] = array_filter(array_map('trim', explode(',', $trusted_hosts)));
}

$reverse_proxy_addresses = getenv('DRUPAL_REVERSE_PROXY_ADDRESSES');
if ($reverse_proxy_addresses) {
  $settings['reverse_proxy'] = TRUE;
  $settings['reverse_proxy_addresses'] = array_filter(array_map('trim', explode(',', $reverse_proxy_addresses)));

  $settings['reverse_proxy_trusted_headers'] =
    \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR |
    \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST |
    \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO |
    \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PORT;
}

if (getenv('REDIS_HOST')) {
  $settings['redis.connection']['interface'] = 'PhpRedis';
  $settings['redis.connection']['host'] = getenv('REDIS_HOST');
  $settings['redis.connection']['port'] = getenv('REDIS_PORT') ?: 6379;

  if (getenv('REDIS_PASSWORD')) {
    $settings['redis.connection']['password'] = getenv('REDIS_PASSWORD');
  }

  // Requiere módulo contrib Redis:
  // composer require drupal/redis
  // drush en redis -y
  if (defined('DRUPAL_ROOT') && file_exists(DRUPAL_ROOT . '/modules/contrib/redis/example.services.yml')) {
    $settings['container_yamls'][] = DRUPAL_ROOT . '/modules/contrib/redis/example.services.yml';
    $settings['cache']['default'] = 'cache.backend.redis';
  }
}
