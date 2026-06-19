<?php

namespace Drupal\webform_party_address\Element;

use Drupal\webform\Element\WebformCompositeBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Component\Utility\NestedArray;

/**
 * Provee un elemento compuesto para Domicilio de Partes.
 *
 * @FormElement("webform_party_address")
 */
class WebformPartyAddress extends WebformCompositeBase {

  public function getInfo() {
    return parent::getInfo() + [
      '#theme' => 'webform_composite_generic',
    ];
  }

  public static function getCompositeElements(array $element) {
    $elements = [];

    // --- BLOQUE TITULAR ---
    $elements['contenedor_titular'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['contenedor_titular']['tipo_titularidad'] = ['#type' => 'select', '#title' => t('Tipo de titularidad'), '#options' => 'tipo_titularidad', '#default_value' => 'dominio_pleno', '#required' => TRUE];
    $elements['contenedor_titular']['parte_indivisa'] = ['#type' => 'textfield', '#title' => t('Parte indivisa adjudicada'), '#description' => t('Ingrese la proporción en formato de fracción.'), '#placeholder' => 'Ej: 1/1, 1/3', '#required' => TRUE, '#pattern' => '^[1-9][0-9]*\/[1-9][0-9]*$', '#pattern_error' => t('El formato debe ser una fracción válida (Ej: 1/2 o 50/100).')];
    $elements['contenedor_titular']['tipo_persona'] = ['#type' => 'select', '#title' => t('Tipo de persona'), '#options' => 'tipo_persona', '#default_value' => 'persona_humana', '#required' => TRUE];

    // --- BLOQUES PERSONA HUMANA ---
    $elements['contenedor_persona_humana'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox', 'humana-field']]];
    $elements['contenedor_persona_humana']['nombre'] = ['#type' => 'textfield', '#title' => t('Nombre'), '#placeholder' => 'Como figura en el documento'];
    $elements['contenedor_persona_humana']['apellido'] = ['#type' => 'textfield', '#title' => t('Apellido')];
    $elements['contenedor_persona_humana']['tipo_de_documento'] = ['#type' => 'select', '#title' => t('Tipo de documento'), '#options' => 'tipo_documento', '#default_value' => 'dni'];

    $elements['contenedor_persona_humana02'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox', 'humana-field']]];
    $elements['contenedor_persona_humana02']['numero_documento'] = ['#type' => 'textfield', '#title' => t('Número de documento'), '#placeholder' => 'Sin puntos'];
    $elements['contenedor_persona_humana02']['cuil'] = ['#type' => 'textfield', '#title' => t('CUIT / CUIL'), '#placeholder' => 'Ej: 20-12345678-9', '#input_mask' => "'mask': '99-99999999-9'", '#pattern' => '^\d{2}-\d{8}-\d{1}$', '#pattern_error' => t('El formato ingresado es incorrecto. Faltan números.')];
    $elements['contenedor_persona_humana02']['estado_civil'] = ['#type' => 'select', '#title' => t('Estado civil'), '#options' => 'estado_civil', '#default_value' => 'soltero'];

    $elements['contenedor_persona_humana03'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox', 'humana-field', 'nupcias-field']]];
    $elements['contenedor_persona_humana03']['grado_nupcias'] = ['#type' => 'select', '#title' => t('Grado de nupcias'), '#options' => 'grado_nupcias', '#default_value' => '1ras'];
    $elements['contenedor_persona_humana03']['nombre_conyuge'] = ['#type' => 'textfield', '#title' => t('Nombre del cónyuge/ex-cónyuge')];
    $elements['contenedor_persona_humana03']['apellido_conyuge'] = ['#type' => 'textfield', '#title' => t('Apellido del cónyuge/ex-cónyuge')];

    // --- BLOQUE PERSONA JURIDICA ---
    $elements['contenedor_persona_juridica'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox', 'juridica-field']]];
    $elements['contenedor_persona_juridica']['razon_social'] = ['#type' => 'textfield', '#title' => t('Razón social'), '#placeholder' => 'Nombre completo de la entidad'];
    $elements['contenedor_persona_juridica']['cuit'] = ['#type' => 'textfield', '#title' => t('CUIT'), '#placeholder' => 'Ej: 20-12345678-9', '#input_mask' => "'mask': '99-99999999-9'", '#pattern' => '^\d{2}-\d{8}-\d{1}$', '#pattern_error' => t('El formato ingresado es incorrecto. Faltan números.')];
    $elements['contenedor_persona_juridica']['cdi'] = ['#type' => 'textfield', '#title' => t('CDI'), '#description' => t('Opcional. Clave de Identificación para quienes no poseen CUIT/CUIL.')];

    // --- BLOQUE UBICACIÓN GENERAL ---
    $elements['pais_de_residencia'] = ['#type' => 'select', '#title' => t('País de residencia'), '#options' => 'country_codes', '#default_value' => 'AR', '#required' => TRUE];

    // --- GRUPO ARGENTINA ---
    $elements['grupo_argentina'] = ['#type' => 'container', '#attributes' => ['class' => ['argentina-field']]];
    $elements['grupo_argentina']['contenedor_ubicacion'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_argentina']['contenedor_ubicacion']['provincia'] = ['#type' => 'select', '#title' => t('Provincia'), '#options' => []];
    $elements['grupo_argentina']['contenedor_ubicacion']['departamento'] = ['#type' => 'select', '#title' => t('Departamento / Partido / Comuna'), '#options' => []];
    $elements['grupo_argentina']['contenedor_ubicacion']['localidad'] = ['#type' => 'select', '#title' => t('Localidad'), '#options' => []];

    $elements['grupo_argentina']['contenedor_ubicacion_02'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_argentina']['contenedor_ubicacion_02']['codigo_postal'] = ['#type' => 'textfield', '#title' => t('Código Postal'), '#placeholder' => 'Ej: 4600', '#pattern' => '^\d{4}$', '#pattern_error' => t('Ingrese el código postal de 4 dígitos.')];
    $elements['grupo_argentina']['contenedor_ubicacion_02']['tipo_zona'] = ['#type' => 'select', '#title' => t('Tipo de zona'), '#options' => 'tipo_zona', '#default_value' => 'urbana'];

    $elements['grupo_argentina']['zona_urbana'] = ['#type' => 'container', '#attributes' => ['class' => ['urbana-field']]];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_01'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_01']['calle'] = ['#type' => 'textfield', '#title' => t('Calle'), '#placeholder' => 'Ej: San Martín'];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_01']['numero'] = ['#type' => 'textfield', '#title' => t('Número'), '#placeholder' => 'Ej: 123 o S/N'];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_01']['barrio_loteo'] = ['#type' => 'textfield', '#title' => t('Barrio / Loteo'), '#placeholder' => 'Ej: Los Perales, Alto Comedero'];
    $elements['grupo_argentina']['zona_urbana']['agregar_detalles_de_departamento_piso_o_bloque'] = ['#type' => 'checkbox', '#title' => t('Agregar detalles de departamento, piso o bloque')];

    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_02'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox', 'edificio-field']]];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_02']['piso'] = ['#type' => 'textfield', '#title' => t('Piso'), '#placeholder' => 'Ej: 1, PB, Entrepiso'];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_02']['departamento_unidad'] = ['#type' => 'textfield', '#title' => t('Departamento / Unidad'), '#placeholder' => 'Ej: A, 4, 3B'];
    $elements['grupo_argentina']['zona_urbana']['contenedor_zonaurbana_02']['bloque_monoblock'] = ['#type' => 'textfield', '#title' => t('Bloque / Monoblock'), '#placeholder' => 'Ej: Torre 2, Tira 4'];

    $elements['grupo_argentina']['zona_rural'] = ['#type' => 'container', '#attributes' => ['class' => ['rural-field']]];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_01'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_01']['ruta'] = ['#type' => 'textfield', '#title' => t('Ruta / Camino'), '#placeholder' => 'Ej: Ruta Nac 9, Camino Vecinal', '#description' => t('Si no aplica una ruta formal, indique el camino de acceso.')];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_01']['km'] = ['#type' => 'textfield', '#title' => t('Km / Altura'), '#placeholder' => 'Ej: 14 o S/N'];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_01']['paraje_finca'] = ['#type' => 'textfield', '#title' => t('Paraje / Finca'), '#placeholder' => 'Ej: Finca El Pongo, Termas de Reyes'];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_02'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_argentina']['zona_rural']['contenedor_zonarural_02']['referencias_adicionales'] = ['#type' => 'textarea', '#title' => t('Referencias adicionales'), '#placeholder' => 'Ej: A 500 metros de la escuela, tranquera verde...', '#description' => t('Cualquier referencia visual o geográfica que facilite la ubicación.')];

    // --- GRUPO EXTRANJERO ---
    $elements['grupo_extranjero'] = ['#type' => 'container', '#attributes' => ['class' => ['extranjero-field']]];
    $elements['grupo_extranjero']['contenedor_ubicacion_extranjera'] = ['#type' => 'container', '#attributes' => ['class' => ['webform-flexbox']]];
    $elements['grupo_extranjero']['contenedor_ubicacion_extranjera']['estado_provincia_region'] = ['#type' => 'textfield', '#title' => t('Estado / Provincia / Región')];
    $elements['grupo_extranjero']['contenedor_ubicacion_extranjera']['ciudad'] = ['#type' => 'textfield', '#title' => t('Ciudad')];
    $elements['grupo_extranjero']['direccion_completa'] = ['#type' => 'textarea', '#title' => t('Dirección completa'), '#placeholder' => 'Ej: 123 Main St, Apt 4B, ZIP 10001...', '#description' => t('Ingrese la calle, número, código postal y cualquier otro detalle relevante del domicilio.')];

    return $elements;
  }

public static function processWebformComposite(&$element, FormStateInterface $form_state, &$complete_form) {
    $element = parent::processWebformComposite($element, $form_state, $complete_form);
    
    // Inyectamos CSS y JS
    $element['#attached']['library'][] = 'webform_party_address/estilos_direccion';
    
    // 1. Asignamos la clase a la fila para que el JS la detecte, pero SIN envolverla en AJAX
    $element['#attributes']['class'][] = 'party-address-wrapper';

    // 2. AISLAMIENTO AJAX: Envolvemos ÚNICAMENTE la caja de las 3 ubicaciones
    $wrapper_id = $element['#id'] . '-ubicacion-ajax-wrapper';
    $element['grupo_argentina']['contenedor_ubicacion']['#prefix'] = '<div id="' . $wrapper_id . '">';
    $element['grupo_argentina']['contenedor_ubicacion']['#suffix'] = '</div>';

    $value = $element['#value'] ?? [];
    $prov = $value['provincia'] ?? '';
    $depto = $value['departamento'] ?? '';

    $trigger = $form_state->getTriggeringElement();
    if ($trigger && array_slice($trigger['#parents'], 0, count($element['#parents'])) === $element['#parents']) {
      $trigger_field = end($trigger['#parents']);
      $input = $form_state->getUserInput();

      if ($trigger_field === 'provincia') {
        $depto = '';
        NestedArray::setValue($input, array_merge($element['#parents'], ['departamento']), '');
        NestedArray::setValue($input, array_merge($element['#parents'], ['localidad']), '');
        $form_state->setUserInput($input);
      } elseif ($trigger_field === 'departamento') {
        NestedArray::setValue($input, array_merge($element['#parents'], ['localidad']), '');
        $form_state->setUserInput($input);
      }
    }

    $id_prov = $prov ? _webform_party_address_buscar_tid($prov, 0) : NULL;
    $id_depto = ($depto && $id_prov) ? _webform_party_address_buscar_tid($depto, $id_prov) : NULL;

    $element['grupo_argentina']['contenedor_ubicacion']['provincia']['#options'] = _webform_party_address_obtener_hijos_texto(0, '- Provincia -');
    $element['grupo_argentina']['contenedor_ubicacion']['departamento']['#options'] = $id_prov ? _webform_party_address_obtener_hijos_texto($id_prov, '- Depto -') : ['' => '- Seleccione -'];
    $element['grupo_argentina']['contenedor_ubicacion']['localidad']['#options'] = $id_depto ? _webform_party_address_obtener_hijos_texto($id_depto, '- Localidad -') : ['' => '- Seleccione -'];

    $ajax_settings = [
      'callback' => [get_called_class(), 'ajaxRefresh'],
      'wrapper' => $wrapper_id,
      'event' => 'change',
      'progress' => ['type' => 'throbber', 'message' => ''],
    ];

    // Asignamos el AJAX
    $element['grupo_argentina']['contenedor_ubicacion']['provincia']['#ajax'] = $ajax_settings;
    $element['grupo_argentina']['contenedor_ubicacion']['departamento']['#ajax'] = $ajax_settings;

    return $element;
  }

  public static function ajaxRefresh(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    // 3. Subimos solo 1 nivel (desde 'provincia' hasta 'contenedor_ubicacion')
    $element_parents = array_slice($trigger['#array_parents'], 0, -1);
    return NestedArray::getValue($form, $element_parents);
  }
}
