<?php
namespace CorreosOficial\Models;

use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\Db;
use PrestaShop\PrestaShop\Adapter\Entity\DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialSavedOrder extends ObjectModel
{
    public $id;
    public $id_order;
    public $shipping_number;
    public $exp_number;
    public $height;
    public $width;
    public $large;
    public $weight;
    public $reference;
    public $observations;

    public static $definition = [
        'table' => 'correos_oficial_saved_orders',
        'primary' => 'id',
        'fields' => [
            'id_order' =>               ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true],
            'shipping_number' =>        ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'exp_number' =>             ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'height' =>                 ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => false],
            'width' =>                  ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => false],
            'large' =>                  ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => false],
            'weight' =>                 ['type' => self::TYPE_FLOAT, 'validate' => 'isFloat', 'required' => false],
            'reference' =>              ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false],
            'observations' =>           ['type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'required' => false],
        ],
    ];

    // Métodos mágicos getter y setter personalizados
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

        throw new Exception("Method $name does not exist.");
    }

    public function get_all($id_order)
    {
        $query = new DbQuery();
        $query->select('*');
        $query->from(self::$definition['table']);
        $query->where('id_order = ' . (int)$id_order);
        $result = Db::getInstance()->executeS($query);

        if ($result) {
            return array_map(function ($row) {
                $order = new self();
                foreach ($row as $key => $value) {
                    if (property_exists($order, $key)) {
                        $order->$key = $value;
                    }
                }
                return $order;
            }, $result);
        }

        return [];
    }

    public function deleteByOrderId($id_order)
    {
        return Db::getInstance()->delete(
            self::$definition['table'],
            'id_order = ' . (int)$id_order
        );
    }
    
}
