/**
 * @file
 * JavaScript para elemento webform_party_address
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.partyAddress = {
    attach: function (context, settings) {
      once('party-address-init', '.js-webform-type-webform-party-address', context).forEach(function (element) {
        var $wrapper = $(element);
        
        // Inicialización
        setTimeout(function() { initializeRow($wrapper); }, 100);
        
        // Listeners
        $wrapper.on('change', 'select[name$="[tipo_persona]"]', function () { updatePersona(getRow($(this))); });
        $wrapper.on('change', 'select[name$="[estado_civil]"]', function () { updatePersona(getRow($(this))); });
        $wrapper.on('change', 'select[name$="[pais_de_residencia]"]', function () { updateGeo(getRow($(this))); });
        $wrapper.on('change', 'select[name$="[tipo_zona]"]', function () { updateGeo(getRow($(this))); });
        $wrapper.on('change', 'input[type="checkbox"][name$="[agregar_detalles_de_departamento_piso_o_bloque]"]', function () { updateGeo(getRow($(this))); });
        
        // Observador para filas nuevas
        var observer = new MutationObserver(function (mutations) {
          var shouldInit = false;
          mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
              if (node.nodeType === 1 && ($(node).hasClass('party-address-wrapper') || $(node).find('.party-address-wrapper').length)) {
                shouldInit = true;
              }
            });
          });
          if (shouldInit) {
            setTimeout(function() { initializeRow($wrapper); }, 200);
          }
        });
        
        observer.observe(element, { childList: true, subtree: true });
      });

      function getRow($element) {
        var $row = $element.closest('.party-address-wrapper');
        return $row.length ? $row : $element.closest('.js-webform-type-webform-party-address');
      }

      function initializeRow($wrapper) {
        var $rows = $wrapper.find('.party-address-wrapper');
        if ($rows.length) {
          $rows.each(function() {
            applyDefaults($(this));
            updatePersona($(this));
            updateGeo($(this));
          });
        } else {
          applyDefaults($wrapper);
          updatePersona($wrapper);
          updateGeo($wrapper);
        }
      }

      // LA NUEVA FUNCIÓN: INYECTA LOS VALORES POR DEFECTO
      function applyDefaults($row) {
        var defaults = {
          'tipo_titularidad': 'dominio_pleno',
          'tipo_persona': 'persona_humana',
          'tipo_de_documento': 'dni',
          'estado_civil': 'soltero',
          'pais_de_residencia': 'AR',
          'tipo_zona': 'urbana'
        };
        
        $.each(defaults, function(key, value) {
          var $field = $row.find('[name$="[' + key + ']"]');
          if ($field.length) {
            var currentVal = $field.val();
            // Si el campo está vacío o es un "_none" (Cargando opciones), inyectamos el valor
            if (!currentVal || currentVal === '' || currentVal === '_none') {
              $field.val(value);
            }
          }
        });
      }
    
      function updatePersona($row) {
        var tipoPersona = $row.find('select[name$="[tipo_persona]"]').val();
        var estadoCivil = $row.find('select[name$="[estado_civil]"]').val();

        if (tipoPersona === 'persona_humana') {
          // Agregados: tipo_de_documento y estado_civil
          showField($row, 'humana-field', ['nombre', 'apellido', 'tipo_de_documento', 'numero_documento', 'cuil', 'estado_civil']);
          hideField($row, 'juridica-field');
          
          if (estadoCivil !== 'soltero') {
            // Agregado: grado_nupcias
            showField($row, 'nupcias-field', ['grado_nupcias', 'nombre_conyuge', 'apellido_conyuge']);
          } else {
            hideField($row, 'nupcias-field');
          }
        } else {
          showField($row, 'juridica-field', ['razon_social', 'cuit']); // CDI no es requerido según tu YAML
          hideField($row, 'humana-field');
          hideField($row, 'nupcias-field');
        }
      }


      function updateGeo($row) {
        var pais = $row.find('select[name$="[pais_de_residencia]"]').val();
        var zona = $row.find('select[name$="[tipo_zona]"]').val();
        var edificio = $row.find('input[type="checkbox"][name$="[agregar_detalles_de_departamento_piso_o_bloque]"]').is(':checked');

        if (pais === 'AR') {
          showField($row, 'argentina-field', ['provincia', 'departamento', 'localidad', 'codigo_postal']);
          hideField($row, 'extranjero-field');

          if (zona === 'urbana') {
            showField($row, 'urbana-field', ['calle', 'numero', 'barrio_loteo']);
            hideField($row, 'rural-field');
            if (edificio) {
              showField($row, 'edificio-field', []);
            } else {
              hideField($row, 'edificio-field');
            }
          } else {
            showField($row, 'rural-field', ['ruta', 'km']);
            hideField($row, 'urbana-field');
            hideField($row, 'edificio-field');
          }
        } else {
          showField($row, 'extranjero-field', ['estado_provincia_region', 'ciudad', 'direccion_completa']);
          hideField($row, 'argentina-field');
          hideField($row, 'urbana-field');
          hideField($row, 'rural-field');
          hideField($row, 'edificio-field');
        }
      }

      function showField($row, cssClass, requiredNames) {
        requiredNames = requiredNames || [];
        $row.find('.' + cssClass).show().css({'display': '', 'visibility': 'visible'});
        
        requiredNames.forEach(function(name) {
          var $input = $row.find('[name$="[' + name + ']"]');
          $input.prop('required', true).attr('required', 'required');
        });
      }

      function hideField($row, cssClass) {
        var $target = $row.find('.' + cssClass);
        $target.hide().attr('style', 'display: none !important');
        
        $target.find('input, select:not([name$="[estado_civil]"]):not([name$="[grado_nupcias]"]), textarea').prop('required', false).removeAttr('required').val('');
        $target.find('input[type="checkbox"]').prop('checked', false);
      }
    }
  };

})(jQuery, Drupal, once);
