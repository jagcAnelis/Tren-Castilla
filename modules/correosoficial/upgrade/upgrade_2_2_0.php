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

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v2.2.0 ------------------');

$module  = Module::getInstanceByName('correosoficial');
$id_shop = (int) Context::getContext()->shop->id;

try {

    // comprobar si existe la configuración CountryOriginByDefault
    $exists = (bool) Db::getInstance()->getValue('SELECT 1 FROM ' . _DB_PREFIX_ . 'correos_oficial_configuration WHERE name = "CountryOriginByDefault" AND id_shop = ' . $id_shop);
    if ($exists) {
        CorreosOficialUtils::writeInstallErrorLog('La configuración CountryOriginByDefault ya existía, no se añade');
        return;
    }

    Db::getInstance()->insert(
        'correos_oficial_configuration',
        [
            'name'  => 'CountryOriginByDefault',
            'value' => '',
            'type'  => 'text',
            'id_shop' => $id_shop,
        ],
        false, // no usar null values
        true   // INSERT IGNORE
    );

    CorreosOficialUtils::writeInstallErrorLog('Se ha añadido la configuración CountryOriginByDefault si no existía');

    
} catch (Exception $e) {
    CorreosOficialUtils::writeInstallErrorLog('Error: ' . $e->getMessage());
}
