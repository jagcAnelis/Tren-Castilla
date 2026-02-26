<?php
namespace CorreosOficial\Classes;

/**
 * Clase para métodos de ayuda, ya sean de formateo, normalización o limpieza,
 * muchos de ellos vendran de la clase CorreosOficialUtils, que se deprecará al quitar la librería
 */

class CorreosOficialHelpers {

	/**
	 * Limpia los teléfonos que empiecen por 34, 351 y combinaciones
	 */
	public static function cleanTelephoneNumber( $number ) {

		$number = str_replace(' ', '', $number);

		if (substr($number, 0, 5) == '0034 ') {
		$result = substr($number, 5);
		} elseif (substr($number, 0, 5) == '0034-') {
		$result = substr($number, 5);
		} elseif (substr($number, 0, 4) == '0034') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 4) == '034 ') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 4) == '034-') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 4) == '+34 ') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 4) == '+34-') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 3) == '+34') {
		$result = substr($number, 3);
		} elseif (substr($number, 0, 3) == '34 ') {
		$result = substr($number, 3);
		} elseif (substr($number, 0, 3) == '34-') {
		$result = substr($number, 3);
		} elseif (substr($number, 0, 2) == '34') {
		$result = substr($number, 2);
		} elseif (substr($number, 0, 4) == '+351') {
		$result = substr($number, 4);
		} elseif (substr($number, 0, 5) == '+351-') {
		$result = substr($number, 5);
		} elseif (substr($number, 0, 4) == '+351 ') {
		$result = substr($number, 4);} else {
			$result = $number;
			}

		$result = str_replace('-', '', $result);

		return $result;
	}

	/**
	 * Limpiamos todos los números del prefijo +34 y +351
	 * Si el producto no está dentro de los de la península no tiene 9 dígitos ni empieza por 6 , 7 y 9
	 * Si el producto está dentro de la península, el destino es ES o AD, no tiene 9 dígitos ni empieza por 6 o 7
	 * Si el producto está dentro de la península, pero es un envio a PT, no tiene 9 dígitos ni empieza por 9
	 * se devuelve vacío para que no se copie en NumeroSMS
	 */
	public static function getMobilePhone( $number, $iso, $product_code = null ) {

		$products = array( 'S0132', 'S0133', 'S0178', 'S0176', 'S0235', 'S0236', 'S0179' );

		$result = self::cleanTelephoneNumber($number);

		if ($product_code !== null &&
			( strlen($result) !== 9 ||
				! ( substr($result, 0, 1) == '6' ||
					substr($result, 0, 1) == '7' ||
					substr($result, 0, 1) == '9' ) ||
				! in_array($product_code, $products) )) {
			return '';
		}

		// Comprobación adicional según el destino
		if ($iso === 'ES' || $iso === 'AD') {
			if (strlen($result) === 9 &&
				( substr($result, 0, 1) == '6' ||
					substr($result, 0, 1) == '7' )) {
				return $result; // Devuelve el número para <NumeroSMS>
			}
		} elseif ($iso === 'PT') {
			if (strlen($result) === 9 &&
				substr($result, 0, 1) == '9') {
				return $result;
			}
		}

		return '';
	}

	/**
	 * Comprueba si el dni esta guardado como string
	 *
	 * @param mixed $customerDni
	 * @return string
	 */
	public static function nifIsAnString( $dni ) {
		if (is_string($dni)) {
			return $dni;
		} else {
			return '';
		}
	}

	/**
	 * Obtenemos valor float formateado
	 *
	 * @return float
	 */
	public static function getFloatValue( $value ) {
		return floatval(str_replace(',', '.', $value));
	}

	/**
	 * Verifica si un paquete tiene dimensiones válidas.
	 *
	 * Esta función determina si un paquete tiene tamaño,
	 * comprobando que las dimensiones (largo, alto y ancho) sean mayores que cero.
	 *
	 * @param float|int $long   Largo del paquete.
	 * @param float|int $height Alto del paquete.
	 * @param float|int $width  Ancho del paquete.
	 *
	 * @return bool Devuelve `true` si todas las dimensiones son mayores que cero, de lo contrario, `false`.
	 */
	public static function hasSize( $long, $height, $width ) {
		return $long > 0 && $height > 0 && $width > 0;
	}

	/**
	 * Calcula el peso volumétrico de un paquete.
	 *
	 * El peso volumétrico se obtiene multiplicando las dimensiones del paquete
	 * (largo, alto y ancho) y dividiendo el resultado por 6.
	 * El resultado se redondea al entero más cercano.
	 *
	 * @param float|int $long   Largo del paquete.
	 * @param float|int $height Alto del paquete.
	 * @param float|int $width  Ancho del paquete.
	 *
	 * @return int Peso volumétrico redondeado.
	 */
	public static function calculateVWeight( $long, $height, $width ) {
		return round($long * $height * $width / 6);
	}

	/**
	 * Función que transforma centímetros a metros
	 *
	 * @param string $value son los centímetros que queremos convertir a metros
	 *
	 * @return string $metros son los metros
	 */
	public static function parseMeters( $value ) {
		if (empty($value)) {
			$metros = 0;
		} else {
			$metros = intval($value) / 100;
		}
		return (string) $metros;
	}

	/**
	 * Función que devuelve el tipo de documento según el formato
	 * 0: European ID, 1: DNI/NIF, 3: NIE, 10: CIF
	 *
	 * @param string $doc es el documento que queremos comprobar
	 * @return int $type es el tipo de documento
	 */
	public static function getDocumentType( $doc ) {
		$doc = strtoupper($doc); // Convertir a mayúsculas por seguridad
	
		// DNI/NIF: 8 dígitos seguidos de una letra
		if (preg_match('/^\d{8}[A-Z]$/', $doc)) {
			return 1;
		}
	
		// NIE: Empieza con X, Y o Z, seguido de 7 números y una letra final
		if (preg_match('/^[XYZ]\d{7}[A-Z]$/', $doc)) {
			return 3;
		}
	
		// CIF: Letra inicial, 7 números y una letra final
		if (preg_match('/^[A-Z]\d{7}[A-Z0-9]$/', $doc)) {
			return 10;
		}
	
		// Si no encaja en ninguno, se considera European ID
		return 0;
	}

	public static function sanitize_text_field_custom($str) {
		// Eliminar etiquetas HTML y PHP
		$str = strip_tags($str);

		// Quitar espacios al principio y al final
		$str = trim($str);

		// Eliminar caracteres no imprimibles
		$str = preg_replace('/[\x00-\x1F\x7F]/u', '', $str);

		// Convertir entidades HTML a texto plano (opcional, dependiendo del uso)
		$str = htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

		return $str;
	}

	public static function getOneValue($item, ...$keys) {
		foreach ($keys as $key) {
			if (isset($item[$key])) {
				return $item[$key];
			}
		}
		return null;
	}


	/**
     * Escribe un log de depuración
     * @param string message Mensaje al escribir en el log
     * @return void
     */
    public static function writeToLog($scope, $message)
    {
        if (CORREOS_OFFICIAL_DEBUG) {
            file_put_contents(
                _PS_MODULE_DIR_ . "/correosoficial/log/debug_" . $scope . "_" . strtotime('today') . ".txt",
                date("d/m/Y H:i:s", time()) . " " . $message . "\r\n",
                FILE_APPEND
            );
        }
    }

	/**
     * Escribe un log de errores cron sga
     * @param string message Mensaje al escribir en el log
     * @return void
     */
    public static function writeToCronErrorLog($message)
    {
		file_put_contents(
			_PS_MODULE_DIR_ . "/correosoficial/log/cron_error_log.txt",
			date("d/m/Y H:i:s", time()) . " " . $message . "\r\n",
			FILE_APPEND
		);
    }

	/**
     * Escribe log del "Cron de Actualización de Stock"
     * @param string message Mensaje al escribir en el log
     * @return void
     */
    public static function writeToUpdateStockCronLog($message, $add = true)
    {
        $filename = _PS_MODULE_DIR_ . "/correosoficial/log/update_stock_cron_log.txt";

        if ($add) {
            file_put_contents(
                $filename,
                CorreosOficialSGALog::logDate() . " " . $message . "\r\n",
                FILE_APPEND
            );
        } else {
            file_put_contents(
                $filename,
                CorreosOficialSGALog::logDate() . " " . $message . "\r\n"
            );
        }
    }

	/**
     * Escribe log del "Cron de Seguimiento de Estado de Pedido"
     * @param string message Mensaje al escribir en el log
     * @return void
     */
    public static function writeToOrderStatusTrackingCronLog($message, $add = true)
    {
        $filename = _PS_MODULE_DIR_ . "/correosoficial/log/order_status_tracking_cron_log.txt";

        if ($add) {
            file_put_contents(
                $filename,
                CorreosOficialSGALog::logDate() . " " . $message . "\r\n",
                FILE_APPEND
            );
        } else {
            file_put_contents(
                $filename,
                CorreosOficialSGALog::logDate() . " " . $message . "\r\n"
            );
        }
    }

	/**
     * Método que fusiona/agrupa los elementos del array $details por el campo "itemId"
     */
    public static function groupArrayDetailsByItemId($array)
    {
        // Recorremos el array $details y agrupamos por "itemId", sumando "quantityOrdered"
        $agrupados = [];
        foreach ($array as $item) {
            $id          = $item['itemId'];
            $cantidad    = $item['quantityOrdered'];

            if (isset($agrupados[$id])) {
                // Si el itemId ya está en el array, sumamos la cantidad
                $agrupados[$id]['quantityOrdered'] += $cantidad;
            } else {
                // Si el itemId no está en el array, creamos el elemento en el array
                $agrupados[$id] = $item;
            }
        }

        // Después de agrupar, eliminamos la clave del array "agrupados" para que sea numérica
        $details_grouped = [];
        foreach ($agrupados as $item) {
            $details_grouped [] = $item;
        }

        // Devolvemos el array agrupado 
        return $details_grouped;

    }

	/**
	 * Checks if a JWT token is expired.
	 *
	 * @param string $jwt The JWT token to check.
	 * @return bool True if the token is expired, false otherwise.
	 */
	public static function isJwtExpired( $jwt ) {
		// Dividir el token en sus partes (header, payload, signature)
		$tokenParts = explode('.', $jwt);
		
		if (count($tokenParts) !== 3) {
			return true; // Si el token no tiene el formato correcto, lo consideramos inválido
		}
	
		// Decodificar la parte del payload (Base64 URL decode)
		$tokenPayload = json_decode(base64_decode(str_replace(array( '-', '_' ), array( '+', '/' ), $tokenParts[1])), true);
	
		if (!$tokenPayload || !isset($tokenPayload['exp'])) {
			return true; // Si no tiene 'exp', asumimos que está caducado
		}
	
		// Comparar el tiempo actual con la expiración del token
		return $tokenPayload['exp'] < time();
	}

}
