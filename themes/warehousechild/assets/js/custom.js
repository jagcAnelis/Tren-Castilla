/*
 * Custom code goes here.
 * A template should always ship with an empty custom.js
 */

(function($) {
  'use strict';

  /**
   * Vertical Menu Scroll and Positioning Fix
   * Ajusta la posición del submenú vertical para que se despliegue hacia arriba
   * cuando las últimas opciones se salen de la pantalla
   */
  function adjustVerticalMenuPosition() {
    var $verticalMenu = $('.cbp-vertical-on-top');
    if ($verticalMenu.length === 0) {
      return;
    }

    var $menuItems = $verticalMenu.find('.cbp-hrmenu-tab');
    
    $menuItems.each(function() {
      var $item = $(this);
      var $submenu = $item.find('.cbp-hrsub-wrapper');
      
      if ($submenu.length === 0 || !$item.hasClass('cbp-hropen')) {
        return;
      }

      // Obtener posiciones
      var itemOffset = $item.offset();
      var submenuHeight = $submenu.outerHeight();
      var windowHeight = $(window).height();
      var scrollTop = $(window).scrollTop();
      
      // Calcular posición del submenú
      var submenuTop = itemOffset.top - scrollTop;
      var submenuBottom = submenuTop + submenuHeight;
      
      // Si el submenú se sale por abajo, ajustar hacia arriba
      if (submenuBottom > windowHeight) {
        var newTop = windowHeight - submenuHeight - 10; // 10px de margen
        var itemTop = itemOffset.top - scrollTop;
        var adjustment = newTop - itemTop;
        
        // Solo ajustar si el nuevo top es menor que el top del item
        if (adjustment < 0) {
          $submenu.css({
            'margin-top': adjustment + 'px',
            'max-height': (windowHeight - newTop - 20) + 'px'
          });
        } else {
          $submenu.css({
            'margin-top': '',
            'max-height': ''
          });
        }
      } else {
        // Resetear si ya no se sale
        $submenu.css({
          'margin-top': '',
          'max-height': ''
        });
      }
    });
  }

  // Esperar a que el módulo del menú se inicialice completamente
  $(document).ready(function() {
    // Esperar a que el módulo del menú se haya inicializado
    setTimeout(function() {
      var $verticalMenu = $('.cbp-vertical-on-top');
      if ($verticalMenu.length > 0) {
        // Ajustar posición inicial
        adjustVerticalMenuPosition();
        
        // Usar MutationObserver para detectar cambios de clase (cuando se abre/cierra un submenú)
        var observer = new MutationObserver(function(mutations) {
          mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
              // Pequeño delay para que el submenú se renderice completamente
              setTimeout(adjustVerticalMenuPosition, 100);
            }
          });
        });

        // Observar cada item del menú para cambios de clase
        $verticalMenu.find('.cbp-hrmenu-tab').each(function() {
          observer.observe(this, {
            attributes: true,
            attributeFilter: ['class']
          });
        });

        // Ajustar en scroll y resize
        $(window).on('scroll resize', function() {
          setTimeout(adjustVerticalMenuPosition, 50);
        });
      }
    }, 500);
  });

  // Ajustar también cuando se carga completamente la página
  $(window).on('load', function() {
    setTimeout(adjustVerticalMenuPosition, 500);
  });

})(jQuery);
