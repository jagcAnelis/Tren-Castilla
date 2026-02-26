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

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.3.0 ------------------');

$query3 = "SELECT count(name) as c FROM " . CorreosOficialUtils::getPrefix() . "correos_oficial_configuration WHERE name='GDPR'";
$record3 = Db::getInstance()->getRow($query3);

CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- GDPR -- en la tabla CORREOS_OFICIAL_CONFIGURATION');

if (isset($record3['c']) && $record3['c'] == 0) {
    $module->installTab('AdminCorreosOficialNotifications', $module->l('Notifications', 'correosoficial'), 'AdminCorreosOficialCronProcess') &&
    $module->registerHook('actionCorreosAdminControllers') &&
    $module->registerHook('displayAdminAfterHeader') &&
    CorreosOficialUtils::writeInstallErrorLog('Se añade TAB en la tabla PS_TABS de PRESTASHOP con nombre -- AdminCorreosOficialNotifications --');

    $resultado = Db::getInstance()->insert('correos_oficial_configuration', ['name'  => 'GDPR', 'value' => 0, 'type'  => 'analitica']);

    if (!$resultado) {
        CorreosOficialUtils::writeInstallErrorLog('Error al insertar GDPR: ' . Db::getInstance()->getMsgError());
        return false;
    }

    $resultado = Db::getInstance()->insert('correos_oficial_configuration', ['name'  => 'betatester', 'value' => 0, 'type'  => 'analitica']);

    if (!$resultado) {
        CorreosOficialUtils::writeInstallErrorLog('Error al insertar betatester: ' . Db::getInstance()->getMsgError());
        return false;
    }

    $resultado = Db::getInstance()->insert('correos_oficial_configuration', ['name'  => 'Analitica_date', 'value' => date('Y-m-d H:i:s'), 'type'  => 'analitica']);
    
    if (!$resultado) {
        CorreosOficialUtils::writeInstallErrorLog('Error al insertar Analitica_date: ' . Db::getInstance()->getMsgError());
        return false;
    }
} else {
    CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- GDPR -- en la tabla CORREOS_OFICIAL_CONFIGURATION');
}


