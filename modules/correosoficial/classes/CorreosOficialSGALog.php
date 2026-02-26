<?php

/**
 * Clase para la gestión de logs del sga
 *
 * @author    Grupo-Correos
 * @copyright 2022-2023
 * @license   see file: LICENSE.txt
 * @category  Library
 */

namespace CorreosOficial\Classes;

class CorreosOficialSGALog
{
    const CRON_ERROR_LOG = "/../log/cron_error_log.txt";
    const MAX_CRON_ERROR_LOG_SIZE = '500';

    // Log del Cron de Actualización de Stock
    const UPDATE_STOCK_CRON_LOG = "/../log/update_stock_cron_log.txt";
    const MAX_UPDATE_STOCK_CRON_LOG_SIZE = '500';

    /**
     * @params void
     * @return d-m-Y H:i:s:u Devuelve fecha con microsegundos en formato dia/mes/año hora:min:segundos:microsegundos
     */
    public static function logDate()
    {
        $now = \DateTime::createFromFormat('U.u', microtime(true));
        return $now->format("d-m-Y H:i:s:u");
    }

    /**
     * Obtiene tamaño del fichero de cron_error_log
     * @params void
     * @return int tamaño del fichero de Log de Errores en Kb
     */
    public static function getSizeErrorLog($file)
    {
        $size = filesize($file);
        return intval($size / 1000);
    }

    /**
     * Obtiene tamaño del fichero de update_stock_cron_log.txt
     * @params void
     * @return int tamaño del fichero en Kb
     */
    public static function getSizeUpdateStockCronLog($file)
    {
        if (file_exists($file)) {
            $size = filesize($file);
        } else {
            $size = 0;
        }
            

        return intval($size / 1000);
    }

    /**
     * Rota el fichero de cron_error_log
     * @params void
     * @return void
     */
    public static function rotateErrorLog()
    {
        $file = dirname(__FILE__) . self::CRON_ERROR_LOG;

        if (CorreosOficialSGALog::getSizeErrorLog($file) >= self::MAX_CRON_ERROR_LOG_SIZE) {

            $backupErrorLog = str_replace(".txt", "", $file) . "-lastbackup.txt";

            if (!copy($file, $backupErrorLog)) {
                error_log("CorreosEcommerce: No se pudo copiar el fichero de error para rotar: " . $file);
            }

            if (!unlink($file)) {
                error_log("CorreosEcommerce: No se pudo eliminar fichero de error para rotar: " . $file);
            }

            file_put_contents($file, "" . PHP_EOL);
        }
    }

    public static function writeToCronErrorLog($error)
    {
        $file = dirname(__FILE__) . self::CRON_ERROR_LOG;
        file_put_contents($file, "Ha ocurrido un error " . $error . " " . PHP_EOL, FILE_APPEND);
    }


    /**
     * Rota el fichero de update_stock_cron_log.txt
     * Es el log que se guarda al ejecutar el cron de Actualización de Stock
     * @params void
     * @return void
     */
    public static function rotateUpdateStockCronLog()
    {
        $file = dirname(__FILE__) . self::UPDATE_STOCK_CRON_LOG;

        if (CorreosOficialSGALog::getSizeUpdateStockCronLog($file) >= self::MAX_UPDATE_STOCK_CRON_LOG_SIZE) {

            $backupLog = str_replace(".txt", "", $file) . "-lastbackup.txt";

            if (!copy($file, $backupLog)) {
                error_log("CorreosEcommerce: No se pudo copiar el fichero de log de Actualización de Stock para rotar: " . $file);
            }

            if (!unlink($file)) {
                error_log("CorreosEcommerce: No se pudo eliminar fichero de log de Actualización de Stock  para rotar: " . $file);
            }

            file_put_contents($file, "" . PHP_EOL);
        }
    }



}
