<?php

/**
 * 2007-2021 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    PrestaShop SA <contact@prestashop.com>
 *  @copyright 2007-2021 PrestaShop SA
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */

use CorreosOficial\Classes\CorreosOficialHelpers;
use CorreosOficial\Classes\CorreosOficialSGA;
use CorreosOficial\Classes\CorreosOficialSGALog;
use CorreosOficial\Classes\Legacy\CorreosOficialSGARest;
use CorreosOficial\Models\CorreosOficialCarrierProduct;
use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialOrder;
use CorreosOficial\Models\CorreosOficialRequest;
use CorreosOficial\Models\CorreosOficialSgaOrdersLog;
use CorreosOficial\Models\CorreosOficialSgaOrdersStatus;

if (!defined('_PS_VERSION_')) {
    exit;
}
define("MODULE_CORREOS_OFICIAL_PATH", __FILE__);

require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialCheckout.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialOrders.php';
// require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialOrder.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialCarrier.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialSenders.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/Analitica.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/src/CorreosProducts.php';

// require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialConfigDao.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialActiveCustomersDao.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialUtilitiesDao.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialOrderDao.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Dao/CorreosOficialProductsDao.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/CorreosOficialUtils.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/config.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Correos/CorreosRest.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Correos/CorreosSoap.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Cex/CexRest.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Commons/NeedCustoms.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Commons/Normalization.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Commons/ShippingMethodZoneRules.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Cron/CronCorreosOficial.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/sql/CorreosOficialIndexes.php';

class Correosoficial extends CarrierModule
{
   /* Versiones 1.7.6.x no implementa estas constante en la clase logger */
   private const LOG_SEVERITY_LEVEL_INFORMATIVE = 1;
   private const LOG_SEVERITY_LEVEL_WARNING = 2;
   private const LOG_SEVERITY_LEVEL_ERROR = 3;
   private const LOG_SEVERITY_LEVEL_MAJOR = 4;

    protected $config_form = false;
    protected $opc_counter;

    protected $versionJS;

    public $SGAIsActive = false;
    
    public $hours_to_comprove = 12;

    public $tabs = [
        [
            'name' => 'Ajustes',
            // One name for all langs
            'class_name' => 'Correosoficial',
            'visible' => true,
            'parent_class_name' => 'AdminDashboard'
        ]
    ];

    public $old_version;

    public function __construct()
    {
        require_once __DIR__ . '/vendor/autoload.php';

        $moduleVersionName = 'CORREOS_OFICIAL_VERSION';
        $this->name = 'correosoficial';
        $this->tab = 'shipping_logistics';
        $this->author = 'Grupo Correos';
        $this->old_version = Configuration::get($moduleVersionName);
        // Versión para el menú Modulos de Prestashop
        $this->version = $this->getModuleVersion();
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.6.0',
            'max' => _PS_VERSION_
        ];

        global $co_no_soap_error;
        $co_no_soap_error = $this->l('ERROR 12050: To use Correos webservice credentials, you must have the SOAP feature installed. Please contact your hosting for more information.', 'correosoficial');

        $this->opc_counter = 1;

        /* Set $this->bootstrap to true if your module is compliant with bootstrap (PrestaShop 1.6)*/
        $this->bootstrap = true;

        parent::__construct();

        // Versionado de los archivos js para cache
        $this->versionJS = time();

        $this->displayName = $this->l('Correos Ecommerce', 'correosoficial');
        $this->description = $this->l('Correos and Correos Express Spain module for shipment management. It integrates national and international parcel services, making the management of your orders a quick and easy task.', 'correosoficial');

        $this->confirmUninstall = $this->l('Do you confirm that you want to uninstall it?', 'correosoficial');
        
        // CORREOS_OFICIAL_VERSION (Condicionamos por si instanciamos)
        if (!defined($moduleVersionName)) {
            define($moduleVersionName,$this->version);
        }

        if(!defined('CORREOS_OFFICIAL_DEBUG')) {
            // Si no está definida, la definimos como false por defecto
            define('CORREOS_OFFICIAL_DEBUG', false);
        }

        // actualizar en caso de no tener una version definina o que sea diferente de la actual.
        if (
            !empty($this->old_version) &&
            $this->old_version!= $this->version && 
            Configuration::get('CORREOS_OFICIAL_UPDATING') !== true
        ) {
            self::mustUpdate($this);
            $this->deleteLabelFromTables();
        }


        // SGA inits
        if (Configuration::get('CORREOS_OFICIAL_VERSION')) {
            // Si existe, comprobamos si el SGA está activo
            $this->SGAIsActive = CorreosOficialConfig::getValueByName('ActivateSGA') === 'on' ? true : false;
        }

    }

    public static function mustUpdate($module)
    {
        if (Configuration::get('CORREOS_OFICIAL_UPDATE_STATUS') === 'error') {
            return false; // Detiene la ejecución
        }

        Configuration::updateValue('CORREOS_OFICIAL_UPDATING', true);

        $from_version_to_old_version = $module->name ." ".$module->version. ' desde la versión ' . $module->old_version;

        try {
            CorreosOficialUtils::writeInstallErrorLog('Actualización del módulo, método CorreosOficial::mustUpdate: ' . $from_version_to_old_version);

            // Para versiones menores que 1.2
            include_once dirname(__FILE__) . '/upgrade/upgrade_minor_to_1.2.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_minor_to_1.2 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');

            // Producto CEX Paq 24 Oficina Elegida
            include_once dirname(__FILE__) . '/upgrade/upgrade_paq24.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_paq24 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------\n');

            // Se añade control de versiones 1.3
            include_once dirname(__FILE__) . '/upgrade/upgrade_1_3_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_3_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');

            // Se añade multicliente 1.4
            include_once dirname(__FILE__) . '/upgrade/multicliente.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar multicliente OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');

            include_once dirname(__FILE__) . '/upgrade/upgrade_1_5_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_5_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');

            include_once dirname(__FILE__) . '/upgrade/upgrade_1_5_3.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_5_3 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');
            
            include_once dirname(__FILE__) . '/upgrade/upgrade_1_5_4.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_5_4 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');
            
            include_once dirname(__FILE__) . '/upgrade/upgrade_1_5_5.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_5_5 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');
            
            // Multitienda
            include_once dirname(__FILE__) . '/upgrade/upgrade_1_6_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_6_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');
            
            include_once dirname(__FILE__) . '/upgrade/upgrade_1_6_2.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_6_2 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');

            include_once dirname(__FILE__) . '/upgrade/upgrade_1_7_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_1_7_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');
 
            include_once dirname(__FILE__) . '/upgrade/upgrade_2_0_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_2_0_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------');            

            include_once dirname(__FILE__) . '/upgrade/upgrade_2_1_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_2_1_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------'); 
            
            include_once dirname(__FILE__) . '/upgrade/upgrade_2_2_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_2_2_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('------------------------------------------------------'); 
       
            include_once dirname(__FILE__) . '/upgrade/upgrade_2_3_0.php';
            CorreosOficialUtils::writeInstallErrorLog('Se termina de ejecutar upgrade_2_3_0 OK');
            CorreosOficialUtils::writeInstallErrorLog('-------------------------------------------------------');

            // instlar nuevos controladores 
            $module->installTab('AdminCorreosOficialOrder', $module->l('Order', 'correosoficial'), 'AdminCorreosOficialCronProcess', 0);
            CorreosOficialUtils::writeInstallErrorLog('Controlador Order OK');
            
            $module->installTab('AdminCorreosOficialUtilitiesAjax', $module->l('Utilities Ajax', 'correosoficial'), 'AdminCorreosOficialCronProcess', 0);
            CorreosOficialUtils::writeInstallErrorLog('Controlador Utilities Ajax OK');

            CorreosOficialIndexes::checkIfIndexesExists();
            CorreosOficialUtils::writeInstallErrorLog('Indices Ok');

            // Si va bien, resetea el estado de la actualización
            Configuration::updateValue('CORREOS_OFICIAL_UPDATE_STATUS', 'success');

            // Dejar este log siempre al final.
            CorreosOficialUtils::writeInstallErrorLog('Actualización completa');
            PrestaShopLogger::addLog('Actualización del módulo, método CorreosOficial::mustUpdate Correcta: ' . $from_version_to_old_version,  self::LOG_SEVERITY_LEVEL_INFORMATIVE);

        } catch (Exception $e) {
            Configuration::updateValue('CORREOS_OFICIAL_UPDATE_STATUS', 'error');
            PrestaShopLogger::addLog('Actualización del módulo, método CorreosOficial::mustUpdate Fallida: ' . $from_version_to_old_version.". Vea el archivo modules/correosoficial/sql/install_error.log",  self::LOG_SEVERITY_LEVEL_WARNING);
            PrestaShopLogger::addLog('Actualización del módulo, método CorreosOficial::mustUpdate Fallida: ' . $e->getMessage(), self::LOG_SEVERITY_LEVEL_ERROR);
            
            // Muestra un mensaje de error en la ventana modal de instalación
            $context = Context::getContext();
            $context->controller->errors[] = $module->l('An error occurred during the module update. Please check the logs.');
            
            Configuration::updateValue('CORREOS_OFICIAL_UPDATING', false);

            // Puede no existir la tabla con nueva instalación;
            return false;
        }

        // Actualizamos versiones
        Configuration::updateValue('CORREOS_OFICIAL_VERSION', CORREOS_OFICIAL_VERSION);
        Db::getInstance()->update('module', ['version' => CORREOS_OFICIAL_VERSION], 'name="' . $module->name . '"');

        Configuration::updateValue('CORREOS_OFICIAL_UPDATING', false);

        return true;
    }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update
     */
    public function install()
    {
        global $install_error;

        Configuration::updateValue('CORREOS_OFICIAL_VERSION', CORREOS_OFICIAL_VERSION);

        // Installing tables in db
        include_once dirname(__FILE__) . '/sql/install.php';

        // Excepto 1062: Errores de clave duplicada, se muestra excepción
        if (!empty($install_error) && !strstr($install_error, '1062')) {
            error_log('INSTALL_ERROR_2: ' . $install_error);
            $this->_errors[] = $this->l($install_error);
            return false;
        }

        if (!extension_loaded('curl')) {
            $this->_errors[] = $this->l('You have to enable the CURL extension on your server to install this module', 'correosoficial');
            return false;
        }

        // Para versiones inferiores a PS8, Instalamos Override de Carrito
        if (defined('_PS_VERSION_')) {
            if (version_compare(_PS_VERSION_, '8.0.0', '<')) {

                $overrides = [
                    [
                        'src'    => 'classes/Cart.php',
                        'name'   => 'Cart.php',
                        'exist'  => false
                    ],
                    [
                        'src'    => 'classes/checkout/PaymentOptionsFinder.php',
                        'name'   => 'PaymentOptionsFinder.php',
                        'exist'  => false
                    ],
                ];

                foreach ($overrides as $override) {
                    $src = str_replace('upgrade/', '', dirname(__FILE__) . '/overrides/' . $override['src']);
                    $dest = _PS_ROOT_DIR_ . '/override/' . $override['src'];

                    if (file_exists($dest)) {
                        if (md5_file($src) === md5_file($dest)) {
                            $override['exist'] = true;
                        }
                        continue;
                    }

                    if (!is_dir(dirname($dest))) {
                        mkdir(dirname($dest), 0777, true);
                    }

                    if (copy($src, $dest)) {
                        PrestaShopAutoload::getInstance()->generateIndex();
                    }
                }
            }
        } 

        return parent::install() &&
            $this->installTab('AdminCorreosOficialSettings', $this->l('Settings', 'correosoficial'), 'AdminCorreosOficialCronProcess') &&
            $this->installTab('AdminCorreosOficialUtilities', $this->l('Utilities', 'correosoficial'), 'AdminCorreosOficialCronProcess') &&
            $this->installTab('AdminCorreosOficialNotifications', $this->l('Notifications', 'correosoficial'), 'AdminCorreosOficialCronProcess') &&
            $this->installAdminControllerTab('AdminCorreosOficialSGAProcess', 'SGA Process', false) &&
            $this->registerHook('displayHeader') &&
            $this->registerHook('displayAdminOrder') &&
            $this->registerHook('displayAdminAfterHeader') &&
            $this->registerHook('displaybackOfficeHeader') &&
            $this->registerHook('displayCarrierExtraContent') &&
            $this->registerHook('displayOrderConfirmation') &&
            $this->registerHook('actionCarrierUpdate') &&
            $this->registerHook('actionFilterDeliveryOptionList') && // PS 8
            $this->registerHook('actionPresentPaymentOptions') &&
            $this->registerHook('actionValidateStepComplete') &&
            $this->registerHook('actionOrderStatusUpdate') &&
            $this->registerHook('actionCorreosAdminControllers') &&
            $this->registerHook('actionAdminControllerSetMedia');
    }

    public function deleteLabelFromTables()
    {
        // Obtener la instancia de la base de datos de PrestaShop
        $db = Db::getInstance();

        $tableExists = Db::getInstance()->ExecuteS('SHOW TABLES LIKE "'. _DB_PREFIX_ .'correos_oficial_saved_orders"');

        if (!$tableExists) {
            return false;
        }

        $table_orders = _DB_PREFIX_ . 'correos_oficial_saved_orders';
        $table_returns = _DB_PREFIX_ . 'correos_oficial_saved_returns';
        
        try {
            $column_exists_orders = $db->executeS("SHOW COLUMNS FROM `$table_orders` LIKE 'label'");
            $column_exists_returns = $db->executeS("SHOW COLUMNS FROM `$table_returns` LIKE 'label'");

            if ($column_exists_orders || $column_exists_returns) {
                if ($column_exists_orders) {
                    $db->execute("ALTER TABLE `$table_orders` DROP COLUMN label");
                }
                if ($column_exists_returns) {
                    $db->execute("ALTER TABLE `$table_returns` DROP COLUMN label");
                }
                error_log("CORREOS ECOMMERCE PRESTASHOP: SE HAN ELIMINADO CORRECTAMENTE EL CAMPO LABEL DE LAS TABLAS  $table_orders y  $table_returns");
            }
        } catch (Exception $e) {
            error_log('Error: ' . $e->getMessage());
        }
    }

    public function uninstall()
    {

        // PS configs
        Configuration::deleteByName('CORREOS_OFICIAL_VERSION');
        Configuration::deleteByName('CORREOS_OFICIAL_LAST_NOTIFICATIONS_CALL');
        Configuration::deleteByName('CORREOS_OFICIAL_UPDATE_STATUS');
        Configuration::deleteByName('CORREOS_OFICIAL_UPDATING');

        $analitica = (new Analitica())->uninstallCall();


        // Para versiones inferiores a PS8, Desinstalamos Override de Carrito
        if (defined('_PS_VERSION_')) {
            if (version_compare(_PS_VERSION_, '8.0.0', '<')) {

                $overrides = [
                    [
                        'src'    => 'classes/Cart.php',
                        'name'   => 'Cart.php',
                    ],
                    [
                        'src'    => 'classes/checkout/PaymentOptionsFinder.php',
                        'name'   => 'PaymentOptionsFinder.php',
                    ],
                ];

                foreach ($overrides as $override) {
                    $dest = _PS_ROOT_DIR_ . '/override/' . $override['src'];
                    if (file_exists($dest)) {
                        unlink($dest);
                    }
                }

                PrestaShopAutoload::getInstance()->generateIndex();
            }
        }

        // Uninstall tables
        include_once dirname(__FILE__) . '/sql/uninstall.php';
        return parent::uninstall() &&
            $this->uninstallTab('AdminCorreosOficialSettings') &&
            $this->uninstallTab('AdminCorreosOficialUtilities') &&
            $this->uninstallTab('AdminCorreosOficialNotifications') &&
            $this->uninstallTab('AdminCorreosOficialCronProcess') &&
            $this->unregisterHook('actionCorreosAdminControllers') &&
            $this->uninstallAdminControllerTab('AdminCorreosOficialSGAProcess');



    }

    public function disable($force_all = false)
    {
        if (Analitica::gdprAccepted()) {
            (new Analitica())->disableCall();
        }

        return parent::disable($force_all);
    }

    public function enable($force_all = false)
    {
        if (Analitica::gdprAccepted()) {
            (new Analitica())->moduleRecord();
        }

        return parent::enable($force_all);
    }

    public function installTab($class_name, $name, $parent, $active = 1)
    {
        $db =  \Db::getInstance();
        $language_ids = Language::getIDs(false);
        $needParent = Tab::getIdFromClassName('AdminCorreosOficialCronProcess');

        $query = "SELECT id_tab FROM " . _DB_PREFIX_ . "tab WHERE class_name='SELL'";

        if (empty($needParent)) {
            $main_tab = new Tab();
            $main_tab->name = array_fill_keys($language_ids, 'Correos Ecommerce');
            $main_tab->class_name = 'AdminCorreosOficialCronProcess';
            // Instalamos el módulo bajo el menú "VENDER" en la administración
            $main_tab->id_parent = $db->getValue($query);
            $main_tab->position = 6;
            $main_tab->module = $this->name;

            if (version_compare(_PS_VERSION_, '1.7.0', '>=') === true) {
                $main_tab->icon = 'ico';
            }

            $main_tab->save();
        }

        $tab = new Tab();
        $tab->active = $active;
        $tab->id_parent = (int) Tab::getIdFromClassName($parent);
        $tab->name = array();
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = $name;
        }
        $tab->class_name = $class_name;
        $tab->module = $this->name;

        return $tab->add();
    }

    protected function installAdminControllerTab($className, $tabName, $visible = true, $parentClassName = null)
    {
        if (Tab::getIdFromClassName($className)) {
            return true; // Ya registrado
        }

        $tab = new Tab();
        $tab->active = $visible ? 1 : 0;
        $tab->class_name = $className;
        $tab->module = $this->name;

        $tab->name = [];
        foreach (Language::getLanguages() as $lang) {
            $tab->name[$lang['id_lang']] = $tabName;
        }

        $tab->id_parent = $parentClassName
            ? (int) Tab::getIdFromClassName($parentClassName)
            : 0; // raíz

        return $tab->add();
    }

    protected function uninstallAdminControllerTab($className)
    {
        $id_tab = (int) Tab::getIdFromClassName($className);
        if ($id_tab) {
            $tab = new Tab($id_tab);
            return $tab->delete();
        }
        return true;
    }

    /**
     * @return bool
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public function uninstallTab($class_name)
    {
        $tab = new Tab();

        return $tab->delete();
    }

    public function checkCron()
    {

        // CRON TRANSPORTE

        $CronInterval = CorreosOficialConfig::getValueByName('CronInterval');
        $CronLastExecutionTime = new DateTime(CorreosOficialConfig::getValueByName('CronLastExecutionTime'));
        
        // Sumamos el intervalo a la fecha dada
        $CronLastExecutionTime->modify("+$CronInterval hours");

        // Comprobamos si se tiene que ejecutar
        if ($CronLastExecutionTime <= new DateTime()) {

            // Empezamos cambiando la fecha para evitar posibles repeticiones
            CorreosOficialConfig::setValueByName('CronLastExecutionTime', date('Y-m-d H:i:s'));

            $ini_time = CorreosOficialLog::logDate();

            try {
                $activate_tracking_cron = ( new CorreosOficialConfig )->getValueByName('ActivateAutomaticTracking');

                if ($activate_tracking_cron == 'on') {
                    $cron = new CronCorreosOficial();
                    $cron->cronInit();
                }		
            } catch (Exception $e) {
                $cron_error_log = dirname(__FILE__) . "/log/cron_error_log.txt";
    
                file_put_contents($cron_error_log, "[" . $ini_time . "] ", FILE_APPEND);
                file_put_contents($cron_error_log, $e->getMessage(), FILE_APPEND);
    
                $end_time = CorreosOficialLog::logDate();
    
                file_put_contents($cron_error_log, " [" . $end_time . "]" . PHP_EOL . PHP_EOL, FILE_APPEND);
                error_log('Excepción capturada 15500: ' . $e->getMessage() . "\n");
            }
        }

        // CRON SGA. 

        // Stock
        $SGAOrderUpdateStock = CorreosOficialConfig::getValueByName('SGAOrderUpdateStock');
        $SGAStockCronInterval = CorreosOficialConfig::getValueByName('SGAStockCronInterval');
        $SGAStockCronLastExecutionTime = new DateTime(CorreosOficialConfig::getValueByName('SGAStockCronLastExecutionTime'));

        // Sumamos el intervalo a la fecha dada
        $SGAStockCronLastExecutionTime->modify("+$SGAStockCronInterval hours");

        // Comprobamos si se tiene que ejecutar
        if ($SGAOrderUpdateStock == 'on' && $SGAStockCronLastExecutionTime <= new DateTime()) {

            // Empezamos cambiando la fecha para evitar posibles repeticiones
            CorreosOficialConfig::setValueByName('SGAStockCronLastExecutionTime', date('Y-m-d H:i:s'));

            // Propietario, Cliente y Almacén en la configuración del módulo
            $owner      = CorreosOficialConfig::getValueByName('SGAOwner');
            $customer   = CorreosOficialConfig::getValueByName('SGACustomer');
            $store      = CorreosOficialConfig::getValueByName('SGAStore');

            CorreosOficialSGALog::rotateErrorLog();
            CorreosOficialSGALog::rotateUpdateStockCronLog();

            // Escritura al log de depuración
            CorreosOficialHelpers::writeToLog('sga', 'Comienza el Cron de Actualización de Stock.');

            /* Escritura al cron del log */
            CorreosOficialHelpers::writeToUpdateStockCronLog('---');
            CorreosOficialHelpers::writeToUpdateStockCronLog('CorreosEcomSGA: LOG del Cron de Actualización de Stock.');
            CorreosOficialHelpers::writeToUpdateStockCronLog('Llamada de Actualización de Stock. Propietario['. $owner. '] Cliente['. $customer. '] Almacén['. $store .']');

            // Check conexion SGA
            if (!(new CorreosOficialSGARest)->checkConnectivity($owner, $store, $this->context->shop->id)) {
                CorreosOficialHelpers::writeToUpdateStockCronLog('ERROR: No se ha podido conectar con el SGA. Compruebe los datos de configuración.');
                CorreosOficialHelpers::writeToLog('sga', 'ERROR: No se ha podido conectar con el SGA. Compruebe los datos de configuración.');
            }else{
                //Actualiza el stock de todos los productos del catalogo
                CorreosOficialSGA::updateAllProductsStock();
            }

            CorreosOficialHelpers::writeToUpdateStockCronLog('Fin Actualización de Stock.');
            CorreosOficialHelpers::writeToLog('sga', 'Fin Actualización de Stock.');
        }

        // Order Status Tracking
        $SGAOrderStatusTracking = CorreosOficialConfig::getValueByName('SGAOrderStatusTracking');
        $SGAOrderStatusTrackingCronInterval = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingCronInterval');
        $SGAOrderStatusTrackingCronLastExecutionTime = new DateTime(CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingCronLastExecutionTime'));

        // Sumamos el intervalo a la fecha dada
        $SGAOrderStatusTrackingCronLastExecutionTime->modify("+$SGAOrderStatusTrackingCronInterval hours");

        // Comprobamos si se tiene que ejecutar
        if ($SGAOrderStatusTracking == 'on' && $SGAOrderStatusTrackingCronLastExecutionTime <= new DateTime()) {

            // Empezamos cambiando la fecha para evitar posibles repeticiones
            CorreosOficialConfig::setValueByName('SGAOrderStatusTrackingCronLastExecutionTime', date('Y-m-d H:i:s'));

            // Propietario, Cliente y Almacén en la configuración del módulo
            $owner      = CorreosOficialConfig::getValueByName('SGAOwner');
            $customer   = CorreosOficialConfig::getValueByName('SGACustomer');
            $store      = CorreosOficialConfig::getValueByName('SGAStore');

            CorreosOficialSGALog::rotateErrorLog();
            CorreosOficialSGALog::rotateUpdateStockCronLog();

            // Escritura al log de depuración
            CorreosOficialHelpers::writeToLog('sga', 'Comienza el Cron de Seguimiento de Estado de Pedido.');

            /* Escritura en el log del "Cron de Seguimiento de Estado de Pedido" */
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog('---');
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog('CorreosEcomSGA: LOG del Cron de Seguimiento de Estado de Pedido.');
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog('Llamada de Seguimiento de Estado de Pedido. Propietario['. $owner. '] Cliente['. $customer. '] Almacén['. $store .']');

            // Check conexion SGA
            if (!(new CorreosOficialSGARest)->checkConnectivity($owner, $store, $this->context->shop->id)) {
                CorreosOficialHelpers::writeToOrderStatusTrackingCronLog('ERROR: No se ha podido conectar con el SGA. Compruebe los datos de configuración.');
                CorreosOficialHelpers::writeToLog('sga', 'ERROR: No se ha podido conectar con el SGA. Compruebe los datos de configuración.');
            }else{
                //Actualiza el estado de todos los pedidos
                CorreosOficialSGA::updateAllOrdersStatuses();
            }


            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog('Fin de la ejecución de Seguimiento de Estado de Pedido.');
            CorreosOficialHelpers::writeToLog('sga', 'Fin Seguimiento de Estado de Pedido.');

        }
        
    }

    /**
     * Hook Detalles del usuario
     */
    public function hookOrderDetailDisplayed($params)
    {
        global $co_module_url_ps;

        // Carrier de prestashop
        $carrier = new Carrier((int) ($params['order']->id));

        if ($carrier->external_module_name != 'correosoficial') {
            return false;
        }

        $saved_order = new CorreosOficialOrderDao();
        $saved_order_record = $saved_order->getShippingNumberByOrderId($params['order']->id);

        // Salimos si el envío todavía no se ha prerregistrado.
        if (!isset($saved_order_record[0])) {
            return;
        }

        $shipping_number = $saved_order_record[0]->shipping_number;

        $this->context->smarty->assign('co_base_dir', $co_module_url_ps);
        $this->context->smarty->assign('shipping_number', $shipping_number);

        return $this->display(__FILE__, 'views/templates/hook/orderDetail.tpl');
    }

    /**
     * Hook Inicio, Ajustes, Utilidades
    -*/
    public function hookdisplaybackOfficeHeader($params)
    {
        // CRON
        $this->checkCron();
     
        // Exponer variables para el uso de los js
        $JSVars = array();

        $this->context->controller->addCSS($this->_path . 'views/css/tab.css');
        
        /* ps_edition_basic: módulo que cambia el backoffice a "new theme (blanco)". Cambiamos el logo a "oscuro" */
        if (Module::isInstalled('ps_edition_basic') && Module::isEnabled('ps_edition_basic')) {
            $this->context->controller->addCSS($this->_path . 'views/css/tab_new_theme_admin.css');
        }

        /* Lo cargamos si es de AdminOrder o es un controlador de CorreosOficial */
        if ($this->context->controller->php_self == 'AdminOrders' || Tools::getValue('controller') == 'AdminOrders' || stristr(Tools::getValue('controller'), $this->name)) {
            $this->context->controller->addCSS($this->_path . 'views/css/global.css');
        }

        // Se fuerza la carga de Jquery antes que los javascript del módulo
        if (stristr(Tools::getValue('controller'), $this->name)) {
            $this->context->controller->addJquery();
            $this->context->controller->addJS($this->_path . 'js/prestashop.js?v=' . time());

            $this->context->controller->addCSS($this->_path . 'views/css/bootstrap.min.css');
            $this->context->controller->addCSS($this->_path . 'views/css/back.css');

            $this->context->controller->addJS($this->_path . 'views/js/bootstrap.bundle.min.js');
            $this->context->controller->addJS($this->_path . 'js/back.js');

            $controller_name = Tools::getValue('controller');

            switch ($controller_name) {
                case 'AdminCorreosOficialHome':
                    $this->context->controller->addCSS($this->_path . 'views/css/home.css');

                    $this->context->controller->addJS($this->_path . 'views/js/jquery.validate.min.js');
                    $this->context->controller->addJS($this->_path . 'views/js/commons/custom-validators.js');
                    $this->context->controller->addJS($this->_path . 'views/js/commons/home.js');
                    break;
                case 'AdminCorreosOficialSettings':
                    $this->context->controller->addCSS($this->_path . 'views/css/settings.css');

                    $this->context->controller->addJS($this->_path . 'views/js/jquery.validate.min.js');
                    $this->context->controller->addJS($this->_path . 'views/js/commons/custom-validators.js');
                    $this->context->controller->addJS($this->_path . 'views/js/commons/common-settings.js');
                    $this->context->controller->addJS($this->_path . 'views/js/commons/customs-processing.js');

                    $this->context->controller->addJS($this->_path . 'js/customer-data.js?v=' . time());
                    $this->context->controller->addJS($this->_path . 'js/senders.js');
                    $this->context->controller->addJS($this->_path . 'js/user-configuration.js');
                    $this->context->controller->addJS($this->_path . 'js/products.js');
                    $this->context->controller->addJS($this->_path . 'js/zones-carriers.js');
                    $this->context->controller->addJS($this->_path . 'js/sga-configuration.js?v=' . time());

                    // URLs para ajax
                    $JSVars['AdminCorreosOficialSGAProcess'] = $this->context->link->getAdminLink('AdminCorreosOficialSGAProcess');

                    break;
                case 'AdminCorreosOficialUtilities':
                    $this->context->controller->addCSS($this->_path . 'views/css/utilities.css');

                    $this->context->controller->addJS($this->_path . 'js/utilities.js?v=' . time());
                    break;
                case 'AdminCorreosOficialFaq':
                    break;
                case 'AdminCorreosOficial':
                    $this->context->controller->addJS($this->_path . 'views/js/ajax.js');
                    break;
                case 'AdminCorreosOficialNotifications':
                    $this->context->controller->addCSS($this->_path . 'views/css/notification.css');
                    $this->context->controller->addJS($this->_path . 'js/notification.js');
                    break;

                default:
            }

        // Controladores que no son de CorreosOficial
        }else{
            switch (Tools::getValue('controller')) {
                 // Listado de Pedidos
                case 'AdminOrders':
                    $this->context->controller->addJS($this->_path . 'js/sga-orders-view.js?v=' . time());

                    // URLs para ajax
                    $JSVars['AdminCorreosOficialSGAProcess'] = $this->context->link->getAdminLink('AdminCorreosOficialSGAProcess');

                    break;
                default:
            }

        }

        // Exponer variables para el uso de los js
        Media::addJsDef($JSVars);
    }

    /**
     * Hook de Checkout
     */
    public function hookDisplayHeader()
    {

        // Exponer variables JS
        $CorreosOficialCheckoutModuleFront = $this->context->link->getModuleLink('correosoficial', 'checkout');

        Media::addJsDef([
            'CorreosOficialCheckoutModuleFront'      => $CorreosOficialCheckoutModuleFront
        ]);

        $this->checkCron();

        if ($this->context->controller->php_self == 'order') {
            $this->context->controller->addCSS($this->_path . 'views/css/checkout.css');
            $this->context->controller->addCSS($this->_path . 'views/css/global.css');


            $google_api_key = CorreosOficialConfig::getValueByName('GoogleMapsApi');
            $this->context->controller->registerJavascript('modules-correosoficial', 'https://maps.googleapis.com/maps/api/js?callback=Function.prototype&key=' . $google_api_key, ['server' => 'remote', 'position' => 'bottom', 'priority' => 20, 'attributes' => 'async']);
            $this->context->controller->addJS($this->_path . 'js/prestashop.js');
            $this->opcIsActive();
        }
    }

    public function opcIsActive()
    {
        $module = Module::getInstanceByName('onepagecheckoutps');

        if ($module && $module->active) {
            $this->context->controller->addCSS($this->_path . 'views/css/opc.css');

            if ($this->themeExists()) {
                $this->context->controller->addCSS(
                    $this->_path . 'views/css/warehouse-theme-enabled.css'
                );
            }
            return 'active';
        }

        $this->context->controller->registerJavascript(
            'module-checkout',
            $this->_path . 'js/checkout.js?v=' . $this->versionJS,
            ['server' => 'remote', 'position' => 'bottom']
        );

        return 'no active';
    }

    public function themeExists()
    {
        $query = "SELECT theme_name FROM " . CorreosOficialUtils::getPrefix()
            . "shop WHERE theme_name LIKE '%warehouse%' AND id_shop = 1";

        $record = Db::getInstance()->getRow($query);

        return !empty($record['theme_name']);
    }

    public function hookActionCarrierUpdate($params)

    {
        if (Configuration::get('PS_MULTISHOP_FEATURE_ACTIVE')) {
            $shopAssociations = Tools::getValue('checkBoxShopAsso_carrier');
            if (isset($shopAssociations)) {
                foreach (Shop::getShops(true, null, true) as $shop) {
                    $active = (array_key_exists($shop, $shopAssociations)) ? 1 : 0;
                    CorreosOficialCarrier::updateProductFromCarriersPS($params['id_carrier'], $params['carrier']->id, $active, $shop);
                }
            }
        } else {
            // Actualización de carrier en ps_correos_oficial_products (correosoficial)
            CorreosOficialCarrier::updateProductFromCarriersPS($params['id_carrier'], $params['carrier']->id, $params['carrier']->active, $this->context->shop->id);
        }

        // Actualización de correos_oficial_carriers_products (correosoficial)
        if ($carrier_product = (new CorreosOficialCarrierProduct())->getByCarrierAndShop($params['id_carrier'], $this->context->shop->id)) {
            $carrier_product->set_id_carrier($params['carrier']->id);
            $carrier_product->update();
        }

        // Actualización de carrier en ps_orders (prestashop)
        CorreosOficialCarrier::updateOrdersFromCarriersPS('orders', $params['id_carrier'], $params['carrier']->id);

        // Actualización de carrier en ps_correos_oficial_orders (correosoficial)
        CorreosOficialCarrier::updateOrdersFromCarriersPS('correos_oficial_orders', $params['id_carrier'], $params['carrier']->id);
    }

    public function hookActionAdminControllerSetMedia($params)
    {

        // Exponer variables JS
        $downloadUrl = $this->context->link->getAdminLink('AdminCorreosOficialDownloadPdf');
        $AdminCorreosOficialOrderUrl = $this->context->link->getAdminLink('AdminCorreosOficialOrder');
        $AdminCorreosOficialUtilitiesProcess = $this->context->link->getAdminLink('AdminCorreosOficialUtilitiesProcess');
        $AdminCorreosOficialCustomerDataProcess = $this->context->link->getAdminLink('AdminCorreosOficialCustomerDataProcess');
        $CorreosOficialCheckoutModuleFront = $this->context->link->getModuleLink('correosoficial', 'checkout');

        Media::addJsDef([
            'downloadLabelUrl'                       => $downloadUrl,
            'AdminCorreosOficialOrderUrl'            => $AdminCorreosOficialOrderUrl,
            'AdminCorreosOficialUtilitiesProcess'    => $AdminCorreosOficialUtilitiesProcess,
            'AdminCorreosOficialCustomerDataProcess' => $AdminCorreosOficialCustomerDataProcess,
            'CorreosOficialCheckoutModuleFront'      => $CorreosOficialCheckoutModuleFront
        ]);

        /* Para versiones inferiores a 1.7.7.0 */
        if (version_compare(_PS_VERSION_, '1.7.7.0', '<')) {
            // Se añade isset para contemplar bug de PS 1.7.6.2
            if (Tools::getValue('vieworder') || isset($_GET['vieworder'])) {
                
                $this->loadCommonContent();
                $this->context->controller->addJS($this->_path . 'views/js/commons/custom-validators.js');
                $this->context->controller->addJS($this->_path . 'js/library/admin-order.js?v=' . $this->versionJS);
                $this->context->controller->addJS($this->_path . 'js/admin-order.js?v=' . $this->versionJS);

            } else if ( Tools::getValue('vieworder') || isset($_GET['vieworder']) ){
                $this->loadCommonContent();
                
                $ecomsgaPath = _PS_MODULE_DIR_ . 'correosecomsga/views/js/historic-table.js';
                $this->context->controller->addJS($ecomsgaPath);
            }
            /* Para versiones superiores a 1.7.7.0 */
        } else {
            if ( Tools::getValue('controller') == 'AdminOrders' && Tools::getValue('id_order') != false ) {

                $this->loadCommonContent();
                $this->context->controller->addJS($this->_path . 'views/js/bootstrap.min.js');
                $this->context->controller->addJS($this->_path . 'views/js/commons/custom-validators.js');
                $this->context->controller->addJS($this->_path . 'js/library/admin-order.js?v=' . $this->versionJS);
                $this->context->controller->addJS($this->_path . 'js/admin-order.js?v=' . $this->versionJS);

                $google_api_key = CorreosOficialConfig::getValueByName('GoogleMapsApi');
                if($google_api_key){
                    $this->context->controller->addJS('https://maps.googleapis.com/maps/api/js?callback=Function.prototype&key=' . $google_api_key, true);
                }
            } else if ( Tools::getValue('controller') == 'AdminOrders' && Tools::getValue('id_order') != false ) {
                $this->loadCommonContent();
                $this->context->controller->addJS($this->_path . 'views/js/bootstrap.min.js');

                $ecomsgaPath = _PS_MODULE_DIR_ . 'correosecomsga/views/js/historic-table.js';
                $this->context->controller->addJS($ecomsgaPath);
            }
        }
    }

    public function loadCommonContent() {
        // css
        $this->context->controller->addCSS($this->_path . 'views/css/datatables/jquery.dataTables.css');
        $this->context->controller->addCSS($this->_path . 'views/css/admin-order.css');

        // js
        $this->context->controller->addJS($this->_path . 'views/js/popper.min.js');
        $this->context->controller->addJS($this->_path . 'js/prestashop.js');
        $this->context->controller->addJS($this->_path . 'views/js/jquery.validate.min.js');
        $this->context->controller->addJS($this->_path . 'views/js/datatables/jquery.dataTables.js');
    }

    public function hookDisplayAdminOrder($params)
    {
        global $co_module_url_ps;
    
        $module_dir = _PS_MODULE_DIR_ . '/correosoficial/';
        require_once dirname(__FILE__) . '/classes/CorreosOficialAdminOrderHook.php';

        $coaho = new CorreosOficialAdminOrderHook($this->context, $module_dir, $this);

        $analitica = new Analitica();
        if (Module::isEnabled($this->name) && $analitica->gdpr(Tools::getAllValues())) {
            $this->smarty->assign("co_base_dir", $co_module_url_ps);
            return $this->display(__FILE__, 'views/templates/admin/correosGdpr.tpl');
        }


        // Mientras el pedido no está enviado OK al SGA, 
        // ya sea porque la llamada API terminó en error, 
        // se encuentra en un estado que no lanza el envío automático, 
        // o cualquier otro motivo, el bloque de transporte dentro del 
        // pedido permanece activo (no se oculta). El bloque de 
        // transporte completo: pre-registro, recogida, devolución.
        
        // Pedido Correos
        $co_order = new CorreosOficialOrder($params['id_order']);
        
        // Pedido SGA
        $co_sga_orders_status = CorreosOficialSgaOrdersStatus::getOrderStatusByOrderId($params['id_order']);

        // Pedido Prestashop
        $ps_order = new Order($params['id_order']);

        if (
            ( $this->SGAIsActive && $ps_order->getCurrentState() ==  CorreosOficialConfig::getValueByName('SGAProcessStatus') ) ||
            ( $this->SGAIsActive && Validate::isLoadedObject($co_sga_orders_status) && !Validate::isLoadedObject($co_order))
        ) {
            return $coaho->correosecomsgaOrderTracking();
        } else {
            return $coaho->hookDisplayAdminOrder();
        }
        
    }

    public function hookActionOrderStatusUpdate($params)
    {
        // Estas acciones solo están disponibles si SGA está activo
        if (!$this->SGAIsActive) {
            return;
        }

        // Check si el pedido ha sido pre-registrado en Correos, si ha sido no hacemos nada al cambiar de estado
        $co_order = new CorreosOficialOrder((int) $params['id_order']);
        if (Validate::isLoadedObject($co_order)) {
            return;
        }

        $new_os  = $params['newOrderStatus'];
        $new_os_id = (int) $new_os->id;
        $order = new \Order((int) $params['id_order']);
        $orders = array();

        // Para controlar si viene del checkout
        $history = $order->getHistory($this->context->language->id);
        if (count($history) < 1) {
            return;
        }
        
        // El cambio se ha hecho desde la página individual del pedido
        $isOrderDetailPage = false;
        if(isset($_POST["update_order_status_action_bar"])){
            $isOrderDetailPage = true;
        }

        // Estado para operaciones masivas desde el listado de pedidos
        if(isset($_POST['change_orders_status'])){
            $new_os_id = $_POST['change_orders_status']['new_order_status_id'];
            $orders    = array_keys($_POST['change_orders_status']['order_ids']);
        }else{
            $orders[]  = (int) $params['id_order'];
        }

        $idStateSGAStatusPrepare = (int) CorreosOficialConfig::getValueByName('SGA_STATUS_PREPARE');
        $idStateSGAProcess = (int) CorreosOficialConfig::getValueByName('SGAProcessStatus');
        $idStateCanceled = (int) CorreosOficialConfig::getValueByName('SGA_STATUS_CANCELLED');

        $sgaStates = [
            $idStateSGAStatusPrepare => 'sendOrderToWarehouse',
            $idStateSGAProcess       => 'sendOrderToWarehouse',
            $idStateCanceled         => 'cancelOrderOnWarehouse',
        ];

        if (isset($sgaStates[$new_os_id])) {
            $route = $sgaStates[$new_os_id];

            // Redirigir al controlador del módulo
            $url = $this->context->link->getAdminLink('AdminCorreosOficialSGAProcess', true, [], [
                'configure'  => $this->name,
                'action'     => $route,
                'orders'     => $orders,
                'ajax'       => false,
                'adminorder' => $isOrderDetailPage
            ]);

            Tools::redirectAdmin($url);
        }
    }

    /** Hook CheckOut para comprobar el código postal en office/citypaq */
    public function hookActionValidateStepComplete($params)
    {
        if ($params['step_name'] != 'delivery') {
            return;
        }

        $id_carrier = $params['cart']->id_carrier;
        if (empty($id_carrier)) {
            $params['completed'] = false;
        } else {
            $carrier = CorreosOficialCarrier::getCarrier($id_carrier);
            $carrier_type = $carrier['product_type'];

            if ($carrier_type == 'citypaq') {
                if ($params['request_params']['SearchCityPaqByCPInput_' . $id_carrier] == '') {
                    $this->context->controller->errors[] = $this->l('Find and select a CityPaq', 'correosoficial');
                    $params['completed'] = false;
                } else {
                    if ($params['request_params']['CityPaqSelect_' . $id_carrier] == 'none') {
                        $this->context->controller->errors[] = $this->l('Find and select a CityPaq', 'correosoficial');
                        $params['completed'] = false;
                    }
                }
            }

            if ($carrier_type == 'office') {
                if ($params['request_params']['SearchOfficeByCPInput_' . $id_carrier] == '') {
                    $this->context->controller->errors[] = $this->l('Find and select an office', 'correosoficial');
                    $params['completed'] = false;
                } else {
                    if ($params['request_params']['OfficeSelect_' . $id_carrier] == 'none') {
                        $this->context->controller->errors[] = $this->l('Find and select an office', 'correosoficial');
                        $params['completed'] = false;
                    }
                }
            }

            if ($carrier_type == 'pudocex') {
                if ($params['request_params']['SearchPudoCEXByCPInput_' . $id_carrier] == '') {
                    $this->context->controller->errors[] = $this->l('Find and select an PUDO', 'correosoficial');
                    $params['completed'] = false;
                } else {
                    if ($params['request_params']['PudoCEXSelect_' . $id_carrier] == 'none') {
                        $this->context->controller->errors[] = $this->l('Find and select an PUDO', 'correosoficial');
                        $params['completed'] = false;
                    }
                }
            }

            // Borramos posibles request almacenados
            if ($carrier_type != 'citypaq' && $carrier_type != 'office' && $carrier_type != 'pudocex') {
                (new CorreosOficialRequest())->deleteByCartId($params['cart']->id);
            }

        }
    }

    /** Hook CheckOut para guardar los datos del pedido */
    public function hookDisplayOrderConfirmation ($params)
    {
        // Solo si SGA está activo
        if ($this->SGAIsActive) {

            $idShop = (int) $this->context->shop->id;
            /** @var Order $order */
            $order = $params['order'];

            $id_order = (int) $order->id;
            $id_state = (int) $order->current_state;

            // Estado "En proceso SGA"
            $idStateSGAProcess = (int) CorreosOficialConfig::getValueByName('SGAProcessStatus');
            if ($id_state == $idStateSGAProcess) {

                // Enviamos el pedido al SGA
                CorreosOficialSGA::sendOutgoingOrder([[
                    'id_order' => $id_order,
                    'id_shop'  => $idShop,
                    'company'  => 'Correos',
                    'die'      => false
                ]]);
                
            }
        }
    }

    /** Hook CheckOut para filtrar productos a mostrar (PS 8) */
    public function hookActionFilterDeliveryOptionList(array $params)
    {   
        $context = \Context::getContext();
        
        // Evitar ejecución en back office
        if (isset($context->controller->controller_name) && $context->controller->controller_name === 'AdminCustomersController') {
            return;
        }

        // Validar que exista carrito
        if (empty($params['cart']) || !Validate::isLoadedObject($params['cart'])) {
            return; // Salimos si no hay carrito válido
        }
        
        // Aplicamos reglas de carrito para transportistas
        CorreosOficialCheckout::filterCheckoutCarriers($params['cart'], $params['delivery_option_list']);
    }

    /** Hook CheckOut para mostrar la información adicional de los productos */
    public function hookdisplayCarrierExtraContent($params)
    {

        global $co_module_url_ps;
        $return = false;

        $carrier = $params['carrier'];

        if (!isset($carrier['external_module_name']) && $carrier['external_module_name'] != $this->name) {
            $return = true;
        }

        $cart = $params['cart'];
        if (!$cart->id_address_delivery) {
            $return = true;
        }

        $result = CorreosOficialCheckout::getCarrierParams($carrier['id']);

        if (!isset($result)) {
            $return = true;
        }

        if ($return) {
            return false;
        }

        // Google Maps Data
        $google_maps_config = CorreosOficialCheckout::getValueConf('GoogleMapsApi', 'correos_oficial_configuration');
        $google_maps_config = $google_maps_config['value'];
        $show_maps = false;
        $defined_google_api_key = false;

        if (!empty($google_maps_config)) {
            $show_maps = true;
            $defined_google_api_key = true;
        }
        $this->context->smarty->assign("show_maps", $show_maps);
        $this->context->smarty->assign("defined_google_api_key", $defined_google_api_key);

        // Aviso aduanas
        $aviso_aduanas_interiores = CorreosOficialCheckout::getValueConf('MessageToWarnBuyer', 'correos_oficial_configuration');
        $aviso_aduanas_interiores = $aviso_aduanas_interiores['value'];
        $this->context->smarty->assign("aviso_aduanas_interiores", $aviso_aduanas_interiores);

        $customsMessage = CorreosOficialCheckout::getValueConf('TranslatableInput', 'correos_oficial_configuration');
        $string_translated = CorreosOficialUtils::translateStringsFromDB($customsMessage['value'], $this->context->language->id);
        $this->smarty->assign(array('string_translated' => $string_translated));

        $default_sender = CorreosOficialSenders::getDefaultSender();

        // Si no tenemos remitente por defecto configurado en Ajustes -> Remitentes, ponemos valores por defecto
        if (empty($default_sender)) {
            $sender_country = 'ES';
            $sender_postal_code = '';
        } else {
            $sender_country = $default_sender['sender_iso_code_pais'];
            $sender_postal_code = $default_sender['sender_cp'];
        }

        // Dirección de envío
        $address = new Address($cart->id_address_delivery);

        // Aduanas
        $customer_postal_code = $address->postcode;
        $country = new Country($address->id_country);
        $customer_country = $country->iso_code;

        $require_customs_doc = NeedCustoms::isCustomsRequired(
            $sender_postal_code,
            $customer_postal_code,
            $sender_country,
            $customer_country
        );
        $this->context->smarty->assign("require_customs_doc", $require_customs_doc);

        $this->context->smarty->assign('co_base_dir', $_SERVER['DOCUMENT_ROOT'] . $co_module_url_ps);

        // Variables para el template según el tipo de producto
        switch ($result['product_type']) {
            case 'homedelivery':
                $params_tpl = array(
                    'carrier_type' => 'homedelivery',
                    'id_carrier'   => (int) $carrier['id'],
                );
                break;
            case 'office':
                $params_tpl = array(
                    'carrier_type' => 'office',
                    'id_carrier'   => (int) $carrier['id']
                );
                break;
            case 'citypaq':
                $params_tpl = array(
                    'carrier_type' => 'citypaq',
                    'id_carrier'   => (int) $carrier['id']
                );
                break;
            case 'pudocex':
                
                $params_tpl = array(
                    'carrier_type' => 'pudocex',
                    'id_carrier'   => (int) $carrier['id']
                );

                // Unidades de artículos
                $units = 0;

                // Medidas
                $depth  = 0;  //cms int
                $width  = 0;  //cms int
                $height = 0; //cms int

                // Medida perimetral
                $perimetral = 0;

                // Dmensiones por defecto
                $ActivateDimensionsByDefault = CorreosOficialConfig::getValueByName('ActivateDimensionsByDefault');
                if( $ActivateDimensionsByDefault == "on" ){
                    $depth  = (int) CorreosOficialConfig::getValueByName('DimensionsByDefaultLarge');  //cms int
                    $width  = (int) CorreosOficialConfig::getValueByName('DimensionsByDefaultWidth');  //cms int
                    $height = (int) CorreosOficialConfig::getValueByName('DimensionsByDefaultHeight'); //cms int
                    $perimetral = $depth + $width + $height;
                }

                // Get productos dimensions and units
                $articles = array();
                foreach ($params['cart']->getProducts() as $product) {
                    $articles[] = array(
                        'depth'  => $product['depth'],  //cms float
                        'width'  => $product['width'],  //cms float
                        'height' => $product['height'], //cms float
                    );
                    $units = $units + $product["cart_quantity"];
                }

                 if ($carrier = (new CorreosOficialCarrier())->getCorreosProductByIdCarrierAndShop((int) $carrier['id'], $this->context->shop->id)) {

                    // CEX - PaqPunto
                    if ( $carrier->get_codigoProducto() == "18" ){

                        // Si en el carrito hay un solo una unidad de un artículo y este tiene 
                        // dimensiones, se toman las del artículo.
                        if(
                            (int) count($articles) == 1 && $units == 1 &&
                            $articles[0]['depth'] > 0 &&
                            $articles[0]['width'] > 0 &&
                            $articles[0]['height'] > 0
                        ){
                            $depth      = (int) $articles[0]['depth'];  //cms int
                            $width      = (int) $articles[0]['width'];  //cms int
                            $height     = (int) $articles[0]['height']; //cms int
                            $perimetral = $depth + $width + $height;
                        }

                    }

                    $params_tpl['depth'] = $depth;
                    $params_tpl['width'] = $width;
                    $params_tpl['height'] = $height;
                    $params_tpl['perimetral'] = $perimetral;

                }



                break;
            case 'international';
                $params_tpl = array(
                    'carrier_type' => 'international',
                    'id_carrier' => (int) $carrier['id']
                );
                break;
            default:
                $params_tpl = array(
                    'carrier_type' => '',
                    'id_carrier' => (int) $carrier['id']
                );
                break;
        }

        /**
         * Conseguimos el código postal de la dirección de envío
         */
        $id_address_delivery = $params['carrier']['product_list'][0]['id_address_delivery'];
        $address = new Address($id_address_delivery);
        $address_fields = $address->getFields();

        /**
         * Vemos si internacional nos permite el envío al pais en cuestion
         */
        //if ($params['carrier'])
        $carrierPS = Carrier::getCarrierByReference((int) $params['carrier']['id_reference']);
        $id_carrier = (int) $carrierPS->id;
        unset($carrierPS);
        $cop = CorreosProducts::getCorreosProductByIdCarrier($id_carrier);
        $codProducts = $cop['codigoProducto'];
        unset($cop);

        $countryIso = (new Country((int) $address_fields['id_country']))->iso_code;

        $isValidCountry = true;

        if ($codProducts === 'S0360') {
            $shippingMethodZone = new ShippingMethodZoneRules();
            $countryValid = $shippingMethodZone->excludeS360($countryIso, $codProducts);
            if ($countryValid) {
                $isValidCountry = false;
            }
        }

        if ($codProducts === 'S0361') {
            $shippingMethodZone = new ShippingMethodZoneRules();
            $countryValid = $shippingMethodZone->excludeS361($countryIso, $codProducts);
            if ($countryValid) {
                $isValidCountry = false;
            }
        }

        $params_tpl['id_cart']           = (int) $cart->id;
        $params_tpl['company']           = $result['company'];
        $params_tpl['postcode']          = $address_fields['postcode'];
        $params_tpl['office_reference']  = "";
        $params_tpl['citypaq_reference'] = "";
        $params_tpl['pudo_reference']    = "";
        $params_tpl['onepagecheckout']   = $this->opcIsActive();

        /**
         * Comprobamos si ya tenemos el carrito guardado en request
         * Solo tiene que aplicar a CityPaq, Oficina y Pudo
         */

         if(
            $params_tpl['carrier_type'] == 'citypaq' ||
            $params_tpl['carrier_type'] == 'office' ||
            $params_tpl['carrier_type'] == 'pudocex'
        ) {

            // $cartRequest = (new CorreosOficialRequest)->getRequestData($params['cart']->id, '');

            if ($cartRequest = (new CorreosOficialRequest)->getRequestData($params['cart']->id, $params_tpl['carrier_type'])) {
                
                $params_tpl['postcode'] = $cartRequest['zipcode'];
                $params_tpl['reference'] = $cartRequest['reference'];


                // $cartRequest = json_decode($cartRequest["data"]);

                // // Para Oficina
                // if (isset($cartRequest->cp) && $cartRequest->cp == $address->postcode) {
                //     $params_tpl['postcode'] = $cartRequest->cp;
                //     $params_tpl['office_reference'] = $cartRequest->unidad;
                // }

                // // Para CityPaq
                // if (isset($cartRequest->cod_postal) && $cartRequest->cod_postal == $address->postcode) {
                //     $params_tpl['postcode'] = $cartRequest->cod_postal;
                //     $params_tpl['citypaq_reference'] = $cartRequest->cod_homepaq;
                // }

                // // Para Pudos
                // // if (isset($cartRequest->codigoPostalOficina) && $cartRequest->codigoPostalOficina == $address->postcode) { // Revisar, xq si el request guardado el cp es diferente a la dirección, no lo pilla
                // if (isset($cartRequest->codigoPostalOficina) && !empty($cartRequest->codigoPostalOficina)) {
                //     $params_tpl['postcode'] = $cartRequest->codigoPostalOficina;
                //     $params_tpl['pudocex_reference'] = $cartRequest->codigoOficina;
                // }
            }
        }



        /* Para cargar javascript solo una vez */
        $params_tpl['opc_counter'] = $this->opc_counter;

        if (isset($params_tpl['office_reference']) || isset($params_tpl['citypaq_reference']) || isset($params_tpl['pudocex_reference'])) {
            $this->opc_counter++;
        }

        $this->smarty->assign(array('params' => $params_tpl));
        if ($isValidCountry) {
            return $this->display(__FILE__, 'views/templates/hook/displayCarrierExtraContent.tpl');
        } else {
            $this->smarty->assign([
                'id_carrier' => $id_carrier,
                'msgS0360' => $this->l('There are no transports for your location'),
                'msgS0361' => $this->l('There are no transports for your location'),
            ]);
            return $this->display(__FILE__, 'views/templates/hook/forbidenCountry.tpl');
        }
    }

    public function hookActionPresentPaymentOptions($params)
    {
        $showCashOnDelivery = true;

        $carrier_id = (int) Context::getContext()->cart->id_carrier;
        $carrier = (new CorreosOficialCarrier())->getCorreosProductByIdCarrierAndShop($carrier_id, $this->context->shop->id);
        
        if (empty($carrier)) {
            return;
        }

        $product_type = $carrier->get_product_type();
        $product_code = $carrier->get_codigoProducto();

        $CashOnDeliveryMethod = CorreosOficialConfig::getValueByName('CashOnDeliveryMethod');
        if($CashOnDeliveryMethod == "0"){
            $CashOnDeliveryMethod = "ps_cashondelivery";
        }

        // Si el producto es CityPaq, PudoCEX o CEX PaqEcommerce no se permite el pago contra reembolso
        if(
            $product_type == "citypaq" ||
            $product_type == "pudocex" ||
            $product_code == "24" // CEX PaqEcommerce no tiene reembolso
        ) {
            $showCashOnDelivery = false;
        }

        // Si el producto es oficina, obtenemos el request del carrito
        if( $product_type == "office" ){
            $request = (new CorreosOficialRequest())->getRequestByCartId(Context::getContext()->cart->id);
            if( $request && isset($request['data']) ){
                $data = json_decode($request['data'], true);
                if( isset($data['typeCode']) && ( $data['typeCode'] == "PCI" || $data['typeCode'] == "PCE" ) ){
                    $showCashOnDelivery = false;
                }
            }
        }

        if(!$showCashOnDelivery){
            foreach ($params['paymentOptions'] as $name => $options) {
                if($name == $CashOnDeliveryMethod) {
                    // si la opción de pago es contra reembolso, la eliminamos
                    unset($params['paymentOptions'][$name]);
                }
            }
        }
    }

    /** Obtenemos versión del fichero config.xml */
    public function getModuleVersion()
    {
        $configFile = file_get_contents(_PS_CORE_DIR_ . "/modules/correosoficial/config.xml");
        $module = new SimpleXMLElement($configFile);
        return (string) $module->version;
    }

    public function hookActionCorreosAdminControllers()
    {
        $analitica = new Analitica();
        $last_comprove = $analitica->lastHour();
        $now = date('Y-m-d H:i:s');

        if (Module::isEnabled($this->name) && !empty($last_comprove) && strtotime($now) > strtotime($last_comprove . '+ ' . $this->hours_to_comprove . ' hours')) {
            $analitica->moduleRecord();
            $analitica->externalModulesRecord();
            $analitica->configurationCall('undefined');
            Db::getInstance(_PS_USE_SQL_SLAVE_)->update('correos_oficial_configuration', ['value' => $now], 'name = "Analitica_date"');
        }

        if (Module::isEnabled($this->name) && $analitica->gdpr(Tools::getAllValues())) {
            return '/views/templates/admin/correosGdpr.tpl';
        } else {
            return false;
        }
    }

    public function hookDisplayAdminAfterHeader()
    {
        if (!Analitica::gdprAccepted()) {
            return false;
        }

        $lastNotificationsCall = Configuration::get("CORREOS_OFICIAL_LAST_NOTIFICATIONS_CALL");

        if(
            !$lastNotificationsCall ||
            ($lastNotificationsCall && strtotime(date('Y-m-d H:i:s')) > strtotime($lastNotificationsCall . '+ 1 hours'))
        ){

            Configuration::updateValue("CORREOS_OFICIAL_LAST_NOTIFICATIONS_CALL", date('Y-m-d H:i:s'));
            
            $notifications = (new Analitica())->getNotifications();

            if (!empty($notifications['output']) && is_array($notifications['output']) && Tools::getIsset('controller') && Tools::getValue('controller') !== 'AdminCorreosOficialNotifications') {
                $token = Tools::getAdminToken('AdminCorreosOficialNotifications' . (int) Tab::getIdFromClassName('AdminCorreosOficialNotifications') . (int) $this->context->employee->id);
                $this->smarty->assign([
                    'notifications' => count($notifications['output']),
                    'link' => 'index.php?controller=AdminCorreosOficialNotifications&token=' . $token,
                    'img' => __PS_BASE_URI__ . 'modules/' . $this->name . '/logo.gif'
                ]);
    
                return $this->display(__FILE__, 'views/templates/admin/notificationalert.tpl');
            }

        }

    }

    /** **********************************************************************************************
     *                                     Métodos de Prestashop
     * **********************************************************************************************/

    /**
     * Load the configuration form
     */
    public function getContent()
    {
        Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminCorreosOficialSettings'));
    }

    /** **********************************************************************************************
     *                                     Métodos abstractos de Prestashop
     * **********************************************************************************************/

    /**
     * @abstract
     */
    public function getOrderShippingCost($params, $shipping_cost)
    {
    }

    /**
     * @abstract
     */
    public function getOrderShippingCostExternal($params)
    {
    }
}