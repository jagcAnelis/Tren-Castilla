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

/**
 * Class ReportBuilder
 */
class ReportBuilder
{
    /**
     * Needs adjust totals
     *
     * @var bool
     */
    private $needs_adjust_totals = false;

    /**
     * Unshipped suborders
     *
     * @var bool|array
     */
    private $unshipped_suborders = false;

    /**
     * Shipped suborders
     *
     * @var bool|array
     */
    private $shipped_suborders = false;

    /**
     * Shipped suborder ID
     *
     * @var int
     */
    private $shipped_suborder_id;

    /**
     * Merchant ID
     *
     * @var int|string
     */
    private $merchant_id;

    /**
     * Orders
     *
     * @var array
     */
    private $orders;

    /**
     * Statistics
     *
     * @var array
     */
    private $stats;

    /**
     * Logger
     *
     * @var Logger
     * */
    private $logger;

    /**
     * Empty cart
     *
     * @var array
     */
    public static $empty_cart = [
        'items' => [],
        'order_total_with_tax' => 0,
        'currency' => 'EUR',
    ];

    /**
     * ReportBuilder constructor.
     *
     * @param int|string $merchant_id
     * @param array $orders
     * @param array $stats
     * @param Logger $logger
     */
    public function __construct($merchant_id, $orders, $stats, $logger)
    {
        $this->merchant_id = $merchant_id;
        $this->orders = $orders;
        $this->stats = $stats;
        $this->logger = $logger;
    }

    /**
     * Build the report
     *
     * @return array
     */
    public function build()
    {
        $this->_report_ids = [];
        $report = [
            'merchant' => $this->merchant(),
            'platform' => $this->platform(),
        ];
        list($orders, $broken_orders) = $this->ordersWithItems();
        $report['orders'] = $orders;
        $report['broken_orders'] = $broken_orders;
        $report['statistics'] = $this->statsWithData();

        return $report;
    }

    /**
     * Build a single order
     *
     * @param \Order|null $shipped_suborder
     *
     * @return array
     */
    public function buildSingleOrder($shipped_suborder = null)
    {
        if ($shipped_suborder instanceof \Order) {
            $this->shipped_suborder_id = $shipped_suborder->id;
        }
        list($orders, $broken_orders) = $this->ordersWithItems();
        $orders[0]['merchant'] = $this->merchant();
        $orders[0]['platform'] = $this->platform();
        $orders[0]['shipped_cart'] = $orders[0]['cart'];
        unset($orders[0]['cart']);
        if (isset($orders[0]['remaining_cart'])) {
            $orders[0]['unshipped_cart'] = $orders[0]['remaining_cart'];
            unset($orders[0]['remaining_cart']);
        } else {
            $orders[0]['unshipped_cart'] = self::$empty_cart;
        }

        return $orders[0];
    }

    /**
     * Report IDs
     *
     * @var array
     */
    private $_report_ids;

    /**
     * Get the report IDs
     *
     * @return array
     */
    public function getReportOrderIds()
    {
        return $this->_report_ids;
    }

    /**
     * Merchant
     *
     * @return array
     */
    public function merchant()
    {
        return ['id' => $this->merchant_id];
    }

    /**
     * Order with items
     *
     * @return array
     */
    public function ordersWithItems()
    {
        $list = [];
        $broken_list = [];
        foreach ($this->orders as $order) {
            try {
                $data = $this->order($order);
                $this->_report_ids[] = $order->id;
                if (self::isValidOrder($data)) {
                    $list[] = $data;
                } else {
                    $broken_list[] = $data;
                }
            } catch (\Throwable $e) {
                $this->logger->logError($e->getMessage() . "\n" . $e->getTraceAsString(), __FUNCTION__, __CLASS__);
            }
        }

        return [$list, $broken_list];
    }

    /**
     * Order
     *
     * @return array
     */
    public function order($primary_order)
    {
        $this->setShippedSuborders($primary_order);
        $delivery_address = $this->deliveryAddress($primary_order);
        $invoice_address = $this->invoiceAddress($primary_order);

        $country_code = $delivery_address['country_code'] ?? ($invoice_address['country_code'] ?? '');

        $data = [
            'state' => 'shipped', // PS is broken and doesn't by default make a difference between shipped and delivered
            'delivery_address' => $this->deliveryAddress($primary_order),
            'invoice_address' => $this->invoiceAddress($primary_order),
            'customer' => $this->customer($primary_order),
            'merchant_reference' => self::getMerchantRefs($primary_order),
            'cart' => $this->cart($this->shipped_suborders, $country_code),
        ];

        if ($this->shipped_suborders[0]->delivery_date > '1') {
            // Stupid MySQL thinks 0000 is a year
            $data['sent_at'] = $this->shipped_suborders[0]->delivery_date;
        }
        $data['cart'] = $this->fixTotal($data['cart']);
        if (count($this->unshipped_suborders) > 0) {
            $data['remaining_cart'] = $this->cart($this->unshipped_suborders, $country_code);
            $data['remaining_cart'] = $this->fixTotal($data['remaining_cart']);
        } else {
            $data['remaining_cart'] = self::$empty_cart;
        }

        return $data;
    }

    /**
     * Set shipped suborders
     */
    protected function setShippedSuborders($primary_order)
    {
        $this->unshipped_suborders = $this->shipped_suborders = [];
        $orders = \Order::getByReference($primary_order->reference);
        foreach ($orders as $object) {
            $order = new \Order($object->id);
            if (!$order->hasBeenShipped() && $order->id != $this->shipped_suborder_id) {
                $this->unshipped_suborders[] = $order;
            } else {
                $this->shipped_suborders[] = $order;
            }
        }
    }

    /**
     * Fix total
     *
     * @return array
     */
    protected function fixTotal($cart)
    {
        $cart = $this->fixRoundingProblems($cart);
        $totals = SequraTools::totals($cart);
        $cart['order_total_with_tax'] = $totals['with_tax'];

        return $cart;
    }

    /**
     * Fix rounding problems
     *
     * @return array
     */
    protected function fixRoundingProblems($cart)
    {
        $totals = SequraTools::totals($cart);
        $diff_with_tax = $cart['order_total_with_tax'] - $totals['with_tax'];
        /* Don't correct error bigger than 1 cent per line */
        if ($diff_with_tax == 0 || count($cart['items']) < abs($diff_with_tax)) {
            return $cart;
        }

        $item['type'] = 'discount';
        $item['reference'] = 'Ajuste';
        $item['name'] = 'Ajuste';
        $item['total_with_tax'] = $diff_with_tax;
        if ($diff_with_tax > 0) {
            $item['type'] = 'handling';
        }
        $cart['items'][] = $item;

        return $cart;
    }

    /**
     * Statistics
     *
     * @return array
     */
    public function statsWithData()
    {
        $list = [];
        if (\Configuration::get('SEQURA_STATS_ALLOW') != 'N') {
            foreach ($this->stats as $order) {
                try {
                    $data = $order->validateFields($die = false) ? $order->getFields() : [];
                    SequraTools::removeProtectedKeys($data, OrderBuilder::$protectedCartKeys);
                    SequraTools::translateKeys(
                        $data,
                        self::$standardCartKeys,
                        $order
                    );
                    SequraTools::makeIntegerPrices($data, self::$cartPriceKeys);
                    if (is_null($order->date_add) || '' == $order->date_add) {
                        continue;
                    }
                    $stat = [
                        'completed_at' => $order->date_add,
                        'merchant_reference' => $this->getMerchantRefs($order),
                    ];
                    // Seems this is mandatory
                    $currency = new \Currency($order->id_currency);
                    $stat['currency'] = ($currency->iso_code ? $currency->iso_code : 'EUR');
                    $stat['amount'] = $data['order_total_with_tax'];
                    if (\Configuration::get('SEQURA_STATS_COUNTRIES') != 'N') {
                        $address = new \Address((int) $order->id_address_delivery);
                        $country = new \Country((int) $address->id_country);
                        $stat['country'] = $country->iso_code;
                    }
                    if (\Configuration::get('SEQURA_STATS_PAYMENTMETHOD') != 'N') {
                        // CC, COD, PP, TR, SQ, O
                        $stat['payment_method'] = SequraTools::getPaymentMethod($order->module);
                        $stat['payment_method_raw'] = $order->payment;
                    }
                    if (\Configuration::get('SEQURA_STATS_STATUS') != 'N') {
                        // processing, shipped and cancelled
                        $orderstate = $order->getCurrentOrderState();
                        $name = array_pop($orderstate->name);
                        $stat['status'] = SequraTools::getOrderStatus($orderstate, $name);
                        $stat['raw_status'] = is_null($name) ? '' : $name;
                    }
                    $list[] = $stat;
                } catch (\Throwable $e) {
                    $this->logger->logError($e->getMessage() . "\n" . $e->getTraceAsString(), __FUNCTION__, __CLASS__);
                }
            }
        }

        return ['orders' => $list];
    }

    /**
     * Get the merchant references
     *
     * @param \Order $order
     *
     * @return array
     */
    public static function getMerchantRefs($order)
    {
        if (0 == \Configuration::get('SEQURA_ORDER_ID_FIELD')) {
            return [
                'order_ref_1' => $order->reference,
                'order_ref_2' => $order->id,
            ];
        }

        return [
            'order_ref_1' => $order->id,
        ];
    }

    /**
     * Protected cart keys
     *
     * @return array
     */
    public static $protectedCartKeys = ['secure_key'];

    /**
     * Standard cart keys
     *
     * @return array
     */
    public static $standardCartKeys = [
        'order_total_with_tax' => 'total_paid_tax_incl',
        'total_shipping_tax_incl' => 'total_shipping_tax_incl',
        'total_shipping_tax_excl' => 'total_shipping_tax_excl',
        'total_wrapping_tax_incl' => 'total_wrapping_tax_incl',
        'total_wrapping_tax_excl' => 'total_wrapping_tax_excl',
        'carrier_tax_rate' => 'carrier_tax_rate',
    ];

    /**
     * Cart price keys
     *
     * @return array
     */
    public static $cartPriceKeys = [
        'carrier_tax_rate',
        'total_shipping_tax_incl',
        'total_shipping_tax_excl',
        'total_wrapping_tax_incl',
        'total_wrapping_tax_excl',
        'order_total_with_tax',
        'total_discounts_tax_incl',
        'total_discounts_tax_excl',
        'total_shipping',
    ];

    /**
     * Cart
     *
     * @param \Order[] $suborders
     * @param string $country_code
     *
     * @return array
     */
    public function cart($suborders, $country_code)
    {
        $order = $suborders[0];
        $data = $order->validateFields($die = false) ? $order->getFields() : [];
        SequraTools::removeProtectedKeys($data, OrderBuilder::$protectedCartKeys);
        SequraTools::translateKeys(
            $data,
            self::$standardCartKeys,
            $order
        );
        SequraTools::makeIntegerPrices($data, self::$cartPriceKeys);
        $currency = new \Currency((int) $order->id_currency);
        $data['currency'] = ($currency->iso_code ? $currency->iso_code : 'EUR');
        $carrier = new \Carrier((int) $order->id_carrier, $this->getLangId($order));
        $data['delivery_method'] = [
            'name' => SequraTools::notNull($carrier->name),
        ];
        $data['delivery_method']['days'] = SequraTools::notNull($carrier->delay);
        $data['gift'] = $order->gift ? true : false;
        $data['items'] = array_merge(
            $this->items($suborders),
            $this->discounts($suborders),
            $this->handlingItems($suborders, $carrier)
        );
        $vouchers = self::getOrderVouchers($order->id_customer, $order->id);
        if ($this->needs_adjust_totals) {
            if (0 < sizeof($vouchers)) {
                $this->needs_adjust_totals = false;
                $voucher = $this->voucher($order, $vouchers);
                $data['items'][] = $voucher;
            }
        }
        $this->possiblyAdjustTotals($data, $this->needs_adjust_totals);

        $credential = \Sequra::getInstance()->getCredential($country_code);
        if ($credential && $credential->isRegistrationFeeAllowed()) {
            $this->registrationItems($data);
        }

        return $data;
    }

    /**
     * Registration items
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
                // Fix orginal item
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
     * Get order vouchers
     *
     * @param int $id_customer
     * @param int $id_order
     *
     * @return array
     */
    public static function getOrderVouchers($id_customer, $id_order)
    {
        $id_lang = \Context::getContext()->language->id;
        $vouchers = [];
        $needle = 'O' . (int) $id_order;
        $rules = \CartRule::getCustomerCartRules((int) $id_lang, $id_customer, false, false);
        foreach ($rules as $rule) {
            // Ends with needle
            if (strpos($rule['name'], $needle, strlen($rule['name']) - strlen($needle)) !== false) {
                $vouchers[] = $rule;
            }
        }

        return $vouchers;
    }

    /**
     * Get the returned cart
     *
     * @param \Order $order
     *
     * @return array
     */
    public function returned_cart($order)
    {
        $data = $order->validateFields($die = false) ? $order->getFields() : [];
        SequraTools::removeProtectedKeys($data, OrderBuilder::$protectedCartKeys);
        SequraTools::translateKeys(
            $data,
            self::$standardCartKeys,
            $order
        );
        SequraTools::makeIntegerPrices($data, self::$cartPriceKeys);
        $currency = new \Currency((int) $order->id_currency);
        $data['currency'] = ($currency->iso_code ? $currency->iso_code : 'EUR');
        $data['items'] = array_merge(
            $this->returned_items($order)
        );
        $this->possiblyAdjustTotals($data, true);

        return $data;
    }

    /**
     * Protected item keys
     *
     * @return array
     */
    public static $protectedItemKeys = ['wholesale_price', 'image', 'tax_calculator'];

    /**
     * Price keys
     *
     * @return array
     */
    public static $priceKeys = [
        'unit_price_tax_incl',
        'unit_price_tax_excl',
        'total_price_tax_incl',
        'total_price_tax_excl',
        'tax_rate',
        'total_shipping_price_tax_incl',
        'total_shipping_price_tax_excl',
        'additional_shipping_cost',
        // PS 1.4:
        'total_price',
        'total_wt',
        'product_price',
        'product_price_wt',
    ];

    /**
     * Standard item keys
     *
     * @return array
     */
    public static $standardItemKeys = [
        'total_with_tax' => 'total_price_tax_incl',
        'price_with_tax' => 'unit_price_tax_incl',
        'name' => 'product_name',
        'product_id' => 'id_product',
        'manufacturer' => 'id_manufacturer',
        'reference' => 'product_reference',
    ];

    /**
     * Necessary item keys
     *
     * @return array
     */
    public static $necessaryItemKeys = [
        'total_with_tax',
        'price_with_tax',
        'name',
        'reference',
        'quantity',
        'type',
        'ends_in',
        'ends_on',
        'downloadable',
    ];

    /**
     * Items
     *
     * @param \Order[] $suborders
     *
     * @return array
     */
    public function items($suborders)
    {
        // TODO: handle customizations
        $items = [];
        foreach ($suborders as $order) {
            $items = array_merge($items, $this->itemsFromOrder($order));
        }

        return $items;
    }

    /**
     * Items from order
     *
     * @param \Order $order
     *
     * @return array
     */
    public function itemsFromOrder($order)
    {
        $items = [];
        foreach ($order->getProducts() as $item) {
            $sq_product_extra = new ProductExtra($item['id_product']);
            if ($service_end_date = $sq_product_extra->shouldTreatAsService()) {
                $item['type'] = 'service';
                if (substr($service_end_date, 0, 1) == 'P') {
                    $item['ends_in'] = $service_end_date;
                } else {
                    $item['ends_on'] = $service_end_date;
                }
            } else {
                $item['type'] = 'product';
            }
            SequraTools::removeProtectedKeys($item, self::$protectedItemKeys);
            SequraTools::makeIntegerPrices($item, self::$priceKeys);
            SequraTools::translateKeys(
                $item,
                self::$standardItemKeys
            );
            if (!$item['product_id']) {
                $item['product_id'] = 'missing_id';
            } // if product has been deleted
            if (!isset($item['manufacturer']) || !$item['manufacturer']) {
                unset($item['manufacturer']);
            } // if product has been deleted
            if (!isset($item['reference']) || !$item['reference']) {
                $item['reference'] = $item['product_id'];
            }
            $item['downloadable'] = $item['is_virtual'] ? true : false;
            $remaining_quantity = (int) $item['product_quantity_refunded'] + (int) $item['product_quantity_return'];
            $quantity = (int) $item['product_quantity'] - $remaining_quantity;
            if ($remaining_quantity > 0) {
                $this->needs_adjust_totals = true;
                $item['total_with_tax'] = $item['price_with_tax'] * $quantity;
            }

            $item['quantity'] = $quantity;
            $item['tax_rate'] = 0;
            SequraTools::removeUnnecessaryKeys($item, self::$necessaryItemKeys);
            $items[] = SequraTools::stripHTML($item);
        }

        return $items;
    }

    /**
     * Returned items
     *
     * @param \Order $order
     *
     * @return array
     */
    public function returned_items($order)
    {
        $items = [];
        foreach ($order->getProducts() as $item) {
            SequraTools::removeProtectedKeys($item, self::$protectedItemKeys);
            SequraTools::makeIntegerPrices($item, self::$priceKeys);
            SequraTools::translateKeys(
                $item,
                self::$standardItemKeys
            );
            $item['quantity'] = (int) $item['product_quantity_return'] + (int) $item['product_quantity_refunded'];
            if ($item['quantity'] <= 0) {
                continue;
            }
            if (!$item['product_id']) {
                $item['product_id'] = 'missing_id';
            } // if product has been deleted
            if (!isset($item['manufacturer']) || !$item['manufacturer']) {
                unset($item['manufacturer']);
            } // if product has been deleted
            if (!isset($item['reference']) || !$item['reference']) {
                $item['reference'] = $item['product_id'];
            }
            $item['downloadable'] = $item['is_virtual'] ? true : false;

            $items[] = $item;
        }

        return $items;
    }

    /**
     * Discount price keys
     *
     * @return array
     */
    public static $discountPriceKeys = [
        // 1.5 => value_tax_excl but 1.4 => value_tax_exc.  The horror!
        'value',
        'value_tax_excl',
        'value_tax_exc',
        'reduction_percent',
        'reduction_amount',
        'value_real',
    ];

    /**
     * Standard discount keys
     *
     * @return array
     */
    public static $standardDiscountKeys = [
        'reference' => 'code',
    ];

    /**
     * Discount item keys
     *
     * @return array
     */
    public static $discountItemKeys = [
        'total_with_tax' => 'value',
    ];

    /**
     * Discounts
     *
     * @param \Order[] $suborders
     *
     * @return array
     */
    public function discounts($suborders)
    {
        $items = [];
        foreach ($suborders as $order) {
            $items = array_merge($items, $this->discounts_from_order($order));
        }

        return $items;
    }

    /**
     * Discounts from order
     *
     * @param \Order $order
     *
     * @return array
     */
    public function discounts_from_order($order)
    {
        $items = [];
        $total_discounts = $order->total_discounts_tax_incl;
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
     * Voucher
     *
     * @param \Order $order
     * @param array $vouchers
     *
     * @return array
     */
    public function voucher($order, $vouchers)
    {
        // Get the price form remaining cart an value from credit slips
        $value = 0;
        foreach ($vouchers as $voucher) {
            $value += $voucher['reduction_amount'];
        }
        $returned_items = $this->returned_cart($order);

        $item = [
            'type' => 'voucher',
            'reference' => $vouchers[0]['name'],
            'name' => 'Vale de compra por ' . $value . '€',
            'total_with_tax' => $returned_items['order_total_with_tax'],
        ];

        return $item;
    }

    /**
     * Handling items
     *
     * @param \Order[] $suborders
     * @param \Carrier $carrier
     *
     * @return array
     */
    public function handlingItems($suborders, $carrier)
    {
        // TODO: handle customizations
        $items = [];
        foreach ($suborders as $order) {
            $data = $order->validateFields($die = false) ? $order->getFields() : [];
            SequraTools::makeIntegerPrices($data, self::$cartPriceKeys);
            $items = array_merge($items, $this->handlingItemsFromOrder($data, $carrier));
        }

        return $items;
    }

    /**
     * Handling items from order
     *
     * @param array $order
     * @param \Carrier $carrier
     *
     * @return array
     */
    public function handlingItemsFromOrder($order, $carrier)
    {
        $items = [];
        if ($order['total_shipping_tax_incl']) {
            $items[] = [
                'type' => 'handling',
                'reference' => 'shipping',
                'name' => SequraTools::notNull($carrier->name),
                'tax_rate' => 0,
                'total_with_tax' => $order['total_shipping_tax_incl'],
            ];
        }
        if ($order['gift'] && $order['total_wrapping_tax_incl']) {
            $items[] = [
                'type' => 'handling',
                'reference' => 'giftwrapping',
                'name' => 'Envoltorio para regalo',
                'tax_rate' => 0,
                'total_with_tax' => $order['total_wrapping_tax_incl'],
            ];
        }

        return $items;
    }

    /**
     * Possibly adjust totals
     *
     * @param array $cart
     * @param bool $force
     */
    public static function possiblyAdjustTotals(&$cart, $force = false)
    {
        if (!$force) {
            return;
        }
        $totals = SequraTools::totals($cart);
        // total_with_tax may have rounding errors. Allow one cent rounding error per item in cart:
        $diff_cents = abs($cart['order_total_with_tax'] - $totals['with_tax']);
        if ($diff_cents <= self::itemCount($cart)) {
            $cart['order_total_with_tax'] = $totals['with_tax'];
        }
    }

    /**
     * Check if the order is valid
     *
     * @param array $order
     *
     * @return bool
     */
    private function isValidOrder($order)
    {
        return self::isConsistentCart($order['cart'])
            && self::isValidAddress($order['invoice_address'])
            && self::isValidAddress($order['delivery_address']);
    }

    /**
     * Check if the address is valid
     *
     * @param array $address
     *
     * @return bool
     */
    private function isValidAddress($address)
    {
        $mandatory_fields = [
            'given_names',
            'surnames',
            'company',
            'address_line_1',
            'address_line_2',
            'postal_code',
            'city',
            'country_code',
        ];
        foreach ($mandatory_fields as $field) {
            if (!isset($address[$field])) {
                return false;
            }
        }
        $no_emptyable_fields = [
            'given_names',
            'surnames',
            'address_line_1',
            'postal_code',
            'city',
            'country_code',
        ];
        foreach ($no_emptyable_fields as $field) {
            if (!isset($address[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if the cart is consistent
     *
     * @param array $cart
     *
     * @return bool
     */
    public static function isConsistentCart($cart)
    {
        $totals = SequraTools::totals($cart);

        return
            $cart['order_total_with_tax'] == $totals['with_tax']
            && self::areAllDiscountsNegative($cart)
            && (bool) $cart['currency']
            && !self::hasNegativeQuantityValues($cart);
    }

    /**
     * Check if the cart has negative quantity values
     *
     * @param array $cart
     *
     * @return bool
     */
    private static function hasNegativeQuantityValues($cart)
    {
        foreach (($cart['items'] ?? []) as $item) {
            if (isset($item['quantity']) && $item['quantity'] < 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if all discounts are negative
     *
     * @param array $cart
     *
     * @return bool
     */
    private static function areAllDiscountsNegative($cart)
    {
        foreach ($cart['items'] as $item) {
            if (isset($item['type'])
                && $item['type'] == 'discount'
                && $item['total_with_tax'] > 0
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Count the items in the cart
     *
     * @param array $cart
     *
     * @return int
     */
    public static function itemCount($cart)
    {
        $count = 0;
        foreach ($cart['items'] as $item) {
            $count += isset($item['quantity']) ? $item['quantity'] : 1;
        }

        return $count;
    }

    /**
     * Get the delivery address
     *
     * @param \Order $order
     *
     * @return array
     */
    public function deliveryAddress($order)
    {
        $address = new \Address((int) $order->id_address_delivery);

        return OrderBuilder::address($address);
    }

    /**
     * Get the invoice address
     *
     * @param \Order $order
     *
     * @return array
     */
    public function invoiceAddress($order)
    {
        $address = new \Address((int) $order->id_address_invoice);

        return OrderBuilder::address($address);
    }

    /**
     * Get the customer data
     *
     * @param \Order $order
     *
     * @return array
     */
    public function customer($order)
    {
        $customer = new \Customer((int) $order->id_customer);

        return OrderBuilder::staticCustomerData($customer);
    }

    /**
     * Get the language ID
     *
     * @param \Order $order
     *
     * @return int
     */
    private function getLangId($order)
    {
        $customer = new \Customer((int) $order->id_customer);

        return $customer->id_lang ? (int) \Configuration::get('PS_LANG_DEFAULT') : (int) $customer->id_lang;
    }

    /**
     * Get the platform data
     *
     * @return array
     */
    public function platform()
    {
        $data = [
            'name' => 'PrestaShop',
            'version' => _PS_VERSION_,
            'plugin_version' => \Sequra::getInstance()->version,
            'php_version' => phpversion(),
            'php_os' => PHP_OS,
            'uname' => SequraTools::getUname(),
            'db_name' => 'mysql',
            'db_version' => \Db::getInstance()->getVersion(),
        ];

        return $data;
    }
}
