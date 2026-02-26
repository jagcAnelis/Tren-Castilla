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
require_once dirname(__FILE__) . './../classes/CorreosOficialCarrier.php';

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v2.1.0 ------------------');

$table_products = _DB_PREFIX_ . 'correos_oficial_products';

$module  = Module::getInstanceByName('correosoficial');
$id_shop = (int) Context::getContext()->shop->id;

try {

    // Actualizar configuración de pesos
    Db::getInstance()->update(
        'correos_oficial_configuration',
        [
            'value' => 'on',
        ],
        'name = "ActivateWeightByDefault"'
    );

    CorreosOficialUtils::writeInstallErrorLog('Se ha puesto el valor de ActivateWeightByDefault a on');

    // Añadir nuevos productos

    // comprobamos si en la tabla correos_oficial_products existe el codigoProducto 18 para PaqPunto
    $codigoProducto18Exists = Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . $table_products . ' WHERE codigoProducto = 18');

    if (! $codigoProducto18Exists) {
        // Insertamos el producto de PaqPunto
        $db->insert(
            'correos_oficial_products',
            [
                'id'             => 29,
                'code'           => '',
                'mode'           => '',
                'name'           => 'PaqPunto',
                'delay'          => 'Envíos con Correos OFICIAL',
                'company'        => 'CEX',
                'url'            => 'https://s.correosexpress.com/c?n=@',
                'codigoProducto' => '18',
                'id_carrier'     => 0,
                'product_type'   => 'pudocex',
                'max_packages'   => 1,
                'max_weight'     => 15,
            ]
        );
        CorreosOficialUtils::writeInstallErrorLog('Se ha insertado correctamente el producto PaqPunto en la tabla CORREOS_OFICIAL_PRODUCTS');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario insertar el producto PaqPunto en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    // comprobamos si en la tabla correos_oficial_products existe el codigoProducto 24 para PaqEcommerce
    $codigoProducto24Exists = Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . $table_products . ' WHERE codigoProducto = 24');

    if (! $codigoProducto24Exists) {
        // Insertamos el producto de PaqEcommerce
        $db->insert(
            'correos_oficial_products',
            [
                'id'             => 30,
                'code'           => '',
                'mode'           => '',
                'name'           => 'PaqEcommerce',
                'delay'          => 'Envíos con Correos OFICIAL',
                'company'        => 'CEX',
                'url'            => 'https://s.correosexpress.com/c?n=@',
                'codigoProducto' => '24',
                'id_carrier'     => 0,
                'product_type'   => '',
                'max_packages'   => 1,
                'max_weight'     => 15,
            ]
        );
        CorreosOficialUtils::writeInstallErrorLog('Se ha insertado correctamente el producto PaqEcommerce en la tabla CORREOS_OFICIAL_PRODUCTS');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario insertar el producto PaqEcommerce en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    // Registro de Hooks

    // Para PS8
    if (! Hook::isModuleRegisteredOnHook($module, 'actionFilterDeliveryOptionList', $id_shop)) {
        // Registramos el hook actionFilterDeliveryOptionList
        $module->registerHook('actionFilterDeliveryOptionList');

        CorreosOficialUtils::writeInstallErrorLog('El hook actionFilterDeliveryOptionList se ha registrado correctamente para el módulo');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('El hook actionFilterDeliveryOptionList ya está registrado');
    }

    if (! Hook::isModuleRegisteredOnHook($module, 'actionPresentPaymentOptions', $id_shop)) {
        // Registramos el hook actionFilterDeliveryOptionList
        $module->registerHook('actionPresentPaymentOptions');

        CorreosOficialUtils::writeInstallErrorLog('El hook actionPresentPaymentOptions se ha registrado correctamente para el módulo');
    } else {
        CorreosOficialUtils::writeInstallErrorLog('El hook actionPresentPaymentOptions ya está registrado');
    }

    // Para versiones inferiores a PS8, Instalamos Override de Carrito
    if (defined('_PS_VERSION_')) {
        if (version_compare(_PS_VERSION_, '8.0.0', '<')) {

            $overrides = [
                [
                    'src'  => 'classes/Cart.php',
                    'name' => 'Cart.php',
                ],
                [
                    'src'  => 'classes/checkout/PaymentOptionsFinder.php',
                    'name' => 'PaymentOptionsFinder.php',
                ],
            ];

            foreach ($overrides as $override) {
                $src  = str_replace('upgrade/', '', dirname(__FILE__) . '/overrides/' . $override['src']);
                $dest = _PS_ROOT_DIR_ . '/override/' . $override['src'];

                if (file_exists($dest)) {
                    if (md5_file($src) === md5_file($dest)) {
                        CorreosOficialUtils::writeInstallErrorLog("Ya existe override de {$override['name']}");
                    } else {
                        CorreosOficialUtils::writeInstallErrorLog("Ya existe override de {$override['name']} de otro módulo, contactar con mantenimiento");
                    }
                    continue;
                }

                if (! is_dir(dirname($dest))) {
                    mkdir(dirname($dest), 0777, true);
                }

                if (! copy($src, $dest)) {
                    CorreosOficialUtils::writeInstallErrorLog("Error al copiar el override de {$override['name']} a $dest");
                } else {
                    PrestaShopAutoload::getInstance()->generateIndex();
                    CorreosOficialUtils::writeInstallErrorLog("Override de {$override['name']} copiado correctamente a $dest");
                }
            }
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No se pudo detectar la versión de PrestaShop. No se ha instalado los override');
    }

    // Generación / Regeneración de la tabla carriers_products
    CorreosOficialUtils::writeInstallErrorLog('Regenerando la tabla correos_oficial_carriers_products...');
    CorreosOficialCarrier::regenerateCarriersProducts();
    CorreosOficialUtils::writeInstallErrorLog('Tabla correos_oficial_carriers_products regenerada correctamente.');

    $order_state_sql[] = 'UPDATE ' . _DB_PREFIX_ . "order_state SET
            invoice = 1,
            logable = 1,
            delivery = 1,
            shipped = 1,
            paid = 1
            WHERE id_order_state = 903";

    $order_state_sql[] = 'UPDATE ' . _DB_PREFIX_ . "order_state SET
        invoice = 1,
        send_email = 1,
        logable = 1,
        delivery = 1,
        shipped = 1,
        paid = 1
        WHERE id_order_state = 904";

    // Ejecutar las actualizaciones y controlar errores
    foreach ($order_state_sql as $query) {
        if (! Db::getInstance()->execute($query)) {
            // Manejar error si es necesario
            CorreosOficialUtils::writeInstallErrorLog('Error actualizando estado pedido: ' . $query);
            return false;
        }
    }

    // Actualizar la plantilla en ps_order_state_lang para todos los idiomas activos
    $id_langs = Db::getInstance()->executeS('SELECT id_lang FROM ' . _DB_PREFIX_ . 'lang WHERE active = 1');

    foreach ([904 => 'in_transit'] as $id_state => $template) {
        foreach ($id_langs as $lang) {
            $id_lang = (int) $lang['id_lang'];
            Db::getInstance()->execute('UPDATE ' . _DB_PREFIX_ . "order_state_lang SET template = '" . pSQL($template) . "'
                WHERE id_order_state = {$id_state} AND id_lang = {$id_lang}");
        }
    }

    CorreosOficialUtils::writeInstallErrorLog('Se han actualizado correctamente los estados 903 y 904');

} catch (Exception $e) {
    CorreosOficialUtils::writeInstallErrorLog('Error: ' . $e->getMessage());
}
