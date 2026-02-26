<?php
namespace CorreosOficial\Classes;

use Address;
use Configuration;
use Context;
use CorreosOficialCarrier;
use Country;
use Customer;
use Order;
use State;
use CorreosOficial\Classes\CorreosOficialApiRouter;
use CorreosOficial\Models\CorreosOficialConfig;
use CorreosOficial\Models\CorreosOficialRequest;
use CorreosOficial\Models\CorreosOficialSgaOrdersLog;
use CorreosOficial\Models\CorreosOficialSgaOrdersStatus;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;
use Language;
use Module;
use OrderState;

if (! defined('_PS_VERSION_')) {
    exit;
}

// Estados para los pedidos
define("CORREOS_OFICIAL_SGA_ORDER_STATES", array(
    array(
        'alias' => 'SGA_STATUS_PREPARE',
        'name'  => 'Solicitar preparación Correos',
        'color' => '#F4CD06',
    ),
    array(
        'alias' => 'SGA_STATUS_OK',
        'name'  => 'Enviado OK Almacén Correos',
        'color' => '#F4CD06',
    ),
    array(
        'alias' => 'SGA_STATUS_KO',
        'name'  => 'Sin enviar Almacén Correos',
        'color' => '#F4CD06',
    ),
    array(
        'alias' => 'SGA_STATUS_CANCELLED',
        'name'  => 'Anular preparación',
        'color' => '#F4CD06',
    ),
));

/**
 * Clase genérica para lo relacionado con Senders
 */
class CorreosOficialSGA
{
    
    public function __construct()
    {
        
    }

    /**
     * Activa el SGA
     *
     * @return bool
     */
    public static function enableSGA()
    {
        // Enable SGA
        return true;
    }

    /**
     * Desactiva el SGA
     *
     * @return bool
     */
    public static function disableSGA()
    {
        // Disable SGA
        return true;
    }

    // Método que se encarga de controlar / actualizar los estados de los pedidos para el módulo
    public static function sgaOrderStatus()
    {

        $module = Module::getInstanceByName('correosoficial');
        if ($module) {

            // Buscamos los estados creados por el módulo	
            $states = OrderState::getOrderStates(Context::getContext()->language->id);
            $states = array_filter($states, function ($state) {
                return $state['module_name'] === 'correosoficial';
            });

            // Recorremos los estados en el config del módulo
            foreach (CORREOS_OFICIAL_SGA_ORDER_STATES as $statusConfig) {

                // Si está ya en $states usamos el id para Configuration, si no, añadimos nuevo
                $state = array_filter($states, function ($state) use ($statusConfig) {
                    return $state['name'] === $statusConfig['name'];
                });

                if (count($state)) {
                    $state = array_shift($state);
                    CorreosOficialConfig::setValueByName($statusConfig['alias'], $state['id_order_state']);
                } else {
                    $status = new OrderState();
                    $status->name = array();
                    foreach (Language::getLanguages() as $language) {
                        $status->name[$language['id_lang']] = $statusConfig['name'];
                    }
                    $status->send_email = false;
                    $status->color = $statusConfig['color'];
                    $status->module_name = 'correosoficial';
                    $status->hidden = false;
                    $status->delivery = false;
                    $status->logable = false;
                    $status->invoice = false;
                    $status->paid = false;
                    $status->unremovable = true;

                    if ($status->add()) {
                        CorreosOficialHelpers::writeToLog("sga", "Nuevo estado de pedido creado: " . $statusConfig['name']);

                        // Creamos configuración segun su alias
                        CorreosOficialConfig::setValueByName($statusConfig['alias'], $status->id);
                    } else {
                        CorreosOficialHelpers::writeToLog("sga", "No se ha podido crear el estado de pedido: " . $statusConfig['name']);
                    }
                }
            }

            if(!CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingPE')){
                CorreosOficialConfig::setValueByName('SGAOrderStatusTrackingPE', CorreosOficialConfig::getValueByName('SGA_STATUS_OK', Context::getContext()->shop->id));
            }

            if(!CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingError')){
                CorreosOficialConfig::setValueByName('SGAOrderStatusTrackingError', CorreosOficialConfig::getValueByName('SGA_STATUS_KO', Context::getContext()->shop->id));
            }

        }
    }

    /**
     * Envia un pedido de venta al Almacén de Correos
     * 
     * @param array $payloads Array de payloads con los datos del pedido
     * @return array Resultado de la llamada a la API
     */
    public static function sendOutgoingOrder($payloads)
    {
        $module = \Module::getInstanceByName('correosoficial');
        $APIRouter = new CorreosOficialApiRouter();

        $results = array();

        foreach($payloads as &$payload){

            CorreosOficialHelpers::writeToLog("sga", "Enviando pedido " . $payload['id_order'] . " a Sislog");

            // Añadimos Ownmer, Client y Warehouse
            $payload['ownerid']     = CorreosOficialConfig::getValueByName('SGAOwner', $payload['id_shop']);
            $payload['clientid']    = CorreosOficialConfig::getValueByName('SGACustomer', $payload['id_shop']);
            $payload['warehouse'] = CorreosOficialConfig::getValueByName('SGAStore', $payload['id_shop']);

            // Pedido
            $order = new Order($payload['id_order']);

            // Dirección envío
            $customer = new Customer($order->id_customer);
            $address = new Address($order->id_address_delivery);
            $state = new State($address->id_state);
            $country = new Country($address->id_country);

            $payload['addressDelivery'] = [
                'firstname' => $address->firstname,
                'lastname' => $address->lastname,
                'company' => $address->company,
                'address1' => $address->address1,
                'address2' => $address->address2,
                'city' => $address->city,
                'postcode' => $address->postcode,
                'phone' => $address->phone_mobile != null ? $address->phone_mobile : $address->phone,
                'email' => $customer->email,
                'dni' => $address->dni,
                'iso_country' => $country->iso_code,
                'state' => $state->name
            ];

            // referencia de la orden/pedido
            $payload['order_reference'] = empty($order->reference) ? $order->id : $order->reference;

            $clientPhone = $payload['addressDelivery']['phone'];

            if ($clientPhone) {
                // Filtros a aplicar  RN30 - ID00015194
                $payload['addressDelivery']['phone'] = str_replace('+34', '', $clientPhone);
                $payload['addressDelivery']['phone'] = str_replace('+351', '', $clientPhone);
                $payload['addressDelivery']['phone'] = str_replace(' ', '', $clientPhone);
            }

            // Notas del pedido
            $payload['transportComments'] = '';
            if (!empty($order->getFirstMessage())) {
                $payload['transportComments'] = str_replace(array("\r\n", "\n"), " ", $order->getFirstMessage());
                $payload['transportComments'] = substr($payload['transportComments'], 0, 256);
            }

            // Fecha de alta pedido en la tienda
            date_default_timezone_set("Europe/Madrid");
            $payload['registryDate'] = date("Y-m-d\TH:i:s+01:00", time());

            // TRANSPORTISTA

            // Obtenemos el producto de correos por el carrier del pedido
            $co_product = CorreosOficialCarrier::getCorreosProductByIdCarrierAndShop($order->id_carrier, $payload['id_shop']);

            // Si el pedido se ha registrado con un producto de correos
            if($co_product){

                // Si es un producto de tipo oficina o citypaq, obtenemos referencia
                $payload['reference'] = '';
                if ($co_product->get_product_type() && ($co_product->get_product_type() == 'citypaq' || $co_product->get_product_type() == 'office')) {
                    $request = (new CorreosOficialRequest())->getRequestByCartId($order->id_cart);
                    $payload['reference'] = $request['reference_code'];
                }

                // Código Producto
                $payload['serviceProduct'] = $co_product->get_codigoProducto();

                // Compañía
                switch ($co_product->get_company()) {
                    case 'Correos':
                        $payload['companyTransport'] = 11;
                        break;
                    case 'CEX':
                        $payload['companyTransport'] = 1;
                        break;
                    default:
                        $payload['companyTransport'] = '';
                        break;
                }

                // Delivery Type
                $payload['deliveryType'] = $co_product->get_mode();

            }

            // PRODUCTOS DEL PEDIDO

            $products = $order->getProducts();

            $payload['details'] = array();
            $payload['details_error'] = array();

            $n = 1;
            foreach ($products as $product) {

                // Producto tipo Pack
                if (\Pack::isPack($product['id_product'])) {
                    $idProduct = $product['id_product'];
                    $productQuantity = $product['product_quantity'];
                    $pack = new \Pack($idProduct);
                    $packItem = $pack->getItems($idProduct, Configuration::get('PS_LANG_DEFAULT'));
                    foreach ($packItem as $item) {

                        $itemArray = (array) $item;
                        $productReference = $itemArray['reference'];
                        $packQuantity = $itemArray['pack_quantity'];
                        $totalQuantity = (int) $packQuantity * (int) $productQuantity;

                        $product_item_details = array(
                            'lineCode' => $n,
                            'itemId' => strtoupper($productReference),
                            'quantityOrdered' => (int) $totalQuantity,
                            'variant1' => '0',
                            'variant2' => '0',
                            'variableLogistic' => 0,
                            'formatType' => 'U',
                            'manufactureBatch' => '',
                            'comments' => '',
                            'serialNumbers' => array()
                        );
                        $n++;

                        // Si el producto no es virtual añadimos para envío
                        if(!$item->is_virtual){
                            $payload['details'][] = $product_item_details;
                        // Si es descartado lo añadimos a un array de errores
                        }else{
                            $payload['details_error'][] = $product_item_details;

                            $message = 'Artículo: ' . strtoupper($productReference) . ' No es de tipo físico, no se procesará.';
                            self::writeToOrdersLog($order->id, $payload['order_reference'], 'VERART', $message);
                        }
                    }

                // Producto individual
                } else {
                    $product_details =  array(
                        'lineCode' => $n,
                        'itemId' => strtoupper($product['product_reference']),
                        'quantityOrdered' => (int) $product['product_quantity'],
                        'variant1' => '0',
                        'variant2' => '0',
                        'variableLogistic' => 0,
                        'formatType' => 'U',
                        'manufactureBatch' => '',
                        'comments' => '',
                        'serialNumbers' => array()
                    );
                    $n++;

                    // Si el producto no es virtual añadimos para envío
                    if(!$product['is_virtual']){
                        $payload['details'][] = $product_details;
                    // Si es descartado lo añadimos a un array de errores
                    }else{
                        $payload['details_error'][] = $product_details;

                        $message = 'Artículo: ' . strtoupper($product['product_reference']) . ' No es de tipo físico, no se procesará.';
                        self::writeToOrdersLog($order->id, $payload['order_reference'], 'VERART', $message);
                    }


                }
            }

            // Si no tenemos artículos físicos a procesar, devolvemos error
            if(($n - 1) === count($payload['details_error'])){
                $message = $module->l('The order does not contain physical items to be sent to the warehouse', 'correosoficial');
                $results[] = [
                    "output" => json_encode(["message"=>$message, "status"=>"KO", "status_code"=>406]),
                    "status" => 406,
                    "id_order" => $payload['id_order']
                ];
                continue;
            }

            // sobreescribimos el array details
            // agrupando sus elementos para los productos con mismo "itemId"
            $payload['details'] = CorreosOficialHelpers::groupArrayDetailsByItemId($payload['details']);

            // RN70: truncamos algunos campos
            $addressDelivery_truncated  = substr($payload['addressDelivery']['address1'] . ' ' . $payload['addressDelivery']['address2'], 0, 80);
            $cityDelivery_truncated     = substr($payload['addressDelivery']['city'], 0, 40);
            $stateDelivery_truncated    = ($payload['addressDelivery']['state'] != null) ? substr($payload['addressDelivery']['state'], 0, 40) : substr($payload['addressDelivery']['city'], 0, 40);
            $clientName_truncated       = substr($payload['addressDelivery']['firstname'] . ' ' . $payload['addressDelivery']['lastname'], 0, 75);

            // Id del pedido en syslog
            $payload['outGoingOrderId'] = (string) $order->id;

            $payload['data'] = array(
                'header' => array(
                    'division' => '0',
                    'warehouse' => $payload['warehouse'],
                    'transmissionDate' => $payload['registryDate'],
                    'serviceDate' => $payload['registryDate'],
                    'orderType' => 'PS',
                    'groupingType' => '',
                    'indUrgency' => 0,
                    'indNotApproved' => 'N',
                    'indAdvancedPrinting' => 'N',
                    'nameCompanyTrans' => '',
                    'indExpedition' => 'S',
                    'outgoingOrderId' => $payload['outGoingOrderId'],
                    'weightOrder' => 0,
                    'volumeOrder' => 0,
                    'addressDelivery' => $addressDelivery_truncated,
                    'cityDelivery' => $cityDelivery_truncated,
                    'stateDelivery' => $stateDelivery_truncated,
                    'zipCodeDelivery' => $payload['addressDelivery']['postcode'],
                    'countryDelivery' => $payload['addressDelivery']['iso_country'],
                    'comments' => '',
                    'itemFab' => '',
                    'variant1Fab' => '',
                    'variant2Fab' => '',
                    'variableLogisticFab' => 0,
                    'orderSalesFinished' => '',
                    'clientName' => $clientName_truncated,
                    'clientPhone' => $payload['addressDelivery']['phone'],
                    'clientEmail' => $payload['addressDelivery']['email'],
                    'clientIdentityNumber' => $payload['addressDelivery']['dni'] != null ? $payload['addressDelivery']['dni'] : '',
                    'territoryCode' => '',
                    'clientOrder' => $payload['outGoingOrderId'],
                    'MASCode' => '',
                    'indicatorPortes' => 'P',
                    'transportComments' => $payload['transportComments'],
                    'clientBulkCode' => '',
                    'clientBulkReference' => '',
                    'senderEmail' => '',
                    'senderPhone' => '',
                    'deliveryNoteSigned' => '',
                    'goodsType' => '',
                    'reference' => '',
                    'invoiceReference' => '',
                    'refundNumber' => ''
                ),
                'detail' => $payload['details']
            );

            // si tenemos $reference añadimos el campo a indice header
            if ($payload['reference']) {
                $payload['data']['header']['reference'] = $payload['reference'];
            }

            // si tenemos $companyTransport añadimos el campo a indice header
            if ($payload['companyTransport']) {
                $payload['data']['header']['nameCompanyTrans'] = strval($payload['companyTransport']);
                $payload['data']['header']['companyTransport'] = (int) $payload['companyTransport'];
            }

            // si tenemos $serviceProduct añadimos el campo a indice header
            if ($payload['serviceProduct']) {
                $payload['data']['header']['serviceProduct'] = $payload['serviceProduct'];
            }

            // Delivery Type
            if ($payload['deliveryType']) {
                $payload['data']['header']['deliveryType'] = $payload['deliveryType'];
            }

            // Si es un reembolsos añadimos los campos
            $IBAN = CorreosOficialConfig::getValueByName('BankAccNumberAndIBAN', $order->id_shop);
            if ($order->module == CorreosOficialConfig::getValueByName('CashOnDeliveryMethod', $order->id_shop)) {
                $payload['data']['header']['amountRefund'] = floatval($order->total_paid);
                if ($IBAN) {
                    $payload['data']['header']['accountNumber'] = CorreosOficialCrypto::decrypt($IBAN);
                } else {
                    $payload['data']['header']['accountNumber'] = '';
                }
            }

            // **** RN60 **** se comprueba stock disponible de los artículos del pedido antes de la llamada addOutgoingOrder
            // instanciamos la clase para el Stock
            // $correosEcomSGAStock = new CorreosEcomSGAStock();

            // Inicio del pedido a syslog
            self::writeToOrdersLog($order->id, $payload['order_reference'], 'INIPED', 'Iniciamos pedido.');

            // Si el check de 'Comprobar stock en el pedido de venta' está activo...
            if (CorreosOficialConfig::getValueByName('SGAOrderUpdateStock', $order->id_shop)) {

                // Por cada artículo se ha de verificar si se permite realizar el pedido sin stock suficiente.
                // IMPORTANTE: no podemos hacer esto iterando el array $orderProductsStock, porque ese array contiene
                //   solo los productos con stock, y nosotros necesitamos que si el producto no tiene stock y
                //   si tiene permitido el backorder, considerar ese producto en la orden del pedido.
                //   Por eso habrá que usar la matriz de $details y comprobar el stock de cada producto, por separado.
                foreach($payload['details'] as $detail) {

                    // obtenemos el objeto de producto a partir del SKU usando métodos nativos de PrestaShop
                    // $ps_product = new \Product($detail['itemId']);
                    // $payload['product_sku'] = $ps_product->reference;

                    // Obtener id_product usando Db
                    $id_product = (int) \Db::getInstance()->getValue(
                        'SELECT id_product
                        FROM ' . _DB_PREFIX_ . 'product
                        WHERE reference = "' . pSQL($detail['itemId']) . '"'
                    );

                    // Si existe, instanciar Product
                    if ($id_product) {
                        $ps_product = new \Product($id_product, true, $order->id_shop);
                    } else {
                        $ps_product = null; // no encontrado
                    }

                    $payload['product_sku'] = $ps_product->reference;

                    // La llamada a la consulta de stock se registra en tabla de log con la anotación REQSTO
                    // y en información el contenido de la request
                    $message = 'Consultamos el Stock del producto con SKU: '. $payload['product_sku'];
                    self::writeToOrdersLog($order->id, $payload['order_reference'], 'REQSTO', $message);

                    // consultar el stock de cada uno de los artículos para verificar si hay existencias en almacén
                    $productStock = $APIRouter->getProductStockBySKU($payload);

                    // si hay algún error... // TESTING
                    //$productStock["status"]=403; //probar varios status de error
                    if($productStock["status"]!=200) {
                        
                        if($productStock["status"] == 503){
                            $message = $productStock["mensajeRetorno"];
                            $info    = json_encode($productStock);
                        }else{
                            $message  = json_decode($productStock['output'])->returnMessage;
                            $info    = $productStock["output"];
                        }

                        self::writeToOrdersLog($order->id, $payload['order_reference'], 'ERROR', $message , $info);
                        $results[] = $productStock; // VER XQ DEVUELVE ESTO
                        continue 2; // continuamos con el siguiente pedido
                    }

                    // La respuesta debe guardarse en la tabla de log con la anotación RESSTO
                    // y en información el contenido del response
                    $message = 'Respuesta de la consulta del Stock del producto con SKU: '. $payload['product_sku'];
                    $info    = json_encode($productStock);
                    self::writeToOrdersLog($order->id, $payload['order_reference'], 'RESSTO', $message , $info);

                    // Si la consulta de stock no se puede realizar se realiza la anotación ERROR
                    // y en información se alimenta la descripción del problema
                    // TESTING $productStock=null;
                    if (is_null($productStock)) {
                        $message   = 'No se ha podido realizar la consulta del Stock del producto con SKU: '. $payload['product_sku'];
                        self::writeToOrdersLog($order->id, $payload['order_reference'], 'ERROR', $message);
                    
                        // Cancelar el pedido
                        $respuesta_error_consulta =  [
                            "output" => json_encode(["message"=>$message, "status"=>"KO", "code"=>"200"]),
                            "status" => 200,
                            "id_order" => $payload['id_order']
                        ];
                        $results[] = $respuesta_error_consulta;
                        continue 2; // continuamos con el siguiente pedido
                    
                    }

                    // Por cada artículo se ha de verificar si se permite realizar el pedido sin stock suficiente
                    // NOTA: el campo que guarda si se permiten 'barckorders' es 'out_of_stock' de la tabla ps_stock_available 
                    //       $product->out_of_stock lo coje del campo 'out_of_stock' de la tabla 'ps_product' el cual siempre vale 2, aunque cambies el Comportamiento desde el Administrador
                    //       Solución: crear un método para averiguar ese dato, correctamente ya que $product->out_of_stock no nos sirve
                    //$permitido_sin_stock = ($product->out_of_stock == 1) ? true : false; // 0 - No se permite  / 1 - Sí se permite  / 2 - No se permite(comportamiento por defecto en PS)
                    $permitido_sin_stock = self::getProductOutOfStockById($ps_product->id, 0, $payload['id_shop']);
                    $decoded = json_decode($productStock['output']);
                    $stock_producto = $decoded->data->stockCheckItem[0]->quantityAvailable ?? 0; // si null entonces 0
                    $cantidad_solicitada_producto   = $detail['quantityOrdered'];

                    if ($permitido_sin_stock) {
                        
                        $message   = 'Artículo: '. $payload['product_sku'] .' / Stock: '. $stock_producto .'  El artículo se encuentra configurado para poder realizar pedido sin stock.';
                        self::writeToOrdersLog($order->id, $payload['order_reference'], 'VERART', $message);

                    } else { // no permitimos sin Stock suficiente
                        
                        $hay_stock = ($stock_producto >= $cantidad_solicitada_producto) ? true : false  ;
                        if ($hay_stock) {
                            $message   = 'Artículo: '. $payload['product_sku'] .' / Stock: '. $stock_producto .'  Se permite la venta del artículo, stock suficiente.';
                        } else {
                            $message   = 'Artículo: '. $payload['product_sku'] .' / Stock: '. $stock_producto .'  No se permite la venta del artículo, stock insuficiente ya que se solicitan '. $cantidad_solicitada_producto .' unidades.';
                        }
                        
                        self::writeToOrdersLog($order->id, $payload['order_reference'], 'VERART', $message);

                        if (!$hay_stock) {
                            // Cancelar la creación del pedido. No se permite el pedido porque hay artículos sin stock.
                            $respuesta_sin_stock =  [
                                "output" => json_encode(["message"=>$message, "status"=>"KO", "code"=>"200"]),
                                "status" => 200,
                                "id_order" => $payload['id_order']
                            ];
                            $results[] = $respuesta_sin_stock;
                            continue 2; // continuamos con el siguiente pedido
                        }

                    }

                }

            } // fin Si el check de 'Comprobar stock en el pedido de venta' está activo...

            // Si llegamos hasta aquí es que se permite hacer la llamada API Warehouse
            //   bien porque el checkbox de 'Comprobar stock en el pedido de venta' esté desactivado
            //   bien porque se comprueba el stock, y hay stock

            // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
            $message = "Llamamos a la API";
            self::writeToOrdersLog($order->id, $payload['order_reference'], 'REQPED', $message , json_encode($payload['data']), '');


            // llamada API Warehouse
            $outGoingOrderResult = $APIRouter->sendOutgoingOrders($payload);

            if(!is_null($outGoingOrderResult) && !isset($outGoingOrderResult['codigoRetorno'])) {

                $resultAPIDecoded = json_decode($outGoingOrderResult['output']);

                // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
                $message = "Respuesta de la llamada a la API";
                $info   = json_encode($outGoingOrderResult);
                self::writeToOrdersLog($order->id, $payload['order_reference'], 'RESPED', $message , $info);

            }else if(isset($outGoingOrderResult['codigoRetorno']) && $outGoingOrderResult['codigoRetorno'] != 0){

                // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
                $message = "Error en la llamada a la API. Código de retorno";
                self::writeToOrdersLog($order->id, $payload['order_reference'], 'ERROR', $message , $outGoingOrderResult['mensajeRetorno']);

                $results[] = $outGoingOrderResult;
                continue; // continuamos con el siguiente pedido

            }
            


            // Pueder OK o KO 
            if (isset($outGoingOrderResult['status']) && $outGoingOrderResult['status'] == 201) {

                CorreosOficialHelpers::writeToLog("sga", "Conectividad con servicio Sislog OK: " . $outGoingOrderResult['status']);

                $orderStatusOK = CorreosOficialConfig::getValueByName('SGA_STATUS_OK', $order->id_shop);
                $orderStatusKO = CorreosOficialConfig::getValueByName('SGA_STATUS_KO', $order->id_shop);
                $orderStatus = $orderStatusOK; // Default

                // Operaciones de KO
                if($resultAPIDecoded->status == 'KO'){
                    // Si el pedido ya existe, entonces no es error
                    if($resultAPIDecoded->message != 'KO:El pedido ya existe.') {
                        $orderStatus = $orderStatusKO;
                    }else{
                        // Si ya existe Guardamos en la tabla ps_correos_ecom_sga_orders_status
                        CorreosOficialSgaOrdersStatus::createOrUpdateByOrderId($order->id,$orderStatus);
                    }
                }else if($resultAPIDecoded->status == 'OK'){
                    // Operaciones de OK
                    // Guardamos en la tabla ps_correos_ecom_sga_orders_status
                    CorreosOficialSgaOrdersStatus::createOrUpdateByOrderId($order->id, $orderStatus);
                }


                // LE asignamos al pedido el estado por defecto de SGA, o el que se haya configurado en el módulo
                $order->setCurrentState($orderStatus);
            
            } else {

                $error = " - ID Pedido " . $order->id . " - Error 11010: Error de conectividad con servicio Sislog Status Code: " . $outGoingOrderResult['status'];
                CorreosOficialHelpers::writeToLog("sga", $error);
                CorreosOficialHelpers::writeToCronErrorLog($error);

                // anotación en la tabla de log: ps_correos_ecom_sga_orders_log
                $message = $error;
                self::writeToOrdersLog($order->id, $payload['order_reference'], 'ERROR', $message);
                $results[] = $outGoingOrderResult;
                continue; // continuamos con el siguiente pedido

            }
            // **** fin RN60 **** se comprueba stock disponible de los artículos del pedido antes de la llamada addOutgoingOrder


            CorreosOficialHelpers::writeToLog("sga", print_r($payload['data'], true));
            CorreosOficialHelpers::writeToLog("sga", print_r($outGoingOrderResult, true));

            $results[] = $outGoingOrderResult;
            continue; // continuamos con el siguiente pedido

        }

        // TODO comprobar si sincrnizamos stock
        // $result = $APIRouter->sendOutgoingOrders($payloads);
        // si resultado satisfactorio, comprobamos si actualizamos stocl tras pedido

        return $results;
    }

    /**
     * Obtiene si se permiten backorders de un Producto
     *
     * @param int $id_product El id del producto.
     * @param int $id_product_attribute El id del atributo del producto (opcional).
     * @param int|null $id_shop El id de la tienda (opcional).
     * @return true|false Retorna un booleano.
     */
    public static function getProductOutOfStockById($id_product, $id_product_attribute = 0, $id_shop = null) {
        $out_of_stock = \StockAvailable::outOfStock($id_product, $id_product_attribute, $id_shop);
        
        // Interpreta el valor según la lógica de PrestaShop:
        // 0 = No permitir pedidos si no hay stock
        // 1 = Permitir pedidos
        // 2 = Usar configuración por defecto (ver Configuration::get('PS_ORDER_OUT_OF_STOCK'))

        return ($out_of_stock == 1);
    }

    // Recuperamos los pedidos que han sido enviados al Almacén de Correos
    public static function getOrdersSentToWarehouse()
    {
        return CorreosOficialSgaOrdersStatus::getAllOrders();
    }

    public static function getOrderLog($idOrder)
    {
        $sgaOrdersLog = new CorreosOficialSgaOrdersLog();
        $sgaOrdersLog->order_id = $idOrder;
        $logs = $sgaOrdersLog->getLogsByIdOrder();
        return $logs;
    }

    public static function insertOrderSentToWarehouse($idOrder, $status)
    {
        // $sgaOrdersStatus = new CorreosOficialSgaOrdersStatus();
        // $sgaOrdersStatus->order_id = $idOrder;
        // $sgaOrdersStatus->status = $status;
        // $sgaOrdersStatus->timestamp = date('Y-m-d H:i:s');
        // return $sgaOrdersStatus->add();
    }

    // -------------------------------------------------------------------------------------------------------
    // SEGUIMIENTO ESTADO PEDIDO
    // -------------------------------------------------------------------------------------------------------

    /**
     * Método que actualiza los estados de todos los pedidos anteriores a x días
     * Este método es llamado desde el Cron de Seguimiento de Estado de Pedido
     *
     */
    public static function updateAllOrdersStatuses()
    {
        $APIRouter = new CorreosOficialApiRouter();

        $trackingDays = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingDays', (int) Context::getContext()->shop->id);
     
        $payload = [
            'id_shop' => (int) Context::getContext()->shop->id,
            'company' => 'Correos',
            'ownerid' => CorreosOficialConfig::getValueByName('SGAOwner', (int) Context::getContext()->shop->id),
            'clientid' => CorreosOficialConfig::getValueByName('SGACustomer', (int) Context::getContext()->shop->id),
            'warehouse' => CorreosOficialConfig::getValueByName('SGAStore', (int) Context::getContext()->shop->id),
            'fromOrderDate' => (new \DateTime())->modify('-'.$trackingDays.' days')->format('Y-m-d\TH:i:s\Z'), // fecha de hace 20 días en formato ISO8601,
            'toOrderDate' => (new \DateTime())->format('Y-m-d\TH:i:s\Z') // fecha de hoy formateada
        ];
        
        CorreosOficialHelpers::writeToLog('sga', 'Llamada a API warehouse: FindOutgoingOrdersSituation');
        CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Inicio actualización estados de pedidos.");

        $resultAPI = $APIRouter->findOutgoingOrdersSituation($payload);

        if ($resultAPI['status'] == 200) {
            CorreosOficialHelpers::writeToLog('sga', 'Conectividad con servicio Sislog OK: ' . $resultAPI['status']);
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Conectividad con servicio Sislog OK: " . $resultAPI['status']);

            $resultAPIDecoded = json_decode($resultAPI['output']);

            $outgoingOrders = ($resultAPIDecoded->responseStatus->totalResults) ? $resultAPIDecoded->data->outgoingOrders : null;

            if ($outgoingOrders) {
                foreach ($outgoingOrders as $order) {
                    //guardamos en el Log del Cron de Seguimiento de Estado de Pedido
                    CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Llamada de estado del Pedido:[". $order->externalOrder."]");
                            
                    //objeto del pedido en el Administrador
                    $obj_order = new \Order((int)$order->externalOrder);

                    // Existe el pedido en la tienda...
                    if (\Validate::isLoadedObject($obj_order)) {

                        //si existe el pedido...
                        if($obj_order->getCurrentState()) {

                            //guardamos en el Log del Cron de Seguimiento de Estado de Pedido
                            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Retorno de estado de Pedido:[". $order->orderSituation ."]");

                            $ShowShippingStatusProcessActive = CorreosOficialConfig::getValueByName('ShowShippingStatusProcess', (int) Context::getContext()->shop->id);
                            
                            // Si el pedido cambia de estado y el estado al que cambia es EX
                            if ($order->orderSituation == "EX" && $ShowShippingStatusProcessActive != 'on') {

                                $estado_actual = $obj_order->getCurrentState();

                                $mapeo_EX = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingEX', (int) Context::getContext()->shop->id);

                                // solo si el estado del pedido es diferente al que viene ahora...
                                if ($estado_actual!=$mapeo_EX) {
                                    // si el pedido está en EX (completado) se recupera el código de envío
                                    // establecer el código del envío en el pedido actualizándolo con el valor firstBulkDispatch del primer bulto
                                    if (is_null($order->firstBulkDispatch)) {
                                        CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("ERROR: No existe firstBulkDispatch en el pedido [". $order->externalOrder ."]");
                                    } else {
                                        // código del envío en el pedido --> Número de seguimiento, del Shipment Tracking
                                        $numero_seguimiento = $order->firstBulkDispatch;

                                        // guardamos el número de seguimiento en el campo 'shipping_number' de la tabla 'ps_orders'
                                        // de forma directa sobre la base de datos...
                                        //$sql = 'UPDATE `'._DB_PREFIX_.'orders` SET `shipping_number` = "'.pSQL($numero_seguimiento).'" WHERE `id_order` = '.(int)$obj_order->id;
                                        //\Db::getInstance()->execute($sql);
                                        // usando la API de Prestashop...
                                        $obj_order->setWsShippingNumber($numero_seguimiento);
                                        
                                        // apuntamos en el historial del pedido el nuevo estado del pedido 
                                        $order_reference = empty($obj_order->reference) ? $obj_order->id : $obj_order->reference;
                                        // recuperamos el texto del estado, para que sea más descriptivo
                                        $nombre_nuevo_estado = (new \OrderState($mapeo_EX))->name; 
                                        $message   = "Seguimiento de Estado de Pedido - Nuevo estado del Pedido: ". $nombre_nuevo_estado[1];
                                        self::writeToOrdersLog($obj_order->id, $order_reference, 'APIOST', $message);
                                        
                                        // establecer el estado del pedido como Preparado 
                                        $obj_order->setCurrentState($mapeo_EX);
                                        
                                        // escribimos en el log del cron del Seguimiento de Estado de Pedido
                                        CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Pedido:[{$order->externalOrder}] Estado:[{$estado_actual}] Estado SGA:[{$order->orderSituation}] Estado final:[{$mapeo_EX}]");                   
                                    }
                                }
                            }

                        } else { // todo lo que no sea EX lo tratamos como PE
                                    
                            // si el pedido tiene más de 20 días,  actualización en el historial del pedido indicando "Expirado plazo de consulta de preparación"
                            $fecha_pedido   = new \DateTime($order->orderDate);
                            $fecha_actual   = new \DateTime();
                            $diferencia = $fecha_pedido->diff($fecha_actual)->days;

                            if ($diferencia > 20) { 
                                //añadir el mensaje en el historial del pedido
                                $order_reference = empty($obj_order->reference) ? $obj_order->id : $obj_order->reference;
                                $message   = "Expirado plazo de consulta de preparación.";
                                self::writeToOrdersLog($obj_order->id, $order_reference, 'APIOST', $message);
                            } else {
                                // mapeo de PE 
                                $mapeo_PE = CorreosOficialConfig::getValueByName('SGAOrderStatusTrackingPE', (int) Context::getContext()->shop->id);
                                //asignamos el mapeo al estado de la orden  
                                $obj_order->setCurrentState($mapeo_PE);
                            }
                        }    

                    } else {
                        // si no existe el pedido en la tienda, anotamos en el log del cron y pasamos al siguiente pedido
                        CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("No se ha encontrado el pedido en la tienda:[". $order->externalOrder ."]");
                        continue;
                    }

                } 

            } else {
                $mensaje = "SISLOG no ha encontrado pedidos en la llamada a FindOutgoingOrdersSituation";
                CorreosOficialHelpers::writeToLog('sga', $mensaje);
                CorreosOficialHelpers::writeToOrderStatusTrackingCronLog($mensaje);
            }

        } else {
            $error = "Error 11012: Error de conectividad con servicio Sislog Status Code: " . $resultAPI['status'];
            CorreosOficialHelpers::writeToLog('sga', $error);
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog($error);
            CorreosOficialSGALog::writeToCronErrorLog($error);
        }

        CorreosOficialHelpers::writeToLog('sga', print_r($resultAPI, true));


        CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("Fin actualización estados de pedidos.");

        if (count($resultAPI)) {
            return $resultAPI;
        } else {
            CorreosOficialHelpers::writeToOrderStatusTrackingCronLog("No se ha realizado ninguna acción.");
        }

    }

    // -------------------------------------------------------------------------------------------------------
    // VALIDATE CONEXION
    // -------------------------------------------------------------------------------------------------------
    public static function validateConnection($payload)
    {
        $APIRouter = new CorreosOficialApiRouter();

        CorreosOficialHelpers::writeToLog('sga', 'Validando conexión con la plataforma logística.');

        $resultAPI = $APIRouter->getProductStockBySKU($payload);

        if ($resultAPI['status'] == 200) {
            CorreosOficialHelpers::writeToLog('sga', 'Conectividad con servicio Sislog OK: ' . $resultAPI['status']);
            return true;
        } else {
            $error = "Error 11011: Error de conectividad con servicio Sislog Status Code: " . $resultAPI['status'];
            CorreosOficialHelpers::writeToLog('sga', $error);
            CorreosOficialHelpers::writeToCronErrorLog($error);
            return false;
        }

    }

    // -------------------------------------------------------------------------------------------------------
    // STOCK
    // -------------------------------------------------------------------------------------------------------

    /**
     * Actualiza el stock de todos los productos del catalogo
     */
    public static function updateAllProductsStock()
    {

        $updateOrderResult = [];

        $APIRouter = new CorreosOficialApiRouter();

        $stock = new \StockAvailable ();

        CorreosOficialHelpers::writeToLog('sga', 'Actualizando stock con la plataforma logística.');

        // Obtener todos los sku de los productos de la tienda
        $products = \Product::getProducts(Context::getContext()->language->id, 0, 0, 'id_product', 'ASC');
        $productSkus = array_map(function($product) {
            return $product['reference'];
        }, $products);

        $payload = [
            'id_shop'   => (int) Context::getContext()->shop->id,
            'company'   => 'Correos',
            'ownerid'   => CorreosOficialConfig::getValueByName('SGAOwner', (int) Context::getContext()->shop->id),
            'clientid'  => CorreosOficialConfig::getValueByName('SGACustomer', (int) Context::getContext()->shop->id),
            'warehouse' => CorreosOficialConfig::getValueByName('SGAStore', (int) Context::getContext()->shop->id),
            'die'       => false // Flagpara evitar que muera el script en caso de error
        ];

        // Recorremos cada SKU y actualizamos el stock () a futuro vendrán todos los productos
        foreach ($productSkus as $sku) {
            $payload['product_sku'] = $sku;
            $getStockResponse = $APIRouter->getProductStockBySKU($payload);

            $updateOrderResult[] = $getStockResponse;

            if ($getStockResponse['codigoRetorno'] == 0) {

                $output = json_decode($getStockResponse['output'], true);

                if(is_null($output['data']['stockCheckItem'])){

                    $error = "El producto con SKU: " . $sku . " no se encuentra en el almacén.";
                    CorreosOficialHelpers::writeToLog('sga', $error);
                    CorreosOficialSGALog::writeToCronErrorLog($error);
                    CorreosOficialHelpers::writeToUpdateStockCronLog($error);

                }else{

                    foreach ($output['data']['stockCheckItem'] as $product) {
                        if (!is_null($product['externalArticle'])) {
                            //Obtenemos el id_product_attribute
                            $attributeReference = self::getAttributeByReference($product['externalArticle']);
                            $quantity = $product['quantityAvailable'];
                            //Sino tiene id_product_attribute es que es un producto sin combinaciones y se pone a 0
                            if (is_null($attributeReference)) {
                                $productId = self::getIdByReference($product['externalArticle']);

                                if (!is_null($productId)) {
                                    $stock->setQuantity($productId, '0', $quantity);
                                    CorreosOficialHelpers::writeToUpdateStockCronLog("Actualizado producto con ID[". $productId ."] y SKU[". $product['externalArticle'] ."] - Su Stock ha cambiado a [". $product['quantityAvailable'] ."]");
                                }

                            } else {
                                $stock->setQuantity($attributeReference['id_product'], $attributeReference['id_product_attribute'], $quantity);
                                CorreosOficialHelpers::writeToUpdateStockCronLog("Actualizado producto con ID[". $attributeReference['id_product'] ."] - Su Stock ha cambiado a [". $product->quantityAvailable ."]");
                            }

                        }
                    };

                }

            } else {
                CorreosOficialHelpers::writeToLog('sga', $getStockResponse['mensajeRetorno']);
                CorreosOficialSGALog::writeToCronErrorLog($getStockResponse['mensajeRetorno']);
                CorreosOficialHelpers::writeToUpdateStockCronLog($getStockResponse['mensajeRetorno']);
            }

        }

        CorreosOficialHelpers::writeToLog('sga', print_r($updateOrderResult, true));

        if (count($updateOrderResult)) {
            return $updateOrderResult;
        } else {
            CorreosOficialHelpers::writeToUpdateStockCronLog("No se ha realizado ninguna acción.");
        }

    }

    /**
     * Cancelar envio almacen mediante id_order
    */
    public static function cancelOutgoingOrder($payloads)
    {
        $APIRouter = new CorreosOficialApiRouter();

        $results = array();

        foreach($payloads as &$payload){
        
            $id_order             = $payload['id_order'];
            $ps_order             = new Order($id_order);

            $payload['reference'] = $ps_order->reference;
            $payload['ownerid'] = CorreosOficialConfig::getValueByName('SGAOwner', (int) Context::getContext()->shop->id);
            $payload['clientid'] = CorreosOficialConfig::getValueByName('SGACustomer', (int) Context::getContext()->shop->id);
            $payload['warehouse'] = CorreosOficialConfig::getValueByName('SGAStore', (int) Context::getContext()->shop->id);
            $payload['die'] = false; // Flagpara evitar que muera el script en caso de error 

            $resultAPI = $APIRouter->cancelOutgoingOrder($payload);

            if(isset($resultAPI['output'])){
                $output = json_decode($resultAPI['output']);
            
                // Otros errores
                if(is_null($resultAPI) || $resultAPI['codigoRetorno'] == 1 || (isset($output->status) && $output->status == 'KO')) {
                    $msg  = "Petición para cancelar envío de pedido: " . $payload['id_order'] . " - " . gmdate('Y-m-d H:i:s') . "\n";
                    self::writeToOrdersLog($payload['id_order'], $payload['reference'], 'DELETE', $msg, $resultAPI['output']);
                
                // Cacelación correcta
                }else if ($resultAPI['codigoRetorno'] == 0) {

                    $msg  = "Petición para cancelar envío de pedido: " . $payload['id_order'] . " - " . gmdate('Y-m-d H:i:s') . "\n";
                    $msg .= "Conectividad con servicio Sislog OK: " . $resultAPI['code'] . "\n";

                    // Eliminamos el pedido de la tabla de pedidos enviados a SGA
                    if(CorreosOficialSgaOrdersStatus::deleteByOrderId($payload['id_order'])){
                        $msg .= "Pedido cancelado correctamente en SGA";
                        CorreosOficialHelpers::writeToLog("sga", "Pedido eliminado de la tabla de pedidos enviados a SGA, ID Pedido: " . $payload['id_order']);
                    }else{
                        $msg .= "Error al eliminar el pedido de la tabla de pedidos enviados a SGA";
                        CorreosOficialHelpers::writeToLog("sga", "Error al eliminar el pedido de la tabla de pedidos enviados a SGA, ID Pedido: " . $payload['id_order']);
                    }
                
                    self::writeToOrdersLog($payload['id_order'], $payload['reference'], 'DELETE', $msg, $resultAPI['output']);

                }

            // Posible error de conexión
            }else{
                $msg  = "Petición para cancelar envío de pedido: " . $payload['id_order'] . " - " . gmdate('Y-m-d H:i:s') . "\n";
                self::writeToOrdersLog($payload['id_order'], $payload['reference'], 'DELETE', $msg, $resultAPI['mensajeRetorno']);
            }
    

            $results[] = $resultAPI;

        }

        return $results;
    }

    /**
     * Obtiene el id_product a partir de la referencia del producto
     *
     * @param string $reference Referencia del producto
     * @return int|null Retorna el id_product o null si no se encuentra
     */
    private static function getIdByReference($reference)
    {
        $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);

        $query = "SELECT id_product FROM " . _DB_PREFIX_ . "product WHERE reference='" . $reference . "'";

        $record = $db->executeS($query);

        if (isset($record[0]['id_product'])) {
            return $record[0]['id_product'];
        }

    }

    /**
     * Obtiene el id_product y id_product_attribute a partir de la referencia del producto
     *
     * @param string $reference Referencia del producto
     * @return int|null Retorna el id_product o null si no se encuentra
     */
    private static function getAttributeByReference($reference)
    {
        $db = \Db::getInstance(_PS_USE_SQL_SLAVE_);

        $query = "SELECT id_product,id_product_attribute FROM " . _DB_PREFIX_ . "product_attribute WHERE reference='" . $reference . "'";

        $record = $db->executeS($query);
        if (!is_null($record) && isset($record[0])) {
            return $record[0];
        } else {
            return null;
        }

    }

    // -------------------------------------------------------------------------------------------------------
    // Utils and Helpers
    // -------------------------------------------------------------------------------------------------------

    /**
     * Método para escribir en la tabla `correos_oficial_sga_orders_log`
     * que es donde se guarda el historial de las órdenes de pedido
     *
     * @param int $idOrder El ID de la orden.
     * @param string $order_reference La referencia de la orden.
     * @param string $action La acción realizada
     * @param string|null $message (Opcional) Mensaje adicional relacionado con la acción.
     * @param string|null $info (Opcional) Información adicional relacionada con la acción. Viene en formato JSON.
     * @param string|null $url (Opcional) URL de la llamada a la API
     */
    public static function writeToOrdersLog($idOrder, $order_reference, $action, $message=null, $info=null, $url=null)
    {
        $sgaOrdersLog = new CorreosOficialSgaOrdersLog();
        $sgaOrdersLog->order_id = $idOrder;
        $sgaOrdersLog->order_ref = $order_reference;
        $sgaOrdersLog->timestamp = date('Y-m-d H:i:s');
        $sgaOrdersLog->action = $action;
        $sgaOrdersLog->message = $message;
        $sgaOrdersLog->info = ($info === null) ? json_encode(null) : $info;
        $sgaOrdersLog->url = $url;
        $sgaOrdersLog->add();
    }

}
