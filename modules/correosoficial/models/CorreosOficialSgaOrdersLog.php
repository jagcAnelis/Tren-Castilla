<?php
namespace CorreosOficial\Models;

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Entity\ObjectModel;

class CorreosOficialSgaOrdersLog extends ObjectModel
{
    public $id;
    public $order_id;
    public $order_ref;
    public $timestamp;
    public $action;
    public $message;
    public $info;
    public $url;

    public static $definition = [
        'table'   => 'correos_oficial_sga_orders_log',
        'primary' => 'id',
        'fields'  => [
            'order_id'  => ['type' => self::TYPE_INT,    'validate' => 'isUnsignedId', 'required' => true],
            'order_ref' => ['type' => self::TYPE_STRING, 'validate' => 'isCleanHtml',  'size' => 100],
            'timestamp' => ['type' => self::TYPE_DATE,   'validate' => 'isDate'],
            'action'    => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 30],
            'message'   => ['type' => self::TYPE_STRING, 'validate' => 'isCleanHtml',   'size' => 250],
            'info'      => ['type' => self::TYPE_HTML,   'validate' => 'isCleanHtml'],
            'url'       => ['type' => self::TYPE_STRING, 'validate' => 'isUrl',         'size' => 500],
        ],
    ];

    /**
     * Obtiene los logs de un pedido por su ID
     *
     * @return array
     */
    public function getLogsByIdOrder()
    {
        $sql = 'SELECT * FROM ' . _DB_PREFIX_ . 'correos_oficial_sga_orders_log
                WHERE order_id = ' . (int)$this->order_id . '
                ORDER BY timestamp ASC';
        $logs = \Db::getInstance()->executeS($sql);
        if ($logs === false) {
            return [];
        }
        foreach ($logs as &$log) {
            $log['timestamp'] = \Tools::displayDate($log['timestamp'], null, true);
        }
        return $logs;

    }
}
