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

namespace PrestaShop\Module\PrestashopSequra;

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\Module\PrestashopSequra\Entities\DeploymentTarget;

/**
 * Class OrderBuilder
 */
class OrderBuilder
{
    /**
     * Delivery address
     *
     * @var array
     */
    protected $delivery_address;

    /**
     * Invoice address
     *
     * @var array
     */
    protected $invoice_address;

    /**
     * Module
     *
     * @var \Sequra
     */
    protected $module;

    /**
     * Cart
     *
     * @var \Cart
     */
    protected $cart;

    /**
     * Customer
     *
     * @var mixed
     */
    protected $merchant_id;

    /**
     * Deployment target
     *
     * @var DeploymentTarget|null
     */
    protected $deploymentTarget;

    /**
     * Constructor
     *
     * @param int|string $merchant_id
     * @param \Cart $cart
     * @param \Sequra $module
     */
    public function __construct($merchant_id, $cart, $module)
    {
        $this->cart = $cart;
        $this->module = $module;

        $address = $this->deliveryAddress();
        if (!$address) {
            $address = $this->invoiceAddress();
        }

        $this->deploymentTarget = $module->getDeploymentTarget($address['country_code']);

        if (!$merchant_id) {
            $credential = $this->deploymentTarget ? $this->deploymentTarget->getCredentialByCountry($address['country_code']) : null;
            $this->merchant_id = $credential ? $credential->getMerchantId() : '';
        } else {
            $this->merchant_id = $merchant_id;
        }
    }

    /**
     * Build the order
     *
     * @param string $state
     *
     * @return array
     */
    public function build($state = '')
    {
        $order = [
            'merchant' => $this->merchant(),
            'cart' => $this->cartWithItems(),
            'delivery_address' => $this->deliveryAddress(),
            'invoice_address' => $this->invoiceAddress(),
            'customer' => $this->customer(),
            'platform' => $this->platform(),
            'gui' => $this->gui(),
            'state' => $state,
        ];
        $order = $this->fixRoundingProblems($order);
        if (method_exists($this->module, 'customizeBuildedOrder')) {
            $order = $this->module->customizeBuildedOrder($order, $this);
        }

        return $order;
    }

    /**
     * Fix rounding problems
     *
     * @param array $order
     *
     * @return array
     */
    protected function fixRoundingProblems($order)
    {
        $totals = SequraTools::totals($order['cart']);
        $diff_with_tax = $order['cart']['order_total_with_tax'] - $totals['with_tax'];
        if ($diff_with_tax == 0) {
            return $order;
        }
        /* Don't correct error bigger than 1 cent per line */
        if (count($order['cart']['items']) < abs($diff_with_tax)) {
            $this->logCartTotalsMismatch($order, $totals, $diff_with_tax);

            return $order;
        }
        $item['type'] = 'discount';
        $item['reference'] = 'Ajuste';
        $item['name'] = 'Ajuste';
        $item['total_with_tax'] = $diff_with_tax;
        if ($diff_with_tax > 0) {
            $item['type'] = 'handling';
        }
        $order['cart']['items'][] = $item;

        return $order;
    }

    /**
     * Log cart totals mismatch
     *
     * @param array $order
     * @param array $totals
     * @param float $diff_with_tax
     */
    private function logCartTotalsMismatch($order, $totals, $diff_with_tax)
    {
        $logger = new Logger();
        $prices = [];
        foreach ($order['cart']['items'] as $item) {
            $prices[] = $item['total_with_tax'] ?? 0;
        }
        $logger->logError(
            'Error in order totals: ' . $order['cart']['order_total_with_tax'] .
            '( ' . implode('+', $prices) . ' ) ' .
            ' != ' . $totals['with_tax'] . ' diff: ' . $diff_with_tax,
            __FUNCTION__,
            __CLASS__
        );
    }

    /**
     * Get merchant data
     *
     * @return array
     */
    public function merchant()
    {
        $data = [];
        $linker = \Context::getContext()->link;
        $pass = $this->deploymentTarget ? $this->deploymentTarget->getPassword() : '';
        $data['id'] = $this->merchant_id;
        $customer = new \Customer((int) $this->cart->id_customer);
        $params = [
            'id_cart' => (int) $this->cart->id,
            'id_module' => (int) $this->module->id,
            'merchant_id' => $this->merchant_id,
            'key' => $customer->secure_key,
            'sq_product' => 'SQ_PRODUCT_CODE',   // SQ_PRODUCT_CODE will be replaced with product name by server
        ];
        $data['return_url'] = $linker->getModuleLink($this->module->name, 'return', $params, true);
        $data['notify_url'] = OrderConfirmer::ipnUrl($pass);
        $data['notification_parameters'] = OrderConfirmer::ipnParams($this->cart->id, $pass);
        $data['notification_parameters']['method'] = $this->module->name;
        $data['notification_parameters']['merchant_id'] = $this->merchant_id;
        $data['events_webhook'] = $this->webhook($pass);
        $data['options'] = $this->options();

        return $data;
    }

    /**
     * Get webhook data
     *
     * @param string $pass
     *
     * @return array
     */
    protected function webhook($pass)
    {
        $data = null;
        $data = [
            'url' => PSOrderUpdater::webhookUrl($pass),
            'parameters' => PSOrderUpdater::webhookParams($this->cart->id, $pass),
        ];
        $data['parameters']['method'] = $this->module->name;

        return $data;
    }

    /**
     * Get options data
     *
     * @return array
     */
    protected function options()
    {
        $data = null;
        $credential = $this->deploymentTarget ? $this->deploymentTarget->getCredentialByMerchantId($this->merchant_id) : null;
        if ($credential && $credential->isFirstInstalmentDelayAllowed()) {
            $data = [
                'desired_first_charge_on' => array_reduce(
                    $this->cart->getProducts(),
                    function ($first_charge_on, $item) {
                        $sq_product_extra = new ProductExtra($item['id_product']);
                        $raw_date = $sq_product_extra->getProductFirstChargeDate();
                        if (substr($raw_date, 0, 1) == 'P') {
                            $date = (new \DateTime())->add(new \DateInterval($raw_date));
                        } else {
                            $date = new \DateTime($raw_date);
                        }
                        if (!$first_charge_on) {
                            return $date->format(\DateTime::ATOM);
                        }

                        return min(
                            $first_charge_on,
                            $date->format(\DateTime::ATOM)
                        );
                    }
                ),
            ];
        }

        return $data;
    }

    /**
     * Get edit link
     *
     * @return string
     */
    public static function getEditLink()
    {
        $linker = \Context::getContext()->link;
        $multi_shipping = (\Tools::getValue('multi-shipping') == 1) ? 1 : 0;
        if (\Configuration::get('PS_ORDER_PROCESS_TYPE') == 0) {
            return $linker->getPageLink('order', true, null, 'step=1&multi-shipping=' . $multi_shipping);
        } else {
            return $linker->getPageLink(
                'order-opc',
                true,
                null,
                'isPaymentStep=true&multi-shipping=' . $multi_shipping
            );
        }
    }

    /**
     * Get edit link
     *
     * @return string
     */
    public static $protectedCartKeys = ['secure_key'];

    /**
     * Standard cart keys
     *
     * @var array
     */
    public static $standardCartKeys = [
        'created_at' => 'date_add',
        'updated_at' => 'date_upd',
    ];

    /**
     * Get cart data
     *
     * @return array
     */
    public function cartWithItems()
    {
        $data = $this->cart->validateFields($die = false) ? $this->cart->getFields() : [];
        SequraTools::removeProtectedKeys($data, self::$protectedCartKeys);
        SequraTools::translateKeys($data, self::$standardCartKeys, $this->cart);

        $data['cart_ref'] = $this->cart->id;
        $currency = new \Currency((int) $this->cart->id_currency);
        $data['currency'] = $currency->iso_code;
        $carrier = new \Carrier((int) $this->cart->id_carrier, $this->getLangId());
        $data['delivery_method'] = $this->deliveryMethod($carrier);
        $data['gift'] = $this->cart->gift ? true : false;
        $data['order_total_with_tax'] =
            SequraTools::integerPrice($this->cart->getOrderTotal(true));

        $data['items'] = array_merge(
            $this->items(),
            $this->discounts($this->cart),
            $this->handlingItems($carrier)
        );

        $credential = $this->deploymentTarget ? $this->deploymentTarget->getCredentialByMerchantId($this->merchant_id) : null;
        if ($credential && $credential->isRegistrationFeeAllowed()) {
            $this->registrationItems($data);
        }

        return $data;
    }

    /**
     * Add registration items to the cart
     *
     * @param array $data
     */
    protected function registrationItems(&$data)
    {
        $items = $data['items'];
        foreach ($items as $key => $item) {
            if (!isset($item['product_id']) || !$item['product_id']) {
                continue;
            }
            $sq_product_extra = new ProductExtra($item['product_id']);
            $registration_amount = SequraTools::integerPrice(
                $sq_product_extra->getProductRegistrationAmount()
            );
            if ($registration_amount > 0) {
                $data['items'][] = [
                    'type' => 'registration',
                    'reference' => $item['reference'] . '-reg',
                    'name' => 'Reg. ' . $item['name'],
                    'total_with_tax' => $item['quantity'] * $registration_amount,
                ];
                // Fix original item
                $data['items'][$key]['total_with_tax'] = max(
                    0,
                    $data['items'][$key]['total_with_tax'] - $item['quantity'] * $registration_amount
                );
                $data['items'][$key]['price_with_tax'] = max(
                    0,
                    $data['items'][$key]['price_with_tax'] - $registration_amount
                );
            }
        }
    }

    /**
     * Get gift wrapping price
     *
     * @return float
     */
    protected function getGiftWrappingPrice()
    {
        $wrapping_fees_tax_inc = $this->cart->getGiftWrappingPrice();

        return (float) \Tools::convertPrice($wrapping_fees_tax_inc, \Context::getContext()->currency);
    }

    /**
     * Get delivery method
     *
     * @param \Carrier $carrier
     *
     * @return array
     */
    public function deliveryMethod($carrier)
    {
        $ret = [];
        if ($carrier->id > 0) {
            $ret = ['name' => $carrier->name];
        } else {
            $ret = ['name' => 'default'];
        }
        $ret['days'] = SequraTools::notNull($carrier->delay);

        return $ret;
    }

    /**
     * Get protected item keys
     *
     * @var array
     */
    public static $protectedItemKeys = ['wholesale_price'];

    /**
     * Standard item keys
     *
     * @var array
     */
    public static $priceKeys = [
        'additional_shipping_cost',
        'price',
        'price_attribute',
        'price_wt',
        'total',
        'total_wt',
        'rate',
    ];

    /**
     * Standard item keys
     *
     * @var array
     */
    public static $standardItemKeys = [
        'total_with_tax' => 'total_wt',
        'price_with_tax' => 'price_wt',
        'tax_rate' => 'rate',
        'description' => 'description_short',
        'product_id' => 'id_product',
        'manufacturer' => 'id_manufacturer',
    ];

    /**
     * Item keys needing truncation
     *
     * @var array
     */
    public static $limitNeedingItemKeys = [
        'productmega' => 0,
        'attributes_small' => 256,
    ];

    /**
     * Item keys needing truncation
     *
     * @return array
     */
    public function items()
    {
        // TODO: handle customizations
        $items = [];
        foreach ($this->cart->getProducts() as $item) {
            $sq_product_extra = new ProductExtra($item['id_product']);
            $item['type'] = 'product';
            if ($service_end_date = $sq_product_extra->shouldTreatAsService()) {
                $item['type'] = 'service';
                if (substr((string) $service_end_date, 0, 1) == 'P') {
                    $item['ends_in'] = $service_end_date;
                } else {
                    $item['ends_on'] = $service_end_date;
                }
            }
            SequraTools::removeProtectedKeys($item, self::$protectedItemKeys);
            SequraTools::makeIntegerPrices($item, self::$priceKeys);
            SequraTools::truncateKeys($item, self::$limitNeedingItemKeys);
            SequraTools::translateKeys($item, self::$standardItemKeys);
            if (isset($item['manufacturer'])) {
                $item['manufacturer'] = (string) $item['manufacturer'];
            }
            $item['quantity'] = (int) $item['quantity'];
            if (!$item['reference']) { // There are merchant that don't use products reference
                $item['reference'] = $item['product_id'];
            }
            $item['downloadable'] = isset($item['is_virtual']) && $item['is_virtual'] ? true : false;
            $item['tax_rate'] = 0;

            $items[] = SequraTools::stripHTML($item);
        }

        return $items;
    }

    /**
     * Get protected discount keys
     *
     * @var array
     */
    public static $protectedDiscountKeys = ['obj'];

    /**
     * Discount keys
     *
     * @var array
     */
    public static $discountPriceKeys = [
        'reduction_percent',
        'reduction_amount',
        'minimum_amount',
        'value_real',
        'value_tax_exc',
    ];

    /**
     * Standard discount keys
     *
     * @var array
     */
    public static $standardDiscountKeys15 = [
        'reference' => 'code',
        'name' => 'description',
    ];

    /**
     * Standard discount keys
     *
     * @var array
     */
    public static $standardDiscountKeys14 = [
        'reference' => 'name',
        'name' => 'description',
    ];

    /**
     * Discount keys needing truncation
     *
     * @var array
     */
    public static $discountItemKeys = [
        'total_with_tax' => 'value_real',
    ];

    /**
     * Get discounts
     *
     * @param \Cart $cart
     *
     * @return array
     */
    public static function discounts($cart)
    {
        $items = [];
        $total_discounts = $cart->getOrderTotal(true, \Cart::ONLY_DISCOUNTS);
        if (0 < $total_discounts) {
            $items[] = [
                'type' => 'discount',
                'reference' => 'discount',
                'name' => 'Discount',
                'total_with_tax' => -SequraTools::integerPrice($total_discounts),
            ];
        }

        return $items;
    }

    /**
     * Get handling items
     *
     * @param \Carrier $carrier
     *
     * @return array
     */
    public function handlingItems($carrier)
    {
        $items = [];
        if ($shipping = $this->cart->getOrderTotal(false, \Cart::ONLY_SHIPPING)) {
            $shipping_wt = $this->cart->getOrderTotal(true, \Cart::ONLY_SHIPPING);
            $tax_rate = 0;

            $delivery_method = $this->deliveryMethod($carrier);
            $items[] = [
                'type' => 'handling',
                'reference' => 'shipping',
                'name' => $delivery_method['name'],
                'tax_rate' => $tax_rate,
                'total_with_tax' => SequraTools::integerPrice($shipping_wt),
            ];
        }
        if ($this->cart->gift && $wrapping_fees = $this->getGiftWrappingPrice()) {
            $tax_rate = 0;
            $items[] = [
                'type' => 'handling',
                'reference' => 'giftwrapping',
                'name' => 'Envoltorio para regalo',
                'tax_rate' => $tax_rate,
                'total_with_tax' => SequraTools::integerPrice($wrapping_fees),
            ];
        }

        return $items;
    }

    /**
     * Get delivery address
     *
     * @return array
     */
    public function deliveryAddress()
    {
        if (!$this->delivery_address) {
            $address = new \Address((int) $this->cart->id_address_delivery);
            $this->delivery_address = $this->address($address);
        }

        return $this->delivery_address;
    }

    /**
     * Get invoice address
     *
     * @return array
     */
    public function invoiceAddress()
    {
        if (!$this->invoice_address) {
            $address = new \Address((int) $this->cart->id_address_invoice);
            $this->invoice_address = $this->address($address);
        }

        return $this->invoice_address;
    }

    /**
     * Get protected address keys
     *
     * @var array
     */
    public static $standardAddressKeys = [
        'given_names' => 'firstname',
        'surnames' => 'lastname',
        'company' => 'company',
        'address_line_1' => 'address1',
        'address_line_2' => 'address2',
        'postal_code' => 'postcode',
        'city' => 'city',
        'phone' => 'phone',
        'mobile_phone' => 'phone_mobile',
        'extra' => 'other',
        'vat_number' => 'vat_number',
    ];

    /**
     * Get address data
     *
     * @param \Address $address
     *
     * @return array
     */
    public static function address($address)
    {
        $data = $address->validateFields($die = false) ? $address->getFields() : [];
        SequraTools::translateKeys($data, self::$standardAddressKeys, $address);
        $country = new \Country((int) $address->id_country);
        $data['country_code'] = $country->iso_code ? $country->iso_code : 'ES';
        if (!isset($data['dni']) || !$data['dni']) {
            $data['dni'] = $data['vat_number'];
        }

        return $data;
    }

    /**
     * Get customer data
     *
     * @return array
     */
    public function customer()
    {
        $id_lang = \Context::getContext()->language->id;
        $customer = new \Customer((int) $this->cart->id_customer);
        $data = self::staticCustomerData($customer);
        if (!$data['language_code']) {
            $lang = new \Language((int) $id_lang);
            $data['language_code'] = $lang->iso_code;
        }
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $data['ip_number'] = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $data['ip_number'] = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $data['ip_number'] = $_SERVER['REMOTE_ADDR'];
        }
        $data['nin'] = $this->getCustomerNIN($data['given_names']);
        $data['ip_number'] = SequraTools::notNull($data['ip_number']);
        $data['user_agent'] = SequraTools::notNull($_SERVER['HTTP_USER_AGENT']);
        $data['request_uri'] = SequraTools::notNull($_SERVER['REQUEST_URI']);
        $data['referrer'] = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $data['logged_in'] = !$customer->isGuest();
        if ($data['logged_in']) {
            $data['previous_orders'] = $this->previousOrders();
        }

        return $data;
    }

    /**
     * Get protected customer keys
     *
     * @var array
     */
    public static $protectedCustomerKeys = ['secure_key', 'passwd', 'last_passwd_gen'];

    /**
     * Standard customer keys
     *
     * @var array
     */
    public static $standardCustomerKeys = [
        'given_names' => 'firstname',
        'surnames' => 'lastname',
        'date_of_birth' => 'birthday',
        'email' => 'email',
        'created_at' => 'date_add',
        'updated_at' => 'date_upd',
    ];

    /**
     * Get customer NIN
     *
     * @param string $given_names
     *
     * @return string|null
     */
    private function getCustomerNIN($given_names)
    {
        $delivery_address = $this->deliveryAddress();
        if ($delivery_address['given_names'] == $given_names && $delivery_address['vat_number']) {
            return $delivery_address['vat_number'];
        }
        $invoice_address = $this->invoiceAddress();
        if ($invoice_address['given_names'] == $given_names && $invoice_address['vat_number']) {
            return $invoice_address['vat_number'];
        }

        return null;
    }

    /**
     * Get static customer data
     *
     * @param \Customer $customer
     *
     * @return array
     */
    public static function staticCustomerData($customer)
    {
        $data = $customer->validateFields($die = false) ? $customer->getFields() : [];
        SequraTools::removeProtectedKeys($data, self::$protectedCustomerKeys);
        SequraTools::translateKeys($data, self::$standardCustomerKeys, $customer);
        if ($data['date_of_birth'] == '0000-00-00' || $data['date_of_birth'] == '1970-01-01') {
            unset($data['date_of_birth']);
        }
        $data['ref'] = '' . $customer->id;
        $data['language_code'] = '';
        if (isset($customer->id_lang)) {
            $lang = new \Language((int) $customer->id_lang);
            $data['language_code'] = $lang->iso_code;
        }

        return $data;
    }

    /**
     * Get customer data
     *
     * @return array
     */
    public function previousOrders()
    {
        $data = [];
        if ($orders = \Order::getCustomerOrders($this->cart->id_customer)) {
            foreach ($orders as $order) {
                $res = [];
                $currency = new \Currency($order['id_currency']);
                $order_obj = new \Order($order['id_order']);
                $res['currency'] = $currency->iso_code ? $currency->iso_code : 'EUR';
                $res['created_at'] = str_replace(' ', 'T', $order['date_add']);
                $amount = $order['total_paid_tax_incl'];
                $res['amount'] = SequraTools::integerPrice($amount);
                $res['payment_method'] = SequraTools::getPaymentMethod($order['module']);
                $res['payment_method_raw'] = $order['payment'];
                $orderstate = $order_obj->getCurrentOrderState();
                if ($orderstate) {
                    $name = is_array($orderstate->name) ? $orderstate->name[$this->getLangId()] : $orderstate->name;
                    $res['status'] = SequraTools::getOrderStatus($orderstate, $name);
                    $res['raw_status'] = '' . $name;
                }
                $address = new \Address($order['id_address_delivery']);
                $res['postal_code'] = $address->postcode;
                $data[] = $res;
            }
        }

        return $data;
    }

    /**
     * Get platform data
     *
     * @return array
     */
    public function platform()
    {
        $data = [
            'name' => 'PrestaShop',
            'version' => _PS_VERSION_,
            'plugin_version' => $this->module->version,
            'php_version' => phpversion(),
            'php_os' => PHP_OS,
            'uname' => SequraTools::getUname(),
            'db_name' => 'mysql',
            'db_version' => \Db::getInstance()->getVersion(),
        ];

        return $data;
    }

    /**
     * Get GUI data
     *
     * @return array
     */
    public function gui()
    {
        return ['layout' => 'desktop'];
    }

    /**
     * Get lang id
     *
     * @return int
     */
    private function getLangId()
    {
        $id_lang = \Context::getContext()->language->id;
        $customer = new \Customer((int) $this->cart->id_customer);

        return $customer->id_lang ? (int) $customer->id_lang : (int) $id_lang;
    }

    /**
     * Get protected order keys
     *
     * @var array
     */
    protected static $partialOrderKeys = ['state', 'merchant', 'merchant_reference', 'platform'];

    /**
     * Get partial order
     *
     * @param array $order
     *
     * @return array
     */
    public function getPartialOder($order)
    {
        return array_filter(
            $order,
            function ($key) {
                return in_array($key, self::$partialOrderKeys);
            },
            ARRAY_FILTER_USE_KEY
        );
    }
}
