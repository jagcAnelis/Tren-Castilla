<?php
namespace CorreosOficial\Classes;

use PDFMerger;
use NeedCustoms;
use OrderHistory;
use Configuration;
use OrderCarrier;

use CorreosOficial\Models\CorreosOficialOrder;
use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialSender;
use CorreosOficial\Models\CorreosOficialReturn;
use CorreosOficial\Models\CorreosOficialProduct;
use CorreosOficial\Models\CorreosOficialRequest;
use CorreosOficial\Models\CorreosOficialSavedOrder;
use CorreosOficial\Models\CorreosOficialSavedReturn;
use CorreosOficial\Classes\Legacy\CorreosOficialSoap;
use CorreosOficial\Classes\Legacy\CorreosOficialRest;
use CorreosOficial\Classes\Legacy\CorreosOficialCEXRest;
use CorreosOficial\Classes\Legacy\CorreosOficialSGARest;
use CorreosOficial\Models\CorreosOficialSgaOrdersStatus;
use PrestaShop\PrestaShop\Adapter\Entity\Address;
use PrestaShop\PrestaShop\Adapter\Entity\Context;
use PrestaShop\PrestaShop\Adapter\Entity\Country;
use PrestaShop\PrestaShop\Adapter\Entity\Message;
use PrestaShop\PrestaShop\Adapter\Entity\Module;
use PrestaShop\PrestaShop\Adapter\Entity\Order;
use Validate;

define('API_P3', 'P3');
define('API_LEGACY', 'LEGACY');
define('API_CEX', 'CEX');

class CorreosOficialApiRouter {

	protected $module;
	protected $outputApi;
	protected $accountNotFound;

	public function __construct() {

        $this->module  = Module::getInstanceByName('correosoficial');

		$this->outputApi = API_P3;

		$this->accountNotFound = array(
			'codigoRetorno'  => 1,
			'mensajeRetorno' => $this->module->l('The sender does not have a valid account for this product', 'correosoficialapirouter'),
		);

	}

	/**
	 * Obtenemos API de salida según contrato
	 */
	public function checkOutputApi( &$payload ) {

		$co_sender = null;

		// Si no viene el id del remitente, obtenemos el remitente por defecto
		if ( isset($payload['sender_id']) && !empty($payload['sender_id']) ) {
			$co_sender = new CorreosOficialSender($payload['sender_id']);
		} else {
			$co_sender = (new CorreosOficialSender())::get_default_sender($payload['id_shop']);
		}

		// Sobreescribimos el company según el id del producto que viene en el payload y no es return
		if ( isset($payload['product_id']) && isset($payload['delivery_mode']) && strtolower($payload['delivery_mode']) != 'return') {
			$co_product = new CorreosOficialProduct($payload['product_id']);
			$payload['company'] = $co_product->get_company();
		}

		// Si viene desde el checkout utilizamos el primer remitente que permita realizar la busqueda por oficina/citypq/paq punto (CEX/CORREOS)
		if (isset($payload['checkout']) && $payload['checkout']) {
			$co_sender = CorreosOficialSender::get_first_sender_by_company($payload['company'], $payload['id_shop']);

		}
		
		switch ($payload['company']) {
			case 'Correos':
				$correos_code = $co_sender->get_correos_code();
				if ($correos_code) {
					// Añadimos al payload contratos correos
					$payload['client'] = $correos_code;

					if (isset($correos_code['CorreosClientID']) && $correos_code['CorreosClientID'] != 'n/a') {
						$this->outputApi = API_P3;
					} else {
						$this->outputApi = API_LEGACY;
					}
				}else{
					return false;
				}

				break;

			case 'CEX':
				$cex_code = $co_sender->get_cex_code();
				if ($cex_code) {
					// Añadimos al payload contratos cex
					$payload['client'] = $cex_code;

					$this->outputApi = API_CEX;
				}else{
					return false;
				}

				break;
		}

		return $this->outputApi;
	}

	/* *********************************************************************************************************
	* REGISTRAR ENVÍO
	********************************************************************************************************* */

	public function registrarEnvio( $payload, $origin = 'order' ) {
		// Indexar el payload si viene de la página de pedido
		$payloads = $origin == 'order' ? array( $payload ) : $payload;

		// Resultados procesados
		$results = array();

		// Iterar payloads de pedidos
		foreach ($payloads as $payload) {

			// Comprobar Api de salida
			if ($this->checkOutputApi($payload)) {

				// Instanciar los modelos necesarios
				$co_sender = new CorreosOficialSender($payload['sender_id']);
				$co_product = new CorreosOficialProduct($payload['product_id']);
				$ps_order = new Order($payload['order_id']);

				// Comprobamos si tenemos nota del cliente
				$messages = Message::getMessagesByOrderId($payload['order_id']);
				$payload['order_form']['observations'] = $messages[0]['message'] ?? '';

				// Agregar, transformar o reindexar campos
				$payload['id_order'] = $ps_order->id;
				$payload['product'] = $co_product->getFields();
				$payload['company'] = $co_product->get_company();
				$payload['bultos'] = $payload['order_form']['correos-num-parcels'];
				$payload['require_customs_doc'] = NeedCustoms::isCustomsRequired(
					$co_sender->get_sender_cp(),
					$payload['order_form']['customer_cp'],
					$co_sender->get_sender_iso_code_pais(),
					$payload['order_form']['customer_country']
				);

				// Obtener todas las descripciones aduaneras de los bultos e indexarlas en payload
				$this->setCustomsDescArray($payload, $origin, $ps_order);

				/* *********************************************************************************************************
				* REGLAS DE NEGOCIO COMUNES
				********************************************************************************************************* */

				// Dimensiones
				foreach ($payload['info_bulto'] as $key => $bulto) {
					if (( new CorreosOficialConfig )->getValueByName('ActivateDimensionsByDefault') == 'on') {
						$payload['info_bulto'][$key] = array_merge($payload['info_bulto'][$key], array(
							'height' => empty($bulto['height']) ? ( new CorreosOficialConfig )->getValueByName('DimensionsByDefaultHeight') : $bulto['height'],
							'width' => empty($bulto['width']) ? ( new CorreosOficialConfig )->getValueByName('DimensionsByDefaultWidth') : $bulto['width'],
							'large' => empty($bulto['large']) ? ( new CorreosOficialConfig )->getValueByName('DimensionsByDefaultLarge') : $bulto['large'],
						));
					}

				}

				// Se usa para recogidas
				$payload['pickup_address_data'] = array(
					'province'        => str_split( $co_sender->get_sender_cp(), 2 )[0],
					'contactName'     => $co_sender->get_sender_name(),
					'lastNameContact' => !empty($co_sender->get_sender_contact()) ? $co_sender->get_sender_contact() : '-',
				);

				// Customer Real DNI/NIF (PARECE QUE NO APLICA EN PS)

				// Enrutador de llamadas y resultado
				switch ($this->outputApi) {
					case API_P3:
						$result = ( new CorreosOficialRest() )->registrarEnvio($payload, $origin);
						break;
					case API_LEGACY:
						$result = ( new CorreosOficialSoap() )->registrarEnvio($payload, $origin);
						break;
					case API_CEX:
						$result = ( new CorreosOficialCEXRest() )->registrarEnvio($payload);
						break;
					default:
						return false;
				}

				// 	/* *********************************************************************************************************
				// 	* RESULTADO KO
				// 	********************************************************************************************************* */

				if($origin != 'order' && isset($result[0]) && $result[0]['codigoRetorno'] > 0) {
					foreach($result as $subresult){
						$results[] = $subresult;
					}
					continue;
				}else{
					$this->normalizedErrorReturn($result);
				}

				// 	/* *********************************************************************************************************
				// 	* RESULTADO OK
				// 	********************************************************************************************************* */

				// Crear order en CorreosOficial
				$co_order = new CorreosOficialOrder($ps_order->id);
				$co_order->set_id_order($ps_order->id);
				$co_order->set_id_sender($co_sender->get_id());
				$co_order->set_reference($payload['order_form']['order_reference']);
				$co_order->set_shipping_number($result['exp_number']);
				$co_order->set_carrier_type($co_product->get_company());
				$co_order->set_date_add(gmdate('Y-m-d H:i:s'));
				$co_order->set_id_product($co_product->get_id());
				$co_order->set_id_carrier($ps_order->id_carrier);
				$co_order->set_bultos($payload['bultos']);
				$co_order->set_last_status('Prerregistrado');
				$co_order->set_status('Grabado');
				$co_order->set_updated_at(gmdate('Y-m-d H:i:s'));
				$co_order->set_require_customs_doc($payload['require_customs_doc']);
				$co_order->set_AT_code($payload['order_form']['AT_code']);
				$co_order->set_added_values_cash_on_delivery($payload['added_values']['cash_on_delivery'] == 'true' ? 1 : 0);
				$co_order->set_added_values_insurance($payload['added_values']['insurance'] == 'true' ? 1 : 0);
				$co_order->set_added_values_partial_delivery($payload['added_values']['partial_delivery'] == 'true' ? 1 : 0);
				$co_order->set_added_values_delivery_saturday($payload['added_values']['delivery_saturday'] == 'true' ? 1 : 0);
				$co_order->set_added_values_cash_on_delivery_iban($payload['added_values']['cash_on_delivery'] == 'true' ? $payload['added_values']['cash_on_delivery_iban'] : null);
				$co_order->set_added_values_cash_on_delivery_value($payload['added_values']['cash_on_delivery'] == 'true' ? $payload['added_values']['cash_on_delivery_value'] : null);
				$co_order->set_added_values_insurance_value($payload['added_values']['insurance'] == 'true' ? $payload['added_values']['insurance_value'] : null);
				$co_order->add();

				// Crear bultos
				$bultos_reg = array();
				foreach ($result['bultos'] as $bulto) {
					$infoBulto = $payload['info_bulto'][$bulto['numBulto']];
					$co_saved_order = new CorreosOficialSavedOrder();
					$co_saved_order->set_id_order($payload['order_id']);
					$co_saved_order->set_shipping_number($bulto['shipping_number']);
					$co_saved_order->set_exp_number($result['exp_number']);
					$co_saved_order->set_height($infoBulto['height']);
					$co_saved_order->set_width($infoBulto['width']);
					$co_saved_order->set_large($infoBulto['large']);
					$co_saved_order->set_weight(!empty($infoBulto['weight']) ? $infoBulto['weight'] : ( new CorreosOficialConfig )->getValueByName('WeightByDefault'));
					$co_saved_order->set_reference($infoBulto['reference']);
					$co_saved_order->set_observations($infoBulto['observations']);
					$co_saved_order->add();

					// Info de bultos para el front
					$bultos_reg[] = array(
						'package_number' => $bulto['numBulto'],
						'shipping_number' => $bulto['shipping_number'],
					);
				}

				// add numero seguimiento a ps_order_carrier
				$ps_order = new Order($payload['order_id']);
				$ps_order_carrier = new OrderCarrier($ps_order->getIdOrderCarrier());

				$ps_order_carrier->tracking_number = pSQL($result['bultos'][0]['shipping_number']);
				$ps_order_carrier->update();
				
				// Recogidas
				$co_order_pickup = new CorreosOficialOrder($ps_order->id);
				if (isset($result['pickup']['codRecogida'])) {

					if ($payload['company'] == 'Correos') {
						$packetSize = intval($payload['packetSize']);
						$needPrintLablPickup = $payload['needPrintLablPickup'];
					} else {
						$packetSize = 0;
						$needPrintLablPickup = 'N';
					}

					$co_order_pickup->set_pickup_number(mb_convert_encoding($result['pickup']['codRecogida'], 'UTF-8'));
					$co_order_pickup->set_pickup_date(isset($result['pickup']['dataRegister']) ? $result['pickup']['dataRegister'] : $payload['pickupDateRegister']);
					$co_order_pickup->set_pickup_from_hour(isset($result['pickup']['fromRegister']) ? $result['pickup']['fromRegister'] : $payload['pickupFromRegister']);
					$co_order_pickup->set_pickup_to_hour(isset($result['pickup']['toRegister']) ? $result['pickup']['toRegister'] : $payload['pickupToRegister']);
					$co_order_pickup->set_package_size($packetSize);
					$co_order_pickup->set_print_label($needPrintLablPickup);
					$co_order_pickup->set_pickup_status('Grabado');
					$co_order_pickup->set_pickup(1);
					$co_order_pickup->save();
				}

				$delivery_mode = trim($payload['delivery_mode']);

				// Actualizar Datos Oficina/CityPaq
				// Si viene request_data o reference_code, se ha podido modificar el punto de recogida, o se ha cambiado el producto a mano
				if ($payload['request_data'] && $payload['reference_code'] && ( $delivery_mode == 'office' || $delivery_mode == 'citypaq' || $delivery_mode == 'pudocex' )) {

					if($orderRequest = (new CorreosOficialRequest())->getRequestByCartId($ps_order->id_cart)){
						$co_request = new CorreosOficialRequest($orderRequest['id']);
						$co_request->set_data($payload['request_data']);
						$co_request->set_reference_code($payload['reference_code']);
						$co_request->save();
					}else{
						$co_request = new CorreosOficialRequest();
						$co_request->set_id_cart($ps_order->id_cart);
						$co_request->set_data($payload['request_data']);
						$co_request->set_reference_code($payload['reference_code']);
						$co_request->set_date(gmdate('Y-m-d H:i:s'));
						$co_request->add();
					}
				}

				// Cambio de estado si está configurado
				$ps_order = new Order($payload['order_id']);
				$current_status = $this->getStatus('ShipmentPreregistered');

				if($current_status) {
					$ps_order->setCurrentState($current_status);

					$history = new OrderHistory();
					$history->id_order = $ps_order->id;
					$history->changeIdOrderState($current_status, $ps_order->id);
				}

				// Finalizar y return
				$results[] = array(
					'codigoRetorno' => $result['codigoRetorno'],
					'mensajeRetorno' => $result['mensajeRetorno'],
					'codigoRetornoPick' => isset($result['pickup']['codigoRetorno']) ? $result['pickup']['codigoRetorno'] : '',
					'mensajeRetornoPick' => isset($result['pickup']['mensajeRetorno']) ? $result['pickup']['mensajeRetorno'] : '',
					'bultos' => $bultos_reg,
					'exp_number' => $co_saved_order->get_exp_number(),
					'cod_pickup' => $co_order_pickup->get_pickup_number(),
					'date_pickup' => $co_order_pickup->get_pickup_date(),
					'from_pickup' => $co_order_pickup->get_pickup_from_hour(),
					'to_pickup' => $co_order_pickup->get_pickup_to_hour(),
					'changeStatus' => ( new CorreosOficialConfig )->getValueByName('ShipmentPreregistered'),
					'orderId' => $co_order->get_id_order(),
					'reference' => $payload['order_form']['order_reference'],
					'order_data' => $co_order->getFields(),
				);

			} else {
				// Si no hay contrato, devolver error
				$results[] = array(
					'codigoRetorno'  => 1,
					'mensajeRetorno' => $this->module->l('The sender does not have a valid account for this product', 'correosoficialapirouter'),
					'orderId'        => $payload['order_id'],
				);
			}
			
			// Fin iteración de payloads de pedidos

		}
		// Fin iteración de payloads de pedidos

		// Devolver según origen de la petición
		return $origin == 'order' ? $results[0] : $results;
	}

	/* *********************************************************************************************************
	* CANCELAR ENVÍO
	********************************************************************************************************* */
	public function cancelarEnvio( $payload ) {

		// Comprobar Api de salida
		if(!$this->checkOutputApi($payload)){
			return $this->accountNotFound;
		}

		// Añadimos info del pedido al payload
		if ($payload['type'] == 'return') {
			$co_order   = new CorreosOficialReturn($payload['order_id']);
		} else {
			$co_order   = new CorreosOficialOrder($payload['order_id']);
		}
		
		$payload['product_id'] = $co_order->get_id_product();
		$payload['pickup_number'] = $co_order->get_pickup_number();

		// Obtenemos el pedido de ps
		$ps_order = new Order($payload['order_id']);
		$payload['cart_id'] = $ps_order->id_cart;

		// Resultado de las llamadas
		$result = array();

		switch ($this->outputApi) {
			case API_P3:
				// CANCELA ENVIO POR BULTO
				foreach ($co_order->get_bultos() as $bulto) {
					$payload['bulto'] = $bulto;
					$result[] = ( new CorreosOficialRest() )->cancelarEnvio($payload);
				}

				break;

			case API_LEGACY:
				// CANCELA ENVIO POR BULTO
				foreach ($co_order->get_bultos() as $bulto) {
					$payload['bulto'] = $bulto;
					$result[] = ( new CorreosOficialSoap() )->cancelarEnvio($payload);
				}

				break;

			case API_CEX:
				// CANCELA ENVIO COMPLETO
				$result = ( new CorreosOficialCEXRest() )->cancelarEnvio($payload);

				break;

			default:
				return false;
		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */

		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */

		// Borramos la información de los bultos y el pedido
		if ($payload['type'] == 'return') {
			if (( new CorreosOficialSavedReturn() )->deleteByOrderID( $payload['order_id'] )) {
				( new CorreosOficialReturn($payload['order_id']) )->delete();
			}
		} elseif (( new CorreosOficialSavedOrder() )->deleteByOrderID( $payload['order_id'] )) {
				( new CorreosOficialOrder($payload['order_id']) )->delete();

				// Borrar Request si tiene
				( new CorreosOficialRequest() )->deleteByCartID( $payload['cart_id'] );
		}

		$ps_order = new Order($payload['order_id']);
		$canceled_status = $this->getStatus('ShipmentCanceled');

		if($canceled_status) {
			$ps_order->setCurrentState($canceled_status);

			$history = new OrderHistory();
			$history->id_order = $ps_order->id;
			$history->changeIdOrderState($canceled_status, $ps_order->id);
		}
		
		// FINALIZAR Y RETURN
		return array(
			'codigoRetorno'      => 0,
			'mensajeRetorno'     => $this->module->l('Your shipping request has been canceled', 'correosoficialapirouter'),
			'changeStatus'       => $this->getStatus('ShipmentCanceled'),
		);
	}

	/* *********************************************************************************************************
	* REGISTRAR RECOGIDA
	********************************************************************************************************* */
	public function registrarRecogida( $payload, $origin = 'order' ) {

		// Indexamos el payload si viene de la página de pedido
		$payloads = $origin == 'order' ? array( $payload ) : $payload;

		foreach ($payloads as $payload) {

			// Comprobar Api de salida
			if($this->checkOutputApi($payload)){

				$co_return = '';
				$co_order  = '';
				$ps_order = new Order($payload['order_id']);
				
				// Product
				$co_product = new CorreosOficialProduct($payload['product_id']);
				$payload["product"] = $co_product->getFields();

				$payload['order_form']['order_reference'] = $ps_order->reference;

				// Para impresión de etiquetas
				if (isset($payload['mode_pickup']) && $payload['mode_pickup'] == 'RETURN') {
					$co_return = new CorreosOficialReturn($payload['order_id']);

					foreach ($co_return->get_bultos() as $bulto) {
						$payload['shipping_numbers'][] = $bulto->get_shipping_number();
					}

					$delivery_address = new Address($ps_order->id_address_delivery);
					$payload['pickup_address_data'] = array(
						'province'        => str_split( $delivery_address->postcode, 2 )[0],
						'contactName'     => $delivery_address->firstname,
						'lastNameContact' => $delivery_address->lastname,
					);
				} else {
					$co_order = new CorreosOficialOrder($payload['order_id']);

					$payload['reference'] = $co_order->get_reference();

					foreach ($co_order->get_bultos() as $bulto) {
						$payload['shipping_numbers'][] = $bulto->get_shipping_number();
					}

					if ($payload['sender_id'] == '') {
						$co_sender = new CorreosOficialSender($co_order->get_id_sender());
						$payload['sender_id'] = $co_sender->get_id();
						$payload['order_form'] = array(
							'sender_address' => $co_sender->get_sender_address(),
							'sender_city'    => $co_sender->get_sender_city(),
							'sender_cp'      => $co_sender->get_sender_cp(),
							'sender_name'    => $co_sender->get_sender_name(),
							'sender_contact' => $co_sender->get_sender_contact(),
							'sender_phone'   => $co_sender->get_sender_phone(),
							'sender_email'   => $co_sender->get_sender_email(),
							'sender_nif_cif' => $co_sender->get_sender_nif_cif(),
						);
					}

					// Se usa para recogidas
					$payload['pickup_address_data'] = array(
						'province'        => str_split( $payload['order_form']['sender_cp'], 2 )[0],
						'contactName'     => $payload['order_form']['sender_name'],
						'lastNameContact' => !empty($payload['order_form']['sender_contact']) ? $payload['order_form']['sender_contact'] : '-',
					);
				}

				// Resultado de las llamadas
				$result = array();

				switch ($this->outputApi) {
					case API_P3:
						// REGISTRO DE RECOGIDA
						$result[] = ( new CorreosOficialRest() )->registrarRecogida($payload);

						break;

					case API_LEGACY:
						// REGISTRO DE RECOGIDA
						$result[] = ( new CorreosOficialSoap() )->registrarRecogida($payload);

						break;

					case API_CEX:
						// Para CEX la recogida solo se registra durante el pre-registro
						break;

					default:
						return false;
				}

				/* *********************************************************************************************************
				* RESULTADO KO
				********************************************************************************************************* */

				if($origin != 'order' && isset($result[0]) && $result[0]['codigoRetorno'] > 0) {
					foreach($result as $subresult){
						$results[] = $subresult;
					}
					continue;
				}else{
					$this->normalizedErrorReturn($result);
				}

				/* *********************************************************************************************************
				* RESULTADO OK
				********************************************************************************************************* */

				// RECOGIDAS ------------------------------------------------------------------------------------------ //
				$pickup_number = '';

				if ($payload['company'] == 'Correos') {
					$packetSize = intval($payload['packetSize']);
					$needPrintLablPickup = $payload['needPrintLablPickup'];
				} else {
					$packetSize = 0;
					$needPrintLablPickup = 'N';
				}

				if (isset($payload['mode_pickup']) && $payload['mode_pickup'] == 'RETURN') {
					if (isset($result[0]['codRecogida'])) {
						$co_return = new CorreosOficialReturn($ps_order->id);
						$co_return->set_pickup_number(mb_convert_encoding($result[0]['codRecogida'], 'UTF-8'));
						$co_return->set_pickup_date(isset($result[0]['pickup']['dataRegister']) ? $result[0]['pickup']['dataRegister'] : $payload['pickupDateRegister']);
						$co_return->set_pickup_from_hour(isset($result[0]['pickup']['fromRegister']) ? $result[0]['pickup']['fromRegister'] : $payload['pickupFromRegister']);
						$co_return->set_pickup_to_hour(isset($result[0]['pickup']['toRegister']) ? $result[0]['pickup']['toRegister'] : $payload['pickupToRegister']);
						$co_return->set_package_size($packetSize);
						$co_return->set_print_label($needPrintLablPickup);
						$co_return->set_pickup_status('Grabado');
						$co_return->set_pickup(1);
						$co_return->save();

						$pickup_number = $co_return->get_pickup_number();
						$pickup_date = $co_return->get_pickup_date();
						$pickup_from_hour = $co_return->get_pickup_from_hour();
						$pickup_to_hour = $co_return->get_pickup_to_hour();
					}
				} elseif (isset($result[0]['codRecogida'])) {
						$co_order = new CorreosOficialOrder($ps_order->id);
						$co_order->set_pickup_number(mb_convert_encoding($result[0]['codRecogida'], 'UTF-8'));
						$co_order->set_pickup_date(isset($result[0]['dataRegister']) ? $result[0]['dataRegister'] : $payload['pickupDateRegister']);
						$co_order->set_pickup_from_hour(isset($result[0]['fromRegister']) ? $result[0]['fromRegister'] : $payload['pickupFromRegister']);
						$co_order->set_pickup_to_hour(isset($result[0]['toRegister']) ? $result[0]['toRegister'] : $payload['pickupToRegister']);
						$co_order->set_package_size($packetSize);
						$co_order->set_print_label($needPrintLablPickup);
						$co_order->set_pickup_status('Grabado');
						$co_order->set_pickup(1);
						$co_order->save();

						$pickup_number = $co_order->get_pickup_number();
						$pickup_date = $co_order->get_pickup_date();
						$pickup_from_hour = $co_order->get_pickup_from_hour();
						$pickup_to_hour = $co_order->get_pickup_to_hour();
				}

				$results[] = array(
					'codigoRetorno'      => $result[0]['codigoRetorno'],
					'mensajeRetorno'     => $result[0]['mensajeRetorno'],
					'cod_pickup'         => $pickup_number,
					'date_pickup'        => $pickup_date,
					'from_pickup'        => $pickup_from_hour,
					'to_pickup'          => $pickup_to_hour,
				);

			} else {
				// Si no hay contrato, devolver error
				$results[] = $this->accountNotFound;
			}

		}

		// FINALIZAR Y RETURN
		return $origin == 'order' ? $results[0] : $results;
	}

	/* *********************************************************************************************************
	* CANCELAR RECOGIDA
	********************************************************************************************************* */

	public function cancelarRecogida( $payload ) {

		// Comprobar Api de salida
		if(!$this->checkOutputApi($payload)){
			return $this->accountNotFound;
		}

		// Instanciamos los modelos necesarios
		if ($payload['mode_pickup'] == 'RETURN') {
			$co_return = new CorreosOficialReturn($payload['order_id']);
			$payload['pickup_number_return'] = $co_return->get_pickup_number();
			$payload['order_reference'] = $co_return->get_reference();
		} else {
			$co_order = new CorreosOficialOrder($payload['order_id']);
			$payload['pickup_number'] = $co_order->get_pickup_number();
			$payload['order_reference'] = $co_order->get_reference();
		}

		switch ($this->outputApi) {
			case API_P3:
					$result = ( new CorreosOficialRest() )->cancelarRecogida($payload);
				break;
			case API_LEGACY:
					$result = ( new CorreosOficialSoap() )->cancelarRecogida($payload);
				break;
			case API_CEX:
				break;
		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */

		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */   
		if ($payload['mode_pickup'] == 'RETURN') {
			$co_return->set_pickup(0);
			$co_return->set_pickup_number('');
			$co_return->set_pickup_date('');
			$co_return->set_pickup_from_hour('');
			$co_return->set_pickup_to_hour('');
			$co_return->set_package_size(0);
			$co_return->set_print_label('');
			$co_return->set_pickup_status('Anulado');
			$co_return->save();
		} else {
			$co_order->set_pickup(0);
			$co_order->set_pickup_number('');
			$co_order->set_pickup_date('');
			$co_order->set_pickup_from_hour('');
			$co_order->set_pickup_to_hour('');
			$co_order->set_package_size(0);
			$co_order->set_print_label('');
			$co_order->set_pickup_status('Anulado');
			$co_order->save();
		}
 

		return $result;
	}

	/* *********************************************************************************************************
	* REGISTRAR DEVOLUCION
	********************************************************************************************************* */
	public function generateReturn( $payload ) {
		
		// Comprobar Api de salida
		if(!$this->checkOutputApi($payload)){
			return $this->accountNotFound;
		}

		// Instanciamos los modelos necesarios
		$co_sender   = new CorreosOficialSender($payload['sender_id']);
		$ps_order   = new Order($payload['order_id']);

		$payload['bultos'] = $payload['order_form']['correos-num-parcels-return'];
		$payload['sender'] = $co_sender->getFields();
		$payload['product'] = $payload['product_id'];

		$payload['require_customs_doc'] = NeedCustoms::isCustomsRequired(
			$co_sender->get_sender_cp(),
			$payload['order_form']['customer_cp'],
			$co_sender->get_sender_iso_code_pais(),
			$payload['order_form']['customer_country']
		);

		// Obtenemos todas las descripciones aduaneras de los bultos y las indexamos en payload
		$this->setCustomsDescArray($payload);

		/* *********************************************************************************************************
		* REGLAS DE NEGOCIO COMUNES
		********************************************************************************************************* */
		$config          = new CorreosOficialConfig();
		$activateDefault = $config->getValueByName('ActivateDimensionsByDefault') === 'on';
		$defaultHeight   = $config->getValueByName('DimensionsByDefaultHeight');
		$defaultWidth    = $config->getValueByName('DimensionsByDefaultWidth');
		$defaultLarge    = $config->getValueByName('DimensionsByDefaultLarge');

		$payload['info_bulto'] = [];

		for ($i = 1; $i <= $payload['bultos']; $i++) {
			$bulto = [
				'weight' => $payload['order_form']["packageWeightReturn_$i"] ?? '',
				'height' => $payload['order_form']["packageHeightReturn_$i"] ?? '',
				'width'  => $payload['order_form']["packageWidthReturn_$i"] ?? '',
				'large'  => $payload['order_form']["packageLargeReturn_$i"] ?? '',
			];

			if (
				$activateDefault &&
				empty($bulto['height']) &&
				empty($bulto['width']) &&
				empty($bulto['large'])
			){
				$bulto['height'] = $defaultHeight;
				$bulto['width']  = $defaultWidth;
				$bulto['large']  = $defaultLarge;
			}

			$payload['info_bulto'][$i] = $bulto;
		}

		switch ($this->outputApi) {
			case API_P3:
				$result = ( new CorreosOficialRest() )->generateReturn($payload);
				break;
			case API_LEGACY:
				$result = ( new CorreosOficialSoap() )->generateReturn($payload);
				break;
			case API_CEX:
				$result = ( new CorreosOficialCEXRest() )->generateReturn($payload);
				break;
		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */

		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */    

		// CREAR SAVED_ORDER EN CORREOSOFICIAL
		$co_return = new CorreosOficialReturn();

		$co_return->set_id_order($ps_order->id);
		$co_return->set_id_sender($co_sender->get_id());
		$co_return->set_reference($payload['order_form']['order_reference']);
		$co_return->set_shipping_number($result['exp_number']); // OJO!! se guarda el número de expedición bug heredado
		$co_return->set_carrier_type($payload['company']);
		$co_return->set_date_add(gmdate('Y-m-d H:i:s'));
		$co_return->set_id_product(0);
		$co_return->set_id_carrier(0);
		$co_return->set_bultos($payload['bultos']);
		$co_return->set_AT_code('');
		$co_return->set_last_status('Prerregistrado');
		$co_return->set_status('Grabado');
		$co_return->set_updated_at(gmdate('Y-m-d H:i:s'));
		$co_return->set_pickup(0);
		$co_return->set_pickup_status('None');
		$co_return->set_require_customs_doc($payload['require_customs_doc']);
		$co_return->add();

		// CREAR BULTO
		$co_saved_return = new CorreosOficialSavedReturn();

		if (count($result['bultos']) > 1) {
			foreach ($result['bultos'] as $bulto) {
				$co_saved_return->set_id_order($ps_order->id);
				$co_saved_return->set_shipping_number($bulto['shipping_number']);
				$co_saved_return->set_exp_number($result['exp_number']);
				$co_saved_return->add();
			}
		} else {
			$co_saved_return->set_id_order($ps_order->id);
			$co_saved_return->set_shipping_number($result['bultos'][0]['shipping_number']);
			$co_saved_return->set_exp_number($result['exp_number']);
			$co_saved_return->add();
		}

		// Info de bultos para el front
		$bultos_reg[] = array(
			'package_number'  => $result['bultos'][0]['numBulto'],
			'shipping_number' => $result['bultos'][0]['shipping_number'],
		);

		if (isset($result['pickup']['codRecogida'])) {

			if ($payload['company'] == 'Correos') {
				$packetSize = intval($payload['packetSize']);
				$needPrintLablPickup = $payload['needPrintLablPickup'];
			} else {
				$packetSize = 0;
				$needPrintLablPickup = 'N';
			}

			$co_return = new CorreosOficialReturn($ps_order->id);
			$co_return->set_pickup_number(mb_convert_encoding($result['pickup']['codRecogida'], 'UTF-8'));
			$co_return->set_pickup_date(isset($result['pickup']['dataRegister']) ? $result['pickup']['dataRegister'] : $payload['pickupDateRegister']);
			$co_return->set_pickup_from_hour(isset($result['pickup']['fromRegister']) ? $result['pickup']['fromRegister'] : $payload['order_form']['pickupFromRegister']);
			$co_return->set_pickup_to_hour(isset($result['pickup']['toRegister']) ? $result['pickup']['toRegister'] : $payload['pickupToRegister']);
			$co_return->set_package_size($packetSize);
			$co_return->set_print_label($needPrintLablPickup);
			$co_return->set_pickup_status('Grabado');
			$co_return->set_pickup(1);
			$co_return->save();
		}

		$current_status = $this->getStatus('ShipmentReturned');

		if($current_status) {
			$ps_order->setCurrentState($current_status);

			$history = new OrderHistory();
			$history->id_order = $ps_order->id;
			$history->changeIdOrderState($current_status, $ps_order->id);
		}

		// FINALIZAR Y RETURN
		$result[] = array(
			'codigoRetorno'      => $result['codigoRetorno'], // 0 Pre-Registro Devolucion OK, 1 Contiene algún Problema o Alerta
			'mensajeRetorno'     => $result['mensajeRetorno'],
			'codigoRetornoPick'  => isset($result['pickup']['codigoRetorno']) ? $result['pickup']['codigoRetorno'] : '', // 0 Recogida OK, 1 Contiene algún Problema o Alerta, vacío si no hay recogida
			'mensajeRetornoPick' => isset($result['pickup']['mensajeRetorno']) ? $result['pickup']['mensajeRetorno'] : '',
			'bultos'             => $bultos_reg,
			'exp_number'         => $co_saved_return->get_exp_number(),
			'cod_pickup'         => $co_return->get_pickup_number(),
			'date_pickup'        => $co_return->get_pickup_date(),
			'from_pickup'        => $co_return->get_pickup_from_hour(),
			'to_pickup'          => $co_return->get_pickup_to_hour(),
			'changeStatus'       => $current_status,
			'pickup_return'      => 1,
		);

		return $result;
	}

	/* *********************************************************************************************************
	* IMPRESIÓN ETIQUETAS
	********************************************************************************************************* */
	public function impresionEtiqueta( $payload, $origin = 'order' ) {
		// Indexamos el payload si viene de la página de pedido
		$payloads = $origin == 'order' ? array( $payload ) : $payload;

		// Array de etiquetas temporales
		$temp_labels = array();

		foreach ($payloads as $payload) {

			if ($this->checkOutputApi($payload)) {

				// Instanciamos los modelos necesarios
				if ($payload['delivery_mode'] == 'RETURN') {
					$co_order = new CorreosOficialReturn($payload['order_id']);
					$co_sender = new CorreosOficialSender($payload['sender_id']);

					$payload['label_position'] = !empty($payload['label_position']) ? $payload['label_position'] : 2;
					$payload['exp_number'] = $co_order->get_shipping_number();
					$order_form = $payload['order_form'];
				} else {
					$co_order    = new CorreosOficialOrder($payload['order_id']);

					if ($payload['product_id'] == '') {
						$product = new CorreosOficialProduct($co_order->get_id_product());
						$payload['company'] = $product->get_company();
						$payload['product'] = $product->getFields();
					}
				}

				if ($payload['sender_id'] == '') {
					$payload['sender_id'] = $co_order->get_id_sender();
				}
				
				// Comprobamos Api de salida
				$this->outputApi = $this->checkOutputApi($payload);

				// Iniciamos Variables
				$pdf = new PDFMerger($payload['label_type'], $payload['label_format']);
				$temp_folder = get_real_path(MODULE_CORREOS_OFICIAL_PATH) . '/pdftmp';
				$pdf_output_file = $temp_folder . '/' . uniqid('labels_') . '.pdf';

				// Solo CEX, comprueba si hay un logo custom para la etiqueta
				$useUserLogo = ( new CorreosOficialConfig )->getValueByName('ChangeLogoOnLabel');
				$getUserLogo = ( new CorreosOficialConfig )->getValueByName('UploadLogoLabels');
				
				if ($useUserLogo == 'on') {
					$imagedata = file_get_contents($getUserLogo);
					$payload['label_custom_logo'] = base64_encode($imagedata);
				}

				// Resultado de las llamadas
				$result = array();

				switch ($this->outputApi) {
					case API_P3:
						foreach ($co_order->get_bultos() as $bulto) {
							$payload['shipments'][] = $bulto->get_shipping_number();
						}

						$result[] = ( new CorreosOficialRest() )->imprimirEtiqueta($payload);
						
						if (
								$payload['label_format'] == '0' &&
								isset($result[0]['labels']) && 
								is_array($result[0]['labels']) && 
								count($result[0]['labels']) > 0 &&
								count($co_order->get_bultos()) > 1
							) {
							// Generamos un pdf temporal con las etiquetas obtenidas
							$temp_path = $temp_folder . '/split_pages_' . $payload['exp_number'] . '.pdf';
							file_put_contents($temp_path, $result[0]['labels'][0]);

							$result[0]['labels'] = $pdf->splitPDFPages($temp_path);
							$result[0]['labels'] = array_map('base64_decode', $result[0]['labels']);
							unlink($temp_path);
						}
						
						break;
					case API_LEGACY:
						// OBTENER ETIQUETA DE PS2C
						foreach ($co_order->get_bultos() as $bulto) {
							$payload['bulto'] = $bulto;
							$result_label = ( new CorreosOficialSoap() )->imprimirEtiqueta($payload);
							$result[0]['codigoRetorno'] = $result_label['codigoRetorno'];
							$result[0]['mensajeRetorno'] = $result_label['mensajeRetorno'];
							$result[0]['labels'][] = $result_label['label'];

							// Si falla en alguna etiqueta, fallan todas
							if ($result_label['codigoRetorno'] > 0) {
								$result = array( $result_label );
								break;
							}
						}

						break;
					case API_CEX:
						$result = ( new CorreosOficialCEXRest() )->imprimirEtiqueta($payload);

						if (
							$payload['label_format'] == LABEL_FORMAT_3A4 &&
							count($result[0]['labels'])
						) {
							// Generamos un pdf temporal con las etiquetas obtenidas
							$temp_path = $temp_folder . '/split_labels_' . $payload['exp_number'] . '.pdf';
							file_put_contents($temp_path, $result[0]['labels'][0]);

							// Cortamos en pdf individuales
							$labels = $pdf->splitByFormat($temp_path, count($co_order->get_bultos()), LABEL_FORMAT_3A4, 3);

							// Añadimos las etiquetas al resultado
							$result[0]['labels'] = array_map('base64_decode', $labels);
							// Eliminamos el archivo temporal
							unlink($temp_path);
						}

						break;
					default:
						return false;
				}

				/* *********************************************************************************************************
				* RESULTADO KO
				********************************************************************************************************* */

				if($origin != 'order' && isset($result[0]) && $result[0]['codigoRetorno'] > 0) {
					foreach($result as $subresult){
						$results[] = $subresult;
					}
					continue;
				}else{
					$this->normalizedErrorReturn($result);
				}

				/* *********************************************************************************************************
				* RESULTADO OK
				********************************************************************************************************* */
				
				// Envío de email
				if ($payload['send_email']) {
					$counter = 0;
					foreach ($result[0]['labels'] as $label_data) {
						$temp_path_pdf = $temp_folder . '/E_' . $payload['exp_number'] . '_' . $counter . '.pdf';
						file_put_contents($temp_path_pdf, $label_data);
						$pdf->addPDF($temp_path_pdf, 'all');
						$counter++;
					}

					switch ($payload['label_type']) {
						case LABEL_TYPE_ADHESIVE:
							$pdf->merge(
								'file',
								$pdf_output_file,
								$payload['label_type'],
								$payload['label_position']
							);
							break;
						default: // LABEL_TYPE_THERMAL
							$pdf->mergeTopages(
								'file',
								$pdf_output_file
							);
							break;
					}

					$label = base64_encode(file_get_contents($pdf_output_file));

					$payload['require_customs_doc'] = NeedCustoms::isCustomsRequired(
						$co_sender->get_sender_cp(),
						$order_form['customer_cp'],
						$co_sender->get_sender_iso_code_pais(),
						$order_form['customer_country']
					);

					if ($payload['require_customs_doc']) {
						$payload['print_option'] = 'IMPRIMIRCN23BUTTON';
						$payload['cn23'] = $this->getDocAduanera($payload);
					}

					// Eliminar archivos temporales en la carpeta de pdftmp
					$files = glob(_PS_MODULE_DIR_ . 'correosoficial/pdftmp/*.pdf');

					foreach ($files as $file) {
						if (is_file($file)) {
							unlink($file);
						}
					}

					return array(
						'customer_email'     => $order_form['customer_email'],
						'sender_email'       => false,
						'label'              => $label,
						'cn23'               => isset($payload['cn23']) ? $payload['cn23'] : false,
						'company'            => $payload['company'],
						'shipping_number'    => $co_order->get_shipping_number(),
						'pickup_date'        => $payload['pickupDateRegister'],
						'sender_from_time'   => $payload['pickupFromRegister'],
						'order_id'           => $payload['order_id'],
						'shop_name'          => Configuration::get('PS_SHOP_NAME'),
						'require_custom_doc' => $payload['require_customs_doc'],
						'sender_country'     => $order_form['customer_country'],   
					);
				}

				// Las etiquetas obtenidas del ws pasan como pdf a la carpeta pdftmp del modulo
				$counter = 0;
				foreach ($result[0]['labels'] as $label_data) {
					$temp_path_pdf = $temp_folder . '/E_' . $payload['exp_number'] . '_' . $counter . '.pdf';
					file_put_contents($temp_path_pdf, $label_data);
					$temp_labels[] = $temp_path_pdf;
					$counter++;
				}

			}
		}

		// Mergeamos todos los pdf de etiquetas en uno solo
		if (count($temp_labels) >= 1) {

			$pdfResult = new PDFMerger($payloads[0]['label_type'], $payloads[0]['label_format']);
			foreach ($temp_labels as $file) {
				$pdfResult->addPDF($file, 'all');
			}

			switch ($payloads[0]['label_type']) {
				case LABEL_TYPE_ADHESIVE:
					$pdfResult->merge(
						'file',
						$pdf_output_file,
						$payloads[0]['label_type'],
						$payloads[0]['label_position']
					);
					break;
				default: // LABEL_TYPE_THERMAL
					$pdfResult->mergeTopages(
						'file',
						$pdf_output_file
					);
					break;
			}
		}

        $results[] = array(
            'codigoRetorno'   => 0,
            'mensajeRetorno'  => '',
            'filePath'        => [$pdf_output_file],
        );

		return $origin != 'order' ? $results : $results[0];
	}

	/* *********************************************************************************************************
	 * GET DOC ADUANERA
	 ********************************************************************************************************* */
	public function getDocAduanera( $payload, $origin = 'order' ) {
		
		// Indexamos el payload si viene de la página de pedido
		$payloads = $origin == 'order' ? array( $payload ) : $payload;

		foreach ($payloads as $payload) {

			// iniciamos variables
			$pdf = new PDFMerger(2, 0);
			$temp_folder = get_real_path(MODULE_CORREOS_OFICIAL_PATH) . '/pdftmp';
			$document_type = '';

			// Comprobamos Api de salida
			$this->outputApi = $this->checkOutputApi($payload);

			// Instanciamos los modelos necesarios
			if (
				isset($payload['type']) && $payload['type'] == 'return' ||
				isset($payload['delivery_mode']) && strtolower($payload['delivery_mode']) == 'return'
			) {
				$co_return = new CorreosOficialReturn($payload['order_id']); 
			} else {
				$co_order = new CorreosOficialOrder($payload['order_id']);
			}

			if ($payload['sender_id'] != '') {
				$co_sender   = new CorreosOficialSender($payload['sender_id']);
			} else {
				$co_sender   = new CorreosOficialSender('default');
			}
			
			if ($origin == 'utilities' && $payload['customer_iso']) {
				$payload['customer_country'] = $this->getCountryName($payload['customer_iso']);
			}
			
			// Resultado de las llamadas
			$result = array();

			switch ($payload['print_option']) {
				case 'IMPRIMIRCN23BUTTON':
				case 'IMPRIMIRCN23BUTTON-RETURN':
					$document_type = 'CN23';
					$payload['documentation_type'] = 2;
					break;

				case 'IMPRIMIRDUABUTTON':
					$document_type = 'DCAF';
					$payload['documentation_type'] = 5;
					break;

				case 'IMPRIMIRDDPBUTTON':
					$document_type = 'DDP';
					$payload['documentation_type'] = 6;
					break;
			}

			switch ($this->outputApi) {
				case API_P3:

					if (
						isset($payload['type']) && $payload['type'] == 'return' ||
						isset($payload['delivery_mode']) && strtolower($payload['delivery_mode']) == 'return'
					) {
						foreach ($co_return->get_bultos() as $bulto) {
							$payload['shipments'][] = $bulto->get_shipping_number();
						}

						$payload['shipment_numbers'] = count($co_return->get_bultos());
					} else {
						foreach ($co_order->get_bultos() as $bulto) {
							$payload['shipments'][] = $bulto->get_shipping_number();
						}

						$payload['shipment_numbers'] = count($co_order->get_bultos());
						$payload['sender_name']      = $co_sender->get_sender_name();
						$payload['sender_city']      = $co_sender->get_sender_city();
						$payload['sender_nif_cif']   = $co_sender->get_sender_nif_cif();
					}

					$result[] = ( new CorreosOficialRest() )->getDocAduanera($payload);

					break;
				case API_LEGACY:
					$payload['sender_name'] = $co_sender->get_sender_name();

					if (
						isset($payload['type']) && $payload['type'] == 'return' ||
						isset($payload['delivery_mode']) && strtolower($payload['delivery_mode']) == 'return'
					) {
						$payload['total_buks'] = count($co_return->get_bultos());

						foreach ($co_return->get_bultos() as $bulto) {
							$payload['shipping_number'] = $bulto->get_shipping_number();
							$result_label = ( new CorreosOficialSoap() )->getDocAduanera($payload);
							$result[0]['codigoRetorno'] = $result_label['codigoRetorno'];
							$result[0]['mensajeRetorno'] = $result_label['mensajeRetorno'];
							$result[0]['labels'][] = $result_label['label'];

							// Si falla en alguna etiqueta, fallan todas
							if ($result_label['codigoRetorno'] > 0) {
								$result = array( $result_label );
								break;
							}
						}
					} else {
						$payload['total_buks'] = count($co_order->get_bultos());

						foreach ($co_order->get_bultos() as $bulto) {
							$payload['shipping_number'] = $bulto->get_shipping_number();
							$result_label = ( new CorreosOficialSoap() )->getDocAduanera($payload);
							$result[0]['codigoRetorno'] = $result_label['codigoRetorno'];
							$result[0]['mensajeRetorno'] = $result_label['mensajeRetorno'];
							$result[0]['labels'][] = $result_label['label'];

							// Si falla en alguna etiqueta, fallan todas
							if ($result_label['codigoRetorno'] > 0) {
								$result = array( $result_label );
								break;
							}
						}
					}
				break;
			}

			/* *********************************************************************************************************
			* RESULTADO KO
			********************************************************************************************************* */

			$this->normalizedErrorReturn($result);

			/* *********************************************************************************************************
			* RESULTADO OK
			********************************************************************************************************* */
			if (isset($payload['send_email']) && $payload['send_email']) {
				$labels = array();
				foreach ($result[0]['labels'] as $label_data) {
					$labels[] = base64_encode($label_data);
				}

				return $labels;
			}

			$counter = 0;

			foreach ($result[0]['labels'] as $label_data) {
				$temp_path_pdf = $temp_folder . '/' . $document_type . '_' . $payload['exp_number'] . '_' . $counter . '.pdf';
				file_put_contents($temp_path_pdf, $label_data);
				$pdf->addPDF($temp_path_pdf, 'all');
				$counter++;
			}

			$pdf_output_file = $temp_folder . '/' . $document_type . uniqid() . '.pdf';

			$pdf->mergeTopages(
				'file',
				$pdf_output_file
			);

			if ($origin == 'utilities') {
				$files[] = $pdf_output_file;
			}
		}

		$results[] = array(
			'codigoRetorno'   => 0,
			'mensajeRetorno'  => '',
			'filePath'        => empty($files) ? $pdf_output_file : $files,
		);

		if($origin != 'order') {
			return $results;
		}

		return $results[0];
	}

	/* *********************************************************************************************************
	 * GET ORDER STATUS
	 ********************************************************************************************************* */
	public function getOrderStatus( $payload ) {
		
		// Comprobar Api de salida
		if(!$this->checkOutputApi($payload)){
			return $this->accountNotFound;
		}

		// Inicializamos variables necesarias
		$co_order    = new CorreosOficialOrder($payload['order_id']);
		$co_product  = new CorreosOficialProduct($co_order->get_id_product());

		// Estado por defecto "en espera de datos"
		$last_status = array(
			array(
				'codEnvio'        => '',
				'codProducto'     => '',
				'desTextoResumen' => 'En espera de datos',
				'fecEvento'       => '',
				'horEvento'       => '',
				'unidad'          => '',
			),
		);

		$result = array();
		$result['codigoRetorno'] = 0;
		$result['mensajeRetorno'] = '';

		switch ($this->outputApi) {
			case API_P3:

				// Comprobamos si tenemos sga activo
				if (
					( new CorreosOficialConfig() )->getValueByName('ActivateSGA') === 'on' &&
					!Validate::isLoadedObject($co_order)
				) {
					
					// Obtenemos el pedido de la tabla sga order
					$co_sga_order = (new CorreosOficialSgaOrdersStatus())->getOrderStatusByOrderId($payload['order_id']);

					$payload['shipping_number'] = $co_sga_order->get_shipping_number();

					if($payload['shipping_number'] != '') {
						$package_status = ( new CorreosOficialRest() )->getOrderStatusP3($payload);
						if ($package_status && (count(array_filter($package_status, 'is_array')) > 0) && $package_status[0]['events']) {
							$i = 0;

							foreach ($package_status[0]['events'] as $event) {
								if ($event['summaryText'] === null) {
									continue;
								}

								$last_status[$i] = array(
									'codEnvio'        => $package_status[0]['code'],
									'codProducto'     => $co_product->get_name(),
									'desTextoResumen' => $event['summaryText'],
									'fecEvento'       => $event['eventDate'],
									'horEvento'       => $event['eventHours'],
									'unidad'          => isset($event['unit']) ? $event['unit'] : '',
								);
								$i++;
							}
						}
					}

					$result['events'] = $last_status;

				}else{

					foreach ($co_order->get_bultos() as $bulto) {
						// FALTA ENDPOINT DEJAR PARA EL FINAL
						$payload['shipping_number'] = $bulto->get_shipping_number();
						$package_status = ( new CorreosOficialRest() )->getOrderStatusP3($payload);
						if ($package_status && (count(array_filter($package_status, 'is_array')) > 0) && $package_status[0]['events']) {
							$i = 0;

							foreach ($package_status[0]['events'] as $event) {
								if ($event['summaryText'] === null) {
									continue;
								}

								$last_status[$i] = array(
									'codEnvio'        => $package_status[0]['code'],
									'codProducto'     => $co_product->get_name(),
									'desTextoResumen' => $event['summaryText'],
									'fecEvento'       => $event['eventDate'],
									'horEvento'       => $event['eventHours'],
									'unidad'          => isset($event['unit']) ? $event['unit'] : '',
								);
								$i++;
							}
						}
					}

					
					if ($last_status[0]['codEnvio'] != '') {
						$result['events'] = $last_status;
					} else {
						$result['events'] = $package_status;
					}
				
				}

				break;
			case API_LEGACY:
				foreach ($co_order->get_bultos() as $bulto) {
					$payload['shipping_number'] = $bulto->get_shipping_number();
					$package_status = ( new CorreosOficialRest() )->getOrderStatus($payload);
					if ($package_status[0]->eventos) {
						$i = 0;
						foreach ($package_status[0]->eventos as $evento) {
							if ($evento->desTextoResumen === null) {
								continue;
							}
							$last_status[$i] = array(
								'codEnvio'        => $package_status[0]->codEnvio,
								'codProducto'     => $co_product->get_name(),
								'desTextoResumen' => $evento->desTextoResumen,
								'fecEvento'       => $evento->fecEvento,
								'horEvento'       => $evento->horEvento,
								'unidad'          => isset($evento->unidad) ? $evento->unidad : '',
							);
							$i++;
						}
					}
				}
				
				if ($last_status[0]['codEnvio'] != '') {
					$result['events'] = $last_status;
				} else {
					$result['events'] = $package_status;
				}

				break;
			case API_CEX:
				$payload['shipping_number'] = $co_order->get_shipping_number();
				$api_result = ( new CorreosOficialCEXRest() )->getOrderStatus($payload);
				$i = 0;
				$cex_count = 0;
				if ($api_result) {
					foreach ($api_result['mensajeRetorno']->estadoEnvios as $estado) {
						// Se asegura que la hora tenga 6 dígitos y se formatea a HH:MM:SS
						$horaCompleta   = str_pad($estado->horaEstado, 6, '0', STR_PAD_LEFT);
						$formatted_hour = substr($horaCompleta, 0, 2) . ':' . substr($horaCompleta, 2, 2) . ':' . substr($horaCompleta, 4, 2);
						$last_status[$i] = array(
							'codEnvio'        => isset($api_result['mensajeRetorno']->bultoSeguimiento[$cex_count]->codUnico) ? $api_result['mensajeRetorno']->bultoSeguimiento[$cex_count]->codUnico : '',
							'codProducto'     => $co_product->get_name(),
							'desTextoResumen' => $estado->descEstado,
							'fecEvento'       => $estado->fechaEstado,
							'horEvento'       => $formatted_hour,
							'unidad'          => '',
						);
						$i++;
						$cex_count++;
					}
				}

				if ($last_status[0]['codEnvio'] != '') {
					$result['events'] = $last_status;
				} else {
					$result['events'] = $api_result;
				}

				break;
			default:
				$result = false;
				break;
		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */
		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		return $result;
	}


	/* *********************************************************************************************************
	 * GET PICKUP LOCATIONS
	 ********************************************************************************************************* */

	public function getPickupLocations( $payload ) {
		
		$this->outputApi = $this->checkOutputApi($payload);

		if($payload['id_cart']){
			$orderRequest = (new CorreosOficialRequest())->getRequestData($payload['id_cart'], $payload['selector_type']);
		}

		switch ($this->outputApi) {
			case API_P3:
				$result = ( new CorreosOficialRest() )->getPickupLocations($payload);
				break;
			case API_LEGACY:
				$result = ( new CorreosOficialSoap() )->getPickupLocations($payload);
				break;
			case API_CEX:
				$result = ( new CorreosOficialCEXRest() )->getPickupLocations($payload);
				break;
			default;
				$result = null;
				break;
		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */

		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		
		$normalizeLocations = ( new CorreosOficialRequest() )->normalizeLocations(
			$result['locations']
		);

		// Añade al location flag por si está guardado en requests
		foreach ($normalizeLocations as &$location) {
			if(isset($orderRequest['reference']) && $location['reference'] == $orderRequest['reference']){
				$location['cart'] = true;
			}else{
				$location['cart'] = false;
			}
		}

		return $normalizeLocations;
		
	}

	/* *********************************************************************************************************
	 * SGA Send order to Warehouse
	 ********************************************************************************************************* */
	public function sendOutgoingOrders( $payload ) {

		// Comprobar Api de salida
		if($this->checkOutputApi($payload)){

			switch ($this->outputApi) {
				// Salimos por "P3" Tradeinout / Api de experiencia
				case API_P3:
					$result = ( new CorreosOficialSGARest() )->sendOutgoingOrder($payload);
					break;
				case API_LEGACY:
				case API_CEX:
				default;

					// Si no hay api de salida, devolvemos error (Posiblemente no tenemos credenciales válidas)
					return [
						'codigoRetorno'  => 1,
						'mensajeRetorno' => $this->module->l(
							'The request could not be sent to the SGA. Please check your customer account details.',
							'correosoficialapirouter'
						),
					];

					break;
			}

		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */
		$this->normalizedErrorReturn($result, $payload['die'] ?? true);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		return $result;
	}

	/* *********************************************************************************************************
	 * SGA Request producto stock by sku
	 ********************************************************************************************************* */

	public function getProductStockBySKU($payload)
    {
		// Comprobar Api de salida
		if($this->checkOutputApi($payload)){

			switch ($this->outputApi) {
				// Salimos por "P3" Tradeinout / Api de experiencia
				case API_P3:
					$result = ( new CorreosOficialSGARest() )->getProductStockBySKU($payload);
					break;
				case API_LEGACY:
				case API_CEX:
				default;
					$result = null;
					break;
			}

		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */
		$this->normalizedErrorReturn($result, $payload['die'] ?? true);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		return $result;

	}

	/* *********************************************************************************************************
	 * SGA Find Outgoing Orders Situation
	 ********************************************************************************************************* */

	public function findOutgoingOrdersSituation($payload)
    {
		// Comprobar Api de salida
		if($this->checkOutputApi($payload)){

			switch ($this->outputApi) {
				// Salimos por "P3" Tradeinout / Api de experiencia
				case API_P3:
					$result = ( new CorreosOficialSGARest() )->findOutgoingOrdersSituation($payload);
					break;
				case API_LEGACY:
				case API_CEX:
				default;
					$result = null;
					break;
			}

		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */
		$this->normalizedErrorReturn($result);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		return $result;

	}

	/* *********************************************************************************************************
	 * SGA cancelOutgoingOrder
	 ********************************************************************************************************* */

	public function cancelOutgoingOrder($payload)
	{
		
		// Comprobar Api de salida
		if($this->checkOutputApi($payload)){

			switch ($this->outputApi) {
				// Salimos por "P3" Tradeinout / Api de experiencia
				case API_P3:
					$result = ( new CorreosOficialSGARest() )->cancelOutgoingOrder($payload);
					break;
				case API_LEGACY:
				case API_CEX:
				default;
					$result = null;
					break;
			}

		}

		/* *********************************************************************************************************
		* RESULTADO KO
		********************************************************************************************************* */
		$this->normalizedErrorReturn($result, $payload['die'] ?? true);

		/* *********************************************************************************************************
		* RESULTADO OK
		********************************************************************************************************* */
		return $result;
	}

	/* *********************************************************************************************************
	* UTILS
	********************************************************************************************************* */

	function isArrayMulti(array $arr): bool {
		foreach ($arr as $elemento) {
			if (is_array($elemento)) {
				return true;
			}
		}
		return false;
	}

	public function normalizedErrorReturn($result, $die = true)
	{
		$defaultReturn = [[
			'codigoRetorno'  => 1,
			'mensajeRetorno' => $this->module->l(
				'There was an error in the request',
				'correosoficialapirouter'
			),
		]];

		$isError =
			empty($result) ||
			is_object($result) ||
			(isset($result[0]['codigoRetorno']) && $result[0]['codigoRetorno'] > 0) ||
			(isset($result['codigoRetorno']) && $result['codigoRetorno'] > 0) ||
			(isset($result[0]['codigoRetorno']) && $result[0]['codigoRetorno'] == -1);

		if ($isError) {
			$payload = empty($result) ? $defaultReturn : $result;
			return $this->sendErrorResponse($payload, $die);
		}
	}

	private function sendErrorResponse(array $payload, bool $die)
	{
		if ($die === false) {
			return $payload;
		}

		header('Content-Type: application/json');
		http_response_code(500);
		die(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}


	public function setCustomsDescArray( &$payload, $origin = 'order', $ps_order = null ) {
		// Obtenemos todas las descripciones aduaneras de los bultos y las indexamos en payload como 'customs_desc_array'
		// es una solución de interación, explode y parseo, igual es mejorable
		$customs_desc_array = array_filter($payload['order_form'], function ( $key ) {
			return strpos($key, 'customs_desc') === 0;
		}, ARRAY_FILTER_USE_KEY);
		
				
		if ($payload['order_form']['require_customs_doc'] && $origin == 'utilities') {

			$orderUnits = 0;
			foreach ($ps_order->getProducts() as $product_data) {
				$orderUnits = $orderUnits + $product_data["product_quantity"];
			}

			foreach ($payload['info_bulto'] as $key => $bultos) {
				$desc_data_array = array(
					'valor_neto'           => $ps_order->total_products,
					'weight'               => $payload['info_bulto'][$key]['weight'] * 1000,
					'unidades'             => $orderUnits,
				);

				$customs_tariff_radio_config_value = ( new CorreosOficialConfig )->getValueByName('TariffRadio');
				$customs_desc_config_value = ( new CorreosOficialConfig )->getValueByName('DefaultCustomsDescription');
				$customs_ntarif_config_value = ( new CorreosOficialConfig )->getValueByName('Tariff');
				$customs_ntarif_desc_config_value = ( new CorreosOficialConfig )->getValueByName('TariffDescription');
				$customs_origin_country_config_value = ( new CorreosOficialConfig )->getValueByName('CountryOriginByDefault');

				if ($customs_tariff_radio_config_value == 'on') {
					$len_ntarifario = strlen($customs_ntarif_config_value);
					if ($len_ntarifario == 6 || $len_ntarifario == 8 || $len_ntarifario == 10) {
						$desc_data_array['numero_tarifario']         = $customs_ntarif_config_value;
						$desc_data_array['descripcion_aduanera']     = $customs_ntarif_desc_config_value;
						$desc_data_array['origin_country']           = !empty($customs_origin_country_config_value) ? $customs_origin_country_config_value : '';
					}
				} else {
					$desc_data_array['numero_tarifario']     = '';
					$desc_data_array['descripcion_aduanera'] = $customs_desc_config_value;
					$desc_data_array['origin_country']       = !empty($customs_origin_country_config_value) ? $customs_origin_country_config_value : '';
				}

				$payload['customs_desc_array'][$key][$key] = array_map('trim', $desc_data_array);
			}
		} else {
			foreach ($customs_desc_array as $key => $desc) {
				$desc_data      = str_replace(array( '€', 'KG', 'UNID.' ), '', $desc);
				$desc_data      = explode(' • ', $desc_data);
				$desc_data   	= array_map('trim', $desc_data);

				$desc_data_array = array(
					'valor_neto'           => $desc_data[2],
					'weight'               => $desc_data[3] * 1000,
					'unidades'             => $desc_data[4],
					'origin_country'       => isset($desc_data[5]) ? $desc_data[5] : '',
				);

				$len_ntarifario = strlen($desc_data[0]);
				if ($len_ntarifario == 6 || $len_ntarifario == 8 || $len_ntarifario == 10) {
					$desc_data_array['numero_tarifario']         = $desc_data[0];
					$desc_data_array['descripcion_aduanera']     = $desc_data[1];
				} else {
					$desc_data_array['numero_tarifario']         = '';
					$desc_data_array['descripcion_aduanera']     = $desc_data[0];
				}
				
				$customs_desc = explode('_', $key);
				$payload['customs_desc_array'][$customs_desc[2]][$customs_desc[3]] = array_map('trim', $desc_data_array);
			}
		}
	}


	public function getCountryName($iso_code)
	{
		if (empty($iso_code)) {
			return null;
		}

		$id_lang = (int)Context::getContext()->language->id;
		$country = Country::getByIso($iso_code);

		if (!$country) {
			return null;
		}

		return Country::getNameById($id_lang, $country);
	}

	// Lo dejo aquí temporalmente
	public function getStatus( $search ) {
		if (( new CorreosOficialConfig )->getValueByName('ShowShippingStatusProcess') == 'on') {
			return ( new CorreosOficialConfig )->getValueByName( $search );
		}
		return false;
	}

}
