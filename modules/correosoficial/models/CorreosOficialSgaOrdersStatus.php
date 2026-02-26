<?php
namespace CorreosOficial\Models;

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
/**
 * Modelo para la tabla correos_oficial_sga_orders_status
 */
class CorreosOficialSgaOrdersStatus extends ObjectModel
{
    /** @var int */
    public $id;

    /** @var int */
    public $order_id;

    /** @var string */
    public $status;

    /** @var string */
    public $timestamp;

    /** @var string */
    public $shipping_number;

    public static $definition = [
        'table' => 'correos_oficial_sga_orders_status',
        'primary' => 'id',
        'fields' => [
            'order_id' => [
                'type' => self::TYPE_INT,
                'validate' => 'isUnsignedInt',
                'required' => true,
                'unique' => true,
            ],
            'status' => [
                'type' => self::TYPE_STRING,
                'validate' => 'isGenericName',
                'required' => true,
                'size' => 100,
            ],
            'timestamp' => [
                'type' => self::TYPE_DATE,
                'validate' => 'isDate',
            ],
            'shipping_number' => [
                'type' => self::TYPE_STRING,
                'validate' => 'isString',
                'required' => false,
                'size' => 255,
            ],
        ],
    ];

    // Métodos getter y setter
    public function __call($name, $arguments)
    {
        if (preg_match('/^get_(.+)$/', $name, $matches)) {
            $property = $matches[1];
            if (property_exists($this, $property)) {
                return $this->$property;
            }
        }

        if (preg_match('/^set_(.+)$/', $name, $matches)) {
            $property = $matches[1];
            if (property_exists($this, $property)) {
                $this->$property = $arguments[0];
                return $this;
            }
        }

        throw new \Exception("Method $name does not exist.");
    }

    // Get orders all orders objects
    public static function getAllOrders()
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'correos_oficial_sga_orders_status`';
        $result = \Db::getInstance()->executeS($sql);
        $ordersStatus = [];
        foreach ($result as $row) {
            $ordersStatus[] = new self($row['id']);
        }
        return $ordersStatus;
    }

    public static function createOrUpdateByOrderId($orderId, $status, $shipping_number = null, $idShop = null)
    {
        $existingId = \Db::getInstance()->getValue(
            'SELECT id FROM '._DB_PREFIX_.'correos_oficial_sga_orders_status WHERE order_id = '.(int)$orderId
        );

        if ($existingId) {
            $record = new self($existingId);
        } else {
            $record = new self();
            $record->order_id = (int)$orderId;
        }

        $record->status = pSQL($status);
        $record->shipping_number = pSQL($shipping_number);
        $record->timestamp = date('Y-m-d H:i:s');
        $record->save();

        return $record->id;
    }

    public static function getOrderStatusByOrderId($orderId)
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'correos_oficial_sga_orders_status` WHERE order_id = ' . (int)$orderId;
        $result = \Db::getInstance()->getRow($sql);
        if ($result) {
            return new self($result['id']);
        }
        return null;
    }

    public static function deleteByOrderId($orderId)
    {
        $existingId = \Db::getInstance()->getValue(
            'SELECT id FROM '._DB_PREFIX_.'correos_oficial_sga_orders_status WHERE order_id = '.(int)$orderId
        );

        if ($existingId) {
            $record = new self($existingId);
            return $record->delete();
        }
        return false;
    }

}
