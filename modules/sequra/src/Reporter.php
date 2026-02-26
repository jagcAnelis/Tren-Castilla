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
 * Class Reporter
 */
class Reporter
{
    const SEQURA_DR_SENT_TXT = 'Se ha informado a SeQura sobre el envío realizado.';
    /**
     * Module
     *
     * @var \Sequra
     */
    protected $module;

    /**
     * Logger
     *
     * @var Logger
     * */
    private $logger;

    /**
     * Constructor
     *
     * @param \Sequra $module
     */
    public function __construct($module)
    {
        $this->module = $module;
        $this->logger = new Logger();
    }

    /**
     * Register order in the database
     *
     * @param int $order_id
     * @param string $merchant_id
     */
    public function registerSequraOrder($order_id, $merchant_id)
    {
        $sql = 'INSERT IGNORE INTO ' . _DB_PREFIX_ .
            'sequra_order (`order_id`, `sent_to_sequra`, `merchant_id`) VALUES ' .
            '(' . (int) $order_id . ', 0, "' . addslashes($merchant_id) . '")';
        \Db::getInstance()->execute($sql);
    }

    /**
     * Submit daily report
     */
    public function submitDailyReport()
    {
        \Configuration::updateValue('SEQURA_REPORT_ERROR', 'Not sent yet');
        array_map(
            [$this, 'submitDailyReportForMerchant'],
            $this->merchantIdsToReport()
        );
    }

    /**
     * Submit daily report for a specific merchant
     *
     * @param string $merchant_id
     */
    public function submitDailyReportForMerchant($merchant_id)
    {
        if (!$merchant_id) {
            $this->logger->logError('No merchant_id found', __FUNCTION__, __CLASS__);
            \Configuration::updateValue('SEQURA_REPORT_ERROR', 'No merchant_id found');

            return [];
        }
        $this->logger->logInfo('Start building report', __FUNCTION__, __CLASS__);
        $allOrders = $this->ordersToReport($this->orderIdsToReport($merchant_id));
        $stats = $this->statsToReport(7);

        // TODO: it's possible that same merchant_id has different deployment targets
        // In those cases, we need to group orders by country and send multiple reports
        $deploymentTargets = $this->module->getDeploymentsTargetByMerchantId($merchant_id);
        $success = true;

        foreach ($deploymentTargets as $dp) {
            $credential = $dp->getCredentialByMerchantId($merchant_id);
            $orders = [];
            foreach ($allOrders as $order) {
                $address = new \Address($order->id_address_delivery);
                $country = new \Country($address->id_country);
                if ($credential->getCountry() == $country->iso_code) {
                    $orders[] = $order;
                }
            }
            $builder = $this->getReportBuilder($merchant_id, $orders, $stats);
            $report = $builder->build();
            $client = $this->module->getClient($dp);
            $client->sendDeliveryReport($report);
            if ($client->succeeded()) {
                $this->dequeueOrders($builder->getReportOrderIds());
                self::addMessageToOrder($builder->getReportOrderIds());
            } else {
                $this->logger->logError('Faulty report: ' . print_r($client->getJson(), true), __FUNCTION__, __CLASS__);
                $success = false;
            }
        }

        if ($success) {
            \Configuration::updateValue('SEQURA_REPORT_ERROR', '');
        } else {
            \Configuration::updateValue('SEQURA_REPORT_ERROR', 'Faulty report', true);
        }

        \Configuration::updateGlobalValue('SEQURA_AUTOCRON_NEXT', Crontab::calcNextExecutionTime());
    }

    /**
     * Get orders to report
     *
     * @param array<int> $order_ids
     *
     * @return \Order[]
     */
    public function ordersToReport($order_ids)
    {
        $objects = [];
        $id_shop = (int) \Context::getContext()->shop->id;
        foreach ($order_ids as $id) {
            $object = new \Order((int) $id);
            if ($object->id && $this->orderOrRelatedOrderHasBeenShipped($object)) {
                if ($id_shop == $object->id_shop) {
                    $objects[] = $object;
                }
            }
        }

        return $objects;
    }

    /**
     * Check if the order or related order has been shipped
     *
     * @param \Order $primary_order
     *
     * @return bool
     */
    private function orderOrRelatedOrderHasBeenShipped($primary_order)
    {
        $orders = \Order::getByReference($primary_order->reference);
        foreach ($orders as $object) {
            $order = new \Order($object->id);
            if ($order->hasBeenShipped()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get merchant ids to report
     *
     * @return array<string>
     */
    public function merchantIdsToReport()
    {
        $this->module->ensureSequraOrdersTableExists();
        $sql = 'SELECT distinct merchant_id FROM ' . _DB_PREFIX_ . 'sequra_order WHERE sent_to_sequra = 0';
        $assoc = \Db::getInstance()->executeS($sql);
        $res = [];
        if (count($assoc) == 0) {
            // If no merchant_id is found, use the first not null
            // TODO: Does this make sense having multiple deployment targets? How to know which one to report?
            return [$this->fallbackMerchantId()];
        }
        foreach ($assoc as $row) {
            $res[] = $row['merchant_id'] ? $row['merchant_id'] : $this->fallbackMerchantId();
        }

        return $res;
    }

    /**
     * Get the first not null merchant id
     *
     * @return string
     */
    private function fallbackMerchantId()
    {
        foreach ($this->module->getCachedDeploymentTargets() as $d) {
            foreach ($d->getCredentials() as $c) {
                $merchantId = $c->getMerchantId();
                if ($merchantId) {
                    return $merchantId;
                }
            }
        }

        return '';
    }

    /**
     * Get order ids to report
     *
     * @param string $merchant_id
     *
     * @return array<int>
     */
    public function orderIdsToReport(string $merchant_id)
    {
        $sql = 'SELECT order_id
            FROM ' . _DB_PREFIX_ . 'sequra_order
            WHERE
                sent_to_sequra = 0
            AND merchant_id="' . addslashes($merchant_id) . '"';
        $assoc = \Db::getInstance()->executeS($sql);
        $res = [];
        foreach ($assoc as $row) {
            $res[] = $row['order_id'];
        }

        return $res;
    }

    /**
     * Get stats to report
     *
     * @param int $days
     *
     * @return array
     */
    public function statsToReport(int $days)
    {
        $sql = 'SELECT id_order FROM ' . _DB_PREFIX_ . 'orders WHERE date_add > DATE_SUB(NOW(), INTERVAL ' .
         (int) $days . ' day)';
        $assoc = \Db::getInstance()->executeS($sql);
        $res = [];
        foreach ($assoc as $row) {
            $res[] = new \Order($row['id_order']);
        }

        return $res;
    }

    /**
     * Dequeue orders
     *
     * @param array<int> $order_ids
     *
     * @return bool|void
     */
    private function dequeueOrders(array $order_ids)
    {
        if (empty($order_ids)) {
            return;
        }
        $sql = 'UPDATE ' . _DB_PREFIX_ . 'sequra_order SET sent_to_sequra = 1 WHERE order_id IN ('
            . join(',', array_map('intval', $order_ids)) . ')';

        return \Db::getInstance()->execute($sql);
    }

    /**
     * Add message to order
     *
     * @param array<int> $order_ids
     */
    public static function addMessageToOrder(array $order_ids)
    {
        foreach ($order_ids as $id) {
            $order = new \Order((int) $id);
            self::addPrivateMessage($order);
        }
    }

    /**
     * Add private message to order
     *
     * @param \Order $order
     */
    private static function addPrivateMessage(\Order $order)
    {
        // Add this message in the customer thread
        $customer_thread = new \CustomerThread();
        $customer_thread->id_contact = 0;
        $customer_thread->id_customer = (int) $order->id_customer;
        $customer_thread->id_shop = (int) $order->id_shop;
        $customer_thread->id_order = (int) $order->id;
        $customer_thread->id_lang = (int) $order->id_lang;
        $customer_thread->status = 'closed';
        $customer_thread->token = \Tools::passwdGen(12);
        $customer_thread->add();

        $customer_message = new \CustomerMessage();
        $customer_message->id_customer_thread = $customer_thread->id;
        $customer_message->id_employee = 0;
        $customer_message->message = self::SEQURA_DR_SENT_TXT;
        $customer_message->private = true;

        if (!$customer_message->add()) {
            $logger = new \PrestaShopLogger();
            $logger->addLog('An error occurred while saving message');
        }
    }

    /**
     * Get report builder
     *
     * @param string $merchant_id
     * @param array $orders
     * @param array $stats
     *
     * @return ReportBuilder
     */
    public function getReportBuilder(string $merchant_id, array $orders, array $stats)
    {
        return new ReportBuilder($merchant_id, $orders, $stats, $this->logger);
    }
}
