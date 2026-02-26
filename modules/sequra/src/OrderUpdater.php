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
 * Class OrderUpdater
 */
class OrderUpdater
{
    /**
     * Order
     *
     * @var \Order
     */
    private $order;

    /**
     * Suborders
     *
     * @var \PrestaShopCollection
     */
    private $suborders;

    /**
     * Suborder IDs
     *
     * @var array
     */
    private $suborder_ids;

    /**
     * Client
     *
     * @var \Sequra\PhpClient\Client
     */
    private $client;

    /**
     * Module
     *
     * @var \Sequra
     */
    private $module;

    /**
     * Sequra order
     *
     * @var array
     */
    private $sequra_order;

    /**
     * OrderUpdater constructor.
     *
     * @param \Sequra $module
     * @param int $order_id
     */
    public function __construct($module, $order_id)
    {
        $this->module = $module;
        $this->order = new \Order($order_id);
        $this->suborder_ids = [];
        $this->suborders = \Order::getByReference($this->order->reference);
        foreach ($this->suborders as $order) {
            $this->suborder_ids[] = (int) $order->id;
        }
        $this->module = \Sequra::getInstance();
        $address = new \Address($this->order->id_address_delivery);
        $country = new \Country($address->id_country);
        $deploymentTarget = $this->module->getDeploymentTarget($country->iso_code);
        $this->client = $this->module->getClient($deploymentTarget);
    }

    /**
     * Call this method to get singleton
     *
     * @param \Sequra $module
     * @param int $order_id
     *
     * @return OrderUpdater
     */
    public static function getInstance($module, $order_id = null)
    {
        static $inst = null;
        if ($inst === null) {
            $inst = new OrderUpdater($module, $order_id);
        }

        return $inst;
    }

    /**
     * Check if the order has been informed to Sequra
     *
     * @return bool
     */
    public function orderHasBeenInformedToSequra()
    {
        $sql = 'SELECT `order_id` FROM `' . _DB_PREFIX_ . 'sequra_order`' .
               'WHERE `order_id` = ' . (int) $this->order->id . ' ' .
               'AND `sent_to_sequra` = 1';
        \Db::getInstance()->execute($sql);

        return \Db::getInstance()->numRows() > 0;
    }

    /**
     * Check if some suborder has been informed to Sequra
     *
     * @return bool
     */
    public function someSubOrderHasBeenInformedToSequra()
    {
        $sql = 'SELECT `order_id` FROM `' . _DB_PREFIX_ . 'sequra_order`' .
               'WHERE `order_id` in (' . implode(',', $this->suborder_ids) . ') ' .
               'AND `sent_to_sequra` = 1';
        \Db::getInstance()->execute($sql);

        return \Db::getInstance()->numRows() > 0;
    }

    /**
     * Order update if needed
     */
    public function orderUpdateIfNeeded()
    {
        if (!$this->checkIfPreconditionsAreMet()) {
            return;
        }
        if ($this->updateWithSequra()) {
            Reporter::addMessageToOrder(
                [$this->order->id]
            );
        }
    }

    /**
     * Check if the preconditions are met
     *
     * @return bool
     */
    public function checkIfPreconditionsAreMet()
    {
        if ($this->wasPaidWithSequra()
            && !$this->orderHasBeenInformedToSequra()
            && $this->someSubOrderHasBeenInformedToSequra()
        ) {
            return true;
        }

        return false;
    }

    /**
     * Check if the order was paid with Sequra
     *
     * @return bool
     */
    protected function wasPaidWithSequra()
    {
        $sql = 'SELECT order_id FROM ' . _DB_PREFIX_ . 'sequra_order WHERE `order_id` in (' . implode(
            ',',
            $this->suborder_ids
        ) . ') ';
        \Db::getInstance()->execute($sql);

        return \Db::getInstance()->numRows() > 0;
    }

    /**
     * Get the merchant ID used for the order
     *
     * @return string
     */
    protected function getMerchantIdUsed()
    {
        $sql = 'SELECT merchant_id FROM ' . _DB_PREFIX_ . 'sequra_order WHERE order_id = ' . (int) $this->order->id . ' LIMIT 1';

        return \Db::getInstance()->getValue($sql);
    }

    /**
     * Update the order with Sequra
     *
     * @return bool
     */
    public function updateWithSequra()
    {
        $this->prepareSequra();

        $this->client->orderUpdate($this->sequra_order);
        if ($this->client->succeeded()) {
            return true;
        } else {
            // @todo add some comment to the order or log
        }

        return false;
    }

    /**
     * Prepare the order for Sequra
     *
     * @return void
     */
    public function prepareSequra()
    {
        $builder = new ReportBuilder($this->getMerchantIdUsed(), [$this->order], [], new Logger());
        $this->sequra_order = $builder->buildSingleOrder($this->order);
    }

    /**
     * Empty the cart
     */
    protected function emptyCart()
    {
        unset($this->sequra_order['cart']);
        $this->sequra_order['shipped_cart'] =
        $this->sequra_order['unshipped_cart'] = [
            'items' => [],
            'order_total_with_tax' => 0,
            'currency' => 'EUR',
        ];
    }
}
