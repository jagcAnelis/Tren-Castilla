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

    CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.6.0 ------------------');

    $tableCodes = CorreosOficialUtils::getPrefix() . "correos_oficial_codes";
    $tableSenders = CorreosOficialUtils::getPrefix() . "correos_oficial_senders";
    $tableCodesActives = CorreosOficialUtils::getPrefix() . "correos_oficial_codes_actives";
    $tableProductsShop = CorreosOficialUtils::getPrefix() . "correos_oficial_products_shop";
    $tableProducts = CorreosOficialUtils::getPrefix() . "correos_oficial_products";
    $tableConfiguration = CorreosOficialUtils::getPrefix() . "correos_oficial_configuration";
    $tableCarrierProducts = CorreosOficialUtils::getPrefix() . "correos_oficial_carriers_products";
    $shops = Shop::getShops(true, null, true);
    $id_default_shop = (int)Configuration::get('PS_SHOP_DEFAULT');

    /**
     * para correos_oficial_codes tableCodes
     */
    $query = "SHOW INDEX FROM " . $tableCodes ." WHERE Key_name = 'customer_code';";
    $record = Db::getInstance()->executeS($query);

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el índice -- customer_code -- en la tabla CORREOS_OFICIAL_CODES');

    if($record) {
        // Eliminamos la clave primaria de Codes
        $resultDropIndex = Db::getInstance()->execute("ALTER TABLE " . $tableCodes . " DROP INDEX customer_code;");
        if (!$resultDropIndex) {
            CorreosOficialUtils::writeInstallErrorLog("Error al eliminar el índice 'customer_code' de la tabla " . $tableCodes . ": " . Db::getInstance()->getMsgError());
            return false;
        }

        // Añadimos la columna 'id_shop'
        $resultAddColumn = Db::getInstance()->execute("ALTER TABLE " . $tableCodes . " ADD id_shop INT NOT NULL DEFAULT $id_default_shop;");
        if (!$resultAddColumn) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir la columna 'id_shop' a la tabla " . $tableCodes . ": " . Db::getInstance()->getMsgError());
            return false;
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No existe el índice -- customer_code -- en la tabla CORREOS_OFICIAL_CODES');
    }

    /**
     * para correos_oficial_senders tableSenders
     */
    $query = "SHOW INDEX FROM " . $tableSenders ." WHERE Key_name = 'Senders_unicos_completos';";
    $record = Db::getInstance()->executeS($query);

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el índice -- Senders_unicos_completos -- en la tabla CORREOS_OFICIAL_SENDERS');

    if($record) {
        // Eliminamos el índice 'Senders_unicos_completos'
        $resultDropIndex = Db::getInstance()->execute("ALTER TABLE " . $tableSenders . " DROP INDEX `Senders_unicos_completos`;");
        if (!$resultDropIndex) {
            CorreosOficialUtils::writeInstallErrorLog("Error al eliminar el índice 'Senders_unicos_completos' de la tabla " . $tableSenders . ": " . Db::getInstance()->getMsgError());
            return false;
        }

        // Añadimos la columna 'id_shop'
        $resultAddColumn = Db::getInstance()->execute("ALTER TABLE " . $tableSenders . " ADD id_shop INT NOT NULL DEFAULT $id_default_shop;");
        if (!$resultAddColumn) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir la columna 'id_shop' a la tabla " . $tableSenders . ": " . Db::getInstance()->getMsgError());
            return false;
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No existe el índice -- Senders_unicos_completos -- en la tabla CORREOS_OFICIAL_SENDERS');
    }

    /**
     * para correos_oficial_codes_actives tableCodesActives
     */
    $query = "SHOW INDEX FROM " . $tableCodesActives ." WHERE Key_name = 'company';";
    $record = Db::getInstance()->executeS($query);

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el índice -- company -- en la tabla CORREOS_OFICIAL_CODES_ACTIVES');

    if($record) {
        // Eliminamos el índice 'company'
        $resultDropIndex = Db::getInstance()->execute("ALTER TABLE " . $tableCodesActives . " DROP INDEX `company`;");
        if (!$resultDropIndex) {
            CorreosOficialUtils::writeInstallErrorLog("Error al eliminar el índice 'company' de la tabla " . $tableCodesActives . ": " . Db::getInstance()->getMsgError());
            return false;
        }

        // Añadimos la columna 'id_shop'
        $resultAddColumn = Db::getInstance()->execute("ALTER TABLE " . $tableCodesActives . " ADD id_shop INT NOT NULL DEFAULT $id_default_shop;");
        if (!$resultAddColumn) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir la columna 'id_shop' a la tabla " . $tableCodesActives . ": " . Db::getInstance()->getMsgError());
            return false;
        }

        // Creamos la restricción de unicidad para 'company' e 'id_shop'
        $resultAddConstraint = Db::getInstance()->execute("ALTER TABLE " . $tableCodesActives . " ADD CONSTRAINT unique_company_per_shop UNIQUE (company, id_shop);");
        if (!$resultAddConstraint) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir la restricción única 'unique_company_per_shop' a la tabla " . $tableCodesActives . ": " . Db::getInstance()->getMsgError());
            return false;
        }

        if (Configuration::get('PS_MULTISHOP_FEATURE_ACTIVE')) {
            foreach ($shops as $id_shop) {
                $checkCodesActives = Db::getInstance()->getRow("SELECT * FROM " . $tableCodesActives . " WHERE `id_shop` = " . $id_shop);
                if (!$checkCodesActives) {
                    $resultInsert = Db::getInstance()->execute("INSERT INTO " . $tableCodesActives . " (company, active, id_shop) VALUES
                        ('Correos', 0, " . $id_shop . "),
                        ('CEX', 0, " . $id_shop . ");");
                    if (!$resultInsert) {
                        CorreosOficialUtils::writeInstallErrorLog("Error al insertar registros en la tabla " . $tableCodesActives . " para la tienda con ID " . $id_shop . ": " . Db::getInstance()->getMsgError());
                        return false;
                    }
                }
            }
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No existe el índice -- company -- en la tabla CORREOS_OFICIAL_CODES_ACTIVES');
    }

    /**
     * para correos_oficial_products_shop tableProductsShop
     */

    // Creamos la tabla con el id_shop y el active
    $query = "CREATE TABLE IF NOT EXISTS $tableProductsShop (
        id_product int(11) NOT NULL,
        active int(11) NOT NULL,
        id_shop int(10) NOT NULL,
        PRIMARY KEY (id_product, id_shop)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

    $result = Db::getInstance()->execute($query);

    if (!$result) {
        CorreosOficialUtils::writeInstallErrorLog("Error al crear la tabla $tableProductsShop: " . Db::getInstance()->getMsgError());
        return false;
    }

    $productsTableCheck = Db::getInstance()->executeS(
        "SHOW COLUMNS FROM " . $tableProducts . " WHERE Field = 'active';"
    );

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- active -- en la tabla CORREOS_OFICIAL_PRODUCTS');

    if ($productsTableCheck) {
        // Traspasamos el active de correos_oficial_products (tableProducts) a correos_oficial_products_shop antes de borrar el campo
        $productsActive = Db::getInstance()->executeS("SELECT * FROM $tableProducts;");
        if ($productsActive === false) {
            CorreosOficialUtils::writeInstallErrorLog("Error al obtener productos activos de la tabla $tableProducts: " . Db::getInstance()->getMsgError());
            return false;
        }
        
        foreach ($shops as $id_shop) {
            foreach ($productsActive as $prod) {
                // Si es la tienda por defecto, mantenemos el estado; si no, lo guardamos como desactivado para que se tenga que activar manualmente
                $active = ($id_shop == $id_default_shop) ? $prod['active'] : 0;
                $result = Db::getInstance()->execute("INSERT INTO $tableProductsShop (id_product, active, id_shop) VALUES ({$prod['id']}, $active, $id_shop);");
                if (!$result) {
                    CorreosOficialUtils::writeInstallErrorLog("Error al insertar el producto con ID {$prod['id']} en la tabla $tableProductsShop para la tienda con ID $id_shop: " . Db::getInstance()->getMsgError());
                    return false;
                }
            }
        }
        
        // Una vez traspasado el active borramos el campo active antiguo
        Db::getInstance()->execute("ALTER TABLE " . $tableProducts . " DROP `active`");
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- active -- en la tabla CORREOS_OFICIAL_PRODUCTS');
    }

    /**
     * para ps_correos_oficial_configuration tableConfiguration
     */

    // Verificar si el campo id_shop existe en la tabla
    $fieldExistsQuery = "SHOW COLUMNS FROM " . $tableConfiguration . " LIKE 'id_shop'";
    $fieldExists = Db::getInstance()->executeS($fieldExistsQuery);

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- id_shop -- en la tabla CORREOS_OFICIAL_CONFIGURATION');

    if (count($fieldExists) == 0) {
        // Eliminamos la clave primaria y creamos la nueva
        $resultDropAddPrimaryKey = Db::getInstance()->execute(
            "ALTER TABLE " . $tableConfiguration . " DROP PRIMARY KEY, ADD PRIMARY KEY (name, id_shop);"
        );

        if (!$resultDropAddPrimaryKey) {
            CorreosOficialUtils::writeInstallErrorLog(
                "Error al modificar la clave primaria en la tabla " . $tableConfiguration . ": " . Db::getInstance()->getMsgError()
            );
            return false;
        }
    
        // Creamos el campo id_shop
        $resultAddColumn = Db::getInstance()->execute(
            "ALTER TABLE " . $tableConfiguration . " ADD id_shop INT NOT NULL DEFAULT $id_default_shop;"
        );

        if (!$resultAddColumn) {
            CorreosOficialUtils::writeInstallErrorLog(
                "Error al añadir la columna 'id_shop' en la tabla " . $tableConfiguration . ": " . Db::getInstance()->getMsgError()
            );
            return false;
        }
    }
     else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- id_shop -- en la tabla CORREOS_OFICIAL_CONFIGURATION');
    }

    /**
     * para correos_oficial_carriers_products tableCarrierProducts
     */
    $carrierProductTableCheck = Db::getInstance()->executeS(
        "SHOW COLUMNS FROM " . $tableCarrierProducts . " WHERE Field = 'id_shop';"
    );

    CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el campo -- id_shop -- en la tabla CORREOS_OFICIAL_CARRIERS_PRODUCTS');

    if (!$carrierProductTableCheck) {
        // Creamos el campo id_shop
        $result = Db::getInstance()->execute("ALTER TABLE " . $tableCarrierProducts . " ADD id_shop INT NOT NULL DEFAULT $id_default_shop;");
        if (!$result) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir la columna 'id_shop' en la tabla " . $tableCarrierProducts . ": " . Db::getInstance()->getMsgError());
            return false;
        }
    } else {
        CorreosOficialUtils::writeInstallErrorLog('No es necesario añadir el campo -- id_shop -- en la tabla CORREOS_OFICIAL_CARRIERS_PRODUCTS');
    }
