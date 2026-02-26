<?php
namespace CorreosOficial\Classes\Legacy;

use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;
use CorreosOficial\Classes\CorreosOficialHelpers;
use CorreosOficial\Models\CorreosOficialSender;
use PrestaShop\PrestaShop\Adapter\Entity\Module;

class CorreosOficialSGARest
{

    // ApiMule
    private static $clientIdApiMule = '88e1a19c67b744d7bc778c37006148ad';
    private static $secretIdApiMule = '2D414ad47C0F4C93a9323660833690cD';

    private static $environment = 'PRO';

    private $urlApi;
    private $urlGetToken;
    private $urlCheckItem;

    protected $module;

    // Constructor
    public function __construct()
    {

        $this->module = Module::getInstanceByName('correosoficial');

        // URLS PRE por defecto
        $this->urlGetToken  = 'https://apioauthcid.correospre.es/Api/Authorize/Token';
        $this->urlApi       = 'https://api1.correospre.es/logistics/tradeinout/api/v1';

        // URLS PRO
        if (self::$environment == 'PRO') {
            $this->urlApi      = 'https://api1.correos.es/logistics/tradeinout/api/v1';
            $this->urlGetToken = 'https://apioauthcid.correos.es/Api/Authorize/token';
        }
    }

    /* *********************************************************************************************************
	 * OBTENER TOKEN
	 ********************************************************************************************************* */

    /**
     * Obtains a token from Correos API.
     *
     * @param string $clientId The client ID.
     * @param string $clientSecret The client secret.
     * @return string|false The token if successful, false otherwise.
     */
    public function getCorreosToken($clientId, $clientSecret)
    {

        // Si no hay sesión iniciada, la iniciamos
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        $return = false;

        $token = isset($_SESSION['tokenP3']) ? pSQL($_SESSION['tokenP3']) : '';
        // Checks Token
        if ($token && ! CorreosOficialHelpers::isJwtExpired($token)) {
            $return = $token;
        } else {
            try {

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $this->urlGetToken,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_MAXREDIRS      => 10,
                    CURLOPT_TIMEOUT        => 15,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST  => 'POST',
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_POSTFIELDS     => http_build_query([
                        'grant_type'    => 'client_credentials',
                        'client_id'     => $clientId,
                        'client_secret' => $clientSecret,
                        'scope'         => 'AP3 LBS RCG',
                    ], '', '&', PHP_QUERY_RFC3986),
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/x-www-form-urlencoded',
                    ],
                ]);

                $response = curl_exec($ch);
                $error    = curl_error($ch);
                curl_close($ch);

                $jsonResponse = json_decode($response, true);

                // KO
                if ($error) {
                    $return = false;
                }
                // OK
                if (isset($jsonResponse['idToken'])) {
                    $_SESSION['tokenP3'] = $jsonResponse['idToken'];
                    $return              = $jsonResponse['idToken'];
                }

            } catch (\Exception $e) {
                $return = false;
            }
        }
        return $return;
    }

    /* *********************************************************************************************************
	 * REST CALL
	 ********************************************************************************************************* */

    /**
     * Makes a REST call to the specified URL with the given data and client.
     *
     * @param string $url The URL to make the request to.
     * @param array $data The data to send in the request.
     * @param string $client The client making the request.
     * @return void
     */
    public function requestRestCall($url, $data, $client, $method = 'POST')
    {
        $headers = [
            'client_id: ' . self::$clientIdApiMule,
            'client_secret: ' . self::$secretIdApiMule,
            'Content-Type: text/plain',
            'Accept: application/json',
            'Authorization: Bearer ' . $this->getCorreosToken(
                $client['CorreosClientID'],
                CorreosOficialCrypto::decrypt($client['CorreosSecretID'])
            ),
        ];

        $json_data = [];

        if (! empty($data)) {
            $json_data = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->urlApi . $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36',
            CURLOPT_POSTFIELDS     => $json_data,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        $output = curl_exec($ch);
        $error = curl_error($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE); // get status code
        $info = curl_getinfo($ch);
        $error_code = curl_errno($ch);
        curl_close($ch);

        if ($status_code == 201 || $status_code == 200) {
            $ret = [
                'output' => $output,
                'status' => $status_code
            ];
        } else {
            CorreosOficialHelpers::writeToLog("sga", "Error 23001 - ERROR DE CONECTIVIDAD INFO CURL: " . print_r($info, true));
            CorreosOficialHelpers::writeToLog("sga", "Error 23001 - ERROR DE CONECTIVIDAD CODIGO ERROR CURL: " . $error_code);
            CorreosOficialHelpers::writeToLog("sga", "Error 23001 - ERROR CONECTIVIDAD ERROR COMPLETO CURL: " . print_r($error, true));

            $json = json_decode($output);

			$description = 'No error description. Can\t connect to service';

            if ($json != null) {

                if (isset($json->error)) {
                    $status_code = 407;
                    $description = $json->error;
                    return self::setError($status_code, $json->status, $description);
                } else if (isset($json->code) && ( $json->code != 201 || $json->status == "KO")) {
                    $status_code = $json->code;
                    $description = $json->message;

                    $status = isset($json->status) ? $json->status : $status_code;

                    return self::setError($status_code, $status, $description);
                }

                if (isset($json->moreInformation) && $json->moreInformation != null) {
                    $description = $json->moreInformation->description;
                }
            }

            $status_code == 0 ? '0' : $status_code;

            $ret = self::setError($status_code, "", $description);
        }

        return $ret;
    }


    public static function setError($statusCode, $status, $description)
    {
        $result = array(
            'status_code' => $statusCode == 0 ? '0' : $statusCode,
            'status'      => $status,
            'returnMessage' => $description
        );

        $outJson = json_encode($result);

        return [
            'output' => $outJson,
            'status' => $statusCode
        ];
    }

    /**
     * Envia un pedido de venta al Almacén de Correos
     * 
     * @param array $payload Contiene los datos necesarios para la llamada a la API
     * @return array Resultado de la llamada a la API
     */
    public function sendOutgoingOrder($payload)
    {
        // Realizamos la llamada a la API
		$baseUrl = '/warehouse/owners/' . urlencode($payload['ownerid']) . '/clients/' . urlencode($payload['clientid']) . '/outgoing-orders';
        $result = $this->requestRestCall($baseUrl, $payload['data'], $payload['client'], 'POST');

        // Añadimos el id_order al resultado para identificar la orden en el controlador
        $result['id_order'] = $payload['id_order'];

        return  $result;
    }

    /**
     * Solicita el stock de un producto
     * @param array $payload Contiene los datos necesarios para la llamada a la API
     * @return array Contiene la respuesta de la llamada CURL
     */
    public function getProductStockBySKU($payload)
    {
        $baseUrl = '/warehouse/owners/' . urlencode($payload['ownerid']) . '/stock-checkitem';

        // Añadimos querystring
        $dataArray = [
            'warehouse' => $payload['warehouse'],
            'article'   => $payload['product_sku'],
        ];

        $productStock = $this->requestRestCall($baseUrl . "?" . http_build_query($dataArray), [], $payload['client'], 'GET');

        if ($productStock['status'] == 200) {

			$msg = "Conectividad con servicio Sislog OK: " . $productStock['status'];
            CorreosOficialHelpers::writeToLog("sga", $msg);

			return [
				'codigoRetorno'  => 0,
				'mensajeRetorno' => $msg,
				'output' 	     => $productStock['output'],
				'status'         => $productStock['status'],
                'id_order'       => $payload['id_order']
			];

        } else {
            $error = "Error 11011: Error de conectividad con servicio Sislog Status Code: " . $productStock['status'];
            CorreosOficialHelpers::writeToLog("sga", $error);
            CorreosOficialHelpers::writeToCronErrorLog($error);
        }
         
        return [
            'codigoRetorno'  => 1,
            'mensajeRetorno' => $error,
            'status'         => $productStock['status'],
            'id_order'       => $payload['id_order']
        ];

    }

    /**
     * Consulta el estado de los pedidos enviados al Almacén de Correos
     * 
     * @param array $payload Contiene los datos necesarios para la llamada a la API
     * @return array Resultado de la llamada a la API
     */
    public function findOutgoingOrdersSituation($payload)
    {

        $baseUrl = '/warehouse/owners/' . urlencode($payload['ownerid']) . '/outgoingorders-situation';

        $dataArray = [
            'warehouse'         => $payload['warehouse'],
            'fromOrderDate'     => $payload['fromOrderDate'],
            'toOrderDate'       => $payload['toOrderDate'],
        ];

        $outgoingOrders = $this->requestRestCall($baseUrl . "?" . http_build_query($dataArray), [], $payload['client'], 'GET');

        if ($outgoingOrders['status'] == 200) {

			$msg = "Conectividad con servicio Sislog OK: " . $outgoingOrders['status'];
            CorreosOficialHelpers::writeToLog("sga", $msg);

			return [
				'codigoRetorno'  => 0,
				'mensajeRetorno' => $msg,
				'output' 	     => $outgoingOrders['output'],
				'status'         => $outgoingOrders['status']
			];

        } else {
            $error = "Error 11011: Error de conectividad con servicio Sislog Status Code: " . $outgoingOrders['status'];
            CorreosOficialHelpers::writeToLog("sga", $error);
            CorreosOficialHelpers::writeToCronErrorLog($error);
        }
         
        return [
            'codigoRetorno'  => 1,
            'mensajeRetorno' => $error,
        ];

    }

    /**
     * Cancela un pedido de venta en el Almacén de Correos
     *
     * @param array $payload Contiene los datos necesarios para la llamada a la API
     * @return array Resultado de la llamada a la API
     */
    public function cancelOutgoingOrder($payload) {

        $baseUrl = '/warehouse/owners/' . urlencode($payload['ownerid']) . '/clients/' . urlencode($payload['clientid']) . '/outgoing-orders/'. urlencode($payload['id_order']) . '?orderType=PS';

        $outgoinOrderResponse = $this->requestRestCall($baseUrl, [], $payload['client'], 'DELETE');

        if (
            (isset($outgoinOrderResponse['code']) && $outgoinOrderResponse['code'] == 200) ||
            (isset($outgoinOrderResponse['status']) && ($outgoinOrderResponse['status'] == 200 || $outgoinOrderResponse['status'] == 201))
        ) {

            $status = isset($outgoinOrderResponse['code']) ? $outgoinOrderResponse['code'] : $outgoinOrderResponse['status'];

            return [
                'codigoRetorno'  => 0,
                'output' 	     => $outgoinOrderResponse['output'],
                'status'         => $status,
                'id_order'       => $payload['id_order']
            ];
        }else {
            $error = "Error al cancelar pedido: " . $payload['id_order'];
            $error .= " Status Code: " . $outgoinOrderResponse['status'];

            CorreosOficialHelpers::writeToLog("sga", $error);
            CorreosOficialHelpers::writeToCronErrorLog($error);
        }
        
        return [
            'codigoRetorno'  => 1,
            'mensajeRetorno' => $error,
            'id_order'       => $payload['id_order']
        ];
    }

    /** 
     * Método para comprobar la conectividad con la API de Warehouse, solicitando stock de un producto inventado, solo para comprobar que la conexión es correcta
     *
     * @return bool True si la conexión es correcta, false en caso contrario
     */
    public function checkConnectivity($owner, $store, $id_shop)
    {
        $co_sender = (new CorreosOficialSender())::get_default_sender($id_shop);
        $client = $co_sender->get_correos_code();

        // Solo continuamos validando si el remitente tiene clientid
        if (isset($client['CorreosClientID']) && $client['CorreosClientID'] == 'n/a') {
            return false;
        }

        $baseUrl = '/warehouse/owners/' . urlencode($owner) . '/stock-checkitem';

        // Añadimos querystring
        $dataArray = [
            'warehouse' => $store,
            'article'   => 'PROBANDO12345',
        ];

        $productStock = $this->requestRestCall($baseUrl . "?" . http_build_query($dataArray), [], $client, 'GET');

        if ($productStock['status'] != 200 && $productStock['status'] != 201 ) {
            return false;
        }

        return true;
    }
}