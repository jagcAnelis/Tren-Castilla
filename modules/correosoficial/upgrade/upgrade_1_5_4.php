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

	CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.5.4 ------------------');

	// añadimos campo manifest_date en wp_correos_oficial_orders
	$tableOrders = CorreosOficialUtils::getPrefix() . "correos_oficial_orders";
	$field = "manifest_date";

	$checkField = Db::getInstance()->executeS(
		"SHOW COLUMNS FROM $tableOrders WHERE FIELD = '". $field ."';"
	);

	CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- manifest_date -- en la tabla CORREOS_OFICIAL_ORDERS');

	if (!$checkField) {
		$result = Db::getInstance()->execute(
			"ALTER TABLE $tableOrders ADD COLUMN `$field` datetime DEFAULT NULL"
		);
		if (!$result) {
			CorreosOficialUtils::writeInstallErrorLog("Error al añadir la columna `$field` en la tabla $tableOrders: " . Db::getInstance()->getMsgError());
			return false;
		}
	} else {
		CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- manifest_date -- en la tabla CORREOS_OFICIAL_ORDERS');
	}
