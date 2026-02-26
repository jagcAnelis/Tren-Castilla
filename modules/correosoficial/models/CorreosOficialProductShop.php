<?php
namespace CorreosOficial\Models;

use Db;
use Exception;
use ObjectModel as GlobalObjectModel;

if (! defined('_PS_VERSION_')) {
    exit;
}

class CorreosOficialProductShop extends GlobalObjectModel
{
    public $id_product;
    public $id_shop;
    public $active;

    public static $definition = [
        'table'     => 'correos_oficial_products_shop',
        'primary' => 'id_product', // No hay clave simple
        'multilang' => false,
        'fields'    => [
            'id_product' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'id_shop'    => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
            'active'     => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedId'],
        ],
    ];

    /**
     * Override the add method to avoid PrestaShop auto-ID handling
     */
    public function add($autoDate = true, $nullValues = false)
    {
        return Db::getInstance()->insert(
            static::$definition['table'],
            [
                'id_product' => (int) $this->id_product,
                'id_shop'    => (int) $this->id_shop,
                'active'     => (int) $this->active,
            ]
        );
    }

    /**
     * Override the update method
     */
    public function update($nullValues = false)
    {
        return Db::getInstance()->update(
            static::$definition['table'],
            [
                'active' => (int) $this->active,
            ],
            'id_product = ' . (int) $this->id_product . ' AND id_shop = ' . (int) $this->id_shop
        );
    }

    /**
     * Override the delete method
     */
    public function delete()
    {
        return Db::getInstance()->delete(
            static::$definition['table'],
            'id_product = ' . (int) $this->id_product . ' AND id_shop = ' . (int) $this->id_shop
        );
    }

    /**
     * Custom method to retrieve the object using both keys
     */
    public static function getByProductAndShop($id_product, $id_shop)
    {
        $row = Db::getInstance()->getRow('
            SELECT * FROM `' . _DB_PREFIX_ . 'correos_oficial_products_shop`
            WHERE id_product = ' . (int) $id_product . ' AND id_shop = ' . (int) $id_shop
        );

        if (! $row) {
            return false;
        }

        $obj             = new self();
        $obj->id_product = (int) $row['id_product'];
        $obj->id_shop    = (int) $row['id_shop'];
        $obj->active     = (int) $row['active'];

        return $obj;
    }

    /**
    * Este método asocia la tablade productos shop con la tabla de productos, y devuelve un array según la tienda que se le pase
    */
    public static function getCorreosProductsByShop($id_shop = 1)
    {
        $sql = 'SELECT p.*, cps.active as active_shop
                FROM ' . _DB_PREFIX_ . 'correos_oficial_products p
                LEFT JOIN ' . _DB_PREFIX_ . 'correos_oficial_products_shop cps ON p.id = cps.id_product AND cps.id_shop = ' . (int) $id_shop . '
                ORDER BY p.name ASC';

        return Db::getInstance()->executeS($sql);
    }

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

}
