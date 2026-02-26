<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialRequest;

require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialCarrier.php';
/**
 * Clase genérica para lo relacionado con pedidos o recogidas de Correos o CEX
 */
class CorreosOficialCheckout extends Module
{
    private $db;

    public function __construct()
    {
        self::$db = \Db::getInstance();
    }

    /**
     * Consigue un campo de la base de datos.
     * @param string $value valor que devuelvo: * para devolver el conjunto
     * @param string $key lo que busco
     * @param string $field el campo
     * @param table: tabla
     */
    public static function getValue($value, $key, $field, $table)
    {
        $query="SELECT $value FROM "._DB_PREFIX_."$table WHERE $field='$key'";
        return Db::getInstance()->getRow($query);
    }

    public static function getValueConf($field, $table)
    {
        $query="SELECT value FROM "._DB_PREFIX_."$table WHERE name='$field'";
        return Db::getInstance()->getRow($query);
    }

    public static function getCarrierParams($carrier)
    {
        $sql= 'SELECT * FROM '._DB_PREFIX_.'correos_oficial_products 
        WHERE id_carrier="'.$carrier.'"';
        return Db::getInstance()->getRow($sql);
    }

    public static function insertCartIntoRequests($id_cart)
    {
        $query="SELECT * FROM ". _DB_PREFIX_ ."correos_oficial_requests WHERE id_cart='$id_cart'";

        return Db::getInstance()->getRow($query);
    }

    public static function insertReferenceCode($id_cart, $reference_code, $data, $existing_cart = null)
    {
        $data = CorreosOficialUtils::replaceUnicodeCharacters($data);

        if (!$existing_cart) {
            $query = "INSERT INTO ". _DB_PREFIX_ ."correos_oficial_requests (id_cart, reference_code, data)
        VALUES ('$id_cart', '$reference_code', '$data')";
        } else {
            $query = "UPDATE ". _DB_PREFIX_ ."correos_oficial_requests SET reference_code='$reference_code',
                  data='$data' WHERE id_cart='$id_cart'";
        }
        Db::getInstance()->execute($query);
    }

    // Muestra y oculta transportistas según las reglas aquí definidas
    public static function filterCheckoutCarriers($cart, &$delivery_option_list){

        // Unidades de artículos
        $units = 0;

        // Medida perimetral
        $perimetral = 0;

        // Dmensiones por defecto
        $ActivateDimensionsByDefault = ( new CorreosOficialConfig() )->getValueByName('ActivateDimensionsByDefault');
        if( $ActivateDimensionsByDefault == "on" ){
            $depth  = (int) ( new CorreosOficialConfig() )->getValueByName('DimensionsByDefaultLarge');  //cms int
            $width  = (int) ( new CorreosOficialConfig )->getValueByName('DimensionsByDefaultWidth');  //cms int
            $height = (int) ( new CorreosOficialConfig )->getValueByName('DimensionsByDefaultHeight'); //cms int
            $perimetral = $depth + $width + $height;
        }

        // Get productos dimensions and units
        $articles = array();
        foreach ($cart->getProducts() as $product) {
            $articles[] = array(
                'depth'  => $product['depth'],  //cms float
                'width'  => $product['width'],  //cms float
                'height' => $product['height'], //cms float
            );
            $units = $units + $product["cart_quantity"];
        }

        // Modificamos el array devuelto
        foreach ($delivery_option_list as $id_address => &$options) {
            foreach ($options as $key => &$option) {
                foreach ($option['carrier_list'] as $id_carrier => $carrier_data) {

                    // Si tenemos carrier es producto de correos
                    if ($carrier = (new CorreosOficialCarrier())->getCorreosProductByIdCarrierAndShop((int)$id_carrier, $cart->id_shop)) {
                    
                        // CEX - PaqPunto
                        if ( $carrier->get_codigoProducto() == "18" || $carrier->get_codigoProducto() == "24" ){

                            // Si en el carrito hay un solo una unidad de un artículo y este tiene
                            // dimensiones, se toman las del artículo.
                            if(
                                (int) count($articles) == 1 && $units == 1 &&
                                $articles[0]['depth'] > 0 &&
                                $articles[0]['width'] > 0 &&
                                $articles[0]['height'] > 0
                            ){
                                $perimetral = (int) $articles[0]['depth'] + (int) $articles[0]['width'] + $articles[0]['height'];
                            }

                            // Si en el carrito hay varias unidades,
                            // o los artículos no tienen dimensiones (y si tienen al ser varios no lo tenemos en cuenta)
                            // toma las dimensiones por defecto.

                            // Si en el carrito hay varias unidades o artículos, y no hay establecidas 
                            // dimensiones por defecto, no podemos determinar dimensiones, no 
                            // se muestra el producto en el checkout, de igual manera si no cumple con el perímetro mínimo y máximo
                            // Peso máximo del carrito 15kg

                            $cart_weight = (int) $cart->getTotalWeight();
                            $carrier_max_weight = (int) $carrier->get_max_weight();

                            if(
                                ( $cart_weight > (int) $carrier_max_weight ) ||
                                ( $units > 1 && !$perimetral ) ||
                                (int) $perimetral < 26 ||
                                (int) $perimetral > 150
                            ){
                                unset($option['carrier_list'][$id_carrier]);
                                break;
                            }

                        }
                    
                    }

                }

            }

            // Si después de quitarlo ya no queda ninguno, elimina la opción entera
            if (empty($options)) {
                unset($delivery_option_list[$id_address]);
            }
        }

    }

    public static function filterPaymentsMethods($options){

        $showCashOnDelivery = true;

        $carrier_id = (int) Context::getContext()->cart->id_carrier;
        $carrier = (new CorreosOficialCarrier())->getCorreosProductByIdCarrierAndShop($carrier_id, Context::getContext()->shop->id);
        
        if (empty($carrier)) {
            return $options;
        }

        $product_type = $carrier->get_product_type();
        $product_code = $carrier->get_codigoProducto();

        $CashOnDeliveryMethod = ( new CorreosOficialConfig )->getValueByName('CashOnDeliveryMethod') ?? "ps_cashondelivery";

        // Si el producto es CityPaq, PudoCEX o CEX PaqEcommerce no se permite el pago contra reembolso
        if(
            $product_type == "citypaq" ||
            $product_type == "pudocex" ||
            $product_code == "24" // CEX PaqEcommerce no tiene reembolso
        ) {
            $showCashOnDelivery = false;
        }

        // Si el producto es oficina, obtenemos el request del carrito
        if( $product_type == "office" ){
            $request = (new CorreosOficialRequest())->getRequestByCartId(Context::getContext()->cart->id);
            if( $request && isset($request['data']) ){
                $data = json_decode($request['data'], true);
                if( isset($data['typeCode']) && ( $data['typeCode'] == "PCI" || $data['typeCode'] == "PCE" ) ){
                    $showCashOnDelivery = false;
                }
            }
        }

        if(!$showCashOnDelivery){
            foreach ($options as $paymentMethod => $option ) {
                if($paymentMethod == $CashOnDeliveryMethod) {
                    // si la opción de pago es contra reembolso, la eliminamos
                    unset($options[$paymentMethod]);
                }
            }
        }

        return $options;

    }
    
}
