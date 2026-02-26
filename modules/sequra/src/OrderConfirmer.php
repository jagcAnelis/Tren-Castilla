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
 * Class OrderConfirmer
 */
class OrderConfirmer
{
    /**
     * Module
     *
     * @var \Sequra
     */
    private $module;

    /**
     * Context
     *
     * @var \Context
     */
    private $context;

    /**
     * Cart
     *
     * @var \Cart
     */
    private $cart;

    /**
     * Customer
     *
     * @var \Customer
     */
    private $customer;

    /**
     * Client
     *
     * @var \Sequra\PhpClient\Client
     */
    private $client;

    /**
     * IPN
     *
     * @var bool
     */
    private $ipn;

    /**
     * SeQura state
     *
     * @var string
     */
    private $sq_state;

    /**
     * Amount paid
     *
     * @var mixed
     */
    private $amount_paid = 0;

    /**
     * Order
     *
     * @var \Order
     */
    private $order;

    /**
     * Merchant ID
     *
     * @var string
     */
    private $merchant_id;

    /**
     * Order URI
     *
     * @var string
     */
    private $sequra_order_uri;

    /**
     * Order
     *
     * @var array
     */
    private $sequra_order;

    /**
     * Logger
     *
     * @var Logger
     */
    private $logger;

    /**
     * Deployment target
     *
     * @var DeploymentTarget|null
     */
    private $deploymentTarget;

    /**
     * Constructor
     *
     * @param \Sequra $module
     * @param mixed $context_or_ipn
     */
    public function __construct($module, $context_or_ipn)
    {
        $this->module = $module;
        $this->logger = new Logger();
        if ('ipn' == $context_or_ipn) {
            $this->initFromIpn();
        } else {
            $this->initFromContext($context_or_ipn);
        }
    }

    /**
     * Initialize from IPN
     *
     * @return void
     */
    public function initFromIpn()
    {
        $this->sq_state = \Tools::getValue('sq_state', null);
        $this->merchant_id = \Tools::getValue('merchant_id');
        $cart_id = \Tools::getValue('cart_id');

        $cart = new \Cart($cart_id);
        $address = new \Address($cart->id_address_delivery);
        $country = new \Country($address->id_country);
        $this->deploymentTarget = $this->module->getDeploymentTarget($country->iso_code);
        if (!$this->deploymentTarget) {
            $this->logger->logError('Password not found for merchant ID: ' . $this->merchant_id, __FUNCTION__, __CLASS__);
            echo 'Merchant ID not found';
            exit;
        }

        if (SequraTools::sign($cart_id, $this->deploymentTarget->getPassword()) != \Tools::getValue('signed')) {
            $this->logger->logError('The cart signature does not match', __FUNCTION__, __CLASS__);
            echo 'La firma del carrito no concuerda.';
            exit;
        }
        $this->context = \Context::getContext();
        $this->cart = $cart;
        $this->context->cart = $this->cart;
        $this->context->customer = new \Customer($this->cart->id_customer);
        $address = new \Address($this->context->cart->id_address_delivery);
        $this->context->country = new \Country($address->id_country);
        $this->context->language = new \Language((int) $this->cart->id_lang);
        $this->context->currency = new \Currency((int) $this->cart->id_currency);
        // Not a full URI but the client lib will add the rest:
        $this->sequra_order_uri = \Tools::getValue('order_ref');
        $this->ipn = true;
        if ($this->sq_state == 'approved') {
            $this->amount_paid = $this->cart->getOrderTotal(true, \Cart::BOTH);
        }
    }

    /**
     * Initialize from context
     *
     * @param \Context $context
     *
     * @return void
     */
    public function initFromContext($context)
    {
        $this->context = $context;
        $this->cart = $context->cart;
        $this->sequra_order_uri = $context->cookie->sequra_order ?? '';
        $address = new \Address($this->cart->id_address_delivery);
        $country = new \Country($address->id_country);
        $this->deploymentTarget = $this->module->getDeploymentTarget($country->iso_code);
    }

    /**
     * Run the order confirmation
     *
     * @return void
     */
    public function run()
    {
        $this->order = new \Order(
            SequraTools::getOrderIdByCartId($this->cart->id)
        );
        $this->module->currentOrder = $this->order->id;
        $this->module->currentOrderReference = $this->order->reference;
        switch ($this->sq_state) {
            case 'needs_review':
                $this->runSetOnHold();
                break;
            case 'confirmed-without-number':
                $this->runResendOderNumber();
                break;
            default: // approved set as default for backward compat
                $this->runConfirm();
        }
    }

    /**
     * Run the order confirmation
     *
     * @return void
     */
    protected function runSetOnHold()
    {
        $this->abortIfOnHoldPreconditionsAreMissing();
        $this->validateWithSequra();
        if (!$this->ipn) {
            $this->redirectToOrderConfirmation();
        }
    }

    /**
     * Run the order confirmation
     *
     * @return void
     */
    protected function runConfirm()
    {
        $this->abortIfConfirmationPreconditionsAreMissing();
        $this->validateWithSequra();
        if (!$this->ipn) {
            $this->redirectToOrderConfirmation();
        }
    }

    /**
     * Run the order confirmation
     *
     * @return void
     */
    protected function runResendOderNumber()
    {
        $this->prepareSequra();
        if (!$this->approvedBySequra()) {
            return;
        }
        if (!$this->module->currentOrder) {
            $this->registerCartAsOrder();
        }
        $this->registerOrderForDelayedReporting();
        $this->sendOrderRefToSequra();
        $this->clearSequraEnvironment();
        exit;
    }

    /**
     * Check if the preconditions are met to abort the order
     *
     * @return void
     */
    protected function abortIfOnHoldPreconditionsAreMissing()
    {
        if (!$this->isModuleActive()
            || $this->orderIsCreated()
            || $this->cartIsAbandoned()
            || $this->customerHasDisappeared()
        ) {
            $this->raise410Error('Raised from abortIfOnHoldPreconditionsAreMissing');
        }
    }

    /**
     * Check if the preconditions are met to abort the order
     *
     * @return void
     */
    protected function abortIfConfirmationPreconditionsAreMissing()
    {
        if (!$this->isModuleActive()
            || $this->orderIsCompleted()
            || $this->cartIsAbandoned()
            || $this->customerHasDisappeared()
        ) {
            $this->raise410Error('Raised from abortIfConfirmationPreconditionsAreMissing');
        }
    }

    /**
     * Check if the module is active
     *
     * @return bool
     */
    private function isModuleActive()
    {
        $is_active = $this->module->active;
        if (!$is_active) {
            $this->logger->logError('Module is not active', __FUNCTION__, __CLASS__);
        }

        return $is_active;
    }

    /**
     * Check if the order is completed
     *
     * @return bool
     */
    public function orderIsCompleted()
    {
        if ($this->orderIsCreated() && !$this->orderIsPending()) {
            return true;
        }
        $this->logger->logError('Order is not completed', __FUNCTION__, __CLASS__);

        return false;
    }

    /**
     * Check if the order is created
     *
     * @return bool
     */
    private function orderIsCreated()
    {
        $is_created = (bool) SequraTools::getOrderIdByCartId($this->cart->id);
        if (!$is_created) {
            $this->logger->logError('Order is not created', __FUNCTION__, __CLASS__);
        }

        return $is_created;
    }

    /**
     * Check if the order is pending
     *
     * @return bool
     */
    private function orderIsPending()
    {
        if ($this->order->getCurrentState() == \Configuration::get('SEQURA_OS_NEEDS_REVIEW')
            || $this->isOutOfStockState($this->order)) {
            return true;
        }

        return false;
    }

    /**
     * Check if the cart is abandoned
     *
     * @return bool
     */
    public function cartIsAbandoned()
    {
        $cart = $this->cart;
        $is_cart_abandoned = $cart->id_customer == 0 || $cart->id_address_delivery == 0 || $cart->id_address_invoice == 0;
        if ($is_cart_abandoned) {
            $this->logger->logError('Cart is abandoned', __FUNCTION__, __CLASS__);
        }

        return $is_cart_abandoned;
    }

    /**
     * Check if the customer has disappeared
     *
     * @return bool
     */
    public function customerHasDisappeared()
    {
        $cart = $this->cart;
        $this->customer = new \Customer($cart->id_customer);
        $is_customer_loaded = !\Validate::isLoadedObject($this->customer);
        if ($is_customer_loaded) {
            $this->logger->logError('Customer has disappeared', __FUNCTION__, __CLASS__);
        }

        return $is_customer_loaded;
    }

    /**
     * Validate the order with seQura
     *
     * @return void
     */
    public function validateWithSequra()
    {
        $this->prepareSequra();
        if (!$this->approvedBySequra()) {
            return;
        }
        if ($this->sq_state != 'needs_review' && $this->orderIsCreated()) {
            $this->updateCartsOrderState();
        } else {
            $this->registerCartAsOrder();
        }
        $this->sendOrderRefToSequra();
        if ($this->sq_state != 'needs_review') {
            $this->registerOrderForDelayedReporting();
            $this->clearSequraEnvironment();
        }
    }

    /**
     * Prepare the order for seQura
     *
     * @return void
     */
    public function prepareSequra()
    {
        $this->client = $this->module->getClient($this->deploymentTarget);
        $builder = $this->module->getOrderBuilder($this->merchant_id);
        $this->sequra_order = $builder->build(
            $this->sq_state == 'needs_review' ? 'on_hold' : 'confirmed'
        );
    }

    /**
     * Check if the order is approved by seQura
     *
     * @return bool
     */
    public function approvedBySequra()
    {
        if ($this->orderIsCreated()) {
            return true;
        }
        $this->client->updateOrder($this->sequra_order_uri, $this->sequra_order);
        if ($this->client->succeeded()) {
            return true;
        }
        if ($this->client->cartHasChanged()) {
            $this->logger->logError('Order not approved by seQura due to cart has changed', __FUNCTION__, __CLASS__);
            if ($this->ipn) {
                $this->raise410Error('Raised from approvedBySequra due to cartHasChanged');
            } else {
                $this->redirectToCartChanged();
            }
        } else {
            $this->logger->logError('Order not approved by seQura', __FUNCTION__, __CLASS__);
            exit($this->client->dump());
        }

        return false;
    }

    /**
     * Redirect to the order confirmation page
     *
     * @return void
     */
    public function restart()
    {
        $linker = $this->context->link;
        if ($this->ipn) {
            $step2 = OrderConfirmer::ipnUrl($this->deploymentTarget ? $this->deploymentTarget->getPassword() : '');
        } else {
            $step2 = $linker->getModuleLink('sequra', 'confirmation', ['added_fee' => 1], true);
        }
        \Tools::redirect($step2);
    }

    /**
     * Get the IPN URL
     *
     * @param string $pass
     * @param int|null $cart_id
     *
     * @return string
     */
    public static function ipnUrl($pass, $cart_id = null)
    {
        $linker = \Context::getContext()->link;
        $params = [];
        if ($cart_id) {
            $params = array_merge($params, self::ipnParams($cart_id, $pass));
        }

        return $linker->getModuleLink('sequra', 'ipn', $params, true);
    }

    /**
     * Get the IPN parameters
     *
     * @param string|int $cart_id
     * @param string $pass
     *
     * @return array
     */
    public static function ipnParams($cart_id, $pass)
    {
        $params = ['cart_id' => '' . $cart_id, 'signed' => SequraTools::sign((string) $cart_id, $pass)];
        $params['id_shop'] = '' . \Context::getContext()->shop->id;
        $params['id_lang'] = '' . \Context::getContext()->language->id;

        return $params;
    }

    /**
     * Check if the order is out of stock
     *
     * @param \Order $order
     *
     * @return bool
     */
    private function isOutOfStockState($order)
    {
        return in_array($order->getCurrentState(), [
            \Configuration::get('PS_OS_OUTOFSTOCK'),
            \Configuration::get('PS_OS_OUTOFSTOCK_UNPAID'),
        ]);
    }

    /**
     * Get the configured state
     *
     * @return int
     */
    private function getConfiguredState()
    {
        $state_name = 'SEQURA_OS_' . strtoupper($this->sq_state);

        return (int) \Configuration::get($state_name);
    }

    /**
     * Get the valid order state
     *
     * @return int
     */
    private function getValidOrderState()
    {
        $configured_state = $this->getConfiguredState();
        $order_status = new \OrderState(
            $configured_state,
            (int) $this->context->language->id
        );
        if (!\Validate::isLoadedObject($order_status)) {
            if ($this->sq_state != 'needs_review') {
                // FAll back to PS_OS_PAYMENT y SEQURA_OS_APPROVED isn't defined
                return (int) \Configuration::get('PS_OS_PAYMENT');
            } else { // Just in case State wasn't created plugin wasn't upgraded properly
                $installer = new Installer($this->module);
                $installer->install();
                $configured_state = $this->getConfiguredState();
            }
        }

        return $configured_state;
    }

    /**
     * Update the carts order state
     */
    protected function updateCartsOrderState()
    {
        $this->order->addOrderPayment($this->amount_paid, null, $this->getTransactionId());
        foreach (\Order::getByReference($this->order->reference) as $order) {
            /**
             * @var \Order $order
             */
            $outofstock = $this->isOutOfStockState($order);
            $new_history = new \OrderHistory();
            $new_history->id_order = (int) $order->id;
            $new_history->changeIdOrderState(
                $this->getConfiguredState(),
                (int) $order->id,
                true
            );
            $new_history->addWithemail();
            if ($outofstock) {
                $history = new \OrderHistory();
                $history->id_order = (int) $order->id;
                $history->changeIdOrderState(
                    (int) \Configuration::get('PS_OS_OUTOFSTOCK_PAID'),
                    $order->id,
                    true
                );
                $history->addWithemail();
            }
        }
    }

    /**
     * Register the cart as an order
     */
    protected function registerCartAsOrder()
    {
        $cart = $this->cart;
        $this->module->secret_handshake = true;
        try {
            $address = new \Address($cart->id_address_delivery);
            $country = new \Country($address->id_country);

            $this->module->validateOrder(
                (int) $cart->id,
                $this->getValidOrderState(),
                $this->amount_paid,
                $this->module->getDisplayName($country->iso_code),
                null,
                ['transaction_id' => $this->getTransactionId()],
                (int) $this->context->currency->id,
                false,
                $this->context->customer->secure_key
            );
        } catch (\Exception $e) {
            $this->logger->logError('Exception at order validation: ' . $e->getMessage(), __FUNCTION__, __CLASS__);
            if (!$this->orderIsCompleted()) {
                $this->raise410Error('Raised from registerCartAsOrder due to: ' . $e->getMessage());
            }
            // If the order is completed despite the Exception lets continue
        }
        $this->module->secret_handshake = false;
    }

    /**
     * Register the order for delayed reporting
     *
     * @return void
     */
    public function registerOrderForDelayedReporting()
    {
        (new Reporter($this->module))->registerSequraOrder($this->module->currentOrder, $this->merchant_id);
    }

    /**
     * Send the order reference to seQura
     *
     * @return void
     */
    public function sendOrderRefToSequra()
    {
        $order_ref = [
            'order_ref_1' => $this->module->currentOrder,
        ];
        if (\Configuration::get('SEQURA_ORDER_ID_FIELD') == 0) {
            $order_ref = [
                'order_ref_1' => $this->module->currentOrderReference,
                'order_ref_2' => $this->module->currentOrder,
            ];
        }
        $extra = ['merchant_reference' => $order_ref];
        $builder = $this->module->getOrderBuilder($this->merchant_id);
        $order = $builder->getPartialOder(
            array_merge($this->sequra_order, $extra)
        );
        $this->client->updateOrder($this->sequra_order_uri, $order, 'PATCH');
        if (!$this->client->succeeded()) {
            $this->logger->logError('Error sending order ref to seQura', __FUNCTION__, __CLASS__);
        }
    }

    /**
     * Clear the seQura environment
     *
     * @return void
     */
    public function clearSequraEnvironment()
    {
        if (isset($this->context->cookie->sequra_order_invoice)) {
            $this->context->cookie->sequra_order_invoice = '';
        }
        if (isset($this->context->cookie->sequra_order_part)) {
            $this->context->cookie->sequra_order_part = '';
        }
    }

    /**
     * Redirect to the order confirmation page
     *
     * @return void
     */
    public function redirectToOrderConfirmation()
    {
        \Tools::redirect(
            'index.php?controller=order-confirmation&'
            . 'id_cart=' . (int) $this->cart->id
            . '&id_module=' . (int) $this->module->id
            . '&id_order=' . $this->module->currentOrder
            . '&key=' . $this->customer->secure_key .
            (\Tools::getValue('sq_product') ? '&sq_product=' . \Tools::getValue('sq_product') : '')
        );
    }

    /**
     * Redirect to the cart changed page
     *
     * @return void
     */
    public function redirectToCartChanged()
    {
        $linker = \Context::getContext()->link;
        $abort_url = $linker->getPageLink(
            'order',
            true,
            null,
            'step=3&sequra_error=' . SEQURA_ERROR_CART_CHANGED
        );
        \Tools::redirect($abort_url);
    }

    /**
     * Raise a 410 error
     *
     * @param string|null $msg
     *
     * @return void
     */
    public function raise410Error($msg = null)
    {
        if ($this->ipn) {
            http_response_code(410);
            exit($msg);
        } else {
            \Tools::redirect('index.php?controller=order&step=1'); // FIXME
        }
    }

    /**
     * Get the transaction ID
     *
     * @return string
     */
    protected function getTransactionId()
    {
        return preg_replace('/.*\//', '', $this->sequra_order_uri);
    }
}
