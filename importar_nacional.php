<?php

use Drupal\taxonomy\Entity\Term;

echo "Iniciando construcción TOTAL del árbol geográfico desde cero...\n";

$vid = 'geografia_argentina';

$ruta_archivo = __DIR__ . '/localidades_argentina.json';
if (!file_exists($ruta_archivo)) {
  echo "Error: No se encontró el archivo '$ruta_archivo'.\n";
  exit;
}

$data = json_decode(file_get_contents($ruta_archivo), TRUE);
if (empty($data['localidades'])) {
  echo "Error: El JSON es inválido o está vacío.\n";
  exit;
}

// Memorias caché para no saturar la base de datos con consultas repetidas
$cache_provincias = [];
$cache_deptos = [];
$contador_loc = 0;

foreach ($data['localidades'] as $item) {
  $nom_prov = trim($item['provincia']['nombre']);
  $nom_depto = trim($item['departamento']['nombre']);
  $nom_loc = trim($item['nombre']);

  // 1. GESTIÓN DE PROVINCIA (Nivel 1)
  $key_prov = mb_strtolower($nom_prov);
  if (!isset($cache_provincias[$key_prov])) {
    // Verificamos en la base de datos
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
      'vid' => $vid, 
      'name' => $nom_prov, 
      'parent' => 0
    ]);
    
    if (empty($terms)) {
      $term_prov = Term::create(['vid' => $vid, 'name' => $nom_prov, 'parent' => [0]]);
      $term_prov->save();
      $id_prov = $term_prov->id();
    } else {
      $id_prov = reset($terms)->id();
    }
    $cache_provincias[$key_prov] = $id_prov;
  }
  $id_prov = $cache_provincias[$key_prov];

  // 2. GESTIÓN DE DEPARTAMENTO (Nivel 2)
  $key_depto = $id_prov . '_' . mb_strtolower($nom_depto);
  if (!isset($cache_deptos[$key_depto])) {
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
      'vid' => $vid, 
      'name' => $nom_depto, 
      'parent' => $id_prov
    ]);

    if (empty($terms)) {
      $term_depto = Term::create(['vid' => $vid, 'name' => $nom_depto, 'parent' => [$id_prov]]);
      $term_depto->save();
      $id_depto = $term_depto->id();
    } else {
      $id_depto = reset($terms)->id();
    }
    $cache_deptos[$key_depto] = $id_depto;
  }
  $id_depto = $cache_deptos[$key_depto];

  // 3. GESTIÓN DE LOCALIDAD (Nivel 3)
  // Verificamos que no exista para evitar duplicados si ejecutás el script dos veces
  $existe_loc = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
    'vid' => $vid, 
    'name' => $nom_loc, 
    'parent' => $id_depto
  ]);

  if (empty($existe_loc)) {
    $term_loc = Term::create(['vid' => $vid, 'name' => $nom_loc, 'parent' => [$id_depto]]);
    $term_loc->save();
    $contador_loc++;
    
    // Imprimir feedback en la consola cada 100 inserciones
    if ($contador_loc % 100 == 0) {
      echo "Procesando... $contador_loc localidades creadas.\n";
    }
  }
}

echo "\n¡Importación finalizada con éxito!\n";
echo "Se insertaron $contador_loc localidades nuevas (con sus respectivas provincias y departamentos).\n";
