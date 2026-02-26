/**
 * Vertical Menu Scroll Override
 * Añade scroll al menú vertical cuando no cabe en pantalla
 */
(function($) {
  'use strict';

  $(document).ready(function() {
    var $verticalMenu = $('.cbp-vertical-on-top #cbp-hrmenu1-ul');
    if ($verticalMenu.length > 0) {
      // El CSS ya tiene el overflow-y: auto, solo necesitamos asegurar que funcione
      // No hacemos nada más, el CSS se encarga del scroll
    }
  });

})(jQuery);
