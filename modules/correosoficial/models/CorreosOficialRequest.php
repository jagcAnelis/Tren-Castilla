<?php
namespace CorreosOficial\Models;

use CorreosOficial\Classes\CorreosOficialHelpers;
use Db;
use DbQuery;
use Exception;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
use Validate;

class CorreosOficialRequest extends ObjectModel
{
    public $id;
    public $id_cart;
    public $reference_code;
    public $data;
    public $date;

    public static $definition = [
        'table' => 'correos_oficial_requests',
        'primary' => 'id',
        'fields' => [
            'id_cart' =>        ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'reference_code' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName'],
            'data' =>           ['type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'required' => true],
            'date' =>           ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    // Métodos getter y setter
    public function get_id() { return $this->id; }

    public function get_id_cart() { return $this->id_cart; }
    public function set_id_cart($id_cart) { $this->id_cart = (int) $id_cart; }

    public function get_reference_code() { return $this->reference_code; }
    public function set_reference_code($reference_code) { $this->reference_code = $reference_code; }

    public function get_data() { return $this->data; }
    public function set_data($data) { $this->data = $data; }

    public function get_date() { return $this->date; }
    public function set_date($date) { $this->date = $date; }

    public function deleteByCartId($id_cart)
    {
        return Db::getInstance()->delete(
            self::$definition['table'],
            'id_cart = ' . (int)$id_cart
        );
    }

    public function getRequestByCartId($id_cart){
        $query = new DbQuery();
        $query->select('*');
        $query->from(self::$definition['table']);
        $query->where('id_cart = ' . (int)$id_cart);
        return Db::getInstance()->getRow($query);
    }


    public function getRequestData($id_cart, $product_type)
    {
        // Si el tipo de producto no es citypaq ni office, retornamos un array vacío
        if ($product_type != 'citypaq' && $product_type != 'office' && $product_type != 'pudocex') {
            return [];
        }

        // Realizamos la consulta a la base de datos para obtener los datos del request
        if($result = $this->getRequestByCartId($id_cart)){
            $data = json_decode($result['data'], true);

            // Normalizamos los datos según el tipo de producto
            switch ($product_type) {
                case 'citypaq':
                    return $this->normalize($data);
                case 'office':
                    return $this->normalize($data);
                case 'pudocex':
                    return $this->normalize($data);
            }
        }

        return false;
    }

    public function normalize($item){

        $helpers = new CorreosOficialHelpers();

        // Citypaqs Correos (PS2C y P3)
        if(
            array_key_exists('terminalId', $item) ||
            array_key_exists('cod_homepaq', $item)
        ){

            return array(
                'reference'  => $helpers::getOneValue($item, 'terminalId', 'cod_homepaq'),
                'name'       => $helpers::getOneValue($item, 'alias'),
                'address'    => $helpers::getOneValue($item, 'location') ?: trim("{$item['des_via']} {$item['direccion']} {$item['numero']}"),
                'zipcode'    => $helpers::getOneValue($item, 'postalCode', 'cod_postal'),
                'city'       => $helpers::getOneValue($item, 'municipality', 'desc_localidad'),
                'scheduleLV' => '',
                'scheduleS'  => '',
                'scheduleF'  => '',
                'schedule'   => $helpers::getOneValue($item, 'fullSchedule', 'ind_horario'), // ind_horario es un flag comprobar
                'lat'        => $helpers::getOneValue($item, 'latitudeWGS84', 'latitudWGS84'),
                'long'       => $helpers::getOneValue($item, 'longitudeWGS84', 'longitudWGS84'),
                'type'       => 'citypaq',
                'data'       => $item,
            );

        // Oficinas Correos (PS2C y P3)
        }elseif(
            array_key_exists('unitCode', $item) ||
            array_key_exists('unidad', $item)
        ){

            return array(
                'reference'  => $helpers::getOneValue($item, 'unitCode', 'unidad'),
                'name'       => $helpers::getOneValue($item, 'unitName', 'nombre'),
                'address'    => $helpers::getOneValue($item, 'address', 'direccion'),
                'zipcode'    => $helpers::getOneValue($item, 'postalCode', 'cp'),
                'city'       => $helpers::getOneValue($item, 'municipalityName', 'descLocalidad'),
                'phone'      => $helpers::getOneValue($item, 'phoneNumber', 'telefono'),
                'scheduleLV' => $helpers::getOneValue($item, 'mondaySchedules', 'horarioLV'),
                'scheduleS'  => $helpers::getOneValue($item, 'saturdaySchedule', 'horarioS'),
                'scheduleF'  => $helpers::getOneValue($item, 'holydaySchedule', 'horarioF'),
                'schedule'   => '',
                'lat'        => $helpers::getOneValue($item, 'coorLatWGS84', 'latitudWGS84'),
                'long'       => $helpers::getOneValue($item, 'coorLonWGS84', 'longitudWGS84'),
                'type'       => 'office',
                'data'       => $item,
            );

        // Oficinas CEX
        }elseif(
            array_key_exists('codigoOficina', $item)
        ){

            $reference =  $item['codigoOficina'];
            $name      =  $item['nombreOficina'];
            $address   =  $item['direccionOficina'];
            $zipcode   =  $item['codigoPostalOficina'];
            $city      =  $item['poblacionOficina'];
            $phone     =  $item['telefonoOficina'];

            $horarioOficina       = explode('/', $item['horarioOficina']);
            $horarioOficinaVerano = explode('/', $item['horarioOficinaVerano']);
            $geoposicionOficina   = explode(',', $item["geoposicionOficina"]);

            // DIARIO
            $scheduleLV = array();
            if(isset($horarioOficina[0])){
                $scheduleLV[] = $horarioOficina[0];
            }
            if(isset($horarioOficinaVerano[0])){
                $scheduleLV[] = 'Verano: ' . $horarioOficinaVerano[0];
            }
            $scheduleLV = implode(', ', $scheduleLV);
            $scheduleLV = str_replace('L-V:', '', $scheduleLV);

            // SÁBADOS
            $scheduleS = array();
            if(isset($horarioOficina[1])){
                $scheduleS[] = $horarioOficina[1];
            }
            if(isset($horarioOficinaVerano[1])){
                $scheduleS[] = 'Verano: ' . $horarioOficinaVerano[1];
            }
            $scheduleS = implode(', ', $scheduleS);
            $scheduleS = str_replace('S:', '', $scheduleS);

            // FESTIVOS
            $scheduleF = array();
            if(isset($horarioOficina[2])){
                $scheduleF[] = $horarioOficina[2];
            }
            if(isset($horarioOficinaVerano[2])){
                $scheduleF[] = 'Verano: ' . $horarioOficinaVerano[2];
            }
            $scheduleF = implode(', ', $scheduleF);
            $scheduleF = str_replace('Festivos:', '', $scheduleF);

            // COORDENADAS
            $lat        = $geoposicionOficina[0];
            $long       = $geoposicionOficina[1];

            return array(
                'reference'  => $reference ,
                'name'       => $name,
                'address'    => $address,
                'zipcode'    => $zipcode,
                'city'       => $city,
                'phone'      => $phone,
                'scheduleLV' => $scheduleLV,
                'scheduleS'  => $scheduleS,
                'scheduleF'  => $scheduleF,
                'schedule'   => '',
                'lat'        => $lat,
                'long'       => $long,
                'type'       => 'office',
                'data'       => $item,
            );

        // PUDOS CEX
        }elseif(
            array_key_exists('idPtoExterno', $item)
        ){

            // HORARIOS
            $scheduleLV = "";
            $scheduleS  = "";
            $scheduleF  = "";

            if(isset($item["listaHorariosPtoConv"])){

                $listaHorarios = $item["listaHorariosPtoConv"];

                // Entrega diara, obtenemos el lunes como referencia
                if(isset($listaHorarios[0])){
                    $scheduleLV = $listaHorarios[0]['horario1'] . ', ' .
                                $listaHorarios[0]['horario2'] . ', ' .
                                $listaHorarios[0]['horario3'] . ', ' .
                                $listaHorarios[0]['horario4'];

                    $scheduleLV = str_replace(", , ", "", $scheduleLV);
                }

                // Entrega en sábado
                if(isset($listaHorarios[5])){
                    $scheduleS = $listaHorarios[5]['horario1'] . ', ' .
                                $listaHorarios[5]['horario2'] . ', ' .
                                $listaHorarios[5]['horario3'] . ', ' .
                                $listaHorarios[5]['horario4'];

                    $scheduleS = str_replace(", , ", "", $scheduleS);
                }

                // Entrega en domingos y festivos
                if(isset($listaHorarios[6])){
                    $scheduleF = $listaHorarios[6]['horario1'] . ', ' .
                                $listaHorarios[6]['horario2'] . ', ' .
                                $listaHorarios[6]['horario3'] . ', ' .
                                $listaHorarios[6]['horario4'];

                    $scheduleF = str_replace(", , ", "", $scheduleF);
                }

            }

            return array(
                'reference'  => $item['idPtoExterno'],
                'name'       => $item['nombrePtoConv'],
                'address'    => $item['direccionPtoConv'],
                'zipcode'    => $item['codigoPostalPtoConv'],
                'city'       => $item['ciudadPtoConv'],
                'phone'      => "",
                'scheduleLV' => $scheduleLV,
                'scheduleS'  => $scheduleS,
                'scheduleF'  => $scheduleF,
                'schedule'   => '',
                'lat'        => $item['latitudPtoConv'],
                'long'       => $item['longitudPtoConv'],
                'type'       => 'pudocex',
                'data'       => $item,
            );

        }
        
    }

    public function normalizeLocations($data)
    {
        return array_map(function ( $item ) {
            return $this->normalize($item);
        }, $data);
    }

}
