<?php

use CorreosOficial\Classes\Legacy\CorreosOficialRest;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;
use CorreosOficial\Models\CorreosOficialCode;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/DetectPlatform.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/config.inc.php';
require_once dirname(__FILE__) . '/../../classes/CorreosOficialCustomerData.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/functions.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/Normalization.php';

class AdminCorreosOficialCustomerDataProcessController extends ModuleAdminController
{
    /**
     * @var module
     */
    public $module;

    private $dao;

    public function __construct()
    {

        // Obtenemos un objetoDao
        $this->dao = new CorreosOficialCustomerData();

        parent::__construct();

        $action = Tools::getValue('action');
        $operation = Tools::getValue('operation');

        if ($operation === 'CorreosCustomerDataForm') {
            $this->getCorreosData();
        } elseif ($operation === 'CEXCustomerDataForm') {
            $this->getCEXData();
        } elseif ($action === 'DeleteCustomerCode') {

            $customerCodeID = Normalization::normalizeData('CorreosOficialCustomerCode');
            $code = new CorreosOficialCode($customerCodeID);
            if (Validate::isLoadedObject($code)) {
                $code->delete();
                die(json_encode(['success' => true]));
            } else {
                die(json_encode(['error' => 'No se encontró el código']));
            }

        } elseif ($action === 'getDataTableCustomerList') {

            //$this->dao->getDataTableCustomerList($this->context->shop->id); // Migrar a nuevo modelo
            $code = new CorreosOficialCode();
            die(json_encode($code::getAllCodes($this->context->shop->id)));

        } elseif ($action === 'getCustomerCode') {
            $this->getCode();
        } elseif ($action === 'getCustomerCodes') {
            $this->getCodes();
        } elseif ($action === 'checkAccount') {
            $this->checkAccount();
        } else {
            throw new Exception('ERROR CORREOS OFICIAL 10502: No se ha indicado un "action" para el formulario.');
        }
    }

    public function getCorreosData()
    {
        // Obtenemos campos de los formularios
        $idCorreos       = Normalization::normalizeData('idCorreos');
        $CorreosClientID = Normalization::normalizeData('CorreosClientID', 'nospaces');
        $CorreosSecretID = Normalization::normalizeData('CorreosSecretID', 'nospaces');
        $CorreosContract = Normalization::normalizeData('CorreosContract');
        $CorreosCustomer = Normalization::normalizeData('CorreosCustomer');
        $CorreosKey      = Normalization::normalizeData('CorreosKey');
        $CorreosUser     = Normalization::normalizeData('CorreosUser', 'user');
        $CorreosPassword = Normalization::normalizeData('CorreosPassword', 'password');
        $CorreosOv2Code  = Normalization::normalizeData('CorreosOv2Code', 'email');

        if ($CorreosCustomer && strlen($CorreosCustomer) === 8) {
    		$CorreosCustomer = '99' . $CorreosCustomer;
		}

        $parsed_password = $CorreosPassword ? CorreosOficialCrypto::encrypt($CorreosPassword) : 'n/a';
		$parsed_secretID  = $CorreosSecretID ? CorreosOficialCrypto::encrypt($CorreosSecretID) : 'n/a';

		$user_data = array(
			'customer_code'   => $CorreosCustomer,
			'company'         => 'Correos',
			'CorreosContract' => $CorreosContract ? $CorreosContract : 'n/a',
			'CorreosCustomer' => $CorreosCustomer ? $CorreosCustomer : 'n/a',
			'CorreosKey'      => $CorreosKey ? $CorreosKey : 'n/a',
			'CorreosUser'     => $CorreosUser ? $CorreosUser : 'n/a',
			'CorreosPassword' => $parsed_password,
			'CorreosOv2Code'  => $CorreosOv2Code ? $CorreosOv2Code : 'n/a',
			'CorreosClientID' => $CorreosClientID ? $CorreosClientID : 'n/a',
			'CorreosSecretID' => $parsed_secretID,
		);

        // Estos datos tienen que ser los asociados al remitente activo
        (new Analitica())->configurationCall('undefined');
        $valid_user = false;

        $mensajeRetorno = array(
            'codigoRetorno' => '10504',
            'mensajeRetorno' => $this->l('User authentication failed. Please check your Client ID and Secret and try again.'),
            'status_code' => '443',
        );

        if (!empty($idCorreos) && (int)$idCorreos > 0) {
            $correos_code = new CorreosOficialCode((int)$idCorreos);
            $valid_user   = $correos_code->validateUser($user_data);
        }

        if (!isset($correos_code) || !Validate::isLoadedObject($correos_code)) {
            $correos_code = new CorreosOficialCode();
            $valid_user   = $correos_code->validateUser($user_data);
        }

        if ($valid_user) {
            // Guardamos los datos en la base de datos
            $correos_code->customer_code   = $user_data['customer_code'];
            $correos_code->company         = 'Correos';
            $correos_code->CorreosClientID = $user_data['CorreosClientID'];
            $correos_code->CorreosSecretID = $user_data['CorreosSecretID'];
            $correos_code->CorreosContract = $user_data['CorreosContract'];
            $correos_code->CorreosCustomer = $user_data['CorreosCustomer'];
            $correos_code->CorreosKey      = $user_data['CorreosKey'];
            $correos_code->CorreosUser     = $user_data['CorreosUser'];
            $correos_code->CorreosPassword = $user_data['CorreosPassword'];
            $correos_code->CorreosOv2Code  = $user_data['CorreosOv2Code'];
            $correos_code->CEXCustomer     = 'n/a';
            $correos_code->CEXUser         = 'n/a';
            $correos_code->CEXPassword     = 'n/a';
            $correos_code->id_shop = $this->context->shop->id;

            if ($correos_code->save()) {
                die($correos_code->id);
            } else {
                die(json_encode($mensajeRetorno));
            }
        }

        die(json_encode($mensajeRetorno));
    }

    public function getCEXData()
    {
        $idCEX       = Normalization::normalizeData('idCEX');
        $CEXCustomer = Normalization::normalizeData('CEXCustomer');
        $CEXUser     = Normalization::normalizeData('CEXUser', 'user');
        $CEXPassword = Normalization::normalizeData('CEXPassword', 'password');

        $parsed_CEXPassword = $CEXPassword ? CorreosOficialCrypto::encrypt($CEXPassword) : 'n/a';
        
        $user_data = array(
			'customer_code'   => $CEXCustomer ? $CEXCustomer : 'n/a',
			'company'         => 'CEX',
			'CEXCustomer'     => $CEXCustomer ? $CEXCustomer : 'n/a',
			'CEXUser'         => $CEXUser ? $CEXUser : 'n/a',
			'CEXPassword'     => $parsed_CEXPassword
		);
        
        // Estos datos tienen que ser los asociados al remitente activo
        (new Analitica())->configurationCall('undefined');
        $valid_user = false;

        $mensajeRetorno = array(
            'codigoRetorno' => '10504',
            'mensajeRetorno' => $this->l('User authentication failed. Please check your username and password and try again.'),
            'status_code' => '443',
        );

        if (!empty($idCEX) && (int)$idCEX > 0) {
            $cex_code = new CorreosOficialCode((int)$idCEX);
            $valid_user = $cex_code->validateUser($user_data);
        }

        if (!isset($cex_code) || !Validate::isLoadedObject($cex_code)) {
            $cex_code = new CorreosOficialCode();
            $valid_user = $cex_code->validateUser($user_data);
        }

        if ($valid_user) {
            // Guardamos los datos en la base de datos
            $cex_code->customer_code   = $user_data['customer_code'];
            $cex_code->company         = 'CEX';
            $cex_code->CorreosClientID = 'n/a';
            $cex_code->CorreosSecretID = 'n/a';
            $cex_code->CorreosContract = 'n/a';
            $cex_code->CorreosCustomer = 'n/a';
            $cex_code->CorreosKey      = 'n/a';
            $cex_code->CorreosUser     = 'n/a';
            $cex_code->CorreosPassword = 'n/a';
            $cex_code->CorreosOv2Code  = 'n/a';
            $cex_code->CEXCustomer     = $user_data['CEXCustomer'];
            $cex_code->CEXUser         = $user_data['CEXUser'];
            $cex_code->CEXPassword     = $user_data['CEXPassword'];
            $cex_code->id_shop         = $this->context->shop->id;

            if ($cex_code->save()) {
                die($cex_code->id);
            }
        } else {
            die(json_encode($mensajeRetorno));
            exit;
        }

        die(json_encode($mensajeRetorno));
        exit;
    }

    // Obtenemos información de un contrato (AJAX)
    public function getCode()
    {
        // Obtenemos el id del contrato
        $id = Tools::getValue('id');
        $code = new CorreosOficialCode($id);

        if (Validate::isLoadedObject($code)) {

            // Decodificar a array asociativo
            $data = $code->getFields();
            
            // Recorrer y reemplazar
            foreach ($data as $key => $value) {
                if ($value === 'n/a') {
                    $data[$key] = '';
                }

                if ($key == 'CorreosPassword' && $value != 'n/a') {
                    $data[$key] = CorreosOficialCrypto::decrypt($value);
                }
            }

            // Devolvemos el objeto como JSON
            die(json_encode($data));
        } else {
            die(json_encode([]));
        }
    }

    // Obtenemos los contratos (AJAX)
    public function getCodes()
    {
        $codes = CorreosOficialCode::getAllCodes((int) $this->context->shop->id);

        foreach ($codes as $code) {
            if (strtolower($code['company']) === 'correos') {
                $contracts['correos'][] = $code;
            } elseif (strtolower($code['company']) === 'cex') {
                $contracts['cex'][] = $code;
            }
        }

        if (!empty($contracts)) {
            die(json_encode($contracts));
        }

        $mensajeRetorno = array(
            'codigoRetorno' => '1',
            'mensajeRetorno' => $this->l('No active customers.'),
        );

        die(json_encode($mensajeRetorno)); 
    }

    // Se tiendrá que deprecar o mejorar la validación de errores
    /**
     * @param $result
     * @throws Exception
     */
    public function badResponse($result) {
		if (!$result) {
			$mensajeRetorno = array(
				'codigoRetorno' => '10502',
				'mensajeRetorno' => $this->l('The customer code you are triying to save, is already in use'),
				'status_code' => '409',
			);
	
			echo json_encode($mensajeRetorno);
			die();
		}
	}

    public function checkAccount()
    {
        $idCorreos = Normalization::normalizeData('codes_id');

        $respond = function ($success) {
            die(json_encode([
                'success'    => $success,
                'error_code' => $success ? '200' : '401',
            ]));
        };

        if ($idCorreos) {
            $co_code   = new CorreosOficialCode((int)$idCorreos);
            $code_data = $co_code->getFields();

            // REST Correos
            if ($code_data["CorreosClientID"] !== 'n/a' && $code_data["CorreosSecretID"] !== 'n/a') {
                $respond((bool)$co_code->validateUser($code_data));
            }

            // SOAP Correos
            if ($code_data["CorreosUser"] !== 'n/a' && !empty($code_data["CorreosPassword"])) {
                $respond((bool)$co_code->validateUser($code_data));
            }

            // REST CEX
            if ($code_data["CEXCustomer"] !== 'n/a' && $code_data["CEXPassword"] !== 'n/a') {
                $respond((bool)$co_code->validateUser($code_data));
            }
        }

        die(json_encode($respond(false)));
    }
}
