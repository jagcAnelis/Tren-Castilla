<?php
namespace CorreosOficial\Models;

use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\Db;
use PrestaShop\PrestaShop\Adapter\Entity\DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialCustomDescription extends ObjectModel
{
    public $id;
    public $name;
    public $description;

    public static $definition = [
        'table' => 'correos_oficial_customs_description',
        'primary' => 'id',
        'fields' => [
            'code' => ['type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'],
            'description' => ['type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isGenericName', 'size' => 150],
        ],
    ];

    /**
     * Obtiene todas las descripciones personalizadas
     *
     * @return array
     */
    public static function getDefaultCustomsDescription()
    {
        $query = new DbQuery();
        $query->select('*');
        $query->from(self::$definition['table']);

        $result = Db::getInstance()->executeS($query);

        $array_desc = array();
        foreach ($result as $desc) {
            $array_desc[$desc['code']] = $desc['description'];
        }
        return $array_desc;

    }
}