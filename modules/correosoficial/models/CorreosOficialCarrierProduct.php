<?php
namespace CorreosOficial\Models;

use Db;
use DbQuery;
use Exception;
use ObjectModel as GlobalObjectModel;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
use PrestaShop\PrestaShop\Adapter\Entity\Validate;
use Validate as GlobalValidate;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CorreosOficialCarrierProduct extends GlobalObjectModel
{
    public $id_carrier;
    public $id_product;
    public $id_zone;
    public $id_shop;

    public static $definition = [
        'table'     => 'correos_oficial_carriers_products',
        'primary' => 'id',
        'multilang' => false,
        'fields'    => [
            'id_carrier' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'id_product' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'id_zone'    => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'id_shop'    => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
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

        throw new Exception("Method $name does not exist.");
    }

    public static function getByCarrierAndShop($id_carrier, $id_shop)
    {
        $query = new DbQuery();
        $query->select('*');
        $query->from(self::$definition['table']);
        $query->where('id_carrier = ' . (int)$id_carrier);
        $query->where('id_shop = ' . (int)$id_shop);
        $result = Db::getInstance()->getRow($query);

        if (!$result) {
            return false;
        }

        $carrier_product = new self((int)$result['id']);
        $carrier_product->id_carrier = (int)$result['id_carrier'];
        $carrier_product->id_product = (int)$result['id_product'];
        $carrier_product->id_zone = (int)$result['id_zone'];
        $carrier_product->id_shop = (int)$result['id_shop'];

        return $carrier_product;
    }

}
