<?php
namespace CorreosOficial\Models;

use CorreosOficial\Classes\Legacy\CorreosOficialCEXRest;
use CorreosOficial\Classes\Legacy\CorreosOficialRest;
use CorreosOficial\Classes\Legacy\CorreosOficialSoap;
use CorreosOficialCommonLib\Commons\CorreosOficialCrypto;
use Db;
use PrestaShop\PrestaShop\Adapter\Entity\DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
use PrestaShop\PrestaShop\Adapter\Entity\Validate;

if (! defined('_PS_VERSION_')) {
    exit;
}

class CorreosOficialCode extends ObjectModel
{
    /** @var int */
    public $id;

    /** @var string */
    public $customer_code;

    /** @var string|null */
    public $company;

    /** @var string */
    public $CorreosContract;

    /** @var string */
    public $CorreosCustomer;

    /** @var string */
    public $CorreosKey;

    /** @var string */
    public $CorreosUser;

    /** @var string */
    public $CorreosPassword;

    /** @var string */
    public $CorreosOv2Code;

    /** @var string */
    public $CorreosClientID;

    /** @var string */
    public $CorreosSecretID;

    /** @var string */
    public $CEXCustomer;

    /** @var string */
    public $CEXUser;

    /** @var string */
    public $CEXPassword;

    /** @var int */
    public $id_shop;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table'     => 'correos_oficial_codes',
        'primary'   => 'id',
        'multilang' => false,
        'fields'    => [
            'customer_code'   => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 30],
            'company'         => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => false, 'size' => 7],
            'CorreosContract' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosCustomer' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosKey'      => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosUser'     => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosPassword' => ['type' => self::TYPE_STRING, 'validate' => 'isAnything', 'required' => true, 'size' => 50],
            'CorreosOv2Code'  => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosClientID' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CorreosSecretID' => ['type' => self::TYPE_STRING, 'validate' => 'isAnything', 'required' => true, 'size' => 255],
            'CEXCustomer'     => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CEXUser'         => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 50],
            'CEXPassword'     => ['type' => self::TYPE_STRING, 'validate' => 'isAnything', 'required' => true, 'size' => 50],
            'id_shop'         => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true],
        ],
    ];

    public static function getAllCodes($id_shop)
    {

        $results = array();

        // Se evita que de error de datatable al cargar la liste de clientes activos en Ajustes
        if (!extension_loaded('soap')) {
            die(json_encode($results));
        }

        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('correos_oficial_codes');
        $sql->where('id_shop = ' . (int) $id_shop);

        $results = Db::getInstance()->executeS($sql);

        $codes = [];
        foreach ($results as $row) {
            $code = new self($row['id']);
            if (Validate::isLoadedObject($code)) {

                $code_data = (array) $code->getFields();
                $payload = array();
                $payload['client'] = $code_data;

                if ($code_data["company"] == 'Correos') {
                    if ($code_data["CorreosClientID"] != 'n/a' && $code_data["CorreosSecretID"] != 'n/a'){

                        unset($_SESSION['tokenP3']);

                        $json = self::getJson($code_data);
                        $deliveryValidateCall = (new CorreosOficialRest())->requestRestCall('/preregister/delivery/validate', json_decode($json, true), $code_data);
                        $deliveryValidateResponse = json_decode($deliveryValidateCall ?? '', true);

                        unset($_SESSION['tokenP3']);

                        if (is_null($deliveryValidateResponse) || isset($deliveryValidateResponse['code']) || (isset($deliveryValidateResponse['shipments']) && $deliveryValidateResponse['shipments'][0]['validationErrorCount'])){
                            $code_data["status"] = false;
                        }else{
                            $code_data["status"] = true;
                        }

                    }elseif($code_data["CorreosUser"] && $code_data["CorreosPassword"]){
                        $code_data["status"] = (new CorreosOficialSoap())->altaClienteCorreosOpCall($payload);
                    }
                }
                
                if ($code->company=='CEX') {
                    $code_data["status"] = (new CorreosOficialCEXRest())->altaClienteCEXCall($payload);
                }

                $codes[] = $code_data;
            }
        }

        return $codes;
    }

    public static function validateUser($user_data) {
		$results = array();

		// Verifica que la extensión SOAP esté activa
		if (!extension_loaded('soap')) {
			die(json_encode($results));
		}

        if ($user_data['company'] == 'Correos') {
            if ($user_data['CorreosClientID'] != 'n/a' && $user_data['CorreosSecretID'] != 'n/a') {

                unset($_SESSION['tokenP3']);

                $json = self::getJson($user_data);
                $deliveryValidateCall = (new CorreosOficialRest())->requestRestCall('/preregister/delivery/validate', json_decode($json, true), $user_data);
                $deliveryValidateResponse = json_decode($deliveryValidateCall ?? '', true);

                
                unset($_SESSION['tokenP3']);

                if (is_null($deliveryValidateResponse) || isset($deliveryValidateResponse['code']) || (isset($deliveryValidateResponse['shipments']) && $deliveryValidateResponse['shipments'][0]['validationErrorCount'])){
                    return false;
                }
                
                return true;

            } elseif ($user_data["CorreosUser"] && $user_data["CorreosPassword"]) {
                $payload['client'] = $user_data;
				return (new CorreosOficialSoap())->altaClienteCorreosOpCall($payload);
            }
        } elseif ($user_data['company'] == 'CEX') {
            $payload['client'] = $user_data;
            return (new CorreosOficialCEXRest())->altaClienteCEXCall($payload);
        }

        return false;
    }

    public static function getJson($code_data) {
        return '{
            "shipments": [
                {
                "admissionProvince": "28",
                "admissionOffice": "2876294",
                "sourceChannel":"SHP",
                "packagesNumber": "1",
                "product": "PAFXB",
                "admissionMethod": 1,
                "deliveryMethod": "DOUAOF",
                "frankingType": "FP",
                "totalWeight": "5000",
                "contractNumber": "'.$code_data["CorreosContract"].'",
                "clientNumber": "'.$code_data["CorreosCustomer"].'",
                "labellerCode": "'.$code_data["CorreosKey"].'",
                "contractIndicator": "Y",
                "packages": [
                    {
                    "packageId": "IdPackage only",
                    "packageHeight": "1",
                    "packageWidth": "145",
                    "packageLength": "100",
                    "packageWeightGrams": "1000",
                    "clientReference": "RefCli1",
                    "clientReference2": "RefCli2",
                    "clientReference3": "RefCli2",
                    "observations": "Observciones paq 1",
                    "packageContents": {
                        "shipmentType": "2",
                        "invoiceNumber": "",
                        "licenseNumber": "",
                        "certificateNumber": "",
                        "customReferenceConsignor": "",
                        "importerTaxReference": "",
                        "importerCode": "",
                        "phoneNumber": "612345678",
                        "importerEmail": "test@mail.com",
                        "instructionsDoNotDeliver": "D",
                        "customsData": [
                        {
                        "quantity": "2",
                        "description": "Contenido de prueba",
                        "netWeight": "150",
                        "netValue": "150",
                        "tariffNumber": "490110",
                        "countryOrigin": "ESP"
                        }
                        ]
                    }
                    }
                ],
                "addressee": {
                    "name": "nombre destino",
                    "lastName1": "apel1 dest envio 1",
                    "lastName2": "apel2 dest envio 1",
                    "doiType": "1",
                    "doiNumber": "00000000T",
                    "company": "",
                    "contactPerson": "contact destino",
                    "addressType": "CJ",
                    "address": "dir destino",
                    "number": "25",
                    "portal": "PR",
                    "block": "BR",
                    "staircase": "ww",
                    "floor": "ss",
                    "door": "Izda",
                    "addressComplement": "direcc2",
                    "locality": "loc destino",
                    "province": "28",
                    "cp": "28001",
                    "country": "ESP",
                    "contactPhone": "917775544",
                    "email": "testdestinatario1@pruebas.com",
                    "smsNumber": "666555444",
                    "language": "spa"
                },
                "sender": {
                    "name": "Nombre Remitente",
                    "lastName1": "Apellido 1 Remitente",
                    "lastName2": "Apellido 2 Remitente",
                    "doiType": "1",
                    "doiNumber": "12345678Z",
                    "company": "Empresa rmte",
                    "contactPerson": "Persona rmte",
                    "addressType": "CJ",
                    "address": "dir rmte",
                    "number": "25",
                    "portal": "PR",
                    "block": "BR",
                    "staircase": "C",
                    "floor": "4",
                    "door": "Izda",
                    "addressComplement": "",
                    "locality": "loc rmte",
                    "province": "28",
                    "cp": "28037",
                    "zip": "28037",
                    "country": "ESP",
                    "contactPhone": "916665540",
                    "email": "test@pruebas.com",
                    "smsNumber": "",
                    "language": "spa"
                },
            "additionalValues": [
                ]
                }
            ]
        }';
    }
}
