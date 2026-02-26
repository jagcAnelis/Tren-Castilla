<?php
/**
 * Upgrade script para migrar de correos_oficial_configuration a ps_configuration
 * Este archivo debe ejecutarse en las actualizaciones del módulo
 */

use CorreosOficial\Models\CorreosOficialConfig;

if (! defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . './../vendor/ecommerce_common_lib/CorreosOficialUtils.php';
// require_once dirname(__FILE__) . '/migrate_config.php';

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v2.3.0 ------------------');

// Añadimos configuraciones en la tabla de configuración del módulo
$id_shop = (int) Context::getContext()->shop->id;
CorreosOficialUtils::writeInstallErrorLog('Añadiendo configuraciones en la tabla de configuración del módulo');


$newConfigs = [
    'ActivateSGA' => '',
    'SGAOwner' => '',
    'SGACustomer' => '',
    'SGAStore' => '',
    'SGAProcessStatus' => '',
    'SGAUpdateStock' => '',
    'SGAOrderUpdateStock' => '',
    'SGAOrderStatusTracking' => '',
    'SGAOrderStatusTrackingDays' => '20',
    'SGAOrderStatusTrackingPE' => '',
    'SGAOrderStatusTrackingEX' => '4',
    'SGAOrderStatusTrackingError' => '',
    'SGAOrderStatusTrackingCronInterval' => '4',
    'SGAOrderStatusTrackingCronLastExecutionTime' => '1970-01-01 00:00:00',
    'SGAStockCronInterval' => '12',
    'SGAStockCronLastExecutionTime' => '1970-01-01 00:00:00'
];

foreach ($newConfigs as $name => $defaultValue) {
    if (!CorreosOficialConfig::getValueByName($name)) {
        CorreosOficialConfig::setValueByName($name, $defaultValue);
        CorreosOficialUtils::writeInstallErrorLog("Configuración '$name' añadida con valor por defecto: '$defaultValue'");
    } else {
        CorreosOficialUtils::writeInstallErrorLog("La configuración '$name' ya existe, no se ha modificado.");
    }
}

// Añadimos tab oculto para el SGA AdminCorreosOficialSGAProcessController
if (! Tab::getIdFromClassName('AdminCorreosOficialSGAProcess')) {
    $tab             = new Tab();
    $tab->class_name = 'AdminCorreosOficialSGAProcess';
    $tab->name       = array_fill_keys(Language::getIDs(), 'SGA Process');
    $tab->module     = 'correosoficial';
    $tab->id_parent  = Tab::getIdFromClassName('AdminParentShipping');
    $tab->active     = false; // Mantenerlo oculto
    $tab->add();
    CorreosOficialUtils::writeInstallErrorLog('Tab AdminCorreosOficialSGAProcess creada correctamente.');
} else {
    CorreosOficialUtils::writeInstallErrorLog('La tab AdminCorreosOficialSGAProcess ya existe, no se ha modificado.');
}

// Creamos si no existe la tabla de logs de pedidos SGA
if (! Db::getInstance()->execute('
    CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'correos_oficial_sga_orders_log` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` INT UNSIGNED NOT NULL,
        `order_ref` VARCHAR(100) NOT NULL,
        `timestamp` DATETIME NOT NULL,
        `action` VARCHAR(30) NOT NULL,
        `message` VARCHAR(250) NOT NULL,    
        `info` TEXT NULL,
        `url` VARCHAR(500) NULL,
        PRIMARY KEY (`id`),
        INDEX `order_id` (`order_id`),
        INDEX `order_ref` (`order_ref`),
        INDEX `timestamp` (`timestamp`),
        INDEX `action` (`action`)
    ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
')) {
    CorreosOficialUtils::writeInstallErrorLog('Error al crear la tabla correos_oficial_sga_orders_log: ' . Db::getInstance()->getMsgError());
} else {
    CorreosOficialUtils::writeInstallErrorLog('Tabla correos_oficial_sga_orders_log creada correctamente.');
}

// Creamos si no existe la tabla de estados de pedidos SGA
if (! Db::getInstance()->execute("
    CREATE TABLE IF NOT EXISTS `" . _DB_PREFIX_ . "correos_oficial_sga_orders_status` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` INT UNSIGNED NOT NULL,
        `status` VARCHAR(100) NOT NULL,
        `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `shipping_number` VARCHAR(255) DEFAULT '',
        PRIMARY KEY (`id`),
        UNIQUE KEY `order_id` (`order_id`)
    ) ENGINE=" . _MYSQL_ENGINE_ . " DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
")) {
    CorreosOficialUtils::writeInstallErrorLog('Error al crear la tabla correos_oficial_sga_orders_status: ' . Db::getInstance()->getMsgError());
} else {
    CorreosOficialUtils::writeInstallErrorLog('Tabla correos_oficial_sga_orders_status creada correctamente.');
}

if (! Hook::isModuleRegisteredOnHook($module, 'actionOrderStatusUpdate', $id_shop)) {
    // Registramos el hook actionOrderHistoryAddAfter
    $module->registerHook('actionOrderStatusUpdate');

    CorreosOficialUtils::writeInstallErrorLog('El hook actionOrderStatusUpdate se ha registrado correctamente para el módulo');
} else {
    CorreosOficialUtils::writeInstallErrorLog('El hook actionOrderStatusUpdate ya está registrado');
}

if (! Hook::isModuleRegisteredOnHook($module, 'displayOrderConfirmation', $id_shop)) {
    // Registramos el hook displayOrderConfirmation
    $module->registerHook('displayOrderConfirmation');

    CorreosOficialUtils::writeInstallErrorLog('El hook displayOrderConfirmation se ha registrado correctamente para el módulo');
} else {
    CorreosOficialUtils::writeInstallErrorLog('El hook displayOrderConfirmation ya está registrado');
}

// Borrado de cache
// Limpiar todo el caché (incluye hooks, módulos, overrides…)
CorreosOficialUtils::writeInstallErrorLog('Borrado de cache');
Cache::clean('');
