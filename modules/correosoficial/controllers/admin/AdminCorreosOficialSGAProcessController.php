<?php

use CorreosOficial\Classes\CorreosOficialSGA;
use CorreosOficial\Models\CorreosOficialCode;
use CorreosOficial\Models\CorreosOficialConfig;

if (! defined('_PS_VERSION_')) {
    exit;
}

class AdminCorreosOficialSGAProcessController extends ModuleAdminController
{
    /**
     * @var module
     */
    public $module;

    protected $action;

    public function __construct()
    {
        parent::__construct();

        // Obtenemos action
        $this->action = Tools::getValue('action', null);

        // si no tenemos action, no hacemos nada
        if (is_null($this->action)) {
            die(json_encode([
                'success' => false,
                'message' => $this->l('Action process not defined', 'correosoficial'),
            ]));
        }

        $this->ajax = Tools::getValue('ajax', true); // Muy importante para que responda sin render
    }

    public function postProcess()
    {
        try {

            switch ($this->action) {
                case 'saveConfiguration':

                    $fields = [
                        'ActivateSGA'                 => Normalization::normalizeData('ActivateSGA'),
                        'SGAOwner'                    => Normalization::normalizeData('SGAOwner'),
                        'SGACustomer'                 => Normalization::normalizeData('SGACustomer'),
                        'SGAStore'                    => Normalization::normalizeData('SGAStore'),
                        'SGAProcessStatus'            => Normalization::normalizeData('SGAProcessStatus'),
                        'SGAUpdateStock'              => Normalization::normalizeData('SGAUpdateStock'),
                        'SGAOrderUpdateStock'         => Normalization::normalizeData('SGAOrderUpdateStock'),
                        'SGAOrderStatusTracking'      => Normalization::normalizeData('SGAOrderStatusTracking'),
                        'SGAOrderStatusTrackingPE'    => Normalization::normalizeData('SGAOrderStatusTrackingPE'),
                        'SGAOrderStatusTrackingEX'    => Normalization::normalizeData('SGAOrderStatusTrackingEX'),
                        'SGAOrderStatusTrackingError' => Normalization::normalizeData('SGAOrderStatusTrackingError'),
                        'SGAOrderStatusCronInterval'  => Normalization::normalizeData('SGAOrderStatusCronInterval'),
                    ];

                    // Evivalores no deseados
                    $fields['ActivateSGA'] = ! isset($_REQUEST['ActivateSGA']) ? '' : 'on';
                    $fields['SGAUpdateStock'] = ! isset($_REQUEST['SGAUpdateStock']) ? '' : 'on';
                    $fields['SGAOrderUpdateStock'] = ! isset($_REQUEST['SGAOrderUpdateStock']) ? '' : 'on';
                    $fields['SGAOrderStatusTracking'] = ! isset($_REQUEST['SGAOrderStatusTracking']) ? '' : 'on';
                    
                    // Validar Conexión SGA
                    $payload = [
                        'id_shop' => (int) Context::getContext()->shop->id,
                        'company' => 'Correos',
                        'ownerid' => $fields['SGAOwner'],
                        'clientid' => $fields['SGACustomer'],
                        'warehouse' => $fields['SGAStore'],
                        'product_sku' => 'fakeRef12345',
                        'id_order' => 0 // Solo para cumplir la estructura, no se usa
                    ];

                    if($fields['ActivateSGA'] == 'on' && CorreosOficialSGA::validateConnection($payload) === false){
                        die(json_encode([
                            'success' => false,
                            'message' => $this->l('Error connecting to SGA. Please check the Owner, Customer and Store codes.', 'correosoficial'),
                        ]));
                    }

                    if($fields['ActivateSGA'] == ''){
                        CorreosOficialConfig::setValueByName('ActivateSGA', $fields['ActivateSGA']);
                    }else{
                        // Guardamos tdas las configuraciones
                        foreach ($fields as $name => $value) {
                            CorreosOficialConfig::setValueByName($name, $value);
                        }

                        // Actualizamos los estados de los pedidos si procede
                        CorreosOficialSGA::sgaOrderStatus();
                    }

                    // Mandamos a CTRLVERS
                    (new Analitica())->configurationCall(false);

                    // Activamos o desactivamos sga
                    if ($fields['ActivateSGA'] === 'on') {
                        CorreosOficialSGA::enableSGA();
                    } else {
                        CorreosOficialSGA::disableSGA();
                    }

                    break;

                case 'sendOrderToWarehouse':

                    foreach (Tools::getValue('orders', []) as $idOrder) {
                        $payload[] = [
                            'id_order' => (int )$idOrder,
                            'id_shop'  => (int) Context::getContext()->shop->id,
                            'company'  => 'Correos',
                            'die'      => $this->ajax,
                        ];
                    }

                    // Send Order To Warehouse
                    $responseSendOutgoingOrder = ( new CorreosOficialSGA() )->sendOutgoingOrder($payload);
                    
                    // RETURN

                    // Llamasas AJAX
                    if($this->ajax) {
                        header('Content-Type: application/json');
                        http_response_code(200);
                        echo json_encode($responseSendOutgoingOrder);
                        exit;
                        break;
                    }

                    // Llamada normal
                    foreach ($responseSendOutgoingOrder as $response) {
                        $idOrder = $response['id_order'] ?? 'N/A';
                        $session = $this->get('session')->getFlashBag();
                        $prefix = $this->l('Order', 'correosoficial') . ': ' . $idOrder . ' -> ';
                        $defaultError = $this->l('Error sending order', 'correosoficial');

                        // Caso 1: respuesta con 'output'
                        if (!empty($response['output'])) {
                            $output = json_decode($response['output']);
                            $message = $output->message ?? $defaultError;

                            if (($response['status'] ?? null) == 201 && ($output->status ?? null) === 'OK') {
                                $session->add('success', $prefix . $message);
                            } else {
                                $session->add('error', $prefix . $message);
                            }

                        // Caso 2: respuesta con 'mensajeRetorno'
                        } elseif (!empty($response['mensajeRetorno'])) {
                            $message = $response['mensajeRetorno'] ?? $defaultError;
                            $session->add('error', $prefix . $message);
                        }
                    }

                    if(Tools::getValue('adminorder', false)){
                        // Si venimos de la página individual del pedido, volvemos a ella
                        Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => Tools::getValue('orders')[0], 'vieworder' => 1]));
                        break;
                    }

                    Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders'));
                    break;

                case 'cancelOrderOnWarehouse':

                    foreach (Tools::getValue('orders', []) as $idOrder) {
                        $payload[] = [
                            'id_order' => (int )$idOrder,
                            'id_shop'  => (int) Context::getContext()->shop->id,
                            'company'  => 'Correos',
                            'die'      => $this->ajax,
                        ];
                    }

                    $responseCancelOrder = (new CorreosOficialSGA())->cancelOutgoingOrder($payload);

                    // RETURN

                    // Llamasas AJAX
                    if($this->ajax) {
                        header('Content-Type: application/json');
                        http_response_code(200);
                        echo json_encode($responseCancelOrder);
                        exit;
                        break;
                    }

                    // Llamada normal
                    foreach ($responseCancelOrder as $response) {
                        $idOrder = $response['id_order'] ?? 'N/A';
                        $session = $this->get('session')->getFlashBag();
                        $prefix = $this->l('Order', 'correosoficial') . ': ' . $idOrder . ' -> ';
                        $defaultError = $this->l('Error cacelling order', 'correosoficial');

                        // Caso 1: respuesta con 'output'
                        if (!empty($response['output'])) {
                            $output = json_decode($response['output']);
                            $message = $output->message ?? $defaultError;

                            if (($response['status'] ?? null) == 201 && ($output->status ?? null) === 'OK') {
                                $session->add('success', $prefix . $message);
                            } else {
                                $session->add('error', $prefix . $message);
                            }

                        // Caso 2: respuesta con 'mensajeRetorno'
                        } elseif (!empty($response['mensajeRetorno'])) {
                            $message = $response['mensajeRetorno'] ?? $defaultError;
                            $session->add('error', $prefix . $message);
                        }
                    }

                    if(Tools::getValue('adminorder', false)){
                        // Si venimos de la página individual del pedido, volvemos a ella
                        Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => Tools::getValue('orders')[0], 'vieworder' => 1]));
                        break;
                    }

                    Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders'));
                    break;

                case 'getOrderLog':
                    
                    $idOrder = Tools::getValue('id_order');
                    $orderLog = (new CorreosOficialSGA())->getOrderLog($idOrder);

                    // RETURN
                    header('Content-Type: application/json');
                    http_response_code(200);
                    echo json_encode($orderLog);
                    exit;

                    break;

                default:
                    die(json_encode([
                        'success' => false,
                        'message' => $this->l('Action process not defined', 'correosoficial'),
                    ]));
            }

            die(json_encode([
                'success' => true,
                'message' => 'Action ' . $this->action . ' completed successfully',
            ]));

        } catch (Exception $e) {
            if(!boolval($payload[0]['die'])){

                $this->get('session')->getFlashBag()->add("error", "Error on action " . $this->action . " execution: " . $e->getMessage());
                
                if(Tools::getValue('adminorder', false)){
                    // Si venimos de la página individual del pedido, volvemos a ella
                    Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => Tools::getValue('orders')[0], 'vieworder' => 1]));
                }else{
                    // Si venimos de la página de listado de pedidos, volvemos a ella
                    Tools::redirectAdmin($this->context->link->getAdminLink('AdminOrders'));
                }

            }else{
                die(json_encode([
                    'success' => false,
                    'message' => $this->l('Error on action ' . $this->action . ' execution: ', 'correosoficial') . $e->getMessage(),
                ]));
            }

        }
    }
    
}
