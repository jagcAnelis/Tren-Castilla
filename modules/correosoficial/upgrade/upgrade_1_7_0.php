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

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.7.0 ------------------');

function indexExists($table, $index_name)
{
    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el índice -- ' . $index_name . ' -- en la tabla ' . $table);
    $query  = 'SHOW INDEX FROM ' . bqSQL($table) . ' WHERE Key_name = "' . pSQL($index_name) . '"';
    $result = Db::getInstance()->executeS($query);

    if ($result === false) {
        CorreosOficialUtils::writeInstallErrorLog('Error al ejecutar la consulta para verificar el índice: ' . Db::getInstance()->getMsgError());
        return false;
    }
    return ! empty($result);
}

function createIndexIfNotExists($table, $index_name, $index_query)
{
    if (! indexExists($table, $index_name)) {
        $result = Db::getInstance()->execute($index_query);
        if (! $result) {
            CorreosOficialUtils::writeInstallErrorLog("Error al crear el índice '$index_name' en la tabla '$table': " . Db::getInstance()->getMsgError());
            return false;
        }
    }
}

$indexes = [
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_orders',
        'index_name'   => 'idx_correos_oficial_orders_id_order',
        'create_query' => "CREATE INDEX idx_correos_oficial_orders_id_order ON " . _DB_PREFIX_ . "correos_oficial_orders (id_order)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_orders',
        'index_name'   => 'idx_correos_oficial_orders_shipping_number',
        'create_query' => "CREATE INDEX idx_correos_oficial_orders_shipping_number ON " . _DB_PREFIX_ . "correos_oficial_orders (shipping_number)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_orders',
        'index_name'   => 'idx_correos_oficial_orders_date_add',
        'create_query' => "CREATE INDEX idx_correos_oficial_orders_date_add ON " . _DB_PREFIX_ . "correos_oficial_orders (date_add)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_saved_orders',
        'index_name'   => 'idx_correos_oficial_saved_orders_exp_number',
        'create_query' => "CREATE INDEX idx_correos_oficial_saved_orders_exp_number ON " . _DB_PREFIX_ . "correos_oficial_saved_orders (exp_number)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_saved_orders',
        'index_name'   => 'idx_correos_oficial_saved_orders_id_order',
        'create_query' => "CREATE INDEX idx_correos_oficial_saved_orders_id_order ON " . _DB_PREFIX_ . "correos_oficial_saved_orders (id_order)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_saved_returns',
        'index_name'   => 'idx_correos_oficial_saved_returns_exp_number',
        'create_query' => "CREATE INDEX idx_correos_oficial_saved_returns_exp_number ON " . _DB_PREFIX_ . "correos_oficial_saved_returns (exp_number)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_saved_returns',
        'index_name'   => 'idx_correos_oficial_saved_returns_id_order',
        'create_query' => "CREATE INDEX idx_correos_oficial_saved_returns_id_order ON " . _DB_PREFIX_ . "correos_oficial_saved_returns (id_order)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_products',
        'index_name'   => 'idx_correos_oficial_products_id',
        'create_query' => "CREATE INDEX idx_correos_oficial_products_id ON " . _DB_PREFIX_ . "correos_oficial_products (id)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_products',
        'index_name'   => 'idx_correos_oficial_products_id_carrier',
        'create_query' => "CREATE INDEX idx_correos_oficial_products_id_carrier ON " . _DB_PREFIX_ . "correos_oficial_products (id_carrier)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_products',
        'index_name'   => 'idx_correos_oficial_products_company',
        'create_query' => "CREATE INDEX idx_correos_oficial_products_company ON " . _DB_PREFIX_ . "correos_oficial_products (company)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_requests',
        'index_name'   => 'idx_correos_oficial_requests_id_cart',
        'create_query' => "CREATE INDEX idx_correos_oficial_requests_id_cart ON " . _DB_PREFIX_ . "correos_oficial_requests (id_cart)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_requests',
        'index_name'   => 'idx_correos_oficial_requests_reference_code',
        'create_query' => "CREATE INDEX idx_correos_oficial_requests_reference_code ON " . _DB_PREFIX_ . "correos_oficial_requests (reference_code)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_senders',
        'index_name'   => 'idx_correos_oficial_senders_id',
        'create_query' => "CREATE INDEX idx_correos_oficial_senders_id ON " . _DB_PREFIX_ . "correos_oficial_senders (id)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_senders',
        'index_name'   => 'idx_correos_oficial_senders_sender_default',
        'create_query' => "CREATE INDEX idx_correos_oficial_senders_sender_default ON " . _DB_PREFIX_ . "correos_oficial_senders (sender_default)",
    ],
    [
        'table'        => _DB_PREFIX_ . 'correos_oficial_pickups_returns',
        'index_name'   => 'idx_correos_oficial_pickups_returns_id_order',
        'create_query' => "CREATE INDEX idx_correos_oficial_pickups_returns_id_order ON " . _DB_PREFIX_ . "correos_oficial_pickups_returns (id_order)",
    ],
];

foreach ($indexes as $index) {
    createIndexIfNotExists($index['table'], $index['index_name'], $index['create_query']);
}
