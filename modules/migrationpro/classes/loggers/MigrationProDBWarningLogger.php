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
class MigrationProDBWarningLogger extends ObjectModel



{



    const TYPE_TAX = 't';



    const TYPE_TAXES = 't';



    const TYPE_TAXRULESGROUP = 'trg';



    const TYPE_TAXRULE = 'tr';



    const TYPE_COUNTRY = 'co';



    const TYPE_ACCESSORIES = 'acc';



    const TYPE_STATE = 'st';



    const TYPE_CATEGORY = 'c';



    const TYPE_MESSAGE_THREADS = 'msg';



    const TYPE_CATEGORIES = 'c';



    const TYPE_SEO = 'seo';



    const TYPE_CARRIER = 'crr';



    const TYPE_CARRIERS = 'crr';



    const TYPE_PRODUCT = 'p';



    const TYPE_PRODUCTS = 'p';



    const TYPE_ATTACHMENT = 'atc';



    const TYPE_PRODUCTDOWNLOAD = 'prd';

    const TYPE_CATALOG_PRICE_RULES = 'cat_price_rules';

    //TYPE_CATALOG PRICE RULES

    const TYPE_SPECIFICPRICERULE = 'spr';



    const TYPE_SPECIFICPRICERULECONDITIONGROUP = 'spg';



    const TYPE_SPECIFICPRICERULECONDITION = 'spc';



    const TYPE_ATTRIBUTEGROUP = 'ag';



    const TYPE_ATTRIBUTE = 'a';



    const TYPE_COMBINATION = 'com'; //PRODUCT_ATTRIBUTE



    const TYPE_SUPPLIER = 's';



    const TYPE_MANUFACTURER = 'm';



    const TYPE_MANUFACTURERS = 'm';



    const TYPE_SPECIFICPRICE = 'sp';



    const TYPE_IMAGE = 'i';



    const TYPE_FEATURE = 'f';



    const TYPE_FEATUREVALUE = 'fv';



    const TYPE_CUSTOMIZATIONFIELD = 'cf';



    const TYPE_TAG = 'tag';



    const TYPE_CUSTOMER = 'cus';



    const TYPE_CUSTOMERS = 'cus';



    const TYPE_CUSTOMERTHREAD = 'ct';



    const TYPE_CUSTOMERMESSAGE = 'cm';



    const TYPE_CART = 'car';



    const TYPE_EMPLOYEE = 'e';



    const TYPE_EMPLOYEES = 'e';



    const TYPE_ADDRESS = 'adr';



    const TYPE_ORDER = 'o';



    const TYPE_ORDERS = 'o';



    const TYPE_ORDERDETAIL = 'od';



    const TYPE_ORDERRETURN = 'ort';



    const TYPE_ORDERHISTORY = 'oh';



    const TYPE_ORDERSLIP = 'osp';



    const TYPE_ORDERINVOICE = 'oi';



    const TYPE_ORDERCARRIER = 'oc';



    const TYPE_ORDERCARTRULE = 'ocr';



    const TYPE_ORDERPAYMENT = 'op';



    const TYPE_ORDERMESSAGE = 'om';



    const TYPE_MESSAGE = 'mes';



    const TYPE_STOCKAVAILABLE = 'sa';



    const TYPE_PRODUCTSUPPLIER = 'ps';



    const TYPE_CMS = 'cms';



    const TYPE_CMSROLE = 'cro';



    const TYPE_CMSCATEGORY = 'ctg';



    const TYPE_CMSBLOCK = 'cbl';



    const TYPE_CARTRULE = 'cr';



    const TYPE_CARTRULES = 'cr';



    const TYPE_CARTRULEPRODUCTRULEGROUP = 'cpg';



    const TYPE_CARTRULEPRODUCTRULE = 'cpr';



    const TYPE_META = 'met';



    const TYPE_WAREHOUSE = 'war';



    const TYPE_STOCK = 'stk';



    const TYPE_WAREHOUSEPRODUCTLOCATION = 'wpl';



    const TYPE_ZONE = 'zn';



    const TYPE_DELIVERY = 'dlv';



    const TYPE_RANGEPRICE = 'rn';



    const TYPE_RANGEWEIGHT = 'rw';







    public $id;







    public $log_text;







    public $log_date_add;







    public static $definition = array(



        'table' => 'migrationpro_warning_logs',



        'primary' => 'id',



        'fields' => array(



            'log_text' => array('type' => self::TYPE_STRING),



            'entity_type' => array('type' => self::TYPE_STRING),



            'log_date_add' => array('type' => self::TYPE_DATE),



        ),



    );







    public static function addWarningLogToDB($logText, $entityType)



    {



        if(Tools::strtoupper($entityType) == "CART RULES" or Tools::strtoupper($entityType) == "CATALOG PRICE RULES"){

            $type = "cart";

        }else{

            $type = constant("self::TYPE_" . Tools::strtoupper($entityType));

        }



            //TYPE_CATALOG PRICE RULES





        $sql = "INSERT INTO " . _DB_PREFIX_ . "migrationpro_warning_logs SET log_text='" . pSQL($logText) . "', entity_type = '" . pSQL($type) . "', log_date_add='" . date('Y-m-d h:i:s', time()) . "'";







        return Db::getInstance()->execute($sql);



    }







    public static function addWarningLogToFile($logText)



    {



        $logFilePath = _PS_MODULE_DIR_ . 'migrationpro/classes/loggers/warning_logs.txt';







        $fileDescriptor = fopen($logFilePath, 'a+');



        if ($fileDescriptor) {



            fwrite($fileDescriptor, $logText . ' - ' . date('Y-m-d h:i:s', time()) . "\n");



            fclose($fileDescriptor);



        }



    }







    public static function removeLogFile()



    {



        $logFilePath = _PS_MODULE_DIR_ . 'migrationpro/classes/loggers/warning_logs.txt';







        if (file_exists($logFilePath)) {



            @unlink($logFilePath);



        }



    }







    public static function getAllWarnings()



    {



        $sql = "SELECT entity_type, COUNT(*) as count FROM " . _DB_PREFIX_ . "migrationpro_warning_logs GROUP BY entity_type";







        return Db::getInstance()->executeS($sql);



    }







    public static function removeWarningLogs()



    {



        $sql = 'DELETE FROM ' . _DB_PREFIX_ . 'migrationpro_warning_logs';







        return Db::getInstance()->execute($sql);



    }







    public static function getWarningLogsCount($entityType)



    {



        if(Tools::strtoupper($entityType) == "CART RULES" or Tools::strtoupper($entityType) == "CATALOG PRICE RULES"){

            $type = "cart";

        }else{

            $type = constant("self::TYPE_" . Tools::strtoupper($entityType));

        }



        $sql = "SELECT COUNT(*) as `c` FROM " . _DB_PREFIX_ . "migrationpro_warning_logs WHERE entity_type = '" . pSQL($type) . "'";







        return Db::getInstance()->executeS($sql)[0]['c'];



    }



}



