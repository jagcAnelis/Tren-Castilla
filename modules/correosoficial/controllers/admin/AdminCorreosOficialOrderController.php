<?php


if (!defined('_PS_VERSION_')) {
    exit;
}
use CorreosOficial\Classes\CorreosOficialApiRouter;
use CorreosOficial\Models\CorreosOficialSgaOrdersLog;

require_once dirname(__FILE__) . '/../../classes/CorreosOficialSenders.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialReturnsMail.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialOrders.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialOrder.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialShippingNumber.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialCheckout.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Cex/CexRest.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Correos/CorreosSoap.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Correos/CorreosRest.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialUtilitiesDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/config.inc.php';
require_once dirname(__FILE__) . '/../../vendor/pdfmerger.php';

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/Normalization.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/NeedCustoms.php';

class AdminCorreosOficialOrderController extends ModuleAdminController
{
    public $module;
    public $context;

    public $db;
    public $correos_soap;
    public $correos_rest;
    public $cex_rest;
    public $horaActual;
    public $statusProcessActive;
    public $utilities_dao;
    public $order;

    public function __construct()
    {
        parent::__construct();
        $this->context = Context::getContext();
        $this->module = Module::getInstanceByName('correosoficial');

        $this->utilities_dao = new CorreosOficialUtilitiesDao();
        $this->correos_soap = new CorreosSoap();
        $this->correos_rest = new CorreosRest();
        $this->cex_rest = new CexRest();
        $this->horaActual = date('Y-m-d H:i:s', time());
        $id_order = Normalization::normalizeData('id_order');
        $this->order = new Order($id_order);

        $this->statusProcessActive = $this->utilities_dao->readSettings('ShowShippingStatusProcess', false, $this->order->id_shop)->value;

        switch (Tools::getValue('action')) {
            case 'getSenderById':
                $sender_id = Normalization::normalizeData('sender_id');
                $sender = CorreosOficialSenders::getSendersWithCodesById($sender_id);
                die(json_encode($sender));
                break;
            case 'getOrderStatus':
                $this->getOrderStatus();
                break;
            case 'getOrderLogs':
                $this->getOrderLogs();
                break;
            case 'getSGAOrderStatus': 
                $order_status = $this->getSGAOrderStatus($id_order);
                die(json_encode($order_status));
                break;  
            case 'printLabel':
                $this->getEtiquetasByExpNumber();
                break;
            case 'printLabelReturn':
                $this->getEtiquetasByExpNumber();
                break;
            case 'getCustomsDoc':
				$this->getDocAduanera();
				break;
            case 'deleteFiles':
                CorreosOficialUtils::deleteFiles();
                break;
            case 'generateOrder':
                $this->generateOrder();
				break;
            case 'cancelOrder':
                $this->cancelOrder('order');
                break;
            case 'cancelReturn':
                $this->cancelOrder('return');
                break;
            case 'generatePickup':
                $this->generatePickup();
                break;
            case 'cancelPickup':
                $this->cancelPickup();
                break;
            case 'generateReturn':
                $this->generateReturn();
                break;
            case 'sendEmail':
                $this->getEtiquetasByExpNumber();
                break;
            case 'RequireCustom':
                $cp_source = Normalization::normalizeData('cp_source');
                $cp_dest = Normalization::normalizeData('cp_dest');
                $country_source = Normalization::normalizeData('country_source');
                $country_dest = Normalization::normalizeData('country_dest');
                $result['require_custom'] = NeedCustoms::isCustomsRequired($cp_source, $cp_dest, $country_source, $country_dest);
                die(json_encode($result));
                break;             
            default:
                throw new \Exception ('ERROR 19050: No se ha indicado un action');
        }
    }

    public function generateReturn()
    {
        $APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //
        $info_bulto_raw = isset($_REQUEST['info_bultos']) ? stripslashes($_REQUEST['info_bultos']) : '[]';

		$payload = array(
			'order_id'            => Normalization::normalizeData('order_id'),
			'order_reference'     => Normalization::normalizeData('order_reference'),
			'product_id'          => Normalization::normalizeData('id_product'),
			'sender_id'           => Normalization::normalizeData('id_sender'),
			'company'             => Normalization::normalizeData('company'),
			'delivery_mode'       => Normalization::normalizeData('delivery_mode', 'no_uppercase'),
			'needPickup'          => Normalization::normalizeData('needPickup'),
			'order_form'          => Normalization::normalizeData('order_form'),
			'info_bulto'          => json_decode($info_bulto_raw, true),
            'pickupDateRegister'  => Normalization::normalizeData('pickupDateRegister'),
            'pickupFromRegister'  => Normalization::normalizeData('pickupFromRegister'),
            'pickupToRegister'    => Normalization::normalizeData('pickupToRegister'),
		);

		$generateReturnResponse = $APIRouter->generateReturn($payload);
		
        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($generateReturnResponse);
        exit;

    }

    public function generateOrder() {

		$APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //
		$info_bulto_raw = isset($_REQUEST['info_bultos']) ? stripslashes($_REQUEST['info_bultos']) : '[]';

		$payload = array(
			'order_id'            => Normalization::normalizeData('id_order'),
			'product_id'          => Normalization::normalizeData('id_product'),
			'sender_id'           => Normalization::normalizeData('id_sender'),
			'company'             => Normalization::normalizeData('company'),
			'delivery_mode'       => Normalization::normalizeData('delivery_mode', 'no_uppercase'),
			'needPickup'          => Normalization::normalizeData('needPickup'),
			'pickupDateRegister'  => Normalization::normalizeData('pickupDateRegister'),
			'pickupFromRegister'  => Normalization::normalizeData('pickupFromRegister'),
			'pickupToRegister'    => Normalization::normalizeData('pickupToRegister'),
			'needPrintLablPickup' => Normalization::normalizeData('needPrintLablPickup'),
			'packetSize'          => Normalization::normalizeData('packetSize'),
			'order_form'          => Normalization::normalizeData('order_form'),
			'info_bulto'          => json_decode($info_bulto_raw, true),
			'source_channel'      => 'PRS',
			'added_values'        => array(
				'cash_on_delivery'       => Normalization::normalizeData('added_values_cash_on_delivery'),
				'insurance'              => Normalization::normalizeData('added_values_insurance'),
				'partial_delivery'       => Normalization::normalizeData('added_values_partial_delivery'),
				'delivery_saturday'      => Normalization::normalizeData('added_values_delivery_saturday'),
				'cash_on_delivery_iban'  => Normalization::normalizeData('added_values_cash_on_delivery_iban'),
				'cash_on_delivery_value' => Normalization::normalizeData('added_values_cash_on_delivery_value'),
				'insurance_value'        => Normalization::normalizeData('added_values_insurance_value'),
			),
			'request_data'   => Tools::getValue('request_data'),
			'reference_code' => Tools::getValue('reference_code'),
		);

		// CALL PRE-REGISTRO
		$responsePreRegistro = $APIRouter->registrarEnvio($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responsePreRegistro);
        exit;

	}

    /** FUNCIÓN PARA CANCELAR PEDIDOS Y DEVOLUCIONES
     * params: $type -> tipo 'order' cancela pedido
     *               -> tipo 'return' cancela devolución
     */
    public function cancelOrder($type)
    {
        $APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //
		$payload = array(
			'order_id'             => Normalization::normalizeData('id_order'),
			'carrier_id'           => Normalization::normalizeData('id_carrier'),
			'sender_id'            => Normalization::normalizeData('id_sender'),
			'company'              => Normalization::normalizeData('company'),
			'expedition_number'    => Normalization::normalizeData('expedition_number'),
			'pickup_number_return' => Normalization::normalizeData('pickup_number_return'),
			'lang'                 => Normalization::normalizeData('lang'),
			'type'                 => $type,
		);

		// CALL CANCELAR ENVIO
		$responseCancelarEnvio = $APIRouter->cancelarEnvio($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseCancelarEnvio);
        exit;

    }

    public function generatePickup()
    {
        $APIRouter = new CorreosOficialApiRouter();
		
		// La recogida solo se puede realizar con Correos
		if (Normalization::normalizeData('company') != 'Correos') {
			return;
		}

		$payload = array(
			'order_id'            => Normalization::normalizeData('id_order'),
			'sender_id'           => Normalization::normalizeData('id_sender'),
            'product_id'          => Normalization::normalizeData('id_product'),
			'company'             => Normalization::normalizeData('company'),
			'bultos'              => Normalization::normalizeData('bultos'),
			'pickupDateRegister'  => Normalization::normalizeData('pickup_date'),
			'pickupFromRegister'  => Normalization::normalizeData('sender_from_time'),
			'pickupToRegister'    => Normalization::normalizeData('sender_to_time'),
			'needPrintLablPickup' => Normalization::normalizeData('print_label') == 0 ? 'N' : 'S',
			'packetSize'          => Normalization::normalizeData('package_type'),
			'producto'            => Normalization::normalizeData('producto'),
			'mode_pickup'         => Normalization::normalizeData('mode_pickup'),
			'order_form'          => array(
				'input_tamanio_paquete' => Normalization::normalizeData('package_type'),
				'order_reference'       => Normalization::normalizeData('order_reference'),
				'sender_address'        => Normalization::normalizeData('sender_address'),
				'sender_city'           => Normalization::normalizeData('sender_city'),
				'sender_cp'             => Normalization::normalizeData('sender_cp'),
				'sender_name'           => Normalization::normalizeData('sender_name'),
				'sender_contact'        => Normalization::normalizeData('sender_contact'),
				'sender_phone'          => Normalization::normalizeData('sender_phone'),
				'sender_email'          => Normalization::normalizeData('sender_email', 'email'),
				'sender_nif_cif'        => Normalization::normalizeData('sender_nif_cif'),
				'sender_country'        => Normalization::normalizeData('sender_country'),
			),
		);

		// CALL GENERAR RECOGIDA
		$responseRegistrarRecogida = $APIRouter->registrarRecogida($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseRegistrarRecogida);
        exit;

    }

    public function cancelPickup()
    {

		$APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //
		$payload = array(
			'order_id'             => Normalization::normalizeData('order_id'),
			'sender_id'            => Normalization::normalizeData('sender_id'),
			'pickup_number'        => Normalization::normalizeData('pickup_number'),
			'pickup_number_return' => Normalization::normalizeData('pickup_number_return'),
			'mode_pickup'          => Normalization::normalizeData('mode_pickup'),
			'company'              => Normalization::normalizeData('company'),
			'lang'                 => Normalization::normalizeData('lang'),
		);

		$responseCancelPickup = $APIRouter->cancelarRecogida($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseCancelPickup);
        exit;

    }

    //Obtiene etiquetas
	public function getEtiquetasByExpNumber() {
		$APIRouter = new CorreosOficialApiRouter();

		
		// codigo de cada bulto (1 - 10), solo para el envio de email.
		$returns_code = array();

		for ($i = 1; $i < 11; $i++) {
			$returns_code[] = Normalization::normalizeData('return_code_' . $i);
		}

		// PAYLOAD ------------------------------------------------------------------------------------------- //

		$payload = array(
			'order_id'               => Normalization::normalizeData('order_id'),
			'company'                => Normalization::normalizeData('company'),
			'exp_number'             => Normalization::normalizeData('exp_number'),
			'product_id'             => Normalization::normalizeData('product_id'),
			'sender_id'              => Normalization::normalizeData('sender_id'),
			'label_type'             => Normalization::normalizeData('selectedTipoEtiquetaReimpresion'),
			'label_format'           => Normalization::normalizeData('selectedFormatEtiquetaReimpresion'),
			'label_position'         => Normalization::normalizeData('selectedPosicionEtiquetaReimpresion'),
			'delivery_mode'          => Normalization::normalizeData('delivery_mode'),
			'send_email'             => Normalization::normalizeData('send_email'),
			'order_form'             => Normalization::normalizeData('order_form'),
			'returns_code'           => $returns_code,
            'pickupDateRegister'     => Normalization::normalizeData('pickupDateRegister'),
            'pickupFromRegister'     => Normalization::normalizeData('pickupFromRegister'),
            'pickupToRegister'       => Normalization::normalizeData('pickupToRegister'),
		);

		$responseImpresionEtiqueta = $APIRouter->impresionEtiqueta($payload);
		
		// SOLO ENVIO EMAIL
		if ($payload['send_email']) {

			$email = new CorreosOficialReturnsMail();

			$result_email = $email->sendEmail($responseImpresionEtiqueta);

			if ($result_email) {
				$responseImpresionEtiqueta['mensajeRetorno'] = $this->module->l('An email was sended to the customer with details of the return', 'admincorreosoficialordercontroller');
				$responseImpresionEtiqueta['codigoRetorno']  = 200;
			} else {
				$responseImpresionEtiqueta['mensajeRetorno'] = $this->module->l('Can not send returns email to your customer. Please, print the label and CN23 documents and send an email to your customer', 'admincorreosoficialordercontroller');
                $responseImpresionEtiqueta['codigoRetorno']  = 500;
			}

		}

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseImpresionEtiqueta);
        exit;

	}

	public function getDocAduanera() {
		$APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //

		$payload = array(
			'order_id' 	       => Normalization::normalizeData('order_id'),
			'sender_id'        => Normalization::normalizeData('sender_id'),
			'adressed_name'    => Normalization::normalizeData('adressed_name'),
			'customer_country' => Normalization::normalizeData('customer_country'),
			'customer_iso'     => Normalization::normalizeData('customer_iso'),
			'company'          => Normalization::normalizeData('company'),
			'exp_number'       => Normalization::normalizeData('exp_number'),
			'postal_code'      => Normalization::normalizeData('postal_code'),
			'print_option'     => Normalization::normalizeData('optionButton'),
			'type'             => Normalization::normalizeData('type', 'no_uppercase')
		);

		$responseGetDocAduanera = $APIRouter->getDocAduanera($payload);

		// RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseGetDocAduanera);
        exit;
	}

    public function getOrderStatus()
    {

		$APIRouter = new CorreosOficialApiRouter();

		// PAYLOAD ------------------------------------------------------------------------------------------- //

		$payload = array(
			'order_id'  => Normalization::normalizeData('order_id'),
            'id_shop'   => (int) Context::getContext()->shop->id,
			'sender_id' => Normalization::normalizeData('sender_id'),
			'company'   => Normalization::normalizeData('company')
		);

		$responseGetOrderStatus = $APIRouter->getOrderStatus($payload);

        // RETURN
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($responseGetOrderStatus);
        exit;
		
    }

    public function getSGAOrderStatus($idOrder) {
        
        $order = new Order($idOrder);

        // Inicializa el array de estado
        $last_status = [];
    
        if ($order) {
            $trackingNumber = $order->getWsShippingNumber();
            $ps_dao = new CorreosOficialDAO();

            $company = $ps_dao->getCompanyByIdCarrier($order->id_carrier);

            // Verifica si hay un número de seguimiento y si se obtuvieron estados
            if ($trackingNumber) {
                
                if ($company == 'Correos') {

                    $orderUpdatedStatus = $this->correos_rest->getOrderStatus($trackingNumber, true);
                    
                    if($orderUpdatedStatus == null) {
                        return $last_status;
                    }

                    foreach ($orderUpdatedStatus as $status) {
                        foreach ($status->eventos as $event) {
                            $last_status[] = array(
                                'codEnvio' => $trackingNumber,
                                'codProducto' => $company,
                                'desTextoResumen' => $event->desTextoResumen,
                                'fecEvento' => $event->fecEvento,
                                'horEvento' => $event->horEvento,
                                'unidad' => $event->unidad ?? ''
                            );
                        }
                    }
                } else if ($company == 'CEX') {
                    $orderUpdatedStatus = $this->cex_rest->TrackingCEXK8s($trackingNumber, false);

                    if($orderUpdatedStatus == null) {
                        return $last_status;
                    }

                    foreach ($orderUpdatedStatus->estadoEnvios as $status) {
                        $cex_hour[0] = substr($status->horaEstado, 0, 2);
                        $cex_hour[1] = substr($status->horaEstado, 2, 2);
                        $cex_hour[2] = substr($status->horaEstado, 4, 2);
    
                        $last_status[] = array(
                            'codEnvio' => $trackingNumber,
                            'codProducto' => $company,
                            'desTextoResumen' => $status->descEstado,
                            'fecEvento' => $status->fechaEstado,
                            'horEvento' => $cex_hour[0] . ':' . $cex_hour[1] . ':' . $cex_hour[2],
                            'unidad' => ''
                        );
                    }
                }
            }
    
            // Si no se encontraron eventos, agrega el estado "En espera de datos"
            if (empty($last_status)) {
                $last_status[] = array(
                    'codEnvio' => '',
                    'codProducto' => '',
                    'desTextoResumen' => 'En espera de datos',
                    'fecEvento' => '',
                    'horEvento' => '',
                    'unidad' => '',
                );
            }
    
            return $last_status;
        }
    }

    public function getOrderLogs() {
        $ordersLog = new CorreosOficialSgaOrdersLog();
        $ordersLog->order_id = Normalization::normalizeData('order_id');
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode($ordersLog->getLogsByIdOrder());
        exit;
    }
    
    public function getCN23ToEmail($order_id, $iso_code) {
		/* Se consigue ruta del CN23 */
        $url = _PS_BASE_URL_ . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_) . '/index.php?controller=AdminCorreosOficialOrder&ajax=true&action=getCustomsDoc&exp_number=' . $order_id . '&type=return&customer_country=' . $iso_code . '&optionButton=ImprimirCN23Button2';
        $json =  file_get_contents($url);
		$result = json_decode($json);

		if (empty($result->errors[0])) {
			$filename = $result->files[0];
			$path = _PS_MODULE_DIR_ . '/correosoficial/pdftmp/' . $filename;

			/**
			 * 
			 * Lectura del fichero de CN23 de devolución 
			 */
			$handle = fopen($path, 'rb');
			$contents = fread($handle, filesize($path));
			fclose($handle);

			// CN23 codificado en base64
			return base64_encode($contents);
		}
		return null;
	}

    public static function getCustomsDesc($bultos)
    {

        $customs_desc_array = array();
        $returned_customs_desc_array = array();
        $units = array(" €", " Kg", " Unid.");

        for ($i = 1; $i <= $bultos; $i++) {
            $n = 0;

            if (!isset($_POST['order_form']['customs_desc[' . $i])) {
                return;
            }

            foreach ($_POST['order_form']['customs_desc[' . $i] as $customs_desc) {

                $customs_desc = str_replace($units, "", $customs_desc);
                $customs_desc = rtrim($customs_desc, " • ");
                $customs_desc_array[$i][$n + 1] = $customs_desc;
                $n++;
            }

            foreach ($customs_desc_array as $customs_desc) {
                $h = 0;

                foreach ($customs_desc as $cd) {

                    // Informamos solo las descripciones necesarias.
                    if ($h < count($customs_desc_array[$i])) {

                        $elements = explode(" • ", $cd);

                        $len_ntarifario = strlen($elements[0]);

                        if ($len_ntarifario == 6 || $len_ntarifario == 8 || $len_ntarifario == 10) {
                            $returned_customs_desc_array[$i][$h]['numero_tarifario'] = $elements[0];
                            $returned_customs_desc_array[$i][$h]['descripcion_aduanera'] = $elements[1];
                        } else {
                            $returned_customs_desc_array[$i][$h]['numero_tarifario'] = '';
                            $returned_customs_desc_array[$i][$h]['descripcion_aduanera'] = $elements[0];
                        }

                        $returned_customs_desc_array[$i][$h]['valor_neto'] = $elements[2] * 100;
                        $returned_customs_desc_array[$i][$h]['weight'] = $elements[3] * 1000;
                        $returned_customs_desc_array[$i][$h]['unidades'] = $elements[4];
                        $h++;
                    }
                }
            }
        }

        return $returned_customs_desc_array;
    }

	public function getStatus($search) {
		if($this->statusProcessActive == 'on') {
			return $this->utilities_dao->readSettings($search, false, $this->order->id_shop)->value;
		}
		return false;
	}

}
