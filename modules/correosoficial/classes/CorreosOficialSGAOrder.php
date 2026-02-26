<?php

/**
 * Clase genérica para todo lo relacionado con Pedidos
 *
 * @author    Grupo-Correos
 * @copyright 2022-2023
 * @license   see file: LICENSE.txt
 * @category  PrestaShop
 * @category  Module
 */

namespace CorreosOficial\Classes;

if (!defined('_PS_VERSION_')) {
    exit;
}

// use Classes\CorreosEcomSGAAddressOrder;
// use Commons\Config;
// use Configuration;
// use CorreosEcomSGACommonLib\CorreosEcomSGAAPI;
// use CorreosEcomSGACommonLib\Log;
// use CorreosEcomSGACommonLib\Utils;
// use CorreosEcomSGACommonLib\dao\CorreosEcomDAO_PS;
// use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;
// use \DateTime;

class CorreosOficialSGAOrder
{
    // /**
    //  * Actualiza el pedido en Sislog
    //  * @param mixed $params Contiene información del pedido
    //  */
    // public static function updateOrder($params)
    // {
    //     $reference = '';
    //     $companyTransport = '';
    //     $serviceProduct = '';
    //     $carrier = '';

    //     $url = CORREOS_ECOM_SGA_OUTGOING_ORDER_URL;
    //     Utils::writeToLog("URL " . $url);

    //     Utils::writeToLog("Actualizando pedido " . $params['id_order'] . " in Sislog");

    //     $order = new \Order($params['id_order']);
    //     $addressDelivery = new CorreosEcomSGAAddressOrder($order);

    //     // referencia de la orden/pedido
    //     $order_reference = empty($order->reference) ? $order->id : $order->reference ;

    //     $clientPhone = $addressDelivery->phone;

    //     if (!$clientPhone) {
	// 		$clientPhone = '';
	// 	}else{
	// 		// Filtros a aplicar  RN30 - ID00015194
	// 		$clientPhone = str_replace('+34', '', $clientPhone);
	// 		$clientPhone = str_replace('+351', '', $clientPhone);
	// 		$clientPhone = str_replace(' ', '', $clientPhone);
	// 	}

    //     $transportComments = '';

    //     if (!empty($order->getFirstMessage())) {
    //         $transportComments = str_replace(array("\r\n", "\n"), " ", $order->getFirstMessage());
    //         $transportComments = substr($transportComments, 0, 256);
    //     }

    //     date_default_timezone_set("Europe/Madrid");
    //     $registryDate = date("Y-m-d\TH:i:s+01:00", time());


    //     // Obtenemos el carrier
    //     $dao = new CorreosEcomDAO_PS();

    //     $carrier = $dao->readRecord('correos_oficial_products', 'where id_carrier=' . $order->id_carrier);

    //     if ($carrier) {

    //         // Si es un producto de tipo oficina o citypaq, obtenemos referencia
    //         if ($carrier->product_type && ($carrier->product_type == 'citypaq' || $carrier->product_type == 'office')) {
    //             $reference = $dao->readRecord('correos_oficial_requests', 'where id_cart=' . $order->id_cart, 'reference_code');
    //         }

    //         // Producto
    //         $serviceProduct = $carrier->codigoProducto;

    //         // swich case para company
    //         switch ($carrier->company) {
    //             case 'Correos':
    //                 $companyTransport = 11;
    //                 break;
    //             case 'CEX':
    //                 $companyTransport = 1;
    //                 break;
    //             default:
    //                 $companyTransport = '';
    //                 break;
    //         }
    //     }

    //     $products = $order->getProducts();

    //     $details = array();
    //     $details_error = array();

    //     $n = 1;
    //     foreach ($products as $product) {

    //         // Producto tipo Pack
    //         if (\Pack::isPack($product['id_product'])) {
    //             $idProduct = $product['id_product'];
    //             $productQuantity = $product['product_quantity'];
    //             $pack = new \Pack($idProduct);
    //             $packItem = $pack->getItems($idProduct, Config::get('PS_LANG_DEFAULT'));
    //             foreach ($packItem as $item) {

    //                 $itemArray = (array) $item;
    //                 $productReference = $itemArray['reference'];
    //                 $packQuantity = $itemArray['pack_quantity'];
    //                 $totalQuantity = (int) $packQuantity * (int) $productQuantity;

    //                 $product_item_details = array(
    //                     'lineCode' => $n,
    //                     'itemId' => strtoupper($productReference),
    //                     'quantityOrdered' => (int) $totalQuantity,
    //                     'variant1' => '0',
    //                     'variant2' => '0',
    //                     'variableLogistic' => 0,
    //                     'formatType' => 'U',
    //                     'manufactureBatch' => '',
    //                     'comments' => '',
    //                     'serialNumbers' => array()
    //                 );
    //                 $n++;

    //                 // Si el producto no es virtual añadimos para envío
    //                 if(!$item->is_virtual){
    //                     $details[] = $product_item_details;
    //                 // Si es descartado lo añadimos a un array de errores
    //                 }else{
    //                     $details_error[] = $product_item_details;

    //                     $message = 'Artículo: ' . strtoupper($productReference) . ' No es de tipo físico, no se procesará.';
    //                     self::writeToOrdersLog($order->id, $order_reference, 'VERART', $message);
    //                 }
    //             }

    //         // Producto individual
    //         } else {
    //             $product_details =  array(
    //                 'lineCode' => $n,
    //                 'itemId' => strtoupper($product['product_reference']),
    //                 'quantityOrdered' => (int) $product['product_quantity'],
    //                 'variant1' => '0',
    //                 'variant2' => '0',
    //                 'variableLogistic' => 0,
    //                 'formatType' => 'U',
    //                 'manufactureBatch' => '',
    //                 'comments' => '',
    //                 'serialNumbers' => array()
    //             );
    //             $n++;

    //             // Si el producto no es virtual añadimos para envío
	// 			if(!$product['is_virtual']){
	// 				$details[] = $product_details;
	// 			// Si es descartado lo añadimos a un array de errores
	// 			}else{
	// 				$details_error[] = $product_details;

	// 				$message = 'Artículo: ' . strtoupper($product['product_reference']) . ' No es de tipo físico, no se procesará.';
	// 				self::writeToOrdersLog($order->id, $order_reference, 'VERART', $message);
	// 			}


    //         }
    //     }

	// 	// Si no tenemos artículos físicos a procesar, devolvemos error
	// 	if(($n - 1) === count($details_error)){
    //         $message = \Context::getContext()->getTranslator()->trans('The order does not contain physical items to be sent to the warehouse', [], 'Modules.Correosecomsga.Admin');
    //         return [
    //             "output" => json_encode(["message"=>$message, "status"=>"KO", "status_code"=>406]),
    //             "status" => 406
    //         ];
	// 	}

    //     // sobreescribimos el array details 
    //     // agrupando sus elementos para los productos con mismo "itemId"
    //     $details = Utils::groupArrayDetailsByItemId($details);

    //     // RN70: truncamos algunos campos
    //     $addressDelivery_truncated  = substr($addressDelivery->address1 . ' ' . $addressDelivery->address2, 0, 80);
    //     $cityDelivery_truncated     = substr($addressDelivery->city, 0, 40);
    //     $stateDelivery_truncated    = ($addressDelivery->state != null) ? substr($addressDelivery->state, 0, 40) : substr($addressDelivery->city, 0, 40);
    //     $clientName_truncated       = substr($addressDelivery->firstname . ' ' . $addressDelivery->lastname, 0, 75);

    //     $outGoingOrderId = (string) $order->id;

    //     $data = array(
    //         'header' => array(
    //             'division' => '0',
    //             'warehouse' => Config::get('CORREOS_ECOM_SGA_STORE'),
    //             'transmissionDate' => $registryDate,
    //             'serviceDate' => $registryDate,
    //             'orderType' => 'PS',
    //             'groupingType' => '',
    //             'indUrgency' => 0,
    //             'indNotApproved' => 'N',
    //             'indAdvancedPrinting' => 'N',
    //             'nameCompanyTrans' => '',
    //             'indExpedition' => 'S',
    //             'outgoingOrderId' => $outGoingOrderId,
    //             'weightOrder' => 0,
    //             'volumeOrder' => 0,
    //             'addressDelivery' => $addressDelivery_truncated,
    //             'cityDelivery' => $cityDelivery_truncated,
    //             'stateDelivery' => $stateDelivery_truncated,
    //             'zipCodeDelivery' => $addressDelivery->postcode,
    //             'countryDelivery' => $addressDelivery->iso_country,
    //             'comments' => '',
    //             'itemFab' => '',
    //             'variant1Fab' => '',
    //             'variant2Fab' => '',
    //             'variableLogisticFab' => 0,
    //             'orderSalesFinished' => '',
    //             'clientName' => $clientName_truncated,
    //             'clientPhone' => $clientPhone,
    //             'clientEmail' => $addressDelivery->email,
    //             'clientIdentityNumber' => $addressDelivery->dni != null ? $addressDelivery->dni : '',
    //             'territoryCode' => '',
    //             'clientOrder' => $outGoingOrderId,
    //             'MASCode' => '',
    //             'indicatorPortes' => 'P',
    //             'transportComments' => $transportComments,
    //             'clientBulkCode' => '',
    //             'clientBulkReference' => '',
    //             'senderEmail' => '',
    //             'senderPhone' => '',
    //             'deliveryNoteSigned' => '',
    //             'goodsType' => '',
    //             'reference' => '',
    //             'invoiceReference' => '',
    //             'refundNumber' => ''
    //         ),
    //         'detail' => $details
    //     );

    //     // si tenemos $reference añadimos el campo a indice header
    //     if ($reference) {
    //         $data['header']['reference'] = $reference->reference_code;
    //     }

    //     // si tenemos $companyTransport añadimos el campo a indice header
    //     if ($companyTransport) {
    //         $data['header']['companyTransport'] = $companyTransport;
    //     }

    //     // si tenemos $serviceProduct añadimos el campo a indice header
    //     // WIP: IMPLEMENTACION CON MODULO TRANSPORTE
    //     if ($serviceProduct) {
    //         $data['header']['serviceProduct'] = $serviceProduct;
    //     }

    //     // Si es un reembolsos añadimos los campos
    //     $IBAN = '';
    
    //     $selectedPaymentMethod = $dao->getConfigValue('CashOnDeliveryMethod', $order->id_shop);

    //     if ($order->module == $selectedPaymentMethod) {
    //         $data['header']['amountRefund'] = floatval($order->total_paid);
    //         $IBAN = $dao->readRecord('correos_oficial_configuration', 'where name="BankAccNumberAndIBAN" AND id_shop=' . $order->id_shop, 'value');
    //         if ($IBAN) {
    //             $data['header']['accountNumber'] = CorreosOficialCrypto::decrypt($IBAN->value);
    //         } else {
    //             $data['header']['accountNumber'] = '';
    //         }
    //     }

    //     // **** RN60 **** se comprueba stock disponible de los artículos del pedido antes de la llamada addOutgoingOrder
    //     // instanciamos la clase para el Stock
    //     $correosEcomSGAStock = new CorreosEcomSGAStock();

    //     // anotación en la tabla de log: wp_correos_ecom_sga_orders_log
    //     $message = 'Iniciamos pedido.';
    //     self::writeToOrdersLog($order->id, $order_reference, 'INIPED', $message);

    //     // Si el check de 'Comprobar stock en el pedido de venta' está activo...
    //     if (Configuration::get('CORREOS_ECOM_SGA_ORDER_UPDATE_STOCK')) {
                    
    //         // Por cada artículo se ha de verificar si se permite realizar el pedido sin stock suficiente.
    //         // IMPORTANTE: no podemos hacer esto iterando el array $orderProductsStock, porque ese array contiene
    //         //   solo los productos con stock, y nosotros necesitamos que si el producto no tiene stock y
    //         //   si tiene permitido el backorder, considerar ese producto en la orden del pedido.
    //         //   Por eso habrá que usar la matriz de $details y comprobar el stock de cada producto, por separado.
    //         foreach($details as $detail) {
                
    //             // obtenemos el objeto de producto a partir del SKU
    //             $product_sku    = $detail['itemId'];
    //             $product        = self::getProductBySKU($product_sku);
                
    //             // La llamada a la consulta de stock se registra en tabla de log con la anotación REQSTO
    //             // y en información el contenido de la request
    //             $message = 'Consultamos el Stock del producto con SKU: '. $product_sku;
    //             self::writeToOrdersLog($order->id, $order_reference, 'REQSTO', $message);
                
    //             // consultar el stock de cada uno de los artículos para verificar si hay existencias en almacén
    //             $productStock = $correosEcomSGAStock->getProductStockBySKU($product_sku);
            
    //             // si hay algún error... // TESTING 
    //             //$productStock["status"]=403; //probar varios status de error
    //             if($productStock["status"]!=200) {
    //                 $message  = json_decode($productStock['output'])->returnMessage;
    //                 $info    = $productStock["output"];
    //                 self::writeToOrdersLog($order->id, $order_reference, 'ERROR', $message , $info);
    //                 return $productStock;
    //             } 
                
    //             // La respuesta debe guardarse en la tabla de log con la anotación RESSTO
    //             // y en información el contenido del response
    //             $message = 'Respuesta de la consulta del Stock del producto con SKU: '. $product_sku;
    //             $info    = json_encode($productStock);
    //             self::writeToOrdersLog($order->id, $order_reference, 'RESSTO', $message , $info);

    //             // Si la consulta de stock no se puede realizar se realiza la anotación ERROR
    //             // y en información se alimenta la descripción del problema
    //             // TESTING $productStock=null;
    //             if (is_null($productStock)) {
    //                 $message   = 'No se ha podido realizar la consulta del Stock del producto con SKU: '. $product_sku;
    //                 self::writeToOrdersLog($order->id, $order_reference, 'ERROR', $message);
                   
    //                 // Cancelar el pedido
    //                 $respuesta_error_consulta =  [
    //                     "output" => json_encode(["message"=>$message, "status"=>"KO", "code"=>"200"]),
    //                     "status" => 200
    //                 ];
    //                 return $respuesta_error_consulta; 
                  
    //             }

    //             // Por cada artículo se ha de verificar si se permite realizar el pedido sin stock suficiente
    //             // NOTA: el campo que guarda si se permiten 'barckorders' es 'out_of_stock' de la tabla ps_stock_available 
    //             //       $product->out_of_stock lo coje del campo 'out_of_stock' de la tabla 'ps_product' el cual siempre vale 2, aunque cambies el Comportamiento desde el Administrador
    //             //       Solución: crear un método para averiguar ese dato, correctamente ya que $product->out_of_stock no nos sirve
    //             //$permitido_sin_stock = ($product->out_of_stock == 1) ? true : false; // 0 - No se permite  / 1 - Sí se permite  / 2 - No se permite(comportamiento por defecto en PS)
    //             $permitido_sin_stock = self::getProductOutOfStockById($product->id);
    //             $decoded = json_decode($productStock['output']);
    //             $stock_producto = $decoded->data->stockCheckItem[0]->quantityAvailable ?? 0; // si null entonces 0
    //             $cantidad_solicitada_producto   = $detail['quantityOrdered'];

    //             if ($permitido_sin_stock) {
                    
    //                 $message   = 'Artículo: '. $product_sku .' / Stock: '. $stock_producto .'  El artículo se encuentra configurado para poder realizar pedido sin stock.';
    //                 self::writeToOrdersLog($order->id, $order_reference, 'VERART', $message);

    //             } else { // no permitimos sin Stock suficiente
                    
    //                 $hay_stock = ($stock_producto >= $cantidad_solicitada_producto) ? true : false  ;
    //                 if ($hay_stock) {
    //                     $message   = 'Artículo: '. $product_sku .' / Stock: '. $stock_producto .'  Se permite la venta del artículo, stock suficiente.';
    //                 } else {
    //                     $message   = 'Artículo: '. $product_sku .' / Stock: '. $stock_producto .'  No se permite la venta del artículo, stock insuficiente ya que se solicitan '. $cantidad_solicitada_producto .' unidades.';
    //                 }
                    
    //                 self::writeToOrdersLog($order->id, $order_reference, 'VERART', $message);

    //                 if (!$hay_stock) {
    //                     // Cancelar la creación del pedido. No se permite el pedido porque hay artículos sin stock.
    //                     $respuesta_sin_stock =  [
    //                         "output" => json_encode(["message"=>$message, "status"=>"KO", "code"=>"200"]),
    //                         "status" => 200
    //                     ];
    //                     return $respuesta_sin_stock; 
    //                 }

    //             }

    //         }

    //     } // fin Si el check de 'Comprobar stock en el pedido de venta' está activo...


    //     // Si llegamos hasta aquí es que se permite hacer la llamada API Warehouse
    //     //   bien porque el checkbox de 'Comprobar stock en el pedido de venta' esté desactivado
    //     //   bien porque se comprueba el stock, y hay stock

    //     // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
    //     $message = "Llamamos a la API";
    //     $info   = json_encode($data);
    //     self::writeToOrdersLog($order->id, $order_reference, 'REQPED', $message , $info, $url);


    //     // llamada API Warehouse
    //     $correosEcomSGAAPI = new CorreosEcomSGAAPI();
    //     $data = json_encode($data);
    //     $outGoingOrderResult = $correosEcomSGAAPI->outGoingOrder($url, $data);

    //     // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
    //     $message = "Respuesta de la llamada a la API";
    //     $info   = json_encode($outGoingOrderResult);
    //     self::writeToOrdersLog($order->id, $order_reference, 'RESPED', $message , $info);

    //     if ($outGoingOrderResult['status'] == 200) {

    //         Utils::writeToLog("Conectividad con servicio Sislog OK: " . $outGoingOrderResult['status']);
        
    //     } else {

    //         $error = " - ID Pedido " . $order->id . " - Error 11010: Error de conectividad con servicio Sislog Status Code: " . $outGoingOrderResult['status'];
    //         Utils::writeToLog($error);
    //         Log::writeToCronErrorLog($error);

    //         // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
    //         $message = $error;
    //         self::writeToOrdersLog($order->id, $order_reference, 'ERROR', $message);
    //         return $outGoingOrderResult; 

    //     }
    //     // **** fin RN60 **** se comprueba stock disponible de los artículos del pedido antes de la llamada addOutgoingOrder


    //     Utils::writeToLog(print_r($data, true));
    //     Utils::writeToLog(print_r($outGoingOrderResult, true));

    //     return $outGoingOrderResult;
    // }


    // /**
    //  * Método para escribir en la tabla `wp_correos_ecom_sga_orders_log`
    //  * que es donde se guarda el historial de las órdenes de pedido
    //  *
    //  * @param int $idOrder El ID de la orden.
    //  * @param string $order_reference La referencia de la orden.
    //  * @param string $action La acción realizada
    //  * @param string|null $message (Opcional) Mensaje adicional relacionado con la acción.
    //  * @param string|null $info (Opcional) Información adicional relacionada con la acción. Viene en formato JSON.
    //  * @param string|null $url (Opcional) URL de la llamada a la API
    //  */
    // public static function writeToOrdersLog($idOrder, $order_reference, $action, $message=null, $info=null, $url=null)
    // {
    //     // objeto global para acceso a la base de datos
    //     $db = \Db::getInstance();
        
    //     $db->insert(
    //         'correos_ecom_sga_orders_log',
    //         array(
    //             'order_id'  => $idOrder,
    //             'order_ref' => $order_reference,
    //             'action'    => $action,
    //             'message'   => $message,
    //             'info'      => ($info === null) ? json_encode(null) : $info,
    //             'url'       => $url
    //         )
    //     );

    // }

    // /**
    //  * Obtiene un objeto Product a partir de un SKU.
    //  *
    //  * @param string $sku El SKU del producto.
    //  * @return Product|false Retorna un objeto Product si se encuentra un producto con el SKU dado, o false si no se encuentra.
    //  */
    // public static function getProductBySKU($sku) {
    //     $sql = "SELECT p.id_product
    //             FROM " . _DB_PREFIX_ . "product p
    //             LEFT JOIN " . _DB_PREFIX_ . "product_attribute pa ON (p.id_product = pa.id_product)
    //             WHERE p.reference = '" . pSQL($sku) . "' OR pa.reference = '" . pSQL($sku) . "'; ";
    
    //     $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);
    //     $product_id = $db->getValue($sql);
    
    //     if ($product_id) {
    //         return new \Product($product_id);
    //     }
    
    //     return false;
    // }
    

    // /**
    //  * Obtiene si se permiten backorders de un Producto
    //  *
    //  * @param int $product_id El id del producto.
    //  * @return true|false Retorna un booleano.
    //  */
    // public static function getProductOutOfStockById($product_id) {
    //     $sql = "SELECT sa.out_of_stock
    //             FROM " . _DB_PREFIX_ . "stock_available sa
    //             WHERE sa.id_product = ". (int)$product_id; // Convertimos a entero para evitar inyección SQL
    
    //     $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);
    //     $out_of_stock = $db->getValue($sql);
    
    //     $result = ($out_of_stock == 1) ? true : false; // 0 - No se permite  / 1 - Sí se permite  / 2 - No se permite(comportamiento por defecto en PS)
            
    //     return $result;
    // }


    // /**
    //  * Método para leer el historial/log de un pedido a partir del idOrder
    //  * en la tabla `ps_correos_ecom_sga_orders_log`
    //  * que es donde se guarda el historial de las órdenes de pedido
    //  *
    //  * @param int $idOrder El ID de la orden/pedido.
    //  */
    // public static function getOrderLogByIdOrder($idOrder)
    // {
    //     // objeto global para acceso a la base de datos
    //     $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);
 
    //     $sql = "SELECT * FROM ". _DB_PREFIX_ ."correos_ecom_sga_orders_log WHERE order_id={$idOrder};";

    //     $result = $db->executeS($sql);

    //     return $result;
    // }

    // /**
    //  * Método que actualiza los estados de todos los pedidos anteriores a x días
    //  * Este método es llamado desde el Cron de Seguimiento de Estado de Pedido
    //  *
    //  */
    // public static function updateAllOrdersStatuses()
    // {
    //     // llamamos al servicio findOutgoingOrdersSituation de API Warehouse
    //     // llamada API Warehouse
    //     //$url = CORREOS_ECOM_SGA_OUTGOING_ORDERS_SITUATION_URL;

    //     $owner      = Config::get('CORREOS_ECOM_SGA_OWNER');
    //     $customer   = Config::get('CORREOS_ECOM_SGA_CUSTOMER');
    //     $store      = Config::get('CORREOS_ECOM_SGA_STORE');
    //     $dias       = Config::get('CORREOS_ECOM_SGA_ORDER_STATUS_TRACKING_DAYS');
    //     $str_dias   = '-'.$dias.' days';

    //     // parámetros de la llamada a la API
    //     $today_obj = new DateTime(date("Y-m-d H:i:s"));
    //     $today_obj->modify($str_dias); // Resta CORREOS_ECOM_SGA_ORDER_STATUS_TRACKING_DAYS días
    //     //$today_obj->modify('-120 days'); // Resta 120 días TESTING
    //     $fromOrderDate = $today_obj->format('Y-m-d\TH:i:s\Z'); // fecha de hace 20 días en formato ISO8601
    //     $toOrderDate = date("Y-m-d\TH:i:s\Z", strtotime(date("Y-m-d H:i:s"))); // fecha de hoy formateada

    //     $dataArray = [
    //         'warehouse'         => $store,
    //         'client'            => $customer,
    //         'fromOrderDate'     => $fromOrderDate,
    //         'toOrderDate'       => $toOrderDate
    //     ];
    //     $newurl = http_build_query($dataArray);
    //     $url = CORREOS_ECOM_SGA_OUTGOING_ORDERS_SITUATION_URL . "?" . $newurl;
        
        
        
    //     Utils::writeToLog("URL " . $url);
    //     Utils::writeToLog("Llamada a API warehouse: FindOutgoingOrdersSituation");
        
    //     Utils::writeToOrderStatusTrackingCronLog("Inicio actualización estados de pedidos.");


    //     $correosEcomSGAAPI = new CorreosEcomSGAAPI();
    //     $data = array();
    //     $resultAPI = $correosEcomSGAAPI->findOutgoingOrdersSituation($url, $data);

    //     if ($resultAPI['status'] == 200) {
    //         Utils::writeToLog("Conectividad con servicio Sislog OK: " . $resultAPI['status']);
    //         Utils::writeToOrderStatusTrackingCronLog("Conectividad con servicio Sislog OK: " . $resultAPI['status']);


    //         $resultAPIDecoded = json_decode($resultAPI['output']);

    //         $outgoingOrders = ($resultAPIDecoded->responseStatus->totalResults) ? $resultAPIDecoded->data->outgoingOrders : null;

    //         if ($outgoingOrders) {
    //             foreach ($outgoingOrders as $order) {
    //                 //guardamos en el Log del Cron de Seguimiento de Estado de Pedido
    //                 Utils::writeToOrderStatusTrackingCronLog("Llamada de estado del Pedido:[". $order->externalOrder."]");
                    
                    
    //                 //objeto del pedido en el Administrador
    //                 $obj_order = new \Order((int)$order->externalOrder);

    //                 //si existe el pedido...
    //                 if($obj_order->getCurrentState()) {
    //                         //guardamos en el Log del Cron de Seguimiento de Estado de Pedido
    //                         Utils::writeToOrderStatusTrackingCronLog("Retorno de estado de Pedido:[". $order->orderSituation ."]");
    //                         $dao = new CorreosEcomDAO_PS();

    //                         $ShowShippingStatusProcessActive = $dao->getConfigValue('ShowShippingStatusProcess', $obj_order->id_shop);

    //                         // Si el pedido cambia de estado y el estado al que cambia es EX
    //                         if ($order->orderSituation == "EX" && $ShowShippingStatusProcessActive != 'on') {

    //                             $estado_actual = $obj_order->getCurrentState();

    //                             $mapeo_EX = Config::get('CORREOS_ECOM_SGA_ORDER_STATUS_TRACKING_EX');

    //                             // solo si el estado del pedido es diferente al que viene ahora...
    //                             if ($estado_actual!=$mapeo_EX) {
    //                                 // si el pedido está en EX (completado) se recupera el código de envío
    //                                 // establecer el código del envío en el pedido actualizándolo con el valor firstBulkDispatch del primer bulto
    //                                 if (is_null($order->firstBulkDispatch)) {
    //                                     Utils::writeToOrderStatusTrackingCronLog("ERROR: No existe firstBulkDispatch en el pedido [". $order->externalOrder ."]");
    //                                 } else {
    //                                     // código del envío en el pedido --> Número de seguimiento, del Shipment Tracking
    //                                     $numero_seguimiento = $order->firstBulkDispatch;

    //                                     // guardamos el número de seguimiento en el campo 'shipping_number' de la tabla 'ps_orders'
    //                                     // de forma directa sobre la base de datos...
    //                                     //$sql = 'UPDATE `'._DB_PREFIX_.'orders` SET `shipping_number` = "'.pSQL($numero_seguimiento).'" WHERE `id_order` = '.(int)$obj_order->id;
    //                                     //\Db::getInstance()->execute($sql);
    //                                     // usando la API de Prestashop...
    //                                     $obj_order->setWsShippingNumber($numero_seguimiento);
                                        
    //                                     // apuntamos en el historial del pedido el nuevo estado del pedido 
    //                                     $order_reference = empty($obj_order->reference) ? $obj_order->id : $obj_order->reference;
    //                                     // recuperamos el texto del estado, para que sea más descriptivo
    //                                     $nombre_nuevo_estado = (new \OrderState($mapeo_EX))->name; 
    //                                     $message   = "Seguimiento de Estado de Pedido - Nuevo estado del Pedido: ". $nombre_nuevo_estado[1];
    //                                     self::writeToOrdersLog($obj_order->id, $order_reference, 'APIOST', $message);
                                        
    //                                     // establecer el estado del pedido como Preparado 
    //                                     $obj_order->setCurrentState($mapeo_EX);
                                        
    //                                     // escribimos en el log del cron del Seguimiento de Estado de Pedido
    //                                     Utils::writeToOrderStatusTrackingCronLog("Pedido:[{$order->externalOrder}] Estado:[{$estado_actual}] Estado SGA:[{$order->orderSituation}] Estado final:[{$mapeo_EX}]");                   
    //                                 }
    //                             }
    //                         }
    //                 } else { // todo lo que no sea EX lo tratamos como PE
                                
    //                     // si el pedido tiene más de 20 días,  actualización en el historial del pedido indicando "Expirado plazo de consulta de preparación"
    //                     $fecha_pedido   = new DateTime($order->orderDate);
    //                     $fecha_actual   = new DateTime();
    //                     $diferencia = $fecha_pedido->diff($fecha_actual)->days;

    //                     if ($diferencia > 20) { 
    //                         //añadir el mensaje en el historial del pedido
    //                         $order_reference = empty($obj_order->reference) ? $obj_order->id : $obj_order->reference;
    //                         $message   = "Expirado plazo de consulta de preparación.";
    //                         self::writeToOrdersLog($obj_order->id, $order_reference, 'APIOST', $message);
    //                     } else {
    //                         // mapeo de PE 
    //                         $mapeo_PE = Config::get('CORREOS_ECOM_SGA_ORDER_STATUS_TRACKING_PE');
    //                         //asignamos el mapeo al estado de la orden  
    //                         $obj_order->setCurrentState($mapeo_PE);
    //                     }
    //                 } 
    //                 // si no existe dicho pedido:
    //                 Utils::writeToOrderStatusTrackingCronLog("No existe el pedido [". $order->externalOrder."]");
    //             } 

    //         } else {
    //             $mensaje = "SISLOG no ha encontrado pedidos en la llamada a FindOutgoingOrdersSituation";
    //             Utils::writeToLog($mensaje);
    //             Utils::writeToOrderStatusTrackingCronLog($mensaje);
    //         }

    //     } else {
    //         $error = "Error 11012: Error de conectividad con servicio Sislog Status Code: " . $resultAPI['status'];
    //         Utils::writeToLog($error);
    //         Utils::writeToOrderStatusTrackingCronLog($error);
    //         Log::writeToCronErrorLog($error);
    //     }

    //     Utils::writeToLog(print_r($resultAPI, true));


    //     Utils::writeToOrderStatusTrackingCronLog("Fin actualización estados de pedidos.");

    //     if (count($resultAPI)) {
    //         return $resultAPI;
    //     } else {
    //         Utils::writeToOrderStatusTrackingCronLog("No se ha realizado ninguna acción.");
    //     }


    // }

    // Recuperamos los pedidos que han sido enviados al Almacén de Correos
    public static function getOrdersSentToWarehouse()
    {
        // $db     = \Db::getInstance(_PS_USE_SQL_SLAVE_);
        // $sql    = "SELECT * FROM ". _DB_PREFIX_ ."correos_ecom_sga_orders_status;";
        
        // $result = $db->executeS($sql);
        // return $result;
        return [];
    }

    // public static function insertOrdersSentToWarehouse() {
    //     $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);
    //     $orders = $db->executeS('SELECT id_order FROM ' . _DB_PREFIX_ . 'orders WHERE current_state = ' . (int) Configuration::get('CORREOS_ECOM_SGA_STATUS_OK'));
    
    //     foreach ($orders as $order) {
    //         $orderId = (int) $order['id_order'];
    
    //         // Verificamos si el pedido ya existe en la tabla de estados
    //         $exists = $db->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'correos_ecom_sga_orders_status WHERE order_id = ' . $orderId);
    
    //         if ($exists) {
    //             // Si ya existe, actualizamos el estado
    //             $db->update('correos_ecom_sga_orders_status', 
    //                 ['status' => Configuration::get('CORREOS_ECOM_SGA_STATUS_OK')],
    //                 'order_id = ' . $orderId
    //             );
    //         } else {
    //             // Si no existe, insertamos un nuevo registro
    //             $db->insert('correos_ecom_sga_orders_status', [
    //                 'order_id' => $orderId,
    //                 'status'   => Configuration::get('CORREOS_ECOM_SGA_STATUS_OK')
    //             ]);
    //         }
    //     }
    // }

    // public static function insertOrderSentToWarehouse($id_order) {
    //     $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);
    //     $exists = $db->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'correos_ecom_sga_orders_status WHERE order_id = ' . $id_order);
    
    //     if ($exists) {
    //         // Si ya existe, actualizamos el estado
    //         $db->update('correos_ecom_sga_orders_status', 
    //             ['status' => Configuration::get('CORREOS_ECOM_SGA_STATUS_OK')],
    //             'order_id = ' . $id_order
    //         );
    //     } else {
    //         // Si no existe, insertamos un nuevo registro
    //         $db->insert('correos_ecom_sga_orders_status', [
    //             'order_id' => $id_order,
    //             'status'   => Configuration::get('CORREOS_ECOM_SGA_STATUS_OK')
    //         ]);
    //     }
    // }
}
