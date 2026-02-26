<?php


function upgrade_module_3_9_7($module)
{
    
    $sql = 'ALTER TABLE `' . _DB_PREFIX_ . 'gls_parcels` 
            ADD COLUMN IF NOT EXISTS `pais` TEXT CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL DEFAULT NULL AFTER `localidad`';

    $result = Db::getInstance()->execute($sql);

    return $result;
}