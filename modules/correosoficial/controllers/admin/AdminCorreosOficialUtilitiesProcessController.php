<?php

use CorreosOficial\Classes\CorreosOficialApiRouter;
use CorreosOficial\Classes\CorreosOficialHelpers;
use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialOrder;
use CorreosOficial\Models\CorreosOficialProduct;
use CorreosOficial\Models\CorreosOficialSender;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Cex/CexRest.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Correos/CorreosSoap.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Correos/CorreosRest.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/DetectPlatform.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/config.inc.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialSendersDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialProductsDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialUtilitiesDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/functions.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/NeedCustoms.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/Normalization.php';

require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialOrder.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialOrders.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialSenders.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialCarrier.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialConfig.php';
require_once _PS_MODULE_DIR_ . 'correosoficial/classes/CorreosOficialShippingNumber.php';

require_once dirname(__FILE__) . '/../../vendor/pdfmerger.php';

class AdminCorreosOficialUtilitiesProcessController extends ModuleAdminController
{
    /**
     * @var module
     */
    public $module;
    protected $context;

    private $dao;
    private $utilities_dao;
    private $senders_dao;
    private $products_dao;

    public $correos_soap;
    public $cex_rest;

    private $default_sender;

    public function __construct()
    {
        parent::__construct();

        global $co_debugCorreosOficial;
        $this->context = Context::getContext();

        $this->dao = new CorreosOficialDao();
        $this->senders_dao = new CorreosOficialSenders();
        $this->utilities_dao = new CorreosOficialUtilitiesDao();

        $this->correos_soap = new CorreosSoap();
        $this->cex_rest = new CexRest();

        $this->default_sender = CorreosOficialSenders::getDefaultSender();

        switch (Tools::getValue('action')) {

            // Acciones y llamadas a WS
            case 'registerOrders':
                $this->registerOrders();
				break;
            case 'printLabelsGenerated':
                $this->getEtiquetasByShippingNumber();
                break;
            case 'generatePickups':
				$this->generatePickups();
				break;
            case 'getCustomsDoc':
                $this->getDocAduanera();
                break;
            // Búsquedas
            case 'searchOrdersRegistration':
                $date_from = Normalization::normalizeData('FromDateOrdersReg');
                $date_to = Normalization::normalizeData('ToDateOrdersReg');
                $this->getDataTableSearch($date_from, $date_to);
                break;
            case 'searchLabels':
                $date_from = Normalization::normalizeData('FromDateLabels');
                $date_to = Normalization::normalizeData('ToDateLabels');
                $this->getShippingsPreregistered($date_from, $date_to);
                break;
            case 'searchOrdersSummary':
                $date_from = Normalization::normalizeData('FromDateSummary');
                $date_to = Normalization::normalizeData('ToDateSummary');
                $this->getShippingsPreregistered($date_from, $date_to);
                break;
            case 'searchPickups':
                $date_from = Normalization::normalizeData('FromDatePickups');
                $date_to = Normalization::normalizeData('ToDatePickups');
                $this->getShippingsPreregistered($date_from, $date_to);
                break;
            case 'searchCustomsDoc':
                $date_from = Normalization::normalizeData('FromDateCustomsDoc');
                $date_to = Normalization::normalizeData('ToDateCustomsDoc');
                $this->getShippingsCustomsDoc($date_from, $date_to);
                break;
            // Funciones Auxiliares
            case 'getActiveProducts':
                $this->getActiveProductsForDataTableOrders();
                break;
            case 'deleteFiles':
                $this->deleteFiles();
                break;
            case 'generatePDFManifest':
                $orders = Normalization::normalizeData('selectedData');
                $this->generatePDFManifest($orders);
                break;
        }
    }

    // PREREGISTRO MASIVO DE PEDIDOS
    public function registerOrders() {
		
		$orders              = Normalization::normalizeData('selectedData');

		$pickup_data = Normalization::normalizeData('selectedGrabarRecogida');
		$pickup = isset($pickup_data) ? $pickup_data : 'N';
		$pickupDateRegister  = Normalization::normalizeData('PickupDateRegister');
		$pickupFromRegister  = Normalization::normalizeData('PickupFromRegister');
		$pickupToRegister    = Normalization::normalizeData('PickupToRegister');
		$needPrintLablPickup = Normalization::normalizeData('selectedImprimirEtiqueta');
		$packetSize          = Normalization::normalizeData('selectedTamanioPaquete');

		// Iteramos pedidos
		foreach ($orders as $order) {

			$APIRouter = new CorreosOficialApiRouter();

			// Sender
			$sender_id = empty($order['saved_sender']) ? $order['sender_default'] : $order['saved_sender'];
			$co_sender   = new CorreosOficialSender($sender_id);

			// Product
			$product_id = empty($order['mod_product']) ? $order['id_product'] : $order['mod_product'];
			$co_product  = new CorreosOficialProduct($product_id);

			// PS Order
            $ps_order = new Order($order['id_order']);

            // Cart
            $cart = new Cart($ps_order->id_cart);

            // PS Order Customer
            $ps_customer = new Customer($ps_order->id_customer);

			// Office or CityPaq or PudoCEX
			$cod_office = '';
			if ($co_product->get_product_type() == 'office') {
				$cod_office = $order['office'];
			}
			$cod_homepaq = '';
			if ($co_product->get_product_type() == 'citypaq') {
				$cod_homepaq = $order['office'];
			}

            $cod_pudocex = '';
			if ($co_product->get_product_type() == 'pudocex') {
				$cod_pudocex = $order['office'];
			}

			// Added Values
			$added_values = array(
				'cash_on_delivery'       => null,
				'cash_on_delivery_iban'  => null,
				'cash_on_delivery_value' => null,
				'insurance'              => null,
				'insurance_value'        => null,
				'partial_delivery'       => null,
				'delivery_saturday'      => null,
            );

			// Cash on delivery
            $paymentMethodCodSelected = CorreosOficialConfigDao::getConfigValue('CashOnDeliveryMethod');
			if ($ps_order->module == $paymentMethodCodSelected) {
				$bank_acc_number = ( new CorreosOficialConfig() )->getValueByName('BankAccNumberAndIBAN');
				$added_values['cash_on_delivery'] = true;
				$added_values['cash_on_delivery_value'] = number_format($ps_order->total_paid, 2);
				$added_values['cash_on_delivery_iban'] = CorreosOficialCrypto::decrypt($bank_acc_number);
			}

			// Requiere Doc Aduanera
            $id_address_delivery = $ps_order->id_address_delivery;
            $shipping_address = new Address($id_address_delivery);
            $id_country = $shipping_address->id_country;
            $shipping_country = new Country($id_country);

			$require_customs_doc = NeedCustoms::isCustomsRequired(
				$co_sender->get_sender_cp(),
				$shipping_address->postcode,
				$co_sender->get_sender_iso_code_pais(),
				$shipping_country->iso_code
			);

			// Verificar si el producto está en la lista de productos con dimensiones por defecto
			$activateDimensionsByDefault = ( new CorreosOficialConfig() )->getValueByName('ActivateDimensionsByDefault');
			$available_products_default_dimensions = array( 'S0179', 'S0176', 'S0178' );
			$available_products_d = in_array($co_product->get_codigoProducto(), $available_products_default_dimensions);

			// Si se cumplen las condiciones, obtener dimensiones por defecto, de lo contrario, asignar 0
			$dimensions = array_fill_keys(array( 'large', 'height', 'width' ), 0);

			if ($available_products_d && $activateDimensionsByDefault) {
				foreach (array( 'Large', 'Height', 'Width' ) as $dim) {
					$dimensions[strtolower($dim)] = (int) ( new CorreosOficialConfig() )->getValueByName("DimensionsByDefault$dim");
				}
			}
            
            // Calculamos pesos
            $orderWeight = $cart->getTotalWeight();
            if( $orderWeight == 0 && ( new CorreosOficialConfig() )->getValueByName('ActivateWeightByDefault')){
                $orderWeight = ( new CorreosOficialConfig() )->getValueByName('WeightByDefault');
            }

			// Información de los bultos (Todos iguales)
			$info_bulto = array();
			for ($i=1; $i <= $order['bultos']; $i++) {
				$info_bulto[$i] = array(
					'reference' => $order['reference'],
					'weight'    => ( (int) $orderWeight / (int) $order['bultos'] ),
					'large'     => $dimensions['large'],
					'width'     => $dimensions['width'],
					'height'    => $dimensions['height'],
					'observations' => '',
				);
			}

            // Referencia Expedición Aduanera
            $custom_ref_exp = ( new CorreosOficialConfig() )->getValueByName('ShippCustomsReference');

			// Composición del Payload
			$payload[] = array(
				'order_id'            => $order['id_order'],
				'product_id'          => $order['id_product'],
				'sender_id'           => empty($order['saved_sender']) ? $order['sender_default'] : $order['saved_sender'],
				'company'             => $order['carrier_type'],
				'delivery_mode'       => $co_product->get_product_type(),
				'needPickup'          => $pickup,
				'pickupDateRegister'  => $pickupDateRegister,
				'pickupFromRegister'  => $pickupFromRegister,
				'pickupToRegister'    => $pickupToRegister,
				'needPrintLablPickup' => $needPrintLablPickup,
				'packetSize'          => $packetSize,
				'order_form'          => array(
					'sender_name'     => $co_sender->get_sender_name(),
					'sender_contact'  => $co_sender->get_sender_contact(),
					'sender_address'  => $co_sender->get_sender_address(),
					'sender_city'     => $co_sender->get_sender_city(),
					'sender_country'  => $co_sender->get_sender_iso_code_pais(),
					'sender_phone'    => $co_sender->get_sender_phone(),
					'sender_email'    => $co_sender->get_sender_email(),
					'sender_nif_cif'  => $co_sender->get_sender_nif_cif(),
					'sender_cp'       => $co_sender->get_sender_cp(),
					'customer_cp'         => $shipping_address->postcode,
					'customer_firstname'  => $shipping_address->firstname,
					'customer_lastname'   => $shipping_address->lastname,
					'customer_company'    => $shipping_address->company,
					'customer_contact'    => '',
					'customer_address'    => $shipping_address->address1 . ' ' . $shipping_address->address2,
					'customer_city'       => $shipping_address->city,
					'customer_phone'      => !empty($shipping_address->phone_mobile) ? $shipping_address->phone_mobile : $shipping_address->phone,
					'customer_email'      => $ps_customer->email,
					'customer_dni'        => $shipping_address->dni,
					'customer_country'    => $shipping_country->iso_code,
					'order_reference'     => $order['reference'],
					'cod_homepaq'         => $cod_homepaq,
					'cod_office'          => $cod_office,
                    'cod_pudocex'         => $cod_pudocex,
					'correos-num-parcels' => $order['bultos'],
					'AT_code'             => $order['AT_code'],
					'all_packages_equal'  => '1',
					'require_customs_doc' => $require_customs_doc,
					'custom_ref_exp'      => $custom_ref_exp ? $custom_ref_exp : '',
                    'input_select_carrier'=> $co_product->get_codigoProducto(),
                    'total_weight'        => $orderWeight,
                    'partial_delivery'    => 0
				),
				'source_channel'          => 'PRS',
				'info_bulto'              => $info_bulto,
				'added_values'            => $added_values,
                'request_data'            => null,
			    'reference_code'          => null,
			);

		}

		// CALL PRE-REGISTRO
		$responsePreRegistro = $APIRouter->registrarEnvio($payload, 'utilities');

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responsePreRegistro);
        exit;
	}

    // GENERACIÓN ORDENES DE RECOGIDA
    public function generatePickups() {
		$orders              = Normalization::normalizeData('selectedDataPickups');

        $PrintLabelPickups  = Normalization::normalizeData('PrintLabelPickups');
        $TamLabelPickups    = Normalization::normalizeData('TamLabelPickups');
        $PickupDate         = Normalization::normalizeData('PickupDate');
        $PickupFrom         = Normalization::normalizeData('PickupFrom');
        $PickupTo           = Normalization::normalizeData('PickupTo');
		
        $payloads = array();

		foreach ($orders as $order) {
			$APIRouter = new CorreosOficialApiRouter();

			$payload = array(
			 	'order_id'           => $order['id_order'],
                'product_id'         => $order['id_product'],
                'sender_id'          => isset($order['id_sender']) ? $order['id_sender'] : $order['saved_sender'],
                'company'            => $order['company'],
                'pickupDateRegister' => $PickupDate,
                'pickupFromRegister' => $PickupFrom,
                'pickupToRegister'   => $PickupTo,
                'packetSize'         => (int) $order['package_size'] ? $order['package_size'] : $TamLabelPickups,
                'needPrintLablPickup'=> $PrintLabelPickups ? $PrintLabelPickups : $order['print_label'],
                'bultos'             => $order['bultos'],
            );

			// Sender
            if ($payload['sender_id']) {
                $co_sender = new CorreosOficialSender($payload['sender_id']);
                $payload['order_form'] = $co_sender->getFields();
            }

            // Peso
            $payload['order_form']['input_tamanio_paquete'] = $order['package_size'] ? $order['package_size'] : $TamLabelPickups;
            
            $payloads[] = $payload;

		}

		// CALL GENERAR RECOGIDA
		$responseRegistrarRecogida = $APIRouter->registrarRecogida($payloads, 'utilities');

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseRegistrarRecogida);
        exit;
	}

    //Genera HTML con Option para Columna ModProdcut de Datatable Orders
    public function getActiveProductsForDataTableOrders()
    {

        $products = (new CorreosOficialProduct())->getActiveProducts($this->context->shop->id);

        $result = [];

        foreach ($products as $product) {
            $result[] = [
                "id" => $product['id'],
                "name" => $product['name'],
                "max_packages" => $product['max_packages'],
                "codigoProducto" => $product['codigoProducto'],
                "company" => $product['company'],
                "product_type" => $product['product_type']
            ];
        }

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($result);
        exit;
    }

    public function getDataTableSearch($date_from, $date_to)
    {
        $orders = $this->utilities_dao->getOrdersForMassManagement($date_from, $date_to);
        $orders = $this->addExtraPackagesInfo($orders);
        die(json_encode($orders));
    }

    // Rellena la tabla de Reimpresion de Etiquetas con pedidos ya prerregistrados
    public function getShippingsPreregistered($date_from, $date_to)
    {
        $orders = $this->utilities_dao->getShippings($date_from, $date_to);
        $orders = $this->addExtraPackagesInfo($orders);
        die(json_encode($orders));
    }

    //Llama la función del dao para rellenar la tabla de Generación de documentación aduanera
    public function getShippingsCustomsDoc($date_from, $date_to)
    {
        $orders = $this->utilities_dao->getShippingsCustomsDoc($date_from, $date_to);
        $orders = $this->addExtraPackagesInfo($orders);
        die(json_encode($orders));
    }

    //Obtiene etiquetas
    public function getEtiquetasByShippingNumber() {

		$orders     = Normalization::normalizeData('selectedDataReimpresion');
		$label_type = Normalization::normalizeData('selectedTipoEtiquetaReimpresion');
		$label_position = Normalization::normalizeData('selectedPosicionEtiquetaReimpresion');
		$label_format = Normalization::normalizeData('selectedFormatEtiquetaReimpresion');

		foreach ($orders as $order) {
			$APIRouter = new CorreosOficialApiRouter();

			// Sender (No es necesario $order son valores del pedido en la db)
			$sender_id = isset($order['id_sender']) ? $order['id_sender'] : $order['saved_sender'];

			// Product
			$product_id = empty($order['mod_product']) ? $order['id_product'] : $order['mod_product'];

			if ($product_id) {
				$co_product  = new CorreosOficialProduct($product_id);
			}

			$payload[] = array(
				'order_id'       => $order['id_order'],
				'product_id'     => $product_id,
				'sender_id'      => $sender_id,
				'company'        => isset($order['carrier_type']) ? $order['carrier_type'] : $order['company'],
				'product'        => isset($co_product) ? $co_product->getFields() : '',
				'label_type'     => $label_type,
				'label_position' => $label_position,
				'label_format'   => $label_format,
				'reference'      => $order['reference'],
				'exp_number'     => $order['shipping_number'],
                'delivery_mode'  => null,
                'send_email'     => null
			);
		}

		// CALL REIMPRESION ETIQUETA
		$responseImpresionEtiqueta = $APIRouter->impresionEtiqueta($payload, 'utilities');

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseImpresionEtiqueta);
        exit;
	}

    public function mergeLabelArraysIntoOne($labels) {
		$is_multidimensional = false;
	
		foreach ($labels as $label) {
			if (is_array($label)) {
				$is_multidimensional = true;
				break;
			}
		}
	
		if ($is_multidimensional) {
			$flattenedLabels = [];
			foreach ($labels as $labelGroup) {
				if (is_array($labelGroup)) {
					$flattenedLabels = array_merge($flattenedLabels, $labelGroup);
				} else {
					$flattenedLabels[] = $labelGroup;
				}
			}
			return $flattenedLabels;
		} else {
			return $labels;
		}
	}

	
	public function getDocAduanera() {

		$orders = Normalization::normalizeData('selectedDataDocAduanera');
		$optionButton = CorreosOficialHelpers::sanitize_text_field_custom(isset($_REQUEST['optionButton']) ? $_REQUEST['optionButton'] : '');

		foreach ($orders as $order) {
			$APIRouter = new CorreosOficialApiRouter();

            $co_order = new CorreosOficialOrder($order['id_order']);

			$payload[] = array(
				'order_id'      => $order['id_order'],
                'sender_id'     => $co_order->get_id_sender(),
				'adressed_name' => $order['customer_name'],
				'customer_iso'  => $order['customer_country'],
				'company'       => $order['company'],
				'reference'     => $order['reference'],
                'id_shop'       => $order['id_shop'],
                'exp_number'    => $order['shipping_number'],
				'print_option'  => strtoupper($optionButton),
			);
		}

		$responseGetDocAduanera = $APIRouter->getDocAduanera($payload, 'utilities');

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseGetDocAduanera);
        exit;
	}

    // public function getDocAduanera($orders, $optionButton)
    // {

    //     $errors = array();
    //     $files = array();

    //     foreach ($orders as $order => $field) {
    //         $customer_country = $field['customer_country'];
    //         $customer_name = $field['customer_name'];
    //         $exp_number = $field['shipping_number'];
    //         $shipping_numbers = $this->utilities_dao->getShippingNumbersByExp($exp_number);

    //         foreach ($shipping_numbers as $shipping_number => $field2) {
    //             $result_doc_aduanera = $this->correos_soap->documentacionAduaneraOp($optionButton, $field2['shipping_number'], $customer_country, $customer_name);
    //             if ($result_doc_aduanera['codigoRetorno'] == '0') {
    //                 switch ($optionButton) {
    //                     case 'ImprimirCN23Button':
    //                         $prefijo_archivo = 'CN23';
    //                         $fichero = $result_doc_aduanera['xml_retorno']->soapenvBody->RespuestaSolicitudDocumentacionAduaneraCN23CP71->Fichero;
    //                         break;
    //                     case 'ImprimirDUAButton':
    //                         $prefijo_archivo = 'DCAF';
    //                         $fichero = $result_doc_aduanera['xml_retorno']->soapenvBody->RespuestaSolicitudDocumentacionAduanera->Fichero;
    //                         break;
    //                     case 'ImprimirDDPButton':
    //                         $prefijo_archivo = 'DDP';
    //                         $fichero = $result_doc_aduanera['xml_retorno']->soapenvBody->RespuestaSolicitudDocumentacionAduanera->Fichero;
    //                         break;
    //                 }
    //                 $pdf = file_put_contents(get_real_path(MODULE_CORREOS_OFICIAL_PATH) . "/pdftmp/" . $prefijo_archivo . "_" . $field2['shipping_number'] . ".pdf", base64_decode($fichero));
    //                 $files[] = array('filename' => $prefijo_archivo . "_" . $field2['shipping_number'] . ".pdf");
    //             } else {
    //                 $errors[] = array(
    //                     'id_order' => $field['id_order'],
    //                     'reference' => $field['reference'],
    //                     'error' => mb_convert_encoding($result_doc_aduanera['mensajeRetorno'],'UTF-8','ISO-8859-1')
    //                 );
    //             }
    //         }
    //     }
    //     $response = array("files" => $files, "errors" => $errors);
    //     die(json_encode($response));
    // }

    // Borra archivos temporales de la carpeta pdftmp
    public function deleteFiles()
    {
        foreach (glob('../modules/correosoficial/pdftmp/labels*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/CEX_*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/E_*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/CN23*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/DCAF*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/DDP*.*') as $filename) {
            unlink($filename);
        }
        foreach (glob('../modules/correosoficial/pdftmp/manifest*.*') as $filename) {
            unlink($filename);
        }
        return 'ok';
    }

    public function generatePDFManifest($orders)
    {
        // formateamos las líneas de los pedidos dividiéndolas por compañía y por sender
        // para que haya una página en el PDF con cada información
        $client_pages = [];
        // Esta variable es para comprobar que hay más de un sender, de tal modo ponemos el nombre de la tienda en lugar del sender
        $name_store = 0;
        foreach ($orders as $order) {
            $correos_order = CorreosOficialOrders::getCorreosOrder($order['id_order']);
            $correos_packages = CorreosOficialOrders::getCorreosPackages($order['id_order'], null);
            $order_ps = new Order((int)$order['id_order']);
            $delivery_address = new Address($order_ps->id_address_delivery);

            $sender = CorreosOficialSenders::getSenderById($correos_order['id_sender']);
            $product = CorreosOficialCarrier::getCarrierByProductId($correos_order['id_product']);

            // Creamos una key con company para agruparlos
            $key = $order['company'];
            $sender_customer_code = ($key == 'Correos') ? $sender['correos_code'] : $sender['cex_code'];
			$id_sender = $correos_order['id_sender'];

            if (!isset($client_pages[$key])) {
                $client_pages[$key] = [
                    'name' => $sender['sender_name'],
                    'client_code' => $sender_customer_code,
                    'id_sender' => $correos_order['id_sender'],
                    'company' => $order['company'],
                    'orders' => []
                ];
            } else {
                // Comprobamos que haya más de un sender
                if ($id_sender !== $client_pages[$key]['id_sender']) {
                    $name_store = 1;
                }
            }

            $client_pages[$key]['orders'][$order['id_order']] = $order;

            //Añadimos los bultos
            $client_pages[$key]['orders'][$order['id_order']]['bultos'] = $correos_order['bultos'];

            // Agrupamos los paquetes del pedido para tener el los total KGs y los Shipping numbers agrupados
            $client_pages[$key]['orders'][$order['id_order']]['total_weight'] = 0;
            $shipping_numbers = [];
            foreach ($correos_packages as $package) {
                $shipping_numbers[] = $package['shipping_number'];
                $client_pages[$key]['orders'][$order['id_order']]['total_weight'] += $package['weight'];
            }

            // shipping numbers largos de saved orders separados por comas
            $client_pages[$key]['orders'][$order['id_order']]['shipping_numbers'] = implode(',', $shipping_numbers);

            // shipping number corto, en saved_orders es el exp_number
            $client_pages[$key]['orders'][$order['id_order']]['exp_number'] = $order['shipping_number'];

            // generamos la dirección añadiendo el CP + el iso code del país
            $client_pages[$key]['orders'][$order['id_order']]['address'] = $delivery_address->address1.' '.$delivery_address->address2.' '.$delivery_address->city.' - '.$delivery_address->postcode.' '.  Country::getIsoById($delivery_address->id_country);

            // Añadimos el total de reembolso y el total del seguro en caso de tener
            $client_pages[$key]['orders'][$order['id_order']]['insurance_value'] = $correos_order['added_values_insurance_value'];
            $client_pages[$key]['orders'][$order['id_order']]['cash_on_delivery_value'] = $correos_order['added_values_cash_on_delivery_value'];

            // Creamos la información para el total por productos dentro de cada agrupación
            if (!isset($client_pages[$key]['total_products'][$correos_order['id_product']])) {

                //totales por producto
                $client_pages[$key]['total_products'][$correos_order['id_product']] = [
                    'product' => $product['name'],
                    'total_bultos' => 0,
                    'total_weight' => 0,
                    'total_insurance' => 0,
                    'total_cash_on_delivery_value' => 0
                ];
            }

            //totales por página
            if (!isset($client_pages[$key]['total_page'])) {
                $client_pages[$key]['total_page'] = [
                    'total_bultos_page' => 0,
                    'total_weight_page' => 0,
                    'total_insurance_page' => 0,
                    'total_cash_on_delivery_value_page' => 0
                ];
            }
            // Añadimos los totales a cada producto
            $client_pages[$key]['total_products'][$correos_order['id_product']]['total_bultos'] += (int)$correos_order['bultos'];
            $client_pages[$key]['total_products'][$correos_order['id_product']]['total_weight'] += floatval($client_pages[$key]['orders'][$order['id_order']]['total_weight']);
            $client_pages[$key]['total_products'][$correos_order['id_product']]['total_insurance'] += floatval($correos_order['added_values_insurance_value']);
            $client_pages[$key]['total_products'][$correos_order['id_product']]['total_cash_on_delivery_value'] += floatval($correos_order['added_values_cash_on_delivery_value']);

            // Añadimos los totales a la página
            $client_pages[$key]['total_page']['total_bultos_page'] += (int)$correos_order['bultos'];
            $client_pages[$key]['total_page']['total_weight_page'] += floatval($client_pages[$key]['orders'][$order['id_order']]['total_weight']);
            $client_pages[$key]['total_page']['total_insurance_page'] += floatval($correos_order['added_values_insurance_value']);
            $client_pages[$key]['total_page']['total_cash_on_delivery_value_page'] += floatval($correos_order['added_values_cash_on_delivery_value']);
        }

        // cambiamos el nombre al nombre de la tienda en caso de que haya más de 1 sender
        if ($name_store == 1) {
            foreach ($client_pages as $key => $page) {
                $client_pages[$key]['name'] = Configuration::get('PS_SHOP_NAME');
                $client_pages[$key]['client_code'] = '';
            }
        }

        $pdf = new PDFMerger();
        $tempFolder = get_real_path(MODULE_CORREOS_OFICIAL_PATH) . "/pdftmp";
        $pdfOutputFile = $tempFolder . "/" . uniqid('manifest_') . '.pdf';

        $pdf_generated = $pdf->createManifest($pdfOutputFile, $client_pages);

        // si se ha generado correctamente el pdf actualizamos la manifest_date para cada pedido seleccionado
        if ($pdf_generated instanceof PDF_MC_Table) {
            foreach ($orders as $order) {
                CorreosOficialOrders::updateOrderManifestDate($order['id_order']);
            }
        }

        $pdf_generated->Output('F', $pdfOutputFile);

        die($pdfOutputFile);

    }

    private function addExtraPackagesInfo($expeditions)
    {
        $i = 0;
        foreach ($expeditions as $expedition => $row) {
            if ($row['shipping_number'] != "") {
                if ($row['bultos'] > 1) {
                    $expeditions[$i]['first_shipping_number'] = $expeditions[$i]['first_shipping_number'] . " (" . $row['bultos'] . ")";
                }
            }
            $i++;
        }
        return $expeditions;
    }

    public function changeOrderStatus($id_order) {
		if($this->utilities_dao->readSettings('ShowShippingStatusProcess')->value == 'on') {
			$config_status = $this->utilities_dao->readSettings('ShipmentPreregistered');
			CorreosOficialUtils::changeOrderStatus($id_order, $config_status->value);
		}
	}

    private function getDimensionsByType($available_carrier_d, $activateDimensionsByDefault) {
		return [
			'large' => ($available_carrier_d == 1 && $activateDimensionsByDefault == true) ?
			(int)CorreosOficialConfigDao::getConfigValue('DimensionsByDefaultLarge') : 0,
			'height' => ($available_carrier_d == 1 && $activateDimensionsByDefault == true) ?
			(int)CorreosOficialConfigDao::getConfigValue('DimensionsByDefaultHeight') : 0,
			'width' => ($available_carrier_d == 1 && $activateDimensionsByDefault == true) ?
			(int)CorreosOficialConfigDao::getConfigValue('DimensionsByDefaultWidth') : 0,
		];
	}

}


