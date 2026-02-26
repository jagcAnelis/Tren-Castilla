<?php
/**
 * Este programa es software libre: puedes redistribuirlo y/o modificarlo bajo los
 * términos de la Licencia Pública General de GNU según lo publicado por la
 * Free Software Foundation, ya sea la versión 3 de la Licencia, o (a tu elección)
 * cualquier versión posterior.
 *
 * Este programa se distribuye con la esperanza de que sea útil, pero SIN NINGUNA GARANTÍA;
 * sin siquiera la garantía implícita de COMERCIABILIDAD o ADECUACIÓN A UN PROPÓSITO PARTICULAR.
 * Consulta la Licencia Pública General de GNU para más detalles.
 *
 * Deberías haber recibido una copia de la Licencia Pública General de GNU junto con este programa.
 * Si no, consulta https://www.gnu.org/licenses/.
 */
require_once dirname(__FILE__) . './../vendor/ecommerce_common_lib/CorreosOficialUtils.php';
require_once dirname(__FILE__) . './../controllers/admin/AdminCorreosOficialDownloadPdfController.php';

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v2.0.0 ------------------');

$table_codes = _DB_PREFIX_ . 'correos_oficial_codes';
$table_products = _DB_PREFIX_ . 'correos_oficial_products';

try {

    $columnas = $db->executeS("SHOW COLUMNS FROM `$table_codes` LIKE 'CorreosClientID'");
    $existeCorreosClientID = !empty($columnas);

    $columnas = $db->executeS("SHOW COLUMNS FROM `$table_codes` LIKE 'CorreosSecretID'");
    $existeCorreosSecretID = !empty($columnas);
    
    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existen los campos -- CorreosClientID y CorreosSecretID -- en la tabla CORREOS_OFICIAL_CODES');

    // Agregar las columnas si no existen
    if ( ! $existeCorreosClientID ) {
        $db->execute("ALTER TABLE " . $tableCodes . " ADD CorreosClientID varchar(50) NOT NULL;");
        CorreosOficialUtils::writeInstallErrorLog('Se ha añadido correctamente la columna CorreosClientID en la tabla CORREOS_OFICIAL_CODES');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- CorreosClientID -- en la tabla CORREOS_OFICIAL_CODES');
    }

    if ( ! $existeCorreosSecretID ) {
        $db->execute("ALTER TABLE " . $tableCodes . " ADD CorreosSecretID varchar(255) NOT NULL;");
        CorreosOficialUtils::writeInstallErrorLog('Se ha añadido correctamente la columna CorreosSecretID en la tabla CORREOS_OFICIAL_CODES');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- CorreosSecretID -- en la tabla CORREOS_OFICIAL_CODES');
    }

    // Amplicar longitud de customer_code
    $db->execute('ALTER TABLE ' . $table_codes . ' CHANGE `customer_code` `customer_code` VARCHAR(100) NOT NULL');
    CorreosOficialUtils::writeInstallErrorLog('Se ha ampliado correctamente la logitud del campo: "customer_code" de la tabla CORREOS_OFICIAL_CODES');

    // Comprobar si existen las columnas nuevas en la tabla products
    $columnas = $db->executeS("SHOW COLUMNS FROM `$table_products` LIKE 'code'");
    $existeCode = !empty($columnas);

    $columnas = $db->executeS("SHOW COLUMNS FROM `$table_products` LIKE 'mode'");
    $existeMode = !empty($columnas);

    $columnas = $db->executeS("SHOW COLUMNS FROM `$table_products` LIKE 'max_weight'");
    $existeMaxWeight = !empty($columnas);

    if ( ! $existeMaxWeight ) {
        $db->execute("ALTER TABLE " . $table_products . " ADD max_weight INT(11) NULL AFTER max_packages;");
        CorreosOficialUtils::writeInstallErrorLog('Se ha añadido correctamente la columna max_weight en la tabla CORREOS_OFICIAL_PRODUCTS');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- max_weight -- en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    // Actualización de valores max_weight
    $weights = [
        [1, 40], [2, 40], [3, 40], [4, 40], [5, 40],
        [6, 40], [7, 40], [8, 40], [9, 40], [10, 40],
        [11, 40], [12, 40], [13, 40], [14, 40], [15, 30],
        [16, 30], [17, 30], [18, 30], [19, 30], [20, 30],
        [21, 2],  [22, 30], [23, 30], [24, 2],  [25, 30],
        [26, 2],  [27, 2]
    ];

    foreach ($weights as [$id, $weight]) {
        Db::getInstance()->update(
            'correos_oficial_products',
            ['max_weight' => (int)$weight],
            'id = ' . (int)$id
        );
    }

    CorreosOficialUtils::writeInstallErrorLog('Se han añadido los valores de max_weight para cada producto.');

    // Agregar las columnas si no existen
    if ( ! $existeCode ) {
        $db->execute("ALTER TABLE " . $table_products . " ADD code VARCHAR(10) NULL AFTER id;");
        CorreosOficialUtils::writeInstallErrorLog('Se ha añadido correctamente la columna code en la tabla CORREOS_OFICIAL_PRODUCTS');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- code -- en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    if ( ! $existeMode ) {
        $db->execute("ALTER TABLE " . $table_products . " ADD mode VARCHAR(10) NULL AFTER code;");
        
        CorreosOficialUtils::writeInstallErrorLog('Se ha añadido correctamente la columna Mode en la tabla CORREOS_OFICIAL_PRODUCTS');
    
        // Actualización de códigos:
        $newData = [
            [15, 'PADXA', 'DOUAOF'],
            [16, 'PADXA', 'OFUAOF'],
            [17, 'PADXA', 'CIUAOF'],
            [18, 'PAFXB', 'DOUAOF'],
            [19, 'PAFXB', 'OFUAOF'],
            [20, 'PAFXB', 'CIUAOF'],
            [21, 'PAGXC', 'BUUAOF'],
            [22, 'PAAXH', 'DOUAOF'],
            [23, 'PAAXI', 'DOUAOF'],
            [24, 'PAGXJ', 'BUUAOF'],
            [26, 'POAXAC', 'EXPORT'],
            [27, 'PAAXK', 'DOUAOF'],
        ];

        foreach ($newData as [$id, $code, $mode]) {
            Db::getInstance()->update(
                'correos_oficial_products',
                [
                    'code' => pSQL($code),
                    'mode' => pSQL($mode),
                ],
                'id = ' . (int)$id
            );
        }

        CorreosOficialUtils::writeInstallErrorLog('Se han añadido correctamente los valores para "Code" y "Mode" en CORREOS_OFICIAL_PRODUCTS');
    
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- Mode -- en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    // comprobamos que no existe el tab
    if (!Tab::getIdFromClassName('AdminCorreosOficialDownloadPdf')) {
        // Instalamos el tab AdminCorreosOficialDownloadPdf
        $tab = new Tab();
        $tab->class_name = 'AdminCorreosOficialDownloadPdf';
        $tab->module = 'correosoficial';
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = 'Download PDF';
        }
        $tab->id_parent = (int)Tab::getIdFromClassName('AdminParentModules');
        if (!$tab->save()) {
            throw new PrestaShopException('Error installing AdminCorreosOficialDownloadPdf tab');
        }
        CorreosOficialUtils::writeInstallErrorLog('Se ha instalado correctamente el controlador AdminCorreosOficialDownloadPdfController');  
    }else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario instalar el controlador AdminCorreosOficialDownloadPdfController');
    }

    // comprobamos si en la tabla correos_oficial_products existe el id 28 para Distribución Internacional Light
    $id28Exists = Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . $table_products . ' WHERE id = 28');
        
    if (!$id28Exists) {
        // Insertamos el producto de Distribución Internacional Light
        $db->insert(
            'correos_oficial_products',
            [
                'id'             => 28,
                'code'           => 'LQBUTOOF',
                'mode'           => 'BUUAOF',
                'name'           => 'Distribución Internacional Light',
                'delay'          => 'Envíos con Correos OFICIAL',
                'company'        => 'Correos',
                'url'            => 'https://www.correos.es/es/es/herramientas/localizador/envios/detalle?tracking-number=@',
                'codigoProducto' => 'S0361',
                'id_carrier'     => 0,
                'product_type'   => 'international',
                'max_packages'   => 1,
                'max_weight'     => 2
            ]
        );
        CorreosOficialUtils::writeInstallErrorLog('Se ha insertado correctamente el producto de Distribución Internacional Light en la tabla CORREOS_OFICIAL_PRODUCTS');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario insertar el producto de Distribución Internacional Light en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    $excludedColumns = ['id', 'id_shop'];
    $replacement = 'n/a';

    // 1. Obtener las columnas de la tabla
    $columns = Db::getInstance()->executeS("SHOW COLUMNS FROM " . $table_codes);

    foreach ($columns as $column) {
        $columnName = $column['Field'];

        // Saltar columnas excluidas
        if (in_array($columnName, $excludedColumns)) {
            continue;
        }

        // 2. Reemplazar valores vacíos o NULL
        $sql = "UPDATE `" . $table_codes . "`
            SET `$columnName` = '" . pSQL($replacement) . "'
            WHERE `$columnName` IS NULL OR `$columnName` = ''";

        Db::getInstance()->execute($sql);
    }

    CorreosOficialUtils::writeInstallErrorLog('Se han reemplazado los valores vacíos o NULL encontrados por "n/a" en la tabla CORREOS_OFICIAL_CODES');


} catch (Exception $e) {
    CorreosOficialUtils::writeInstallErrorLog('Error: ' . $e->getMessage());
}
