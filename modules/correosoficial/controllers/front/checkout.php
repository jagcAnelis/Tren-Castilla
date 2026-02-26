<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'correosoficial/vendor/ecommerce_common_lib/Commons/Normalization.php';

use CorreosOficial\Classes\CorreosOficialApiRouter;
use CorreosOficial\Models\CorreosOficialRequest;

class CorreosOficialCheckoutModuleFrontController extends ModuleFrontController
{
    /**
     * @var module
     */
    public $module;
    public  $context;

    public function __construct (){
        $this->context = Context::getContext();
    }

    public function init(){
        // Método Abstracto
    }
    public function postProcess(){
        // Método Abstracto
    }
    public function initHeader(){
        // Método Abstracto
    }
    public function display(){
        // Método Abstracto
    }

    public function initContent()
    {
        switch (Tools::getValue('action')){

            case 'SearchCityPaqByPostalCode':
                $this->SearchCityPaqByPostalCode();
                break;
            case 'SearchOfficeByPostalCode':
                $this->SearchOfficeByPostalCode();
                break;
            case 'SearchPudoCEXByPostalCode':
                $this->SearchPudoCEXByPostalCode();
                break;
            case 'clearRequest':
                $this->clearRequest();
                break;
            case 'insertCityPaq':
            case 'insertOffice':
            case 'insertPudoCEX':
                $this->insertRequest();
                break;
            default:
                throw new LogicException('ERROR CORREOS OFICIAL 21010: No se ha indicado un "action" para el formulario.');
        }
    }

    public function SearchOfficeByPostalCode() {

        $postcode = Normalization::normalizeData('postcode');

        if(!$postcode){
            header('Content-Type: application/json');
            http_response_code(500);
            exit;
        }
        
        $APIRouter = new CorreosOficialApiRouter();

		$payload = array(
			'postcode'      => $postcode,
			'company'       => Normalization::normalizeData('company'),
            'sender_id'     => Normalization::normalizeData('sender_id'),
			'sender_id'     => Normalization::normalizeData('sender_id'),
			'selector_type' => 'office',
            'id_carrier'    => Normalization::normalizeData('id_carrier'),
            'id_shop'       => (int) Context::getContext()->shop->id,
            'id_cart'       => Normalization::normalizeData('cart_id'),
            'checkout'      => true
		);

		$searchOfficeResponse = $APIRouter->getPickupLocations($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($searchOfficeResponse);
        exit;

	}

	public function SearchCityPaqByPostalCode() {

        $postcode = Normalization::normalizeData('postcode');

        if(!$postcode){
            header('Content-Type: application/json');
            http_response_code(500);
            exit;
        }

		$APIRouter = new CorreosOficialApiRouter();

		$payload = array(
			'postcode'      => $postcode,
			'company'       =>  'Correos',
			'sender_id'     => Normalization::normalizeData('sender_id'),
			'selector_type' => 'citypaq',
            'id_carrier'    => Normalization::normalizeData('id_carrier'),
            'id_shop'       => (int) Context::getContext()->shop->id,
            'id_cart'       => $this->context->cookie->id_cart,
            'checkout'      => true
		);

		$searchCityPaqResponse = $APIRouter->getPickupLocations($payload);

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($searchCityPaqResponse);
        exit;
	}

    public function SearchPudoCEXByPostalCode() {

        $postcode = Normalization::normalizeData('postcode');
        $depth = Normalization::normalizeData('depth');
        $width = Normalization::normalizeData('width');
        $height = Normalization::normalizeData('height');
        $cart_total = Normalization::normalizeData('cart_total');
        $total_weight = Normalization::normalizeData('total_weight');
        $dest_country = Normalization::normalizeData('country');
        $id_cart = Normalization::normalizeData('cart_id');
        $perimetral = Normalization::normalizeData('perimetral');

        if(!$postcode){
            header('Content-Type: application/json');
            http_response_code(500);
            exit;
        }

        // Si la petición viene del checkout, obtenemos el id_cart del contexto
        if($id_cart){

            // Obtenemos contexto y cargamos datos necesarios 
            $context = Context::getContext();

            // Asegurarse de que el carrito existe
            $id_cart = (int) $context->cookie->id_cart;
            $cart = new Cart($id_cart);
            $context->cart = $cart;

            // Asegurar que hay un cliente cargado (aunque no logueado)
            if (!isset($context->customer) || !$context->customer->id) {
                $context->customer = new Customer($cart->id_customer);
            }

            // Asegurar que hay idioma
            if (!$context->language || !$context->language->id) {
                $context->language = new Language((int)Configuration::get('PS_LANG_DEFAULT'));
            }

            // Asegurar que hay moneda
            if (!$context->currency || !$context->currency->id) {
                $context->currency = new Currency((int)$cart->id_currency);
            }

            // Asegurar que hay tienda
            if (!$context->shop || !$context->shop->id) {
                $context->shop = Shop::getContext();
            }

            if (!isset($context->customer) || !$context->customer->isLogged()) {
                $context->customer = new Customer($cart->id_customer);
            }

            
            // Country ISO
            $dest_country = '';
            if ($cart->id_address_delivery) {
                $address = new Address($cart->id_address_delivery);
                $country = new Country($address->id_country);
                $dest_country = $country->iso_code;
            }
            
            // Peso total del carrito
            $total_weight = $cart->getTotalWeight();
            
            // Valor total del carrito
            $cart_total = $cart->getOrderTotal(true, Cart::ONLY_PRODUCTS); // con impuestos

        }

		$APIRouter = new CorreosOficialApiRouter();

		$payload = array(
			'postcode'      => $postcode,
			'company'       =>  'CEX',
			'sender_id'     => Normalization::normalizeData('sender_id'),
			'selector_type' => 'pudocex',
            'id_carrier'    => Normalization::normalizeData('id_carrier'),
            'id_shop'       => (int) Context::getContext()->shop->id,
            'id_cart'       => $id_cart,
            'country'       => $dest_country,
            'total_weight'  => $total_weight,
            'cart_total'    => $cart_total,
            'insurance_value' => "0",
            'checkout'      => true,
            'info_bulto'    => array(
                1 => array(
                    'large'  => strVal($depth),
                    'width'  => strVal($width),
                    'height' => strVal($height)
                )
            )
		);

		$searchPudoCEXResponse = $APIRouter->getPickupLocations($payload);

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($searchPudoCEXResponse);
        exit;
	}

    public function clearRequest() {

        $clearResult = (new CorreosOficialRequest())->deleteByCartId($this->context->cookie->id_cart);

        if($clearResult){
            $clearRequestResponse = array(
                'status' => 'success',
                'message' => 'Request cleared successfully'
            );
        } else {
            $clearRequestResponse = array(
                'status' => 'error',
                'message' => 'Error clearing request'
            );

        }

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($clearRequestResponse);
        exit;
	}

    public function insertRequest() {

        if(isset($_POST['citypaq']) && !empty($_POST['citypaq'])){
            $reference_code = Normalization::normalizeData('citypaq');
        }elseif(isset($_POST['office']) && !empty($_POST['office'])){
            $reference_code = Normalization::normalizeData('office');
        }elseif(isset($_POST['pudocex']) && !empty($_POST['pudocex'])){
            $reference_code = Normalization::normalizeData('pudocex');
        }else {
            die('Error 14507: '.'Error técnico: No se ha seleccionado CityPaq u Oficina. Póngase en contacto con Correos');
        }
        
        if(isset($_POST['data']) && !empty($_POST['data'])){
            $data = json_encode($_POST['data']);
        }
        
        $id_cart = $this->context->cookie->id_cart;

        if($orderRequest = (new CorreosOficialRequest())->getRequestByCartId($id_cart)){
            $co_request = new CorreosOficialRequest($orderRequest['id']);
            $co_request->set_data($data);
            $co_request->set_reference_code($reference_code);
            $co_request->save();
        }else{
            $co_request = new CorreosOficialRequest();
            $co_request->set_id_cart($id_cart);
            $co_request->set_data($data);
            $co_request->set_reference_code($reference_code);
            $co_request->set_date(gmdate('Y-m-d H:i:s'));
            $co_request->add();
        }

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode(
            array(
                'status' => 'success',
                'message' => 'Request saved successfully'
            ));
        exit;
    }
}
