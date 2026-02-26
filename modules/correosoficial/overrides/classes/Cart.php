<?php

require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialCheckout.php';

class Cart extends CartCore
{
    public function getDeliveryOptionList(Country $default_country = null, $flush = false)
    {
        // Llamamos al método original y guardamos el resultado
        $delivery_option_list = parent::getDeliveryOptionList($default_country, $flush);

        // Aplicamos reglas de carrito para transportistas
        CorreosOficialCheckout::filterCheckoutCarriers($this, $delivery_option_list);

        // Actualizamos el caché interno, si es necesario
        static::$cacheDeliveryOptionList[$this->id] = $delivery_option_list;

        return $delivery_option_list;
    }

}
// Fin de la clase CartOverride
