<?php

require_once dirname(__FILE__) . './../vendor/ecommerce_common_lib/CorreosOficialUtils.php';

CorreosOficialUtils::writeInstallErrorLog('------------------ UPGRADE v1.4 Multicliente ------------------');

$tableSender = CorreosOficialUtils::getPrefix() . "correos_oficial_senders";
$tableCodes = CorreosOficialUtils::getPrefix() . "correos_oficial_codes";
$toUpdate = [
    'correos_code' => null,
    'cex_code' => null
];

$query4 = "SHOW INDEX FROM " . $tableCodes ." WHERE Key_name = 'company';";
$record4 = Db::getInstance()->executeS($query4);

CorreosOficialUtils::writeInstallErrorLog('Comprobando que existe el índice -- company -- en la tabla CORREOS_OFICIAL_CODES');

if($record4) {

    $resultado = Db::getInstance()->execute("ALTER TABLE " . $tableCodes . " DROP INDEX company;");
    if (!$resultado) {
        CorreosOficialUtils::writeInstallErrorLog("Fallo al eliminar la clave primaria de Codes: " . Db::getInstance()->getMsgError());
        return false;
    }
    
    // Añadimos columnas a tabla senders
    $senderTableCheck = Db::getInstance()->executeS("SHOW COLUMNS FROM " . $tableSender . " WHERE Field = 'correos_code';");
    if (!$senderTableCheck) {
        $result = Db::getInstance()->execute("
            ALTER TABLE " . $tableSender . "
                ADD COLUMN `correos_code` INT(11),
                ADD COLUMN `cex_code` INT(11)
        ");
        if (!$result) {
            CorreosOficialUtils::writeInstallErrorLog("Error al añadir columnas a tabla senders: " . Db::getInstance()->getMsgError());
            return false;
        }
    }
    unset($senderTableCheck);

    // Código de Correos
    $correosCode = Db::getInstance()->getRow("SELECT `id` FROM " . $tableCodes . " WHERE `company` = 'Correos'");
    if ($correosCode) {
        $toUpdate['correos_code'] = $correosCode['id'];
        unset($correosCode);
    }

    // Código de CEX
    $cexCode = Db::getInstance()->getRow("SELECT `id` FROM " . $tableCodes . " WHERE `company` = 'CEX'");
    if ($cexCode) {
        $toUpdate['cex_code'] = $cexCode['id'];
        unset($cexCode);
    }

    // Actualizamos tabla senders
    $resultUpdate = Db::getInstance()->update(
        'correos_oficial_senders',
        [
            'correos_code' => $toUpdate['correos_code'],
            'cex_code'      => $toUpdate['cex_code']
        ]
    );

    if (!$resultUpdate) {
        CorreosOficialUtils::writeInstallErrorLog("Error al actualizar tabla senders: " . Db::getInstance()->getMsgError());
        return false;
    }
} else {
    CorreosOficialUtils::writeInstallErrorLog('No existe el índice -- company -- en la tabla CORREOS_OFICIAL_CODES');
}

