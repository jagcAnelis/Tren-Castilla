<?php
namespace CorreosOficial\Models;

use Db;
use Exception;
use ObjectModel as GlobalObjectModel;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
use PrestaShop\PrestaShop\Adapter\Entity\Validate;
use Validate as GlobalValidate;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CorreosOficialProduct extends GlobalObjectModel
{
    public $id;
    public $code;
    public $mode;
    public $name;
    public $delay;
    public $company;
    public $url;
    public $codigoProducto;
    public $id_carrier;
    public $product_type;
    public $max_packages;
    public $max_weight;

    public static $definition = [
        'table' => 'correos_oficial_products',
        'primary' => 'id',
        'multilang' => false,
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isGenericName', 'size' => 40],
            'code' => ['type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isGenericName', 'size' => 10],
            'mode' => ['type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isGenericName', 'size' => 10],
            'delay' => ['type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml', 'size' => 200],
            'company' => ['type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isGenericName', 'size' => 10],
            'url' => ['type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isUrl', 'size' => 250],
            'codigoProducto' => ['type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isGenericName', 'size' => 10],
            'id_carrier' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'product_type' => ['type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isGenericName', 'size' => 20],
            'max_packages' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'],
            'max_weight' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'],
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

    public static function getActiveProducts($id_shop)
    {
        $products = [];

        $sql = 'SELECT id_product FROM ' . _DB_PREFIX_ . 'correos_oficial_products_shop WHERE active = 1 AND id_shop = ' . (int)$id_shop;
        $result = Db::getInstance()->executeS($sql);

        if ($result) {
            foreach ($result as $row) {
                $id_product = (int)$row['id_product'];
                $product = new self($id_product);
                if (GlobalValidate::isLoadedObject($product)) {
                    $products[] = $product->getFields();
                }
            }
        }

        return $products;
    }

    public static function resetProducts($id_shop)
    {
        $sql = 'UPDATE ' . _DB_PREFIX_ . 'correos_oficial_products_shop SET active = 0 WHERE id_shop = ' . (int)$id_shop;
        return Db::getInstance()->execute($sql);
    }

}
