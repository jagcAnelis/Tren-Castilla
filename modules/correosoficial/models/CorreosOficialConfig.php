<?php
namespace CorreosOficial\Models;

use Context;
use Db;
use DbQuery;
use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CorreosOficialConfig extends ObjectModel
{
    /** @var string */
    public $name;

    /** @var string */
    public $value;

    /** @var string */
    public $type;

    /** @var int */
    public $id_shop;

    public static $definition = [
        'table' => 'correos_oficial_configuration',
        'primary' => 'name',
        'multilang' => false,
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'required' => true, 'size' => 50],
            'value' => ['type' => self::TYPE_HTML, 'validate' => 'isAnything'],
            'type' => ['type' => self::TYPE_STRING, 'required' => true, 'size' => 10],
            'id_shop' => ['type' => self::TYPE_INT, 'required' => true],
        ],
    ];

    /**
     * Devuelve el valor de configuración dado un name.
     *
     * @param string $name
     * @param int|null $id_shop
     * @return string|null
     */
    public static function getValueByName($name, $id_shop = null)
    {
        if (!$id_shop) {
            $id_shop = (int)Context::getContext()->shop->id;
        }

        $query = new DbQuery();
        $query->select('value');
        $query->from('correos_oficial_configuration');
        $query->where('name = "' . pSQL($name) . '"');
        $query->where('id_shop = ' . (int)$id_shop);

        $result = Db::getInstance()->getValue($query);

        return $result;
    }

	public static function getLabelAlternativeText() {
		if (self::getValueByName('CustomerAlternativeText') === 'on') {
			return self::getValueByName('LabelAlternativeText');
		}
		return false;
	}

    public static function setValueByName($name, $value, $id_shop = null) {
        if (!$id_shop) {
            $id_shop = (int)Context::getContext()->shop->id;
        }

        $query = new DbQuery();
        $query->select('COUNT(*)');
        $query->from('correos_oficial_configuration');
        $query->where('name = "' . pSQL($name) . '"');
        $query->where('id_shop = ' . (int)$id_shop);

        $exists = (bool)Db::getInstance()->getValue($query);

        if ($exists) {
            // Ya existe, actualiza
            return Db::getInstance()->update(
                'correos_oficial_configuration',
                ['value' => pSQL($value)],
                'name = "' . pSQL($name) . '" AND id_shop = ' . (int)$id_shop
            );
        } else {
            // No existe, inserta
            return Db::getInstance()->insert('correos_oficial_configuration', [
                'name'      => pSQL($name),
                'value'     => pSQL($value),
                'type'      => 'string',
                'id_shop'   => (int)$id_shop,
            ]);
        }
    }
    /**
     * Obtiene todas las configuraciones de la tabla
     *
     * @return array
     */
    public static function getAllConfigurations($id_shop = null)
    {
        if (!$id_shop) {
            $id_shop = (int)Context::getContext()->shop->id;
        }

        $query = new DbQuery();
        $query->select('name, value');
        $query->from('correos_oficial_configuration');
        $query->where('id_shop = ' . (int)$id_shop);

        $results = Db::getInstance()->executeS($query);
        $configurations = [];
        foreach ($results as $row) {
            $configurations[$row['name']] = $row['value'];
        }
        return $configurations;
    }

}


// Para futuras versiones, migrar a ps_configuration
// <?php
// namespace CorreosOficial\Models;

// use Configuration;
// use Context;
// use Db;
// use DbQuery;
// use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;
// use Shop;

// if (!defined('_PS_VERSION_')) {
//     exit;
// }

// class CorreosOficialConfig extends ObjectModel
// {
//     /** @var string */
//     public $name;

//     /** @var string */
//     public $value;

//     /** @var string */
//     public $type;

//     /** @var int */
//     public $id_shop;

//     /**
//      * Prefijo para las configuraciones del módulo en ps_configuration
//      */
//     public const CONFIG_PREFIX = 'CORREOS_OFICIAL_';

//     // Definir todas las configuraciones con sus valores por defecto
//     public const DEFAULT_CONFIGURATIONS = [
//         'ActivateAllCarriers' => '',
//         'ActivateAutomaticTracking' => '',
//         'ActivateOrderStatusChange' => '',
//         'ActivateOrderStatusChangeAfterSave' => '',
//         'ActivateTrackingLink' => '',
//         'ActivateWeightByDefault' => 'on',
//         'ActivateDimensionsByDefault' => '',
//         'AgreeToAlterReferences' => '',
//         'BankAccNumberAndIBAN' => '',
//         'CashOnDeliveryMethod' => '',
//         'ChangeLogoOnLabel' => '',
//         'CronInterval' => '4',
//         'CronLastExecutionTime' => '1970-01-01 00:00:00',
//         'CustomerAlternativeText' => '',
//         'CustomsDesriptionAndTariff' => '',
//         'DefaultCustomsDescription' => '300',
//         'DefaultLabel' => '2',
//         'DefaultPackages' => '1',
//         'DescriptionRadio' => 'on',
//         'DimensionsByDefaultHeight' => '0',
//         'DimensionsByDefaultLarge' => '0',
//         'DimensionsByDefaultWidth' => '0',
//         'ErrorLogoLabels' => '',
//         'FormSwitchLanguage' => '',
//         'GoogleMapsApi' => '',
//         'LabelAlternativeText' => '',
//         'LabelObservations' => '',
//         'MessageToWarnBuyer' => '',
//         'RemoveSenderFromLabel' => '',
//         'ShippCustomsReference' => '',
//         'ShowLabelData' => '',
//         'Tariff' => '',
//         'TariffDescription' => '',
//         'TariffRadio' => '',
//         'TranslatableInput' => '{"":"","0":"This shipment is subject to customs clearance. The price of the shipment may be increased.","1":"Este envío conlleva tramite Aduanero. El precio del envío puede  verse incrementado."}',
//         'UploadLogoLabels' => '',
//         'SSLAlternative' => '',
//         'ShowShippingStatusProcess' => '',
//         'ShipmentPreregistered' => '900',
//         'ShipmentInProgress' => '904',
//         'ShipmentDelivered' => '903',
//         'ShipmentCanceled' => '901',
//         'ShipmentReturned' => '902',
//         'WeightByDefault' => '1',
//         'GDPR' => '0',
//         'betatester' => '0',
//         'Analitica_date' => '1970-01-01 00:00:00',
//         'CountryOriginByDefault' => '',
//         'ActivateSGA' => '',
//         'SGAOwner' => '',
//         'SGACustomer' => '',
//         'SGAStore' => '',
//         'SGAProcessStatus' => '',
//         'SGAUpdateStock' => '',
//         'SGAOrderUpdateStock' => '',
//         'SGAOrderStatusTracking' => '',
//         'SGAOrderStatusTrackingDays' => '20',
//         'SGAOrderStatusTrackingPE' => '',
//         'SGAOrderStatusTrackingEX' => '',
//         'SGAOrderStatusTrackingError' => '',
//         'SGAOrderStatusTrackingCronInterval' => '4',
//         'SGAOrderStatusTrackingCronLastExecutionTime' => '1970-01-01 00:00:00',
//         'SGAStockCronInterval' => '12',
//         'SGAStockCronLastExecutionTime' => '1970-01-01 00:00:00'
//     ];

//     public static $definition = [
//         'table' => 'correos_oficial_configuration',
//         'primary' => 'name',
//         'multilang' => false,
//         'fields' => [
//             'name' => ['type' => self::TYPE_STRING, 'required' => true, 'size' => 50],
//             'value' => ['type' => self::TYPE_HTML, 'validate' => 'isAnything'],
//             'type' => ['type' => self::TYPE_STRING, 'required' => true, 'size' => 10],
//             'id_shop' => ['type' => self::TYPE_INT, 'required' => true],
//         ],
//     ];

//     /**
//      * Devuelve el valor de configuración dado un name.
//      * Ahora usa la tabla nativa ps_configuration con retrocompatibilidad
//      *
//      * @param string $name
//      * @param int|null $id_shop
//      * @return string|null
//      */
//     public static function getValueByName($name, $id_shop = null)
//     {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         // Obtener el id_shop_group correspondiente
//         $id_shop_group = (int) Shop::getGroupFromShop($id_shop);

//         // Primero intenta obtener de ps_configuration con el prefijo
//         $sql = 'SELECT value
//             FROM ' . _DB_PREFIX_ . 'configuration
//             WHERE name = "' . pSQL(self::CONFIG_PREFIX . $name) . '"
//             AND id_shop = ' . (int)$id_shop . '
//             AND id_shop_group = ' . (int)$id_shop_group;

//         $value =  Db::getInstance()->getValue($sql);
        
//         if ($value !== null && $value !== false) {
//             return $value;
//         }

//         // Retrocompatibilidad: buscar en la tabla antigua
//         $query = new DbQuery();
//         $query->select('value');
//         $query->from(self::$definition['table']);
//         $query->where('name = "' . pSQL($name) . '"');
//         $query->where('id_shop = ' . (int)$id_shop);

//         $oldValue = Db::getInstance()->getValue($query);
        
//         // Si encontramos un valor en la tabla antigua, lo migramos automáticamente
//         if ($oldValue !== false && $oldValue !== null) {
//             self::setValueByName($name, $oldValue, $id_shop);
//             return $oldValue;
//         }

//         return null;
//     }

//     /**
//      * Establece un valor de configuración
//      *
//      * @param string $name
//      * @param string $value
//      * @param int|null $id_shop
//      * @return bool
//      */
//     public static function setValueByName($name, $value, $id_shop = null)
//     {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         // Obtener el id_shop_group correspondiente
//         $id_shop_group = (int) Shop::getGroupFromShop($id_shop);

//         $id = Db::getInstance()->getValue(
//             'SELECT id_configuration FROM ' . _DB_PREFIX_ . 'configuration WHERE name = "' . pSQL(self::CONFIG_PREFIX . $name) . '" AND id_shop = ' . (int)$id_shop
//         );

//         if ($id) {
//             // Ya existe, actualiza
//             return Db::getInstance()->update(
//                 'configuration',
//                 ['value' => pSQL($value)],
//                 'id_configuration = ' . (int)$id
//             );
//         } else {
//             // No existe, inserta
//             return Db::getInstance()->insert('configuration', [
//                 'name'      => pSQL(self::CONFIG_PREFIX . $name),
//                 'value'     => pSQL($value),
//                 'date_add'  => date('Y-m-d H:i:s'),
//                 'date_upd'  => date('Y-m-d H:i:s'),
//                 'id_shop'   => (int)$id_shop,
//                 'id_shop_group' => (int)$id_shop_group,
//             ]);
//         }
//     }

//     /**
//      * Elimina una configuración
//      *
//      * @param string $name
//      * @return bool
//      */
//     public static function deleteByName($name)
//     {
//         $configKey = self::CONFIG_PREFIX . $name;
//         return Db::getInstance()->delete('configuration', 'name = "' . pSQL($configKey) . '"');
//     }

// 	public static function getLabelAlternativeText() {
// 		if (self::getValueByName('CustomerAlternativeText') === 'on') {
// 			return self::getValueByName('LabelAlternativeText');
// 		}
// 		return false;
// 	}

//     /**
//      * Migra todas las configuraciones de la tabla antigua a ps_configuration
//      *
//      * @param int|null $id_shop
//      * @return bool
//      */
//     public static function migrateToNativeConfiguration($id_shop = null)
//     {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         $query = new DbQuery();
//         $query->select('name, value');
//         $query->from(self::$definition['table']);
//         $query->where('id_shop = ' . (int)$id_shop);

//         $results = Db::getInstance()->executeS($query);
        
//         if (!$results) {
//             return true; // No hay datos que migrar
//         }

//         $migrated = 0;
//         foreach ($results as $config) {
//             if (self::setValueByName($config['name'], $config['value'], $id_shop)) {
//                 $migrated++;
//             }
//         }

//         return $migrated === count($results);
//     }

//     /**
//      * Verifica si una configuración existe en la tabla antigua
//      *
//      * @param string $name
//      * @param int|null $id_shop
//      * @return bool
//      */
//     public static function existsInOldTable($name, $id_shop = null)
//     {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         $query = new DbQuery();
//         $query->select('COUNT(*)');
//         $query->from(self::$definition['table']);
//         $query->where('name = "' . pSQL($name) . '"');
//         $query->where('id_shop = ' . (int)$id_shop);

//         return (bool)Db::getInstance()->getValue($query);
//     }

//     /**
//      * Obtiene todas las configuraciones de la tabla nativa ps_configuration
//      *
//      * @return array
//      */
//     public static function getAllConfigurations($id_shop = null)
//     {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         // Obtener el id_shop_group correspondiente
//         $id_shop_group = (int) Shop::getGroupFromShop($id_shop);

//         $query = new DbQuery();
//         $query->select('name, value');
//         $query->from('configuration');
//         $query->where('name LIKE "' . pSQL(self::CONFIG_PREFIX) . '%"');
//         $query->where('id_shop = ' . (int)$id_shop);
//         $query->where('id_shop_group = ' . (int)$id_shop_group);

//         $results = Db::getInstance()->executeS($query);
//         $configurations = [];
//         foreach ($results as $row) {
//             // Eliminamos del nombre el prefijo
//             $row['name'] = str_replace(self::CONFIG_PREFIX, '', $row['name']);

//             // solo añadimos si el name está en las configuraciones por defecto
//             if (!array_key_exists($row['name'], self::DEFAULT_CONFIGURATIONS)) {
//                 continue;
//             }

//             $configurations[$row['name']] = $row['value'];
//         }
//         return $configurations;
//     }

//     /**
//      * Inicializa las configuraciones por defecto en ps_configuration
//      * Solo inserta las que no existan ya para evitar duplicados
//      * 
//      * @param int|null $id_shop
//      * @return bool
//      */
//     public static function initConfigurations($id_shop = null) {
//         if (!$id_shop) {
//             $id_shop = (int)Context::getContext()->shop->id;
//         }

//         // Obtener el id_shop_group correspondiente
//         $id_shop_group = (int) Shop::getGroupFromShop($id_shop);

//         // Obtener todas las configuraciones existentes de una vez
//         $sql = 'SELECT name FROM ' . _DB_PREFIX_ . 'configuration 
//                 WHERE name LIKE "' . pSQL(self::CONFIG_PREFIX) . '%" 
//                 AND id_shop = ' . (int)$id_shop . ' 
//                 AND id_shop_group = ' . (int)$id_shop_group;
        
//         $existingConfigs = Db::getInstance()->executeS($sql);
        
//         // Crear array con las configuraciones existentes (sin prefijo)
//         $existingConfigNames = [];
//         if ($existingConfigs) {
//             foreach ($existingConfigs as $config) {
//                 $configName = str_replace(self::CONFIG_PREFIX, '', $config['name']);
//                 $existingConfigNames[] = $configName;
//             }
//         }

//         $insertData = [];
//         $currentDateTime = date('Y-m-d H:i:s');

//         // Verificar cada configuración por defecto
//         foreach (self::DEFAULT_CONFIGURATIONS as $configName => $defaultValue) {
//             // Si no existe, preparar para inserción
//             if (!in_array($configName, $existingConfigNames)) {
//                 $insertData[] = [
//                     'name' => pSQL(self::CONFIG_PREFIX . $configName),
//                     'value' => pSQL($defaultValue),
//                     'date_add' => $currentDateTime,
//                     'date_upd' => $currentDateTime,
//                     'id_shop' => (int)$id_shop,
//                     'id_shop_group' => (int)$id_shop_group,
//                 ];
//             }
//         }

//         // Insertar todas las configuraciones faltantes de una vez
//         if (!empty($insertData)) {
//             return Db::getInstance()->insert('configuration', $insertData);
//         }

//         return true; // No había configuraciones que insertar
//     }

// }
