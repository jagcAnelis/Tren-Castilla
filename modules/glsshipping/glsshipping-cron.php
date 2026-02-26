<?php
include_once dirname(__FILE__, 3) . '/config/config.inc.php';
require_once dirname(__FILE__) . '/glsshipping.php';

if (class_exists('Glsshipping')) {
    $glsShipping = new Glsshipping();
    
    if (method_exists($glsShipping, 'actualizaEstadoEnviosGLS')) {
        $glsShipping->actualizaEstadoEnviosGLS();
        
        echo "Método actualizaEstadoEnviosGLS ejecutado correctamente.";
    } else {
        echo "Error: El método actualizaEstadoEnviosGLS no existe en la clase Glsshipping.";
    }
} else {
    echo "Error: La clase Glsshipping no está definida.";
}
?>
