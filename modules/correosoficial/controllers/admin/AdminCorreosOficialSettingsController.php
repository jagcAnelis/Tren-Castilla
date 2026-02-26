<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

use CorreosOficial\Models\CorreosOficialCode;
use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialCustomDescription;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/DetectPlatform.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/config.inc.php';

require_once dirname(__FILE__) . '/../../classes/CorreosOficialCarrier.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialCustomerData.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialSenders.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialSendersDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialUserConfigurationDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialProductsDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialActiveCustomersDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialConfigDao.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/ShippingMethodZoneRules.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/functions.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/CorreosOficialUtils.php';
require_once dirname(__FILE__) . '/../../config.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/Normalization.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Cron/CronCorreosOficial.php';

class AdminCorreosOficialSettingsController extends ModuleAdminController
{
    /**
     * @var module
     */
    public $module;

    private $dao;
    private $senders_dao;
    private $products_dao;

    private $config;

    protected $context;

    public function __construct()
    {

        $this->dao = new CorreosOficialDao();
        $this->senders_dao = new CorreosOficialSenders();

        $this->config = new CorreosOficialConfig();

        $this->bootstrap = true;
        $this->display = 'view';

        parent::__construct();

        $this->toolbar_title = $this->l('Settings', 'AdminCorreosOficialSettingsController');
        $this->meta_title = $this->l('Settings Correos Oficial', 'AdminCorreosOficialSettingsController');

        if (!$this->module->active) {
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminHome'));
        }

        if (Tools::getValue('action') == 'getDataTable') {
            $this->getDataTableSenders();
        } else {
            $this->renderView();
        }

        $this->context = Context::getContext();
    }

    public function renderView()
    {
        // Enviar un header para excluir mod_pagespeed
        header('X-Mod-Pagespeed: off');

        $accepted = Hook::exec('actionCorreosAdminControllers');

        if ($accepted) {
            $template = $accepted;
        } else {
            global $co_no_soap_error;
            // Comprobación de la extensión SOAP cargada.
            CorreosOficialUtils::checkSoapInstalled($co_no_soap_error);
            $template = '/views/templates/admin/settings.tpl';
        }

        global $co_module_url_ps;

        $token = Tools::getAdminTokenLite('AdminCorreosOficialSettings');
        $home_token = Tools::getAdminTokenLite('AdminCorreosOficialHome');

        $this->context->smarty->assign('id_language', $this->context->language->id);
        $this->context->smarty->assign('id_employee', $this->context->employee->id);

        $this->context->smarty->assign('shop_context', Shop::getContext());
        $this->context->smarty->assign('id_shop', $this->context->shop->id);
        $this->context->smarty->assign('id_shop_group', $this->context->shop->id_shop_group);
        $this->context->smarty->assign('token', $token);
        $this->context->smarty->assign('home_token', $home_token);

        $this->context->smarty->assign('UploadLogoLabels');

        // Rellenamos checkbox y selectores de forma global en Ajustes.
        $this->fillSettingsCheckBoxAndSelectores();

        // Rellenar selectores de contrato en formulario remitente
        $this->fillSenderFormContractSelector($this->dao);

        $this->getProducts($this->dao);

        $this->getZonesAndCarriers();

        $defaultLabel = $this->config->getValueByName('DefaultLabel');
        $payment_method_seleted = $this->config->getValueByName('CashOnDeliveryMethod');
        $ShippCustomsReference = $this->config->getValueByName('ShippCustomsReference');
        $customs_desc_selected = $this->config->getValueByName('DefaultCustomsDescription');
        $customs_desc_array = (new CorreosOficialCustomDescription())->getDefaultCustomsDescription();
        $ShippCustomsReference = $this->config->getValueByName('ShippCustomsReference');
        $CountryOriginByDefault = $this->config->getValueByName('CountryOriginByDefault');

        $select_label_options = array('0' => 'Adhesiva', /* '1' => 'Medio folio', */'2' => 'Térmica');

        // Inicializamos selected payments y rellenamos con los activos
        $select_payment_method = array(
            '0' => 'Ninguno',
        );
        foreach (Module::getPaymentModules() as $module) {
            $moduleObj = Module::getInstanceById((int)$module['id_module']);
            $select_payment_method[$module['name']] = $moduleObj->displayName;
        }


        $ShipmentPreregistered = $this->config->getValueByName('ShipmentPreregistered');
        $ShipmentDelivered = $this->config->getValueByName('ShipmentDelivered');
        $ShipmentInProgress = $this->config->getValueByName('ShipmentInProgress');
        $ShipmentCanceled = $this->config->getValueByName('ShipmentCanceled');
        $ShipmentReturned = $this->config->getValueByName('ShipmentReturned');


        $this->context->smarty->assign("ShipmentPreregistered", $ShipmentPreregistered);
        $this->context->smarty->assign("ShipmentDelivered", $ShipmentDelivered);
        $this->context->smarty->assign("ShipmentInProgress", $ShipmentInProgress);
        $this->context->smarty->assign("ShipmentCanceled", $ShipmentCanceled);
        $this->context->smarty->assign("ShipmentReturned", $ShipmentReturned);

        $this->context->smarty->assign("select_shipment_status_options", OrderState::getOrderStates((int)$this->context->language->id));
        $this->context->smarty->assign('select_label_options', $select_label_options);
        $this->context->smarty->assign('DefaultLabel', $defaultLabel);
        $this->context->smarty->assign("select_payment_method", $select_payment_method);
        $this->context->smarty->assign('payment_method_seleted', $payment_method_seleted);
        $this->context->smarty->assign("customs_desc_array", $customs_desc_array);
        $this->context->smarty->assign("customs_desc_selected", $customs_desc_selected);
        $this->context->smarty->assign("ShippCustomsReference", $ShippCustomsReference);
        $this->context->smarty->assign("CountryOriginByDefault", $CountryOriginByDefault);


        $TariffRadio = $this->config->getValueByName('TariffRadio');
        if ($TariffRadio == 'on') {
            $config_default_aduanera = 1;
        } else {
            $config_default_aduanera = 0;
        }
        $this->context->smarty->assign("config_default_aduanera", $config_default_aduanera);

        // SGA

        // Obtener los estados de los pedidos de prestashop
        $ps_order_states = [];
        foreach (OrderState::getOrderStates((int)$this->context->language->id) as $state) {
            $ps_order_states[$state['id_order_state']] = $state['name'];
        }

        // Por si no se ha inicializado hasta el primer guardado
        if (!$this->config->getValueByName('ActivateSGA')){
            $this->context->smarty->assign('ActivateSGA', null);
        }

        if (!$this->config->getValueByName('SGAUpdateStock')){
            $this->context->smarty->assign('SGAUpdateStock', null);
        }

        if (!$this->config->getValueByName('SGAOrderUpdateStock')){
            $this->context->smarty->assign('SGAOrderUpdateStock', null);
        }

        if (!$this->config->getValueByName('SGAOrderStatusTracking')){
            $this->context->smarty->assign('SGAOrderStatusTracking', null);
        }

        // Obtener estados configurados en el seguimiento del pedido (SGA)
        $selected_status_PE    = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingPE');
        $selected_status_EX    = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingEX');
        $selected_status_Error = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingError');

        $SGAOrderStatusCronInterval = CorreosOficialConfig::getValueByName('SGAOrderStatusCronInterval');
        if(!$SGAOrderStatusCronInterval) {
            $this->context->smarty->assign('SGAOrderStatusCronInterval', '4');
        } else {
            $this->context->smarty->assign('SGAOrderStatusCronInterval', $SGAOrderStatusCronInterval);
        }

        if (!$selected_status_PE) {
            $this->context->smarty->assign('selected_status_PE', null);
        } else {
            $this->context->smarty->assign('selected_status_PE', $selected_status_PE);
        }

        if (!$selected_status_EX) {
            $this->context->smarty->assign('selected_status_EX', null);
        } else {
            $this->context->smarty->assign('selected_status_EX', $selected_status_EX);
        }

        if (!$selected_status_Error) {
            $this->context->smarty->assign('selected_status_Error', null);
        } else {
            $this->context->smarty->assign('selected_status_Error', $selected_status_Error);
        }

        $sga_owner = $this->config->getValueByName('SGAOwner');

        if (!$sga_owner){
            $this->context->smarty->assign('SGAOwner', null);
        } else {
            $this->context->smarty->assign('SGAOwner', $sga_owner);
        }

        if (!$this->config->getValueByName('SGACustomer')){
            $this->context->smarty->assign('SGACustomer', null);
        } else {
            $this->context->smarty->assign('SGACustomer', $this->config->getValueByName('SGACustomer'));
        }

        if (!$this->config->getValueByName('SGAStore')){
            $this->context->smarty->assign('SGAStore', null);
        } else {
            $this->context->smarty->assign('SGAStore', $this->config->getValueByName('SGAStore'));
        }

        if (!$this->config->getValueByName('SGAProcessStatus')){
            $this->context->smarty->assign('SGAProcessStatus', null);
        } else {
            $this->context->smarty->assign('SGAProcessStatus', $this->config->getValueByName('SGAProcessStatus'));
        }


        $this->context->smarty->assign('sga_statuses', $ps_order_states);
    
        // Ruta para recuperar el logo de las etiquetas
        $this->context->smarty->assign('co_base_dir', $co_module_url_ps);
        
        return $this->context->smarty->fetch(dirname(__FILE__, 3) . $template);
    }

    /**
     * Rellenamos checkbox y selectores de forma global en Ajustes.
     * @param Oject $dao. El dao.
     */
    public function fillSettingsCheckBoxAndSelectores()
    {

        $records = $this->config->getAllConfigurations();

        // si no existen datos de configuración de la tienda actual, rellenamos todos con la nueva id_shop
        if (count($records) == 0) {
            foreach ($this->config->getAllConfigurations((int)Configuration::get('PS_SHOP_DEFAULT')) as $name => $value) {
                $this->config->setValueByName($name, $value);
            }
            $records = $this->config->getAllConfigurations($this->context->shop->id);
        }

        /**
         * Autorreleno de Selectores y checkbox
         */
        foreach ($records as $name => $value) {

            $this->context->smarty->assign($name, $value);

            if ($name == 'BankAccNumberAndIBAN') {
                if (!empty($value)) {
                    $BankAccNumberAndIBAN = CorreosOficialCrypto::decrypt($value);

                    //Se sustituyen los primeros caracteres por asteriscos y se dejan sólo los últimos cuatro números
                    $BankIni = substr($BankAccNumberAndIBAN, 0, -4);
                    $BankFin = substr($BankAccNumberAndIBAN, -4);
                    $BankAccNumberAndIBAN = str_repeat("*", strlen($BankIni)) . $BankFin;

                    $this->context->smarty->assign($name, $BankAccNumberAndIBAN);
                } else {
                    $this->context->smarty->assign($name, $value);
                }
            }

            if ($name == 'StatusSelector') {
                $this->context->smarty->assign($name, $value);
            }

            if ($name == 'CurrentState') {
                $this->context->smarty->assign($name, $value);
            }

            if ($name == 'DeliveredState') {
                $this->context->smarty->assign($name, $value);
            }

            if ($name == 'CancelledStateValue') {
                $this->context->smarty->assign($name, $value);
            }

            if ($name == 'ReturnedState') {
                $this->context->smarty->assign($name, $value);
            }

            // Si no ha seleccionado ningún idioma del selector toma el idioma del contexto
            if ($name == 'FormSwitchLanguage') {
                if (!empty($value)) {
                    $language_id = $value;
                } else {
                    $language_id = $this->context->language->id;
                }
            }

            if ($name == 'TranslatableInput') {
                $this->context->smarty->assign('TranslatableInputH', CorreosOficialUtils::restoreBadCharacters($value));
                $string_translated = CorreosOficialUtils::translateStringsFromDB($value, $language_id);
                $this->context->smarty->assign($name, $string_translated);
            }

            if ($value == 'true' || $value == 'on') {
                $this->context->smarty->assign($name, 'checked');
            }

            // if ($record->type == 'checkbox' && ($value == 'true' || $value == 'on')) {
            //     $this->context->smarty->assign($name, 'checked');
            // }

            if ($name == 'UploadLogoLabels') {
                if ($value == '') {
                    $this->context->smarty->assign('UploadLogoLabels', 'default.jpg');
                    $this->context->smarty->assign('uploadedLogo', '0');
                } else {
                    $result = Normalization::filterFiles($value);
                    if (strstr($result, 'Error: 12010')) {

                        $result = $this->l('Error 12010: Allowed formats: png, jpg, jpeg', 'AdminCorreosOficialSettingsController');
                        $this->context->smarty->assign('ErrorLogoLabels', $result);
                    } else {
                        $this->context->smarty->assign('UploadLogoLabels', $result);
                    }
                    $this->context->smarty->assign('uploadedLogo', '1');
                }
            }

            if ($name == 'CronInterval') {
                $this->context->smarty->assign('CronInterval', $value);
            }

        }

        $active_languages = CorreosOficialUtils::getActiveLanguages($this->context);

        CorreosOficialUtils::fillLanguagesSelector($active_languages, $this->context, $language_id);
    }

    /**
     * Para conseguir el datatable de Senders
     */
    public function getDataTableSenders()
    {
        // Este código se tiene que mover a readSenders y comprobar en WC

        $recordsSQL = '
            SELECT
            a.*, b.CorreosContract, b.CorreosCustomer, c.CEXCustomer
			FROM
                ' . _DB_PREFIX_ . 'correos_oficial_senders a
			LEFT JOIN
                ' . _DB_PREFIX_ . 'correos_oficial_codes b ON a.correos_code = b.id
			LEFT JOIN
                ' . _DB_PREFIX_ . 'correos_oficial_codes c ON a.cex_code = c.id
                WHERE a.id_shop = '.$this->context->shop->id.'
        ';

        $records = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($recordsSQL);

        die(json_encode($records));
    }

    /**
     * Rellenar selectores de contrato en formulario remitente
     * @param Oject $dao. El dao.
     */
    public function fillSenderFormContractSelector($dao){

        $optionsCountsCorreos = $dao->readRecord(
            'correos_oficial_codes',
            "WHERE company='CORREOS' AND id_shop = ".$this->context->shop->id,
            "`id`, `CorreosContract`, `CorreosCustomer`",
            true
        );

        $optionsCountsCex = $dao->readRecord(
            'correos_oficial_codes',
            "WHERE company='CEX' AND id_shop = ".$this->context->shop->id,
            "`id`, `CEXCustomer`",
            true
        );

        $this->context->smarty->assign('optionsCorreos', $optionsCountsCorreos);
        $this->context->smarty->assign('optionsCex', $optionsCountsCex);

    }

    public function getProducts($dao)
    {
        // Se precargan los productos pero se controlan a nivel de ajax en el frontal
        $products_column1 = $dao->readRecord('correos_oficial_products as cop', "LEFT JOIN "._DB_PREFIX_."correos_oficial_products_shop as cops ON cop.id = cops.id_product AND cops.id_shop = ".$this->context->shop->id." WHERE company='CEX'", "cop.*, cops.active");
        $products_column2 = $dao->readRecord('correos_oficial_products as cop', "LEFT JOIN "._DB_PREFIX_."correos_oficial_products_shop as cops ON cop.id = cops.id_product AND cops.id_shop = ".$this->context->shop->id." WHERE company='CORREOS'", "cop.*, cops.active");
        $cex = true;
        $correos = true;

        $this->context->smarty->assign('exist_products', true);
        $this->context->smarty->assign('cex', $cex);
        $this->context->smarty->assign('correos', $correos);

        $this->context->smarty->assign('products_column1', $products_column1);
        $this->context->smarty->assign('products_column2', $products_column2);

    }

    // Obtenemos la relación de zonas y carriers y cada producto seleccionado para cada carrier
    public function getZonesAndCarriers()
    {
        $zones = Zone::getZones();
        $zonesandcarriers = array();
        $products = array();

        foreach ($zones as $zone) {
            $carriers = array();
            $carriers = Carrier::getCarriers($this->context->language->id, false, false, $zone['id_zone'], null, ALL_CARRIERS);

            $carriers_products = array();

            foreach ($carriers as $carrier) {
                $product_selected = $this->dao->getActiveProductCarrier($carrier['id_carrier'], $zone['id_zone']);

                if ($carrier['external_module_name'] == 'correosoficial') {
                    continue;
                }

                if (!empty($product_selected)) {
                    $carriers_products[] = array('id_carrier' => $carrier['id_carrier'],
                        'name' => $carrier['name'],
                        'active' => $carrier['active'],
                        'product_selected' => $product_selected[0]['id_product']);
                } else {
                    $carriers_products[] = array('id_carrier' => $carrier['id_carrier'],
                        'name' => $carrier['name'],
                        'active' => $carrier['active'],
                        'product_selected' => '0');
                }

                $products = $this->getActiveProductsForSelect($zone['id_zone']);

            }

            $zonesandcarriers[] = array('id_zone' => $zone['id_zone'], 'zonename' => $zone['name'], 'carriers' => $carriers_products, 'products' => $products);
        }

        $this->context->smarty->assign('zonesandcarriers', $zonesandcarriers);
    }

    public function getActiveProductsForSelect($id_zone)
    {
        $products2 = array();
        $add_carrier = false;
        
        $this->products_dao = new CorreosOficialProductsDao();
        $products = $this->products_dao->getActiveProducts(' WHERE cops.active = 1 and coc.id_shop = '.$this->context->shop->id);
        $shipping_zone_rules = new ShippingMethodZoneRules();

        $countries = Country::getCountriesByZoneId($id_zone, $this->context->language->id);

        foreach ($products as $product) {

            $product_obj = new CorreosOficialProductsDao();

            foreach ($countries as $country) {

                $add_carrier = true;
                $exclude = false;

                // Excluir CEX90
                if ($shipping_zone_rules->excludeCEX90($country['iso_code'], $product->codigoProducto)) {
                    $exclude = true;
                }

                // PAQ LIGHT INTERNACIONAL
                if ($shipping_zone_rules->excludeS360($country['iso_code'], $product->codigoProducto)) {
                    $exclude = true;
                }

                // Portugal
                if ($shipping_zone_rules->excludeNationalProducts($country['iso_code'], $product->codigoProducto)) {
                    $exclude = true;
                }

                //Internacionales
                if ($shipping_zone_rules->isInternational($country['iso_code'], $product->product_type) && !$exclude) {
                    break;
                }

                // Nacionales
                if ($shipping_zone_rules->isNational($country['iso_code'], $product->codigoProducto) && !$exclude) {
                    break;
                } else {
                    $add_carrier = false;
                }

            }

            if ($add_carrier) {
                $product_obj->id = $product->id;
                $product_obj->name = $product->name;
                $product_obj->product_type = $product->product_type;
                $products2[] = $product_obj;
            }

        }

        return $products2;
    }

}
