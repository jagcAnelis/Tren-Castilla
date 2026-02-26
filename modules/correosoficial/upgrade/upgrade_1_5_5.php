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

    CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.5.5 ------------------');

    $tableOrders = CorreosOficialUtils::getPrefix() . "correos_oficial_saved_orders";
    $field = "weight";

    $checkField = Db::getInstance()->executeS(
        'SHOW COLUMNS FROM `' . pSQL($tableOrders) . '` WHERE Field = \'' . pSQL($field) . '\''
    );

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- weight -- en la tabla CORREOS_OFICIAL_ORDERS');

    if (!$checkField) {
        $sql = 'ALTER TABLE `' . pSQL($tableOrders) . '` ADD `' . pSQL($field) . '` FLOAT NULL DEFAULT 0';
        if (!Db::getInstance()->execute($sql)) {
            CorreosOficialUtils::writeInstallErrorLog('Error al añadir el campo: ' . Db::getInstance()->getMsgError());
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- weight -- en la tabla CORREOS_OFICIAL_ORDERS');
    }



