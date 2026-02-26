<?php
/**
 * This program is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software Foundation,
 * either version 3 of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see https://www.gnu.org/licenses/.
 */

/**
 * @uses provide methods to request Rest calls to Correos WebServices
 * @version: 1
 *
 */

require_once dirname(__FILE__) . '/../../ecommerce_common_lib/Dao/CorreosOficialCustomerDataDao.php';
require_once dirname(__FILE__) . '/../CorreosOficialUtils.php';
require_once dirname(__FILE__) . '/../DetectPlatform.php';
use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;


class CorreosRest
{

	// ApiMule
    private $clientIdApiMule;
    private $secretIdApiMule;

	private $environment = 'PRO';

    private $urlApi;
	private $urlGetToken;
    private $urlTrackingApi;


    /**
     * Constructor. Realiza las operaciones necesarias según la plataforma.
     * @return void
     *
     */
    public function __construct()
    {

        // ApiMule
        if (DetectPlatform::isWordPress()) {
            $this->clientIdApiMule = '73029a838e4340a8a7bd7534de8781ed';
            $this->secretIdApiMule = '6AAA484Be66B4aCfbB26C07aF5E61095';
        }else{
            $this->clientIdApiMule = '88e1a19c67b744d7bc778c37006148ad';
            $this->secretIdApiMule = '2D414ad47C0F4C93a9323660833690cD';
        }

        // URLS PRE por defecto
		$this->urlGetToken    = 'https://apioauthcid.correospre.es/Api/Authorize/Token';
		$this->urlApi         = 'https://api1.correospre.es/logistics/tradeinout/api/v1';
		$this->urlTrackingApi = 'https://api1.correospre.es/support/track/api/v1';

		// URLS PRO
		if ($this->environment == 'PRO') {
			
			$this->urlApi         = 'https://api1.correos.es/logistics/tradeinout/api/v1';
			$this->urlGetToken    = 'https://apioauthcid.correos.es/Api/Authorize/token';
			$this->urlTrackingApi = 'https://api1.correos.es/support/track/api/v1';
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
	public function getCorreosToken( $clientId, $clientSecret ) {

		// Si no hay sesión iniciada, la iniciamos
		if(session_status() == PHP_SESSION_NONE) {
			session_start();
		}

		$return = false;
        if (DetectPlatform::isWordPress()) {
            $token = isset($_SESSION['tokenP3']) ? sanitize_text_field($_SESSION['tokenP3']) : '';
        } else {
            $token = isset($_SESSION['tokenP3']) ? pSQL($_SESSION['tokenP3']) : '';
        }
		
		// Checks Token
		if ( $token && !$this->isJwtExpired($token)) {
			$return = $token;
		} else {
			try {

				$ch = curl_init();
				curl_setopt_array($ch, array(
					CURLOPT_URL => $this->urlGetToken,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => '',
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 15,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => 'POST',
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_POSTFIELDS => http_build_query(array(
						'grant_type'    => 'client_credentials',
						'client_id'     => $clientId,
						'client_secret' => $clientSecret,
						'scope'         => 'AP3 LBS RCG',
					), '', '&', PHP_QUERY_RFC3986),
					CURLOPT_HTTPHEADER => array(
					  'Content-Type: application/x-www-form-urlencoded',
					),
				));
				
				$response = curl_exec($ch);
				$error = curl_error($ch);
				curl_close($ch);
	
				$jsonResponse = json_decode($response, true);
		
				// KO
				if ($error) {
					$return = false;
				}
				// OK
				if (isset($jsonResponse['idToken'])) {
					$_SESSION['tokenP3'] = $jsonResponse['idToken'];
					$return = $jsonResponse['idToken'];
				}
		
			} catch (Exception $e) {
				$return = false;
			}
		}
		return $return;
	}

    /**
	 * Checks if a JWT token is expired.
	 *
	 * @param string $jwt The JWT token to check.
	 * @return bool True if the token is expired, false otherwise.
	 */
	public function isJwtExpired( $jwt ) {
		// Dividir el token en sus partes (header, payload, signature)
		$tokenParts = explode('.', $jwt);
		
		if (count($tokenParts) !== 3) {
			return true; // Si el token no tiene el formato correcto, lo consideramos inválido
		}
	
		// Decodificar la parte del payload (Base64 URL decode)
		$tokenPayload = json_decode(base64_decode(str_replace(array( '-', '_' ), array( '+', '/' ), $tokenParts[1])), true);
	
		if (!$tokenPayload || !isset($tokenPayload['exp'])) {
			return true; // Si no tiene 'exp', asumimos que está caducado
		}
	
		// Comparar el tiempo actual con la expiración del token
		return $tokenPayload['exp'] < time();
	}

    /**
	 * Makes a REST call to the specified URL with the given data and client.
	 *
	 * @param string $url The URL to make the request to.
	 * @param array $data The data to send in the request.
	 * @param string $client The client making the request.
	 * @return void
	 */
	public function requestRestCall( $url, $data, $client, $method = 'POST' ) {
		$headers = array(
			'client_id: ' . $this->clientIdApiMule,
			'client_secret: ' . $this->secretIdApiMule,
			'Content-Type: text/plain',
			'Accept: application/json',
			'Authorization: Bearer ' . $this->getCorreosToken(
				$client['CorreosClientID'],
				CorreosOficialCrypto::decrypt($client['CorreosSecretID'])
			),
		);

		$json_data = array();

		if (!empty($data)) {
			$json_data = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		}

		$ch = curl_init();
		curl_setopt_array($ch, array(
			CURLOPT_URL => $this->urlApi . $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 0,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36',
			CURLOPT_POSTFIELDS => $json_data,
			CURLOPT_HTTPHEADER => $headers,
		));
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		curl_close($ch);

		if ($error) {
			return false;
		}

		return $response;
	}

    	public function getOrderStatusP3( $shipping_number, $client ) {

		$orderStatusRequest = $this->requestRestCall('/track/search-continuous-trace/' . urlencode( $shipping_number), [], $client, 'GET');
		$orderStatusResponse = json_decode($orderStatusRequest ?? '', true);

		// Problema de conexión, credenciales, o cualquiera no controlado
		if(is_null($orderStatusResponse) || (isset($orderStatusResponse['code']) && $orderStatusResponse['code'] == 500)){
			// Si el error es 500, no se puede obtener el estado del pedido
			return false;
		}

		if (isset($orderStatusResponse) && $orderStatusResponse[0]["error"]["codError"] == "0") {
			return $orderStatusResponse;
		} else {
			return array(
				'codigoRetorno'  => $orderStatusResponse[0]["error"]["codError"],
				'mensajeRetorno' => $orderStatusResponse[0]["error"]["desError"]
			);
		}
	}

    /* **********************************************************************************************************
     *                                            HISTÓRICO DE PEDIDO
     ********************************************************************************************************* */
    public function getOrderStatus($correos_code, $all, $id_sender = false)
    {

        try {
            $customer = new CorreosOficialCustomerDataDao();

            if ($id_sender) {
                $id = $customer->getIdCodeFromSenderByDao($id_sender);
            } else {
                $id = $customer->getIdByCompany('Correos');
            }
    
            $correos_user_password = $customer->getUserPassword($id);

            $correos_user_password['password'] = CorreosOficialCrypto::decrypt($correos_user_password['password']);

            if ($all) {
                $url = $this->location($correos_code) . '&indUltEvento=N';
            } else {
                $url = $this->location($correos_code) . '&indUltEvento=S';
            }

            $username = $correos_user_password['login'];
            $password = $correos_user_password['password'];

            $headers = array('http' => array(
                'method' => 'GET',
                'header' => "Accept-language: en\r\n" . "Authorization: Basic " . base64_encode("$username:$password")
            )
            );

            $context = stream_context_create($headers);
    
            $result = CorreosRest::curlExec($url, $username, $password);

            if (!$result) {
                throw new LogicException("ERROR 15550: El servicio de seguimiento no está disponible temporalmente\r\n");
            }

            $result = json_decode($result);
            return $result;
        } catch (Exception $e) {
            return null;
        }
    }

    public function cronTrackingCorreos($orders)
    {

        $correos_code = '';

        foreach ($orders as $order) {
            $correos_code .= $order['shipping_number'] . ",";
        }

        $correos_code[strlen($correos_code) - 1] = ' ';
        $url = $this->location(trim($correos_code));

        $numship_list = array();
        foreach ($orders as $order) {
            $numship = $order['shipping_number'];
            if (!empty($numship)) {
                array_push($numship_list, $numship);
            }
        }

        $rest_request['nEnvios'] = $numship_list;

        return array('peticion' => json_encode($rest_request),
            'url' => $url);
    }

    public function cronTrackingCorreosRequestCall($orders)
    {
        $response = [];
        $customer = new CorreosOficialCustomerDataDao();

        foreach ($orders as $order) {
            $id = $customer->getIdCodeFromOrder($order['id_order']);
            $account = $customer->readRecord('correos_oficial_codes', "WHERE id=" . $id);
            if (count($account)) {
                $account_code = (array) $account[0];
                // Es pedido de P3
                if ($account_code['CorreosClientID'] != 'n/a'){
                    
                    $secret = CorreosOficialCrypto::decrypt($account_code['CorreosSecretID']);

                    $token = $this->getCorreosToken( 
                        $account_code['CorreosClientID'],
                        $secret
                    );

                    if ($token) {
                        $result = $this->getOrderStatusP3($order['shipping_number'], $account_code);
                    }

                    if (isset($result[0]['events']) && count($result[0]['events'])) {
                        $response[] = $result;
                    }
                } else {

                    $correos_code = $order['shipping_number'];

                    $url = $this->location(trim($correos_code));
                    $username = $account_code['CorreosUser'];
                    $password = $account_code['CorreosPassword'];

                    $result = CorreosRest::curlExec($url, $username, $password);

                    if (!$result) {
                        throw new LogicException("ERROR 15540: El servicio de localizador no está disponible temporalmente.
                            El Cron puede no reflejar los estados de sus envíos hasta que se ejecute de nuevo correctamente
                            según su configuración en Ajustes->Configuración de usuario\r\n");
                    }
                    $response[] = json_decode($result);

                }
            }
        }

        return json_encode($response);
    }

    public function cronTrackingSGARequestCall ( $orders ) {
        $response = [];
        $customer = new CorreosOficialCustomerDataDao();

        foreach ($orders as $order) {

            $id = $customer->getIdCodeFromSGAOrder();

            $correos_user_password = $customer->getUserPassword($id);
            $correos_user_password['password'] = CorreosOficialCrypto::decrypt($correos_user_password['password']);

            if(DetectPlatform::isPrestashop()) {
                $correos_code = $order->getWsShippingNumber();
            } else if (DetectPlatform::isWordpress()) {
                $correos_code = $this->getWcTrackingNumber($order);
            }

            $url = $this->location(trim($correos_code));
            $username = $correos_user_password['login'];
            $password = $correos_user_password['password'];

            $result = CorreosRest::curlExec($url, $username, $password);
            
            if (!$result) {
                throw new LogicException("ERROR 15540: El servicio de localizador no está disponible temporalmente.
                     El Cron puede no reflejar los estados de sus envíos hasta que se ejecute de nuevo correctamente
                     según su configuración en Ajustes->Configuración de usuario\r\n");
            }
            $response[] = json_decode($result);
        }

        return json_encode($response);
    }

    private function getWcTrackingNumber($order) {
        if (!wc_get_container()->get(CustomOrdersTableController::class)->custom_orders_table_usage_is_enabled()) {
            $correos_code = get_post_meta($order->get_id(), 'correosecom_sga_tracking_number', true);
        } else {
            $correos_code = $order->get_meta('correosecom_sga_tracking_number', true);
        }

        return $correos_code;
    }

    /**
     *  Devuelve la URL para el servicio de seguimietno de correos
     * @link https://localizador.correos.es/canonico/eventos_envio_servicio_auth/PY43B40720207850128042X?codIdioma=ES&indUltEvento=N';
     * @return string Url para el servicio de seguimiento de correos
     */
    private function location($correos_code)
    {
        return sprintf(
            '%s/%s?codIdioma=ES',
            CORREOS_BASE_LOCATION,
            $correos_code
        );
    }

    public static function curlExec($url, $username, $password) {
		/* 
		  Se elimina la posible doble barra que pueda venir en la contraseña (después de la función CorreosOficialCrypto::decrypt
		*/
		$password = str_replace('\\\\', '\\', $password);
		
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, $username . ":" . $password);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept-language: en\r\n'
        ));
        
        $result = curl_exec($ch);
        $error = curl_error($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE); // get status code
        $info = curl_getinfo($ch);
        $codigo_error = curl_errno($ch);
        curl_close($ch);
        return $result;
    }
}
