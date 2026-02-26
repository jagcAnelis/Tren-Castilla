<?php
namespace CorreosOficial\Models;

use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\Db;
use PrestaShop\PrestaShop\Adapter\Entity\DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialSender extends ObjectModel
{
    public $id;
    public $sender_name;
    public $sender_address;
    public $sender_cp;
    public $sender_nif_cif;
    public $sender_city;
    public $sender_contact;
    public $sender_phone;
    public $sender_from_time;
    public $sender_to_time;
    public $sender_iso_code_pais;
    public $sender_email;
    public $sender_default;
    public $correos_code;
    public $cex_code;
    public $id_shop;

    public static $definition = [
        'table' => 'correos_oficial_senders',
        'primary' => 'id',
        'multilang' => false,
        'fields' => [
            'sender_name' =>            ['type' => self::TYPE_STRING,  'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'sender_address' =>         ['type' => self::TYPE_STRING,  'validate' => 'isAddress',     'required' => true, 'size' => 90],
            'sender_cp' =>              ['type' => self::TYPE_STRING,  'validate' => 'isPostCode',    'required' => true, 'size' => 11],
            'sender_nif_cif' =>         ['type' => self::TYPE_STRING,  'validate' => 'isGenericName', 'required' => true, 'size' => 10],
            'sender_city' =>            ['type' => self::TYPE_STRING,  'validate' => 'isCityName',    'required' => true, 'size' => 100],
            'sender_contact' =>         ['type' => self::TYPE_STRING,  'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'sender_phone' =>           ['type' => self::TYPE_STRING,  'validate' => 'isPhoneNumber', 'required' => false, 'size' => 14],
            'sender_from_time' =>       ['type' => self::TYPE_STRING,  'required' => true],
            'sender_to_time' =>         ['type' => self::TYPE_STRING,  'required' => true],
            'sender_iso_code_pais' =>   ['type' => self::TYPE_STRING,  'validate' => 'isLanguageIsoCode', 'required' => true, 'size' => 4],
            'sender_email' =>           ['type' => self::TYPE_STRING,  'validate' => 'isEmail',       'required' => true, 'size' => 255],
            'sender_default' =>         ['type' => self::TYPE_BOOL,    'validate' => 'isBool',        'required' => true],
            'correos_code' =>           ['type' => self::TYPE_INT,     'validate' => 'isUnsignedId',  'required' => false],
            'cex_code' =>               ['type' => self::TYPE_INT,     'validate' => 'isUnsignedId',  'required' => false],
            'id_shop' =>                ['type' => self::TYPE_INT,     'validate' => 'isUnsignedId',  'required' => true],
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

    public static function get_default_sender($id_shop)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('correos_oficial_senders');
        $sql->where('id_shop = ' . (int) $id_shop);
        $sql->where('sender_default = 1');

        $result = Db::getInstance()->getRow($sql);

        return $result ? new self($result['id']) : null;
    }

    public static function get_first_sender_by_company($company, $id_shop)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('correos_oficial_senders');
        $sql->where('id_shop = ' . (int) $id_shop);

        if (strtolower($company) === 'correos') {
            $sql->where('correos_code > 0');
        } elseif (strtolower($company) === 'cex') {
            $sql->where('cex_code > 0');
        } else {
            return null;
        }

        $sql->orderBy('id ASC');

        $result = Db::getInstance()->getRow($sql);

        return $result ? new self($result['id']) : null;
    }

    // ESTO HAY QUE REVISARLO PUEDE DAR CONFLICTO
    public function get_correos_code() {
        if (!$this->correos_code) {
            return null;
        }
        return (array) new CorreosOficialCode($this->correos_code);
    }

    public function get_cex_code() {
        if (!$this->cex_code) {
            return null;
        }
        return (array) new CorreosOficialCode($this->cex_code);
    }
}
