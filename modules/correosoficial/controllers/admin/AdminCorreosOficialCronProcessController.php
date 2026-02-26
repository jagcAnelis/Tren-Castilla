<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/DetectPlatform.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/config.inc.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialCronDao.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/functions.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Cron/CronCorreosOficial.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/Normalization.php';
require_once dirname(__FILE__) . '/../../vendor/ecommerce_common_lib/Commons/CorreosOficialLog.php';

class AdminCorreosOficialCronProcessController extends ModuleAdminController
{

    private $cron_dao;

    public function __construct()
    {
        parent::__construct();

        $operation = Normalization::normalizeData('operation');

        if ($operation === 'CRONFORM') {
            $this->updateCronSettings();
        }
    }

    /**
     * Se guardan los ajustes del cron.
     */
    public function updateCronSettings()
    {

        // Obtenemos campos de los formularios
        $ActivateOrderStatusChangeAfterSave = Normalization::normalizeData('ActivateOrderStatusChangeAfterSave');
        $StatusSelector = Normalization::normalizeData('StatusSelector');
        $ActivateAutomaticTracking = Normalization::normalizeData('ActivateAutomaticTracking');
        $ActivateOrderStatusChange = Normalization::normalizeData('ActivateOrderStatusChange');
        $CurrentState = Normalization::normalizeData('CurrentState');
        $DeliveredState = Normalization::normalizeData('DeliveredState');
        $CancelledStateValue = Normalization::normalizeData('CancelledStateValue');
        $ReturnedState = Normalization::normalizeData('ReturnedState');
        $CronInterval = Normalization::normalizeData('CronInterval');

        // Los metemos en un array
        $fields = array(
            'ActivateOrderStatusChangeAfterSave' => $ActivateOrderStatusChangeAfterSave,
            'StatusSelector' => $StatusSelector,
            'ActivateAutomaticTracking' => $ActivateAutomaticTracking,
            'ActivateOrderStatusChange' => $ActivateOrderStatusChange,
            'CurrentState' => $CurrentState,
            'DeliveredState' => $DeliveredState,
            'CancelledStateValue' => $CancelledStateValue,
            'ReturnedState' => $ReturnedState,
            'CronInterval' => $CronInterval
        );

        // Obtenemos un objetoDao
        $this->cron_dao = new CorreosOficialCronDao();

        // Clave del registro
        $this->cron_dao->updateFieldsSetRecord($fields);
        die;
    }

}
