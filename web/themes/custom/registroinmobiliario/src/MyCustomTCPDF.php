<?php

namespace Drupal\registro_inmobiliario;

use TCPDF;

/**
 * Clase personalizada de TCPDF para manejar el pie de página con número total.
 */
class MyCustomTCPDF extends TCPDF {

  /**
   * Sobrescribe el método Footer() para mostrar "Página X de Y".
   */
  public function Footer() {
    // Posición del pie: 15 mm desde el borde inferior
    $this->SetY(-15);
    // Configurar fuente
    $this->SetFont('helvetica', 'I', 8);
    // Color gris
    $this->SetTextColor(128);
    // Obtener número de página actual y total
    $current_page = $this->getAliasNumPage();
    $total_pages = $this->getAliasNbPages();
    // Escribir el texto centrado
    $text = 'Página ' . $current_page . ' de ' . $total_pages;
    $this->Cell(0, 10, $text, 0, 0, 'C');
  }

}
