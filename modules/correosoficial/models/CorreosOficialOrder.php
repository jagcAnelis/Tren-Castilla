<?php
namespace CorreosOficial\Models;

use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\Db;
use PrestaShop\PrestaShop\Adapter\Entity\DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialOrder extends ObjectModel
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
    public $added_values_cash_on_delivery;
    public $added_values_insurance;
    public $added_values_partial_delivery;
    public $added_values_delivery_saturday;
    public $added_values_cash_on_delivery_iban;
    public $added_values_cash_on_delivery_value;
    public $added_values_insurance_value;
    public $manifest_date;

    public static $definition = [
        'table' => 'correos_oficial_orders',
        'primary' => 'id_order',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'id_sender' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'reference' => ['type' => self::TYPE_STRING, 'validate' => 'isReference'],
            'shipping_number' => ['type' => self::TYPE_STRING],
            'carrier_type' => ['type' => self::TYPE_STRING],
            'date_add' => ['type' => self::TYPE_DATE],
            'office' => ['type' => self::TYPE_STRING],
            'id_product' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'id_carrier' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'bultos' => ['type' => self::TYPE_INT],
            'AT_code' => ['type' => self::TYPE_STRING],
            'last_status' => ['type' => self::TYPE_STRING],
            'status' => ['type' => self::TYPE_STRING],
            'updated_at' => ['type' => self::TYPE_DATE],
            'deleted_at' => ['type' => self::TYPE_DATE],
            'pickup' => ['type' => self::TYPE_BOOL],
            'pickup_number' => ['type' => self::TYPE_STRING],
            'pickup_date' => ['type' => self::TYPE_DATE],
            'pickup_from_hour' => ['type' => self::TYPE_STRING],
            'pickup_to_hour' => ['type' => self::TYPE_STRING],
            'package_size' => ['type' => self::TYPE_INT],
            'print_label' => ['type' => self::TYPE_STRING],
            'pickup_status' => ['type' => self::TYPE_STRING],
            'require_customs_doc' => ['type' => self::TYPE_INT],
            'added_values_cash_on_delivery' => ['type' => self::TYPE_INT],
            'added_values_insurance' => ['type' => self::TYPE_INT],
            'added_values_partial_delivery' => ['type' => self::TYPE_INT],
            'added_values_delivery_saturday' => ['type' => self::TYPE_INT],
            'added_values_cash_on_delivery_iban' => ['type' => self::TYPE_STRING],
            'added_values_cash_on_delivery_value' => ['type' => self::TYPE_FLOAT],
            'added_values_insurance_value' => ['type' => self::TYPE_FLOAT],
            'manifest_date' => ['type' => self::TYPE_DATE],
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
		return ( new CorreosOficialSavedOrder() )->get_all($this->get_id_order());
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

    public function get_added_values_cash_on_delivery() { return $this->added_values_cash_on_delivery; }
    public function set_added_values_cash_on_delivery($added_values_cash_on_delivery) {
        $this->added_values_cash_on_delivery = (int) $added_values_cash_on_delivery;
    }

    public function get_added_values_insurance() { return $this->added_values_insurance; }
    public function set_added_values_insurance($added_values_insurance) {
        $this->added_values_insurance = (int) $added_values_insurance;
    }

    public function get_added_values_partial_delivery() { return $this->added_values_partial_delivery; }
    public function set_added_values_partial_delivery($added_values_partial_delivery) {
        $this->added_values_partial_delivery = (int) $added_values_partial_delivery;
    }

    public function get_added_values_delivery_saturday() { return $this->added_values_delivery_saturday; }
    public function set_added_values_delivery_saturday($added_values_delivery_saturday) {
        $this->added_values_delivery_saturday = (int) $added_values_delivery_saturday;
    }

    public function get_added_values_cash_on_delivery_iban() { return $this->added_values_cash_on_delivery_iban; }
    public function set_added_values_cash_on_delivery_iban($added_values_cash_on_delivery_iban) {
        $this->added_values_cash_on_delivery_iban = $added_values_cash_on_delivery_iban;
    }

    public function get_added_values_cash_on_delivery_value() { return $this->added_values_cash_on_delivery_value; }
    public function set_added_values_cash_on_delivery_value($added_values_cash_on_delivery_value) {
        $this->added_values_cash_on_delivery_value = (float) $added_values_cash_on_delivery_value;
    }

    public function get_added_values_insurance_value() { return $this->added_values_insurance_value; }
    public function set_added_values_insurance_value($added_values_insurance_value) {
        $this->added_values_insurance_value = (float) $added_values_insurance_value;
    }

    public function get_manifest_date() { return $this->manifest_date; }
    public function set_manifest_date($date) { $this->manifest_date = $date; }

    public function getRequestRecord()
    {
        $idOrder = (int) $this->get_id_order(); // Asegúrate de castear a int para seguridad

        $query = new \DbQuery();
        $query->select('cor.*, po.*')
            ->from('correos_oficial_requests', 'cor')
            ->leftJoin('orders', 'po', 'cor.id_cart = po.id_cart')
            ->where('po.id_order = ' . $idOrder);

        return \Db::getInstance(_PS_USE_SQL_SLAVE_)->getRow($query);
    }

    public static function getAllOrders()
    {
        $query = new \DbQuery();
        $query->select('*')
            ->from('correos_oficial_orders');

        $results = \Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($query);

        if (!$results) {
            return [];
        }

        $orders = [];
        foreach ($results as $result) {
            $order = new self($result['id_order']);
            $orders[] = $order;
        }

        return $orders;
    }
    
}
