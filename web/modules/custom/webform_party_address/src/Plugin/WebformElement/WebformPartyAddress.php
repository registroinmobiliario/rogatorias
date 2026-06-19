<?php

namespace Drupal\webform_party_address\Plugin\WebformElement;

use Drupal\webform\Plugin\WebformElement\WebformCompositeBase;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Provee el elemento para la interfaz UI.
 *
 * @WebformElement(
 * id = "webform_party_address",
 * label = @Translation("Domicilio de Partes (Registro)"),
 * description = @Translation("Recopila información detallada del titular y su ubicación."),
 * category = @Translation("Geografía"),
 * multiline = TRUE,
 * composite = TRUE,
 * states_wrapper = TRUE,
 * )
 */
class WebformPartyAddress extends WebformCompositeBase {

  protected function formatHtmlItem(array $element, WebformSubmissionInterface $webform_submission, array $options = []) {
    $value = $this->getValue($element, $webform_submission, $options);
    
    // Tabla maestra usando atributos HTML nativos (100% compatible con TCPDF)
    $html = '<table cellpadding="6" cellspacing="0" border="1" bordercolor="#999999" width="100%" style="font-family: Helvetica, Arial, sans-serif; font-size: 10pt; margin-bottom: 10px;">';
    
    // Fila de Encabezado Principal del Bloque
    $html .= '<tr bgcolor="#333333"><td colspan="2" align="center" style="color: #ffffff; font-weight: bold; font-size: 11pt;">DATOS DEL TITULAR Y UBICACIÓN</td></tr>';

    $datos = [];
    $datos['Tipo de Titularidad'] = $value['tipo_titularidad'] ?? '';
    $datos['Parte Indivisa'] = $value['parte_indivisa'] ?? '';
    
    $tipo_persona = $value['tipo_persona'] ?? '';
    $datos['Tipo de Persona'] = $tipo_persona === 'persona_humana' ? 'Persona Humana' : 'Persona Jurídica';
    
    if ($tipo_persona === 'persona_humana') {
      $datos['Nombre Completo'] = trim(($value['nombre'] ?? '') . ' ' . ($value['apellido'] ?? ''));
      $datos['Documento'] = strtoupper($value['tipo_de_documento'] ?? '') . ' ' . ($value['numero_documento'] ?? '');
      $datos['CUIL'] = $value['cuil'] ?? '';
      $datos['Estado Civil'] = ucfirst($value['estado_civil'] ?? '');
      if (($value['estado_civil'] ?? '') !== 'soltero') {
        $datos['Cónyuge'] = trim(($value['nombre_conyuge'] ?? '') . ' ' . ($value['apellido_conyuge'] ?? '')) . ' (' . ($value['grado_nupcias'] ?? '') . ' nupcias)';
      }
    } else {
      $datos['Razón Social'] = $value['razon_social'] ?? '';
      $datos['CUIT'] = $value['cuit'] ?? '';
      if (!empty($value['cdi'])) $datos['CDI'] = $value['cdi'];
    }
    
    $pais = $value['pais_de_residencia'] ?? 'AR';
    if ($pais === 'AR') {
      $datos['Ubicación (AR)'] = ($value['localidad'] ?? '') . ', ' . ($value['departamento'] ?? '') . ', ' . ($value['provincia'] ?? '');
      $datos['Código Postal'] = $value['codigo_postal'] ?? '';
      $zona = $value['tipo_zona'] ?? '';
      $datos['Zona'] = ucfirst($zona);
      
      if ($zona === 'urbana') {
        $direccion = ($value['calle'] ?? '') . ' ' . ($value['numero'] ?? '');
        if (!empty($value['barrio_loteo'])) $direccion .= ' - B° ' . $value['barrio_loteo'];
        $datos['Dirección'] = $direccion;
        if (!empty($value['agregar_detalles_de_departamento_piso_o_bloque'])) {
           $detalles = [];
           if (!empty($value['piso'])) $detalles[] = 'Piso: ' . $value['piso'];
           if (!empty($value['departamento_unidad'])) $detalles[] = 'Dpto: ' . $value['departamento_unidad'];
           if (!empty($value['bloque_monoblock'])) $detalles[] = 'Bloque: ' . $value['bloque_monoblock'];
           if (!empty($detalles)) $datos['Detalles Edificio'] = implode(' | ', $detalles);
        }
      } else {
        $datos['Ruta/Camino'] = ($value['ruta'] ?? '') . ' Km ' . ($value['km'] ?? '');
        if (!empty($value['paraje_finca'])) $datos['Paraje/Finca'] = $value['paraje_finca'];
        if (!empty($value['referencias_adicionales'])) $datos['Referencias'] = $value['referencias_adicionales'];
      }
    } else {
      $datos['País'] = $pais;
      $datos['Región/Ciudad'] = ($value['ciudad'] ?? '') . ', ' . ($value['estado_provincia_region'] ?? '');
      $datos['Dirección'] = $value['direccion_completa'] ?? '';
    }

    $row_count = 0;
    foreach ($datos as $label => $val) {
      if (!empty($val)) {
        // Atributo bgcolor puro para garantizar que TCPDF pinte el fondo
        $bg_row = ($row_count % 2 == 0) ? '#ffffff' : '#f4f4f4'; 
        
        $html .= '<tr bgcolor="' . $bg_row . '">';
        $html .= '<td width="35%" bgcolor="#e0e0e0" style="font-weight: bold;">' . $label . '</td>';
        $html .= '<td width="65%">' . $val . '</td>';
        $html .= '</tr>';
        $row_count++;
      }
    }
    
    $html .= '</table><br/>';
    return ['#markup' => $html];
  }

  protected function formatTextItem(array $element, WebformSubmissionInterface $webform_submission, array $options = []) {
    $value = $this->getValue($element, $webform_submission, $options);
    $nombre = (($value['tipo_persona'] ?? '') === 'persona_humana') ? trim(($value['nombre'] ?? '') . ' ' . ($value['apellido'] ?? '')) : ($value['razon_social'] ?? '');
    return $nombre . ' - ' . ($value['parte_indivisa'] ?? '');
  }

}
