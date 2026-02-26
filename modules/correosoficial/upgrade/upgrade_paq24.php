<?php
/**
 * This program is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software Foundation,
 * either version 3 of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see https://www.gnu.org/licenses/.
 */

require_once dirname(__FILE__) . './../vendor/ecommerce_common_lib/CorreosOficialUtils.php';

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE Paq 24 ------------------');

$query2 = "SELECT count(name) as c FROM " . CorreosOficialUtils::getPrefix() . "correos_oficial_products WHERE codigoProducto='44'";
$record2 = Db::getInstance()->getRow($query2);

CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- codigoProducto = 44 -- en la tabla CORREOS_OFICIAL_PRODUCTS');

if (isset($record2['c']) && $record2['c'] == 0) {
    CorreosOficialUtils::writeInstallErrorLog('Se ejecuta la consulta para añadir el paquete 24 a la tabla CORREOS_OFICIAL_PRODUCTS');
    
    $resultado = Db::getInstance()->insert(
        'correos_oficial_products',
        [
            'id' => '25',
            'name' => 'Paq 24 Oficina Elegida',
            'active' => 0,
            'delay' => 'Envíos con Correos OFICIAL',
            'company' => 'CEX',
            'url' => 'https://s.correosexpress.com/c?n=@',
            'codigoProducto' => '44',
            'id_carrier' => '0',
            'product_type' => 'office',
            'max_packages' => '99'
        ]
    );
    
    if ($resultado === false) {
        CorreosOficialUtils::writeInstallErrorLog('Error al insertar el paquete 24.');
        CorreosOficialUtils::writeInstallErrorLog('Detalle del error: ' . Db::getInstance()->getMsgError());
        return false;
    }
}

CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el paquete 24 a la tabla CORREOS_OFICIAL_PRODUCTS');
