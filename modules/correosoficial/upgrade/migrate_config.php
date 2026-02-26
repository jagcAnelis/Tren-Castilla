<?php
/**
 * Script de migración de configuraciones desde correos_oficial_configuration 
 * a la tabla nativa ps_configuration de PrestaShop
 * 
 * Este script migra todas las configuraciones existentes y actualiza 
 * las nuevas instalaciones para usar directamente ps_configuration
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../models/CorreosOficialConfig.php';

/**
 * Migra las configuraciones de la tabla personalizada a ps_configuration
 *
 * @return array Array con el resultado de la migración
 */
function migrateCorreosOficialConfig()
{
    $result = [
        'success' => false,
        'migrated' => 0,
        'errors' => [],
        'message' => ''
    ];

    try {
        // Obtener todas las tiendas
        $shops = Shop::getShops(true, null, true);
        $totalMigrated = 0;

        foreach ($shops as $id_shop) {
            // Verificar si hay configuraciones en la tabla antigua
            $query = new DbQuery();
            $query->select('COUNT(*)');
            $query->from('correos_oficial_configuration');
            $query->where('id_shop = ' . (int)$id_shop);
            
            $count = (int)Db::getInstance()->getValue($query);
            
            if ($count > 0) {
                // Migrar configuraciones para esta tienda
                if (\CorreosOficial\Models\CorreosOficialConfig::migrateToNativeConfiguration($id_shop)) {
                    $totalMigrated += $count;
                    $result['message'] .= "Tienda $id_shop: $count configuraciones migradas. ";
                } else {
                    $result['errors'][] = "Error migrando configuraciones para la tienda $id_shop";
                }
            }
        }

        $result['success'] = empty($result['errors']);
        $result['migrated'] = $totalMigrated;
        
        if ($result['success']) {
            $result['message'] = "Migración completada exitosamente. Total migrado: $totalMigrated configuraciones.";
        }

    } catch (Exception $e) {
        $result['errors'][] = "Error durante la migración: " . $e->getMessage();
        $result['message'] = "Error durante la migración: " . $e->getMessage();
    }

    return $result;
}

/**
 * Verifica si las configuraciones fueron migradas correctamente
 *
 * @return array Array con el resultado de la verificación
 */
function verifyMigration()
{
    $result = [
        'success' => false,
        'verified' => 0,
        'errors' => [],
        'message' => ''
    ];

    try {
        $shops = Shop::getShops(true, null, true);
        $totalVerified = 0;

        foreach ($shops as $id_shop) {
            // Obtener configuraciones de la tabla antigua
            $query = new DbQuery();
            $query->select('name, value');
            $query->from('correos_oficial_configuration');
            $query->where('id_shop = ' . (int)$id_shop);
            
            $oldConfigs = Db::getInstance()->executeS($query);
            
            if ($oldConfigs) {
                foreach ($oldConfigs as $config) {
                    // Verificar que el valor esté en ps_configuration
                    $newValue = \CorreosOficial\Models\CorreosOficialConfig::getValueByName($config['name'], $id_shop);
                    
                    if ($newValue === $config['value']) {
                        $totalVerified++;
                    } else {
                        $result['errors'][] = "Configuración '{$config['name']}' no coincide en tienda $id_shop. Antigua: '{$config['value']}', Nueva: '$newValue'";
                    }
                }
            }
        }

        $result['success'] = empty($result['errors']);
        $result['verified'] = $totalVerified;
        $result['message'] = $result['success'] 
            ? "Verificación completada exitosamente. Total verificado: $totalVerified configuraciones."
            : "Se encontraron errores durante la verificación.";

    } catch (Exception $e) {
        $result['errors'][] = "Error durante la verificación: " . $e->getMessage();
        $result['message'] = "Error durante la verificación: " . $e->getMessage();
    }

    return $result;
}

/**
 * Limpia la tabla antigua después de verificar que la migración fue exitosa
 * PRECAUCIÓN: Solo ejecutar después de verificar que todo funciona correctamente
 *
 * @return array Array con el resultado de la limpieza
 */
function cleanupOldTable()
{
    $result = [
        'success' => false,
        'message' => ''
    ];

    try {
        // Primero verificar que la migración fue exitosa
        $verification = verifyMigration();
        
        if (!$verification['success']) {
            $result['message'] = "No se puede limpiar la tabla antigua porque la verificación falló.";
            return $result;
        }

        // Renombrar la tabla en lugar de eliminarla (por seguridad)
        $sql = "RENAME TABLE " . _DB_PREFIX_ . "correos_oficial_configuration TO " . _DB_PREFIX_ . "correos_oficial_configuration_backup_" . date('Y_m_d_H_i_s');
        
        if (Db::getInstance()->execute($sql)) {
            $result['success'] = true;
            $result['message'] = "Tabla antigua renombrada exitosamente como backup.";
        } else {
            $result['message'] = "Error al renombrar la tabla antigua.";
        }

    } catch (Exception $e) {
        $result['message'] = "Error durante la limpieza: " . $e->getMessage();
    }

    return $result;
}

// Si el script se ejecuta directamente (para testing)
if (php_sapi_name() === 'cli') {
    echo "=== Migración de Configuraciones Correos Oficial ===\n";
    
    echo "\n1. Iniciando migración...\n";
    $migration = migrateCorreosOficialConfig();
    echo $migration['message'] . "\n";
    if (!empty($migration['errors'])) {
        echo "Errores:\n" . implode("\n", $migration['errors']) . "\n";
    }
    
    echo "\n2. Verificando migración...\n";
    $verification = verifyMigration();
    echo $verification['message'] . "\n";
    if (!empty($verification['errors'])) {
        echo "Errores:\n" . implode("\n", $verification['errors']) . "\n";
    }
    
    if ($verification['success']) {
        echo "\n3. ¿Desea limpiar la tabla antigua? (y/N): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        if (trim($line) === 'y' || trim($line) === 'Y') {
            $cleanup = cleanupOldTable();
            echo $cleanup['message'] . "\n";
        } else {
            echo "Limpieza cancelada. La tabla antigua se mantiene como backup.\n";
        }
        fclose($handle);
    }
    
    echo "\n=== Migración completada ===\n";
}
