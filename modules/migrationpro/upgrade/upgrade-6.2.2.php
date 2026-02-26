<?php
/**
 * NOTICE OF LICENSE 
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 * http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * @author    MigrationPro
 * @copyright Copyright (c) 2012-2024 MigrationPro
 * @license   http://www.apache.org/licenses/LICENSE-2.0
 * @package   MigrationPro: PrestaShop to PrestaShop Migrate tool
 */



if (!defined('_PS_VERSION_')) {

    exit;

}



/**

 * This function updates your module from previous versions to the version 1.1,

 * usefull when you modify your database, or register a new hook ...

 * Don't forget to create one file per version.

 */

function upgrade_module_6_2_2($module)

{

    /**

     * Do everything you want right there,

     * You could add a column in one of your module's tables

     */

    $res = Db::getInstance()->execute(

        'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'migrationpro_configuration` (

                `id` int(11) NOT NULL AUTO_INCREMENT,

                `name` varchar(128) NOT NULL,

                `value` varchar(128) NOT NULL,

                PRIMARY KEY (`id`),

                UNIQUE KEY (`name`)

            ) DEFAULT CHARSET=utf8'

    );



    if ($res) {

        MigrationPro::mpConfigure('latest_migrated_product_id', MigrationProMigratedData::getLastId('product'));

        MigrationPro::mpConfigure('latest_migrated_customer_id', MigrationProMigratedData::getLastId('customer'));

        MigrationPro::mpConfigure('latest_migrated_order_id', MigrationProMigratedData::getLastId('order'));

    } else {

        return false;

    }

    return true;

}

