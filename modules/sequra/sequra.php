<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author SeQura Tech <prestashop@sequra.com>
 * @copyright Since 2013 SeQura WorldWide SA and Contributors
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols, PSR1.Classes.ClassDeclaration.MissingNamespace
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

use PrestaShop\Module\PrestashopSequra\Configuration\PaymentMethodsSettings;
use PrestaShop\Module\PrestashopSequra\Configuration\Settings;
use PrestaShop\Module\PrestashopSequra\Crontab;
use PrestaShop\Module\PrestashopSequra\Identification;
use PrestaShop\Module\PrestashopSequra\Installer;
use PrestaShop\Module\PrestashopSequra\Logger;
use PrestaShop\Module\PrestashopSequra\OrderBuilder;
use PrestaShop\Module\PrestashopSequra\OrderUpdater;
use PrestaShop\Module\PrestashopSequra\PreQualifier;
use PrestaShop\Module\PrestashopSequra\ProductExtra;
use PrestaShop\Module\PrestashopSequra\PSOrderUpdater;
use PrestaShop\Module\PrestashopSequra\SequraTools;
use PrestaShop\Module\PrestashopSequra\Translations;
use PrestaShop\Module\PrestashopSequra\Entities\DeploymentTarget;
use PrestaShop\Module\PrestashopSequra\Entities\EnvironmentDetails;
use PrestaShop\Module\PrestashopSequra\Entities\Credential;

define('SEQURA_ERROR_PAYMENT', 100);
define('SEQURA_ERROR_CART_CHANGED', 200);

/**
 * Core module for SeQura Payment
 */
class Sequra extends PaymentModule
{
    /**
     * External entry points
     *
     * @var string
     */
    const CSS_FILE = 'custom.css';

    /**
     * User agent
     *
     * @var string
     */
    public static $user_agent;

    // Protect against unexpected callers

    /**
     * Third party one-pager checkout modules
     *
     * @var array
     */
    public static $thirdPartyOnePagers = [
        'onepagecheckout',
        'onepagecheckoutps',
        'esp_1stepcheckout',
        'threepagecheckout',
    ];

    /**
     * Secret handshake
     *
     * @var bool
     */
    public $secret_handshake = false;

    /**
     * Qualifier
     *
     * @var string
     */
    public $qualifier;

    /**
     * Limited countries
     *
     * @var array
     */
    public $limited_countries;

    /**
     * Display name
     *
     * @var string
     */
    public $displayName;

    /**
     * Current order reference
     *
     * @var string
     */
    public $currentOrderReference;

    /**
     * Instance of the module
     *
     * @var Sequra
     */
    protected static $instance;

    /**
     * Module builder
     *
     * @var OrderBuilder
     */
    protected $builder;

    /**
     * Logger
     *
     * @var Logger
     */
    private $logger;

    /**
     * Get instance of the module
     *
     * @return Sequra
     */
    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            new Sequra();
        }

        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->name = 'sequra';
        $this->tab = 'payments_gateways';
        $this->version = '7.0.1';
        $this->author = 'seQura Tech';
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';
        $this->limited_countries = ['es', 'fr', 'it', 'pt'];
        $this->need_instance = 0;
        parent::__construct();
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7', 'max' => '9.0.0'];
        $this->description = $this->l('General configuration for seQura payment methods');
        $this->displayName = $this->l('seQura');
        $this->module_key = '8e96d6d25be17de4e9fc5a71d81ecb21';
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall?');
        $this->logger = new Logger();
        self::$instance = $this;
    }

    /**
     * Needs basic presentation
     *
     * @return bool|string
     */
    public static function needsBasicPresentation()
    {
        foreach (self::$thirdPartyOnePagers as $name) {
            if (SequraTools::isModuleActive($name)) {
                return $name;
            }
        }

        return false;
    }

    /**
     * Get allowed countries
     *
     * @return string[]
     */
    public function getAllowedCountries()
    {
        return $this->limited_countries;
    }

    /**
     * Get allowed languages
     *
     * @return string[]
     */
    public function getAllowedLanguages()
    {
        return ['es', 'eu', 'ca', 'gl', 'fr', 'it', 'pt'];
    }

    /**
     * Get allowed currencies
     *
     * @return string[]
     */
    public function getAllowedCurrencies()
    {
        return ['EUR'];
    }

    /**
     * Ensure that the sequra_orders table exists
     */
    public function ensureSequraOrdersTableExists()
    {
        $installer = new Installer($this);
        $installer->ensureSequraOrdersTableExists();
    }
    /**
     * Install the module
     *
     * @return bool
     */
    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        $installer = new Installer($this);
        return $installer->install();
    }

    /**
     * Override this method to avoid issue [PAR-605] in the installation process
     * with duplicate entities
     *
     * @inheritDoc
     */
    public function addCheckboxCarrierRestrictionsForModule(array $shops = [])
    {
        if (!$shops) {
            $shops = Shop::getShops(true, null, true);
        }
        // Get all carriers
        $carriers = Carrier::getCarriers((int) Context::getContext()->language->id, false, false, false, null, Carrier::ALL_CARRIERS);
        $carrier_ids = [];
        foreach ($carriers as $carrier) {
            $carrier_ids[] = $carrier['id_reference'];
        }
        foreach ($shops as $s) {
            foreach ($carrier_ids as $id_carrier) {
                //INSERT IGNORE to avoid duplicates
                if (!Db::getInstance()->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . 'module_carrier` (`id_module`, `id_shop`, `id_reference`)
				VALUES (' . (int) $this->id . ', "' . (int) $s . '", ' . (int) $id_carrier . ')')) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Uninstall the module
     *
     * @return bool
     */
    public function uninstall()
    {
        $installer = new Installer($this);
        if (!$installer->uninstall()) {
            return false;
        }

        return parent::uninstall();
    }

    /**
     * Enable the module
     *
     * @param bool $force_all
     *
     * @return bool
     */
    public function enable($force_all = false)
    {
        parent::enable($force_all);
        $countries = $this->getCountries();
        array_walk(
            $countries,
            ['\PrestaShop\Module\PrestashopSequra\Configuration\PaymentMethodsSettings', 'updateActivePaymentMethods']
        );

        return true;
    }

    /**
     * Disable the module
     *
     * @param bool $force_all
     *
     * @return bool
     */
    public function disable($force_all = false)
    {
        parent::disable($force_all);
        $countries = $this->getCountries();
        array_walk(
            $countries,
            function ($country) {
                Configuration::updateValue('SEQURA_ACTIVE_METHOD_' . $country, json_encode([]));
            }
        );

        return true;
    }

    /**
     * Add CSS to the module
     *
     * @param string $uri
     *
     * @return bool
     */
    public function addCSS($uri)
    {
        $server = 'remote';
        if (strpos($uri, __PS_BASE_URI__) === 0) {
            $uri = substr($uri, strlen(__PS_BASE_URI__));
            $server = 'local';
        }

        return $this->context->controller->registerStylesheet(
            $this->version,
            $uri,
            ['media' => 'all', 'priority' => 80, 'server' => $server]
        );
    }

    /**
     * Add JS to the module
     *
     * @param string $uri
     * @param int $priority
     *
     * @return bool
     */
    public function addJS($uri, $priority = 80)
    {
        $server = 'remote';
        if (strpos($uri, __PS_BASE_URI__) == 0) {
            $uri = substr($uri, strlen(__PS_BASE_URI__));
            $server = 'local';
        }

        return $this->context->controller->registerJavascript(
            $this->version . $uri,
            $uri,
            ['position' => 'bottom', 'priority' => $priority, 'server' => $server]
        );
    }

    // HOOKS

    /**
     * Hook header
     *
     * @param array $params
     */
    public function hookHeader($params)
    {
        return $this->hookDisplayHeader($params);
    }

    /**
     * Hook display header
     *
     * @param array $params
     *
     * @return string|void
     */
    public function hookDisplayHeader($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);

        Crontab::poolCron();

        $this->addCSS($this->_path . 'views/css/' . self::CSS_FILE);
        $this->addJS($this->_path . 'views/js/checkout.js');

        $countries = $this->getCountries();
        if (Tools::getValue('RESET_SEQURA_ACTIVE_METHODS') == 'true') {
            array_walk(
                $countries,
                ['\PrestaShop\Module\PrestashopSequra\Configuration\PaymentMethodsSettings',
                    'updateActivePaymentMethods', ]
            );
        }

        $countryCode = self::inferCountry();
        if (!in_array($countryCode, $countries)) {
            $this->logger->logInfo("Country $countryCode not allowed", __FUNCTION__, __CLASS__);
            return;
        }

        // Setup the script to show the widgets.
        $widgets = $this->getWidgetsForProductPage();
        $miniWidgets = array_merge(
            $this->getMiniWidgetsForCategory(),
            $this->getMiniWidgetsForCartPage(),
            $this->getMiniWidgetsForMiniCart()
        );

        $formatter = new PrestaShop\PrestaShop\Adapter\Product\PriceFormatter();
        $format = $formatter->format(1234.56); // @todo: Find smarter way to get decimal separator
        preg_match('/1([^\d]*)234([^\d]*)56/', $format, $sep);

        $credential = $this->getCredential($countryCode);

        if (!$credential) {
            $this->logger->logInfo("No credentials found for country $countryCode", __FUNCTION__, __CLASS__);
            return;
        }

        $this->context->smarty->assign(
            [
                'merchant' => $credential->getMerchantId(),
                'assetKey' => $credential->getAssetsKey(),
                'sequra_products' => json_decode(Configuration::get('SEQURA_ACTIVE_METHODS_' . $countryCode)),
                'scriptBaseUri' => $this->getScriptBaseUri(),
                'locale' => $this->context->language->iso_code,
                'widgets' => $widgets,
                'mini_widgets' => $miniWidgets,
                'decimalSeparator' => (isset($sep[2]) && $sep[2]) ? $sep[2] : ',',
                'thousandSeparator' => isset($sep[1]) ? $sep[1] : '',
            ]
        );

        $tpl = 'header.tpl';

        return $this->display(__FILE__, 'views/templates/front/' . $tpl);
    }

    /**
     * Set variables for the template
     *
     * @param Cart $cart
     * @param array|null $payment_method
     */
    public function setVariables($cart, $payment_method = null)
    {
        $linker = $this->context->link;
        $ajax_form_url = $linker->getModuleLink(
            $this->name,
            'getidentificationform',
            [],
            true
        );
        $form_url = $linker->getModuleLink(
            $this->name,
            'identification',
            [],
            true
        );
        $vars = [
            'ajax_form_url' => $ajax_form_url,
            'module_id' => $this->id,
            'method' => $this->name,
            'form_url' => $form_url,
            'total_price' => $cart->getOrderTotal(),
            'call_to_action_text' => $this->getCallToActionText(),
            'sequrapayment_js' => __PS_BASE_URI__ . 'modules/sequra/js/checkout.js',
        ];
        $this->context->smarty->assign($vars);
        if ($payment_method) {
            $vars = [
                'payment_method' => $payment_method,
            ];
            $this->context->smarty->assign($vars);
        }
    }

    /**
     * Hook display admin products extra
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayAdminProductsExtra($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        $id_product = isset($params['id_product']) ? $params['id_product'] : Tools::getValue('id_product');
        $sq_product_extra = new ProductExtra($id_product);
        $this->context->smarty->assign(
            [
                'sequra_is_banned' => (bool) $sq_product_extra->isIndividuallyBanned(),
                'sequra_for_services' => (bool) Configuration::get('SEQURA_FOR_SERVICES'),
                'sequra_allow_registration_items' => (bool) Configuration::get('SEQURA_ALLOW_REGISTRATION_ITEMS'),
                'sequra_allow_payment_delay' => (bool) Configuration::get('SEQURA_ALLOW_PAYMENT_DELAY'),
                'sequra_is_service' => (bool) $sq_product_extra->getProductIsService(),
                'sequra_service_end_date' => $sq_product_extra->getProductServiceEndDate(),
                'sequra_desired_first_charge_date' => $sq_product_extra->getProductFirstChargeDate(),
                'sequra_registration_amount' => $sq_product_extra->getProductRegistrationAmount(),
                'ISO8601_PATTERN' => SequraTools::ISO8601_PATTERN,
            ]
        );
        $tpl = 'productsextra.tpl';

        return $this->display(__FILE__, 'views/templates/admin/' . $tpl);
    }

    /**
     * Hook actionProductUpdate
     *
     * @param array $params
     */
    public function hookActionProductUpdate($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        $sq_product_extra = new ProductExtra($params['id_product']);
        $sq_product_extra->save($this);
    }

    /**
     * Hook postUpdateOrderStatus
     *
     * @param array $params
     */
    public function hookPostUpdateOrderStatus($params)
    {
        return $this->hookActionOrderStatusPostUpdate($params);
    }

    /**
     * Hook actionOrderStatusPostUpdate
     *
     * @param array $params
     */
    public function hookActionOrderStatusPostUpdate($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        if ($params['newOrderStatus']->shipped) {
            $updater = OrderUpdater::getInstance($this, $params['id_order']);
            $updater->orderUpdateIfNeeded();
        }
        if (!Configuration::get('SEQURA_SEND_CANCELLATIONS')) {
            return;
        }
        $canceller = PSOrderUpdater::getInstance('admin', $params['id_order']);
        if ($canceller->checkIfPreconditionsAreMissing($params['newOrderStatus']->id)) {
            return;
        }
        $canceller->cancelWithSequra(
            $params['cart'] ?: new Cart(Order::getCartIdStatic($params['id_order']))
        );
    }

    /**
     * Hook displayAdminOrder
     *
     * @param array $params
     *
     * @return string|void
     */
    public function hookDisplayAdminOrder($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        $order = new Order((int) Tools::getValue('id_order'));
        if (strpos($order->module, 'sequra') === false
            && count($order->getOrderPayments()) >= 1
        ) {
            return;
        }
        $tpl = 'sequrapayment_adminorder.tpl';
        if (count($order->getOrderPayments()) >= 1) {
            $endpoint = (
                Configuration::get('SEQURA_MODE') != 'live' ?
                'https://simbox.sequrapi.com/orders/' : 'https://simba.sequra.es/orders/'
            );
            $payments = $order->getOrderPayments();
            $uuid = $payments[0]->transaction_id;
            $this->context->smarty->assign([
                'simba_link' => $endpoint . $uuid,
            ]);
            $tpl = 'sequrapayment_adminorder_simbalink.tpl';
        } else {
            $this->context->smarty->assign([
                'send_payment_button' => true,
            ]);
            $tpl = 'sequrapayment_adminorder_paymentbutton.tpl';
        }

        return $this->display(__FILE__, 'views/templates/admin/' . $tpl);
    }

    /**
     * Hook paymentReturn
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookPaymentReturn($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        if (!$this->active) {
            return null;
        }
        SequraTools::removeSequraOrderFromSession();
        $id_cart = (int) Tools::getValue('id_cart', 0);
        $order = SequraTools::getOrderByCartId($id_cart);
        $address = new \Address($order->id_address_delivery);
        $country = new \Country($address->id_country);

        $vars = [
            'service_name' => $this->getDisplayName($country->iso_code),
            'order_state' => $order->current_state,
            'id_order' => $order->id,
            'on_hold' => $order->current_state == Configuration::get('SEQURA_OS_NEEDS_REVIEW'),
            'shop_name' => $this->context->shop->name,
        ];
        $this->context->smarty->assign($vars);
        if (isset($order->reference) && !empty($order->reference)) {
            $this->smarty->assign('reference', $order->reference);
        }

        return $this->renderView('payment_return');
    }

    /**
     * Hook displayHome
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookDisplayHome($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);

        return $this->maybeDisplayBanner('displayHome');
    }

    /**
     * Hook displayBanner
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookDisplayBanner($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);

        return $this->maybeDisplayBanner('displayBanner');
    }

    /**
     * Hook displayTop
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookDisplayTop($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);

        return $this->maybeDisplayBanner('displayTop');
    }

    /**
     * Get banner for a hook and the current country if it is available.
     *
     * @param string $hook Supported hooks: 'displayHome', 'displayBanner', 'displayTop'
     *
     * @return array|false
     */
    private function maybeGetBanner($hook)
    {
        $country = self::inferCountry();
        if (!in_array($country, $this->getCountries())) {
            $this->logger->logInfo("Country $country not allowed", __FUNCTION__, __CLASS__);

            return false;
        }

        $banners = Configuration::get('SEQURA_BANNERS');
        if (empty($banners)) {
            $this->logger->logInfo('No banners configured', __FUNCTION__, __CLASS__);

            return false;
        }
        try {
            $banners = json_decode($banners, true);
            if (!is_array($banners)) {
                throw new Exception('$banners is not an array');
            }
        } catch (Throwable $e) {
            $this->logger->logError('Error decoding banners: ' . $e->getMessage(), __FUNCTION__, __CLASS__);

            return false;
        }

        $banner = false;
        foreach ($banners as $b) {
            if (!isset($b['hook']) || !isset($b['country']) || empty($b['image'])) {
                continue;
            }

            if ($b['hook'] === $hook && strtoupper($b['country']) === strtoupper($country)) {
                $banner = $b;
                break;
            }
        }

        if (!$banner) {
            $this->logger->logInfo("No banner found for hook $hook and country $country", __FUNCTION__, __CLASS__);

            return false;
        }

        return $banner;
    }

    /**
     * Display a banner for a hook and the current country if it is available.
     *
     * @param string $hook Supported hooks: 'displayHome', 'displayBanner', 'displayTop'
     *
     * @return mixed
     */
    private function maybeDisplayBanner($hook)
    {
        $banner = $this->maybeGetBanner($hook);
        if (!$banner) {
            return;
        }

        $this->context->smarty->assign(['banner' => $banner]);

        return $this->renderView('banner');
    }

    // PS 1.7

    /**
     * Hook paymentOptions
     *
     * @param array $params
     *
     * @return array|void
     */
    public function hookPaymentOptions($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);
        // In this case checking IP is enogh everith else should be payment_methods API responsability.
        if (!$this->active || !PreQualifier::availableForIP()) {
            return;
        }
        $qualifier = new PreQualifier($params['cart']);
        if (!$qualifier->passes()) {
            return;
        }
        $payment_methods = $this->getPaymentMethods();
        if (!$payment_methods || count($payment_methods) < 1) {
            return;
        }
        $payment_options = [];
        foreach ($payment_methods as $payment_method) {
            $payment_options[] = $this->addPaymentOption($params['cart'], $payment_method);
        }

        return $payment_options;
    }

    /**
     * Hook displayFooter
     *
     * @param array $params
     *
     * @return string|void
     */
    public function hookDisplayFooter($params)
    {
        // TODO: Check if we could safely delete this method
    }

    /**
     * Hook displayFooterProduct
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookDisplayFooterProduct($params)
    {
        // TODO: Check if we could safely delete this method
        return $this->hookDisplayFooter($params);
    }

    /**
     * Hook displayProductButtons
     *
     * @param array $params
     *
     * @return string|null
     */
    public function hookDisplayProductButtons($params)
    {
        // TODO: Check if we could safely delete this method
        return $this->hookDisplayFooter($params);
    }

    /**
     * Hook module routes
     *
     * @param array $params
     *
     * @return array
     */
    public function hookModuleRoutes($params)
    {
        $this->logger->logInfo('Hook executed', __FUNCTION__, __CLASS__);

        return [
            'sequra-getidentificationform' => [
                'controller' => 'getidentificationform',
                'rule' => 'sequra/form/{product}',
                'keywords' => [
                    'product' => ['regexp' => '[_a-zA-Z0-9_-]+', 'param' => 'module'],
                ],
                'params' => [
                    'fc' => 'module',
                    'module' => $this->name,
                    'controller' => 'getidentificationform',
                ],
            ],
        ];
    }

    /**
     * Get Configuration value
     *
     * @param string $key
     * @param mixed $default
     * @param int|null $id_lang
     * @param int|null $id_shop_group
     * @param int|null $id_shop
     *
     * @return mixed
     */
    protected static function getConfigValue(
        $key,
        $default = false,
        $id_lang = null,
        $id_shop_group = null,
        $id_shop = null
    ) {
        return Configuration::get($key, $id_lang, $id_shop_group, $id_shop, $default);
    }

    /**
     * Get mini widgets for category
     *
     * @return array
     */
    private function getMiniWidgetsForCategory(){
        $widgets = [];
        $countryCode = self::inferCountry();
        /**
         * @var \CategoryController $controller
         */
        $controller = $this->context->controller;
        if(!$this->isCategoryPage() || !PreQualifier::canDisplayMiniWidgetsInCategoryPage($countryCode, $controller->getCategory())){
            return $widgets;
        }

        $price = $this->context->cart->getOrderTotal();

        $destSelector = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_CATEGORIES_CSS_SEL',
            Configuration::get('SEQURA_PARTPAYMENT_CATEGORIES_CSS_SEL')
        );
        $priceSelector = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_CATEGORIES_CSS_SEL_PRICE',
            Configuration::get('SEQURA_PARTPAYMENT_CATEGORIES_CSS_SEL_PRICE')
        );
        $message = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_CATEGORIES_TEASER_MSG',
            Configuration::get('SEQURA_PARTPAYMENT_CATEGORIES_TEASER_MSG')
        );
        $messageBelowLimit = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_CATEGORIES_BELOW_MSG',
            Configuration::get('SEQURA_PARTPAYMENT_CATEGORIES_BELOW_MSG')
        );

        return $this->buildMiniWidgetsArray(
            $price,
            $countryCode,
            $priceSelector,
            $destSelector,
            $message,
            $messageBelowLimit
        );
    }

    /**
     * Get mini widgets for cart page
     *
     * @return array
     */
    private function getMiniWidgetsForCartPage(){
        $countryCode = self::inferCountry();
        if(!$this->isCartPage() || !PreQualifier::canDisplayMiniWidgetsInCart($countryCode, $this->context->cart)){
            return [];
        }
        return $this->buildMiniWidgetsArrayForCart($countryCode);
    }

    /**
     * Get mini widgets for mini cart
     *
     * @return array
     */
    private function getMiniWidgetsForMiniCart(){
        $widgets = [];
        $countryCode = self::inferCountry();
        if(!PreQualifier::canDisplayMiniWidgetsInCart($countryCode, $this->context->cart, true)){
            return [];
        }
        return $this->buildMiniWidgetsArrayForCart($countryCode, true);
    }

    /**
     * Build cart mini widgets array
     *
     * @param string $countryCode
     * @param bool $isMiniCart
     *
     * @return array
     */
    private function buildMiniWidgetsArrayForCart($countryCode, $isMiniCart = false)
    {
        $price = $this->context->cart->getOrderTotal();
        $cart = $isMiniCart ? 'MINICART' : 'CART';

        $destSelector = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_'.$cart.'_CSS_SEL',
            Configuration::get('SEQURA_PARTPAYMENT_'.$cart.'_CSS_SEL')
        );
        $priceSelector = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_'.$cart.'_CSS_SEL_PRICE',
            Configuration::get('SEQURA_PARTPAYMENT_'.$cart.'_CSS_SEL_PRICE')
        );
        $message = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_'.$cart.'_TEASER_MSG',
            Configuration::get('SEQURA_PARTPAYMENT_'.$cart.'_TEASER_MSG')
        );
        $messageBelowLimit = $this->getConfigValue(
            'SEQURA_' . $countryCode . '_PARTPAYMENT_'.$cart.'_BELOW_MSG',
            Configuration::get('SEQURA_PARTPAYMENT_'.$cart.'_BELOW_MSG')
        );

        return $this->buildMiniWidgetsArray(
            $price,
            $countryCode,
            $priceSelector,
            $destSelector,
            $message,
            $messageBelowLimit
        );
    }

    /**
     * Build mini widgets array
     *
     * @param float $price
     * @param string $countryCode
     * @param string $priceSelector
     * @param string $destSelector
     * @param string $message
     * @param string $messageBelowLimit
     */
    private function buildMiniWidgetsArray($price, $countryCode, $priceSelector, $destSelector, $message, $messageBelowLimit){
        $widgets = array_map(
            function ($method) use ($countryCode, $priceSelector, $destSelector, $message, $messageBelowLimit) {
                $method['country'] = $countryCode;
                $i18nProduct = PaymentMethodsSettings::buildUniqueI18ProductCode($method);

                return [
                    'product' => $method['product'],
                    'dest' =>  $destSelector,
                    'priceSel' => $priceSelector,
                    'campaign' => $method['campaign'] ?? '',
                    'message' => $message,
                    'messageBelowLimit' => $messageBelowLimit,
                    'minAmount' => $method['min_amount'] ?? 0,
                    'maxAmount' => $method['max_amount'] ?? null,
                ];
            },
            PaymentMethodsSettings::getMerchantMiniWidgetCompatiblePaymentMethods($countryCode, $price)
        );
        $widgets = array_unique($widgets, SORT_REGULAR);
        return array_reverse($widgets);
    }

    /**
     * Get widgets for product page
     *
     * @return array
     */
    private function getWidgetsForProductPage()
    {
        $widgets = [];
        if(!$this->isProductPage()){
            return $widgets;
        }
        /**
         * @var \ProductController $controller
         */
        $controller = $this->context->controller;
        /**
         * @var \Product $product
         */
        $product = $controller->getProduct();

        if (!PreQualifier::canDisplayWidgetInProductPage($product->id)) {
            return $widgets;
        }

        $priceSelector = Configuration::get('SEQURA_CSS_SEL_PRICE');
        $countryCode = self::inferLocale();
        $price = $product->getPrice();
        $widgets = array_map(
            function ($method) use ($priceSelector, $countryCode) {
                $method['country'] = $countryCode;
                $i18nProduct = PaymentMethodsSettings::buildUniqueI18ProductCode($method);

                return [
                    'product' => $method['product'],
                    'dest' => Configuration::get('SEQURA_' . $i18nProduct . '_CSS_SEL'),
                    'theme' => Configuration::get('SEQURA_' . $i18nProduct . '_WIDGET_THEME'),
                    'reverse' => '0',
                    'campaign' => $method['campaign'] ?? '',
                    'priceSel' => $priceSelector,
                    'minAmount' => $method['min_amount'] ?? 0,
                    'maxAmount' => $method['max_amount'] ?? null,
                ];
            },
            PaymentMethodsSettings::getMerchantWidgetCompatiblePaymentMethods($countryCode, $price)
        );
        $widgets = array_unique($widgets, SORT_REGULAR);
        return array_reverse($widgets);
    }



    /**
     * Get payment option action
     *
     * @param array $payment_method
     *
     * @return string
     */
    private function getPaymentOptionAction($payment_method)
    {
        $linker = $this->context->link;
        $params = [
            'product' => $payment_method['product'],
        ];
        if (isset($payment_method['campaign'])) {
            $params['campaign'] = $payment_method['campaign'];
        }
        if (Configuration::get('SEQURA_FORCE_NEW_PAGE') == 1) {
            return $linker->getModuleLink(
                $this->name,
                'identification',
                $params,
                true
            );
        }
        $ajax_form_url = $linker->getModuleLink(
            $this->name,
            'getidentificationform',
            [],
            true
        );

        return "javascript:SequraIdentificationPopupLoader.url = '$ajax_form_url';" .
            "SequraIdentificationPopupLoader.product = '" . $payment_method['product'] . "';" .
            "SequraIdentificationPopupLoader.campaign = '" . $payment_method['campaign'] . "';" .
            'SequraIdentificationPopupLoader.closeCallback = ' .
            'SequraIdentificationPopupLoader.closeCallback = function() {window.location.reload();};' .
            'SequraIdentificationPopupLoader.showForm();';
    }

    /**
     * Add payment option
     *
     * @param Cart $cart
     * @param array $payment_method
     *
     * @return PrestaShop\PrestaShop\Core\Payment\PaymentOption
     */
    private function addPaymentOption($cart, $payment_method)
    {
        $this->setVariables($cart, $payment_method);

        $settings = new Settings($this);
        $sequraOption = new PrestaShop\PrestaShop\Core\Payment\PaymentOption();
        $sequraOption
            ->setModuleName($this->name)
            ->setCallToActionText($payment_method['long_title'] . (
                isset($payment_method['cost_description']) ?
                    ' ' . $payment_method['cost_description'] :
                    ''
            ))
            ->setAction($this->getPaymentOptionAction($payment_method))
            ->setAdditionalInformation(
                $this->context->smarty->fetch(
                    $settings->getPaymentFormTplPath()
                )
            )->setLogo($this->getLogoUlr($payment_method['icon']));

        return $sequraOption;
    }

    // END hooks and rendering

    /**
     * Get client
     *
     * @param DeploymentTarget|null $deployment_target
     * @return Sequra\PhpClient\Client
     */
    public function getClient($deployment_target)
    {
        Sequra\PhpClient\Client::$user_agent = $this->getUserAgent();

        return new Sequra\PhpClient\Client(
            null === $deployment_target ? '' : $deployment_target->getUsername(),
            null === $deployment_target ? '' : $deployment_target->getPassword(),
            null === $deployment_target ? '' : $deployment_target->getApiBaseUrl(),
            null === $deployment_target ? false : $deployment_target->isSandbox(),
            _PS_MODULE_DIR_ . implode(DIRECTORY_SEPARATOR, ['sequra', 'sequra.log'])
        );
    }

    /**
     * Get user agent for cURL
     *
     * @return string
     */
    private function getUserAgent()
    {
        return 'cURL PrestaShop ' . _PS_VERSION_ . ' plugin v' . $this->version . ' php ' . phpversion();
    }

    /**
     * Get config JSON
     *
     * @param bool $encode
     *
     * @return string|array
     */
    public function getConfigJson($encode = true)
    {
        $settings = new Settings($this);
        $config = [];
        foreach ($settings->getConfigKeys() as $key) {
            $config[$key] = Configuration::get($key, null, null, null, '');
        }

        $config['SEQURA_DEPLOYMENT_TARGETS'] = [];
        $deployment_targets = $this->getDeploymentTargets(true);
        $forServices = '0';
        $allowFirstInstalmentDelay = '0';
        $withRegistration = '0';
        foreach ($deployment_targets as $deployment_target) {
            $config['SEQURA_DEPLOYMENT_TARGETS'][] = $deployment_target->toArray();

            for ($i = 0; (!$forServices || !$allowFirstInstalmentDelay || !$withRegistration) && $i < count($deployment_target->getCredentials()); $i++) {
                $credential = $deployment_target->getCredentials()[$i];
                if(!$forServices){
                    $forServices = $credential->isEnabledForServices() ? '1' : '0';
                }
                if(!$allowFirstInstalmentDelay){
                    $allowFirstInstalmentDelay = $credential->isFirstInstalmentDelayAllowed() ? '1' : '0';
                }
                if(!$withRegistration){
                    $withRegistration = $credential->isRegistrationFeeAllowed() ? '1' : '0';
                }
            }
        }

        foreach ([
            'SEQURA_FOR_SERVICES' => $forServices,
            'SEQURA_ALLOW_PAYMENT_DELAY' => $allowFirstInstalmentDelay,
            'SEQURA_ALLOW_REGISTRATION_ITEMS' => $withRegistration
            ] as $key => $value) {
            $config[$key] = $value;
            Configuration::updateValue($key, $value);
        }

        // Remove / from start and end of the regex so it can be used in JS
        $config['IP_REGEX'] = substr(Settings::IP_REGEX, 1, -1);
        $config['ISO8061_REGEX'] = substr(Settings::ISO8061_REGEX, 1, -1);
        $config['category_options'] = $settings->getCategoryOptions();

        return $encode ? json_encode($config) : $config;
    }

    /**
     * Fetch deployment targets from API
     *
     * @return DeploymentTarget[]
     */
    public function fetchDeploymentTargets(){
        $ch = curl_init('https://live.sequrapi.com/deployments');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_USERAGENT, $this->getUserAgent());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FAILONERROR, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_0);
        curl_setopt($ch,CURLOPT_HTTPHEADER,['Accept: application/json']);
        $result = curl_exec($ch);
        if(false === $result){
            $this->logger->logError('Error fetching default deployment targets: ' . curl_error($ch), __FUNCTION__, __CLASS__);
            return [];
        }
        $result = json_decode($result, true);
        if(!is_array($result)){
            $this->logger->logError('Error fetching default deployment targets: ' . json_last_error_msg(), __FUNCTION__, __CLASS__);
            return [];
        }

        return DeploymentTarget::fromBatch($result);
    }

    /**
     * Get DeploymentTargets
     *
     * @param bool $validate Force validation of credentials
     * @return DeploymentTarget[]
     */
    public function getDeploymentTargets($validate = false)
    {
        $apiValues = $this->fetchDeploymentTargets();
        $cachedValues = $this->getCachedDeploymentTargets();
        $deployment_targets = [];

        foreach ($apiValues as $d1) {
            $value = $d1;
            foreach ($cachedValues as $d2) {
                if ($d1->getId() === $d2->getId()) {
                    $value = new DeploymentTarget(
                        $d1->getId(),
                        $d1->getName(),
                        $d1->getLive(),
                        $d1->getSandbox(),
                        $d2->getCredentials(),
                        $d2->getUsername(),
                        $d2->getPassword(),
                        $d2->getMode()
                    );
                    break;
                }
            }
            $deployment_targets[] = $value;
        }

        if($validate){
            $deployment_targets = $this->validateDeploymentTargets($deployment_targets);
        }

        $this->setCachedDeploymentTargets($deployment_targets);
        return $deployment_targets;
    }

    /**
     * Validate deployment target username and password and fetches credentials and payment methods
     *
     * @param DeploymentTarget $deploymentTarget
     * @param int $i Current index in the deployment targets array
     * @param DeploymentTarget[] $deploymentTargets
     */
    private function validateDeploymentTarget(&$deploymentTarget, $i, $deploymentTargets)
    {
        $credentials = $this->fetchCredentials($deploymentTarget);
        $deploymentTarget->setCredentials($credentials);
        $this->removeDuplicatedCredentials($deploymentTarget, $deploymentTargets, $i);
        foreach ($deploymentTarget->getCredentials() as $credential) {
            $credential->getCountry();
            PaymentMethodsSettings::updateActivePaymentMethods($credential->getCountry());
        }
    }

    /**
     * Validate deployment targets
     *
     * @param DeploymentTarget[] $deploymentTargets
     * @return DeploymentTarget[]
     */
    public function validateDeploymentTargets($deploymentTargets){
        foreach ($deploymentTargets as $i => &$deploymentTarget) {
            $this->validateDeploymentTarget($deploymentTarget, $i, $deploymentTargets);
        }
        return $deploymentTargets;
    }

    /**
     * Remove duplicated credentials from a deployment target
     * This is used to ensure that each country is only present once in the deployment target.
     * For example, if there are two credentials for the same country in different deployment targets,
     * we will keep only the last one.
     *
     * @param DeploymentTarget $deploymentTarget
     * @param DeploymentTarget[] $deploymentTargets
     * @param int $i Current index in the deployment targets array
     */
    private function removeDuplicatedCredentials(&$deploymentTarget, $deploymentTargets, $i)
    {
        $credentials = [];
        $count = count($deploymentTargets);
        foreach ($deploymentTarget->getCredentials() as $credential) {
            $skip = false;
            for ($k=$i+1; $k < $count && !$skip; $k++) {
                foreach ($deploymentTargets[$k]->getCredentials() as $otherCredential) {
                    if ($credential->getCountry() === $otherCredential->getCountry()) {
                        // The country is already present in another deployment target, remove it from the current one
                        $skip = true;
                        break;
                    }
                }
            }
            if (!$skip) {
                $credentials[] = $credential;
            }

        }
        $deploymentTarget->setCredentials($credentials);
    }



    /**
     * Get cached deployment targets
     *
     * @return DeploymentTarget[]
     */
    public function getCachedDeploymentTargets()
    {
        $arr = json_decode(Configuration::get('SEQURA_DEPLOYMENT_TARGETS'), true);
        if (!is_array($arr)) {
            return [];
        }
        return DeploymentTarget::fromBatch($arr);
    }

    /**
     * Set cached deployment targets
     *
     * @param DeploymentTarget[] $deploymentTargets
     */
    public function setCachedDeploymentTargets($deploymentTargets)
    {
        Configuration::updateValue('SEQURA_DEPLOYMENT_TARGETS', json_encode(
            DeploymentTarget::toBatchArray($deploymentTargets)
        ));
    }

    /**
     * Get deployment target by country code
     *
     * @param string|null $countryCode Is inferred from the current context if not provided
     * @return DeploymentTarget|null
     */
    public function getDeploymentTarget($countryCode = null)
    {
        if (is_null($countryCode)) {
            $countryCode = self::inferCountry();
        }
        if (empty($countryCode)) {
            return null;
        }
        $countryCode = strtoupper($countryCode);

        $deployment_targets = $this->getCachedDeploymentTargets();
        foreach ($deployment_targets as $deployment_target) {
            if($deployment_target->getCredentialByCountry($countryCode)){
                return $deployment_target;
            }
        }
        return null;
    }

    /**
     * Get credential by country code
     *
     * @param string|null $countryCode Is inferred from the current context if not provided
     * @return Credential|null
     */
    public function getCredential($countryCode = null)
    {
        if (is_null($countryCode)) {
            $countryCode = self::inferCountry();
        }
        if (empty($countryCode)) {
            return null;
        }
        $countryCode = strtoupper($countryCode);

        $deployment_targets = $this->getCachedDeploymentTargets();
        foreach ($deployment_targets as $deployment_target) {
            $credential = $deployment_target->getCredentialByCountry($countryCode);
            if($credential){
                return $credential;
            }
        }
        return null;
    }

    /**
     * Get deployment targets containing credentials for a given merchant ID
     *
     * @param string $merchantId
     * @return DeploymentTarget[]
     */
    public function getDeploymentsTargetByMerchantId($merchantId)
    {
        $arr = [];
        foreach ($this->getCachedDeploymentTargets() as $deployment_target) {
            if($deployment_target->getCredentialByMerchantId($merchantId)){
                $arr[] = $deployment_target;
            }
        }
        return $arr;
    }

     /**
     * Get API password by country code
     *
     * @param string $countryCode
     * @return string|null
     */
    public function getApiPasswordByCountry($countryCode)
    {
        $pass = null;
        foreach($this->getCachedDeploymentTargets() as $deploymentTarget){
            if($deploymentTarget->getCredentialByCountry($countryCode)){
                $pass = $deploymentTarget->getPassword();
                break;
            }
        }
        return $pass;
    }

    /**
     * Get credentials
     *
     * @param DeploymentTarget $deployment_target
     * @return Credential[]
     */
    public function fetchCredentials($deployment_target){
        $client = $this->getClient($deployment_target);
        $credentials = $client->isValidAuth() ? Credential::fromBatch($client->getJson()) : [];
        return $credentials;
    }

    /**
     * Get content
     */
    public function getContent()
    {
        Media::addJsDef([
            'sequra_version' => $this->version,
            'sequra_config_endpoint' => $this->getAjaxEndpoint(),
            'browser_ip' => $_SERVER['REMOTE_ADDR'],
        ]);
        $this->context->smarty->assign([
            'sequra_messages' => $this->getTranslations(),
            'sequra_config' => $this->getConfigJson(),
            'materialdesignicons' => $this->getPathUri() . 'views/css/materialdesignicons.min.css',
            'pathApp' => $this->getPathUri() . 'views/js/app.js',
            'chunkVendor' => $this->getPathUri() . 'views/js/chunk-vendors.js',
            'order_statuses' => json_encode(
                OrderState::getOrderStates($this->context->language->id)
            ),
        ]);

        $this->ensureSequraOrdersTableExists();

        return $this->display(__FILE__, 'views/templates/admin/app.tpl');
    }

    /**
     * Get SeQura product
     *
     * @return string
     */
    public function getProduct()
    {
        return Tools::getValue('product', '');
    }

    /**
     * Get campaign
     *
     * @return string
     */
    public function getCampaign()
    {
        return Tools::getValue('campaign', '');
    }

    /**
     * Get display name
     *
     * @param string $countryCode ISO Country code based on the current context
     * @return string
     */
    public function getDisplayName($countryCode)
    {
        if (Tools::getValue('product_code', false)) {

            return PaymentMethodsSettings::getTitleFromUniqueProductCode(
                Tools::getValue('product_code'),
                Tools::getValue('order_ref', null),
                $this->getDeploymentTarget($countryCode),
                $countryCode
            );
        }

        return $this->displayName;
    }

    /**
     * Get allowed countries
     *
     * @param int|null $shop
     */
    public function setAllowedCountries($shop = null)
    {
        $allowed_countries = $this->getCountries();

        $shops = is_null($shop) ?
            Shop::getShops(true, null, true) : [1 => $shop];
        $db = Db::getInstance();
        foreach ($shops as $key => $shop_id) {
            $db->delete('module_country', 'id_module = ' . (int) $this->id . ' and id_shop = ' . (int) $shop_id);
            foreach ($allowed_countries as $country) {
                try {
                    $id_country = (int) Country::getByIso($country);
                } catch (Exception $e) {
                    continue;
                }
                $db->insert(
                    'module_country',
                    [
                        'id_module' => (int) $this->id,
                        'id_country' => $id_country,
                        'id_shop' => (int) $shop_id,
                    ]
                );
            }
        }
    }

    /**
     * Set allowed currencies
     *
     * @return bool|void
     */
    public function setAllowedCurrencies()
    {
        $allowed_currencies = 'EUR'; // "EUR,USD" → for more than 1

        $shops = Shop::getShops(true, null, true);

        foreach ($shops as $s) {
            if (!Db::getInstance()->execute(
                'DELETE FROM `' . _DB_PREFIX_ . 'module_currency`
                WHERE id_module = ' . (int) $this->id . '
                and `id_currency` not in
                    (SELECT `id_currency` FROM `' . _DB_PREFIX_ . 'currency`
                    WHERE iso_code = "' . $allowed_currencies . '")'
            )) {
                return false;
            }
        }
    }

    /**
     * Get translations
     *
     * @return string
     */
    private function getTranslations()
    {
        $translations = new Translations($this);

        return json_encode($translations->getTranslations());
    }

    /**
     * Get AJAX endpoint
     *
     * @return string
     */
    public function getAjaxEndpoint()
    {
        return $this->context->link->getAdminLink('AdminAjaxSequra');
    }

    /**
     * Get PrestaShop product
     *
     * @param int|null $id_product
     * @param bool $full
     * @param int|null $id_lang
     *
     * @return Product
     */
    public function getPsProduct($id_product = null, $full = true, $id_lang = null)
    {
        $id_product |= Tools::getValue('id_product');
        $id_lang |= Context::getContext()->language->id;

        return new Product($id_product, $full, $id_lang);
    }

    /**
     * Get module views directory
     *
     * @return string
     */
    public function getModuleViewsDirectory()
    {
        return _PS_MODULE_DIR_ . $this->name . '/views';
    }

    /**
     * Get context
     *
     * @return Context
     */
    public function getContext()
    {
        return $this->context;
    }

    /**
     * Get path
     *
     * @return string
     */
    public function getPath()
    {
        return $this->_path;
    }

    /**
     * Get local path
     *
     * @return string
     */
    public function getLocalPath()
    {
        return $this->local_path;
    }

    /**
     * Get call to action text
     *
     * @return string
     */
    public function getCallToActionText()
    {
        return Configuration::get($this->getConfigName() . '_NAME');
    }

    /**
     * Get config name
     *
     * @return string
     */
    public function getConfigName()
    {
        return strtoupper(str_replace('sequra', 'sequra_', $this->name));
    }

    /**
     * Get script base URI
     *
     * @return string
     */
    public function getScriptBaseUri()
    {
        $dp = $this->getDeploymentTarget();
        return $dp ? $dp->getActiveEnvironment()->getAssetsBaseUrl() : '';
    }

    /**
     * Get countries
     *
     * @param bool $all
     *
     * @return string[]
     */
    public function getCountries(bool $all = false): array
    {
        return $all ?
            array_map('strtoupper', $this->limited_countries) :
            explode(',', strtoupper(Configuration::get('SEQURA_COUNTRIES') ?: ''));
    }

    /**
     * Infer locale
     *
     * @return string
     */
    public static function inferLocale(): string
    {
        $ctx = Context::getContext();
        $iso_code = $ctx->country->iso_code;
        return strtoupper(substr($iso_code, -2));
    }

    /**
     * Infer country
     *
     * @return string
     */
    public static function inferCountry(): string
    {
        $ctx = Context::getContext();
        $cart = $ctx->cart;
        $customer = $ctx->customer;
        $address = null;

        if ($cart && $cart->id) {
            $address = new Address($cart->id_address_delivery);
        }elseif ($customer && $customer->id) {
            $addresses = $customer->getAddresses($ctx->language->id);
            if(!empty($addresses)){
                $address = $addresses[0];
            }
        }

        if($address){
            $countryId = isset($address->id_country) ? $address->id_country : (
                (is_array($address) && isset($address['id_country']) ? $address['id_country'] : null)
            );
            if(null !== $countryId){
                $country = new Country($countryId);
                return strtoupper(substr($country->iso_code, -2));
            }
        }

        return self::inferLocale();
    }

    // Build logo URL

    /**
     * Get logo URL
     *
     * @param string $icon
     *
     * @return string
     */
    private function getLogoUlr($icon)
    {
        if (substr($icon, 0, 4) === 'http') {
            return $icon;
        } else {
            return 'data:image/svg+xml;base64,' . base64_encode($icon);
        }
    }

    /**
     * Get payment methods
     *
     * @return array|void
     */
    private function getPaymentMethods()
    {
        $name = $this->name . '_order';
        $identification = new Identification($this);
        if ($identification->sequraIsReady()) {
            $address = new \Address($this->context->cart->id_address_delivery);
            $country = new \Country($address->id_country);
            $deploymentTarget = $this->getDeploymentTarget($country->iso_code);
            $credential = $deploymentTarget ? $deploymentTarget->getCredentialByCountry($country->iso_code) : null;
            $merchantId = $credential ? $credential->getMerchantId() : '';

            $client = $this->getClient($deploymentTarget);
            $uri = $this->context->cookie->$name;
            $client->getPaymentMethods($uri, array(), $merchantId);
            if ($client->succeeded()) {
                $json = $client->getJson();

                return array_reduce(
                    $json['payment_options'],
                    function ($methods, $family) {
                        return array_merge($methods, $family['methods']);
                    },
                    []
                );
            }
        }
    }

    /**
     * Is product page
     *
     * @return bool
     */
    protected function isProductPage()
    {
        return $this->context->controller instanceof \ProductController;
    }

    /**
     * Is Category page
     *
     * @return bool
     */
    protected function isCategoryPage()
    {
        return $this->context->controller instanceof \CategoryController;
    }

    /**
     * Is Cart page
     *
     * @return bool
     */
    protected function isCartPage()
    {
        return $this->context->controller instanceof \CartController;
    }

    /**
     * Render view
     *
     * @param string $name
     *
     * @return string
     */
    private function renderView($name)
    {
        return $this->display(__FILE__, 'views/templates/front/' . $name . '.tpl');
    }

    /**
     * Render payment form
     *
     * @param array $params
     *
     * @return string
     */
    protected function renderPaymentForm($params)
    {
        switch (Tools::getValue('sequra_error')) {
            case SEQURA_ERROR_CART_CHANGED:
                $vars['sequra_error'] = 'cart_changed';
                break;
            case SEQURA_ERROR_PAYMENT:
                $vars['sequra_error'] = 'payment_error';
                break;
            default:
                $vars['sequra_error'] = false;
        }
        $vars['opc_module'] = SequraTools::needsBasicPresentation();
        $this->context->smarty->assign($vars);
        $this->setVariables($params['cart']);
        $settings = new Settings($this);

        return $this->renderView(
            basename($settings->getPaymentFormTplPath(), '.tpl')
        );
    }

    /**
     * Get order builder
     *
     * @param string|int|null $merchant_id
     *
     * @return OrderBuilder
     */
    public function getOrderBuilder($merchant_id = null)
    {
        if (!$this->builder) {
            $this->builder = new OrderBuilder($merchant_id, $this->context->cart, $this);
        }

        return $this->builder;
    }
}
