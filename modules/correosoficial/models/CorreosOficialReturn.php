<?php
namespace CorreosOficial\Models;

use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialReturn extends ObjectModel
{
    public $id_order;
    public $id_sender;
    public $reference;
    public $shipping_number;
    public $carrier_type;
    public $date_add;
    public $office;
    public $id_product;
    public $id_carrier;
    public $bultos;
    public $AT_code;
    public $last_status;
    public $status;
    public $updated_at;
    public $deleted_at;
    public $pickup;
    public $pickup_number;
    public $pickup_date;
    public $pickup_from_hour;
    public $pickup_to_hour;
    public $package_size;
    public $print_label;
    public $pickup_status;
    public $require_customs_doc;

    public static $definition = [
        'table' => 'correos_oficial_returns',
        'primary' => 'id_order',
        'multilang' => false,
        'fields' => [
            'id_order'             => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => true],
            'id_sender'            => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => true],
            'reference'            => ['type' => self::TYPE_STRING, 'validate' => 'isReference',   'required' => true, 'size' => 9],
            'shipping_number'      => ['type' => self::TYPE_STRING, 'validate' => 'isTrackingNumber', 'required' => true, 'size' => 255],
            'carrier_type'         => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 20],
            'date_add'             => ['type' => self::TYPE_DATE,   'validate' => 'isDate',        'required' => true],
            'office'               => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 255],
            'id_product'           => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => true],
            'id_carrier'           => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => true],
            'bultos'               => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => true],
            'AT_code'              => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 30],
            'last_status'          => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'status'               => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'updated_at'           => ['type' => self::TYPE_DATE,   'required' => false],
            'deleted_at'           => ['type' => self::TYPE_DATE,   'required' => false],
            'pickup'               => ['type' => self::TYPE_BOOL,   'validate' => 'isBool',        'required' => false],
            'pickup_number'        => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 50],
            'pickup_date'          => ['type' => self::TYPE_DATE,   'validate' => 'isDate',        'required' => false],
            'pickup_from_hour'     => ['type' => self::TYPE_STRING, 'required' => false],
            'pickup_to_hour'       => ['type' => self::TYPE_STRING, 'required' => false],
            'package_size'         => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => false],
            'print_label'          => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 1],
            'pickup_status'        => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 50],
            'require_customs_doc'  => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedInt', 'required' => false],
        ],
    ];

    // Métodos getter y setter
    public function get_id_order() { return $this->id_order; }
    public function set_id_order($id_order) { $this->id_order = (int) $id_order; }

    public function get_id_sender() { return $this->id_sender; }
    public function set_id_sender($id_sender) { $this->id_sender = (int) $id_sender; }

    public function get_reference() { return $this->reference; }
    public function set_reference($reference) { $this->reference = $reference; }

    public function get_shipping_number() { return $this->shipping_number; }
    public function set_shipping_number($shipping_number) { $this->shipping_number = $shipping_number; }

    public function get_carrier_type() { return $this->carrier_type; }
    public function set_carrier_type($carrier_type) { $this->carrier_type = $carrier_type; }

    public function get_date_add() { return $this->date_add; }
    public function set_date_add($date_add) { $this->date_add = $date_add; }

    public function get_office() { return $this->office; }
    public function set_office($office) { $this->office = $office; }

    public function get_id_product() { return $this->id_product; }
    public function set_id_product($id_product) { $this->id_product = (int) $id_product; }

    public function get_id_carrier() { return $this->id_carrier; }
    public function set_id_carrier($id_carrier) { $this->id_carrier = (int) $id_carrier; }

	public function get_bultos() {
		return ( new CorreosOficialSavedReturn() )->get_all($this->get_id_order());
	}
    public function set_bultos($bultos) { $this->bultos = (int) $bultos; }

    public function get_AT_code() { return $this->AT_code; }
    public function set_AT_code($AT_code) { $this->AT_code = $AT_code; }

    public function get_last_status() { return $this->last_status; }
    public function set_last_status($last_status) { $this->last_status = $last_status; }

    public function get_status() { return $this->status; }
    public function set_status($status) { $this->status = $status; }

    public function get_updated_at() { return $this->updated_at; }
    public function set_updated_at($updated_at) { $this->updated_at = $updated_at; }

    public function get_deleted_at() { return $this->deleted_at; }
    public function set_deleted_at($deleted_at) { $this->deleted_at = $deleted_at; }

    public function get_pickup() { return $this->pickup; }
    public function set_pickup($pickup) { $this->pickup = (bool) $pickup; }

    public function get_pickup_number() { return $this->pickup_number; }
    public function set_pickup_number($pickup_number) { $this->pickup_number = $pickup_number; }

    public function get_pickup_date() { return $this->pickup_date; }
    public function set_pickup_date($pickup_date) { $this->pickup_date = $pickup_date; }

    public function get_pickup_from_hour() { return $this->pickup_from_hour; }
    public function set_pickup_from_hour($pickup_from_hour) { $this->pickup_from_hour = $pickup_from_hour; }

    public function get_pickup_to_hour() { return $this->pickup_to_hour; }
    public function set_pickup_to_hour($pickup_to_hour) { $this->pickup_to_hour = $pickup_to_hour; }

    public function get_package_size() { return $this->package_size; }
    public function set_package_size($package_size) { $this->package_size = (int) $package_size; }

    public function get_print_label() { return $this->print_label; }
    public function set_print_label($print_label) { $this->print_label = $print_label; }

    public function get_pickup_status() { return $this->pickup_status; }
    public function set_pickup_status($pickup_status) { $this->pickup_status = $pickup_status; }

    public function get_require_customs_doc() { return $this->require_customs_doc; }
    public function set_require_customs_doc($require_customs_doc) { $this->require_customs_doc = (int) $require_customs_doc; }
}
