<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author SeQura Tech <prestashop@sequra.com>
 * @copyright Since 2013 SeQura WorldWide SA and Contributors
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

namespace PrestaShop\Module\PrestashopSequra;

if (!defined('_PS_VERSION_')) {
    exit;
}
/**
 * Class SequraTools
 */
class SequraTools
{
    /**
     * The pattern used to validate ISO 8601 date and time formats.
     *
     * @var string
     */
    const ISO8601_PATTERN = '^((\d{4})-([0-1]\d)-([0-3]\d))+$|P(\d+Y)?(\d+M)?(\d+W)?(\d+D)?(T(\d+H)?(\d+M)?(\d+S)?)?$';

    /**
     * Cents per whole.
     *
     * @var int
     */
    public static $centsPerWhole = 100;

    /**
     * List of third-party one-page checkout modules.
     *
     * @var array
     */
    public static $thirdPartyOnePagers = [
        'onepagecheckout',
        'onepagecheckoutps',
        'esp_1stepcheckout',
        'threepagecheckout',
    ];

    /**
     * Needs basic presentation.
     *
     * @return bool|string
     */
    public static function needsBasicPresentation()
    {
        foreach (self::$thirdPartyOnePagers as $name) {
            if (SequraTools::isModuleActive($name)) {
                return $name;
            }
        }

        return false;
    }

    /**
     * Remove SeQura order from session.
     */
    public static function removeSequraOrderFromSession()
    {
        $cookie_array = \Context::getContext()->cookie->getAll();
        foreach ($cookie_array as $key => $value) {
            if (preg_match('/sequra(.*)_order/', $key)) {
                \Context::getContext()->cookie->__unset($key);
            }
        }
    }

    /**
     * Get Uname.
     *
     * @return string
     */
    public static function getUname()
    {
        if (!function_exists('php_uname')) {
            return 'uname unavailable';
        }

        return php_uname();
    }

    /**
     * Remove protected keys from the data array.
     *
     * @param array $data the data array to modify
     * @param array $keys the keys to remove from the data array
     */
    public static function removeProtectedKeys(&$data, $keys)
    {
        foreach ($keys as $key) {
            unset($data[$key]);
        }
    }

    /**
     * Remove unnecessary keys from the data array.
     *
     * @param array $data the data array to modify
     * @param array $necessaryKeys the keys that should be kept in the data array
     */
    public static function removeUnnecessaryKeys(&$data, $necessaryKeys)
    {
        foreach ($data as $key => $value) {
            if (!in_array($key, $necessaryKeys)) {
                unset($data[$key]);
            }
        }
    }

    /**
     * Convert prices to integer format.
     *
     * @param array $data the data array to modify
     * @param array $keys the keys that should be converted to integer prices
     */
    public static function makeIntegerPrices(&$data, $keys)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = self::integerPrice($data[$key]);
            }
        }
    }

    /**
     * Convert a price to integer format.
     *
     * @param float $price the price to convert
     *
     * @return int the converted price in integer format
     */
    public static function integerPrice($price)
    {
        return (int) round(self::$centsPerWhole * $price);
    }

    /**
     * Check if a value is not null.
     *
     * @param mixed $value1 the value to check
     *
     * @return mixed the original value if it is not null, otherwise an empty string
     */
    public static function notNull($value1)
    {
        return is_null($value1) ? '' : $value1;
    }

    /**
     * Check if a value is a positive integer.
     *
     * @param mixed $value1 the value to check
     *
     * @return bool true if the value is a positive integer, otherwise false
     */
    public static function isInt($value1)
    {
        return (int) $value1 > 0;
    }

    /**
     * Translate keys in the data array.
     *
     * @param array $data the data array to modify
     * @param array $keys the keys to translate
     * @param object|null $object an optional object to use for translation
     */
    public static function translateKeys(&$data, $keys, $object = null)
    {
        foreach ($keys as $api => $my) {
            if ($object) {
                unset($data[$my]);
                $data[$api] = '' . $object->{$my};
            } elseif ($api != $my && array_key_exists($my, $data)) {
                $data[$api] = is_null($data[$my]) ? '' : $data[$my];
                unset($data[$my]);
            }
        }
    }

    /**
     * Truncate keys in the data array.
     *
     * @param array $data the data array to modify
     * @param array $keys the keys to truncate
     */
    public static function truncateKeys(&$data, $keys)
    {
        foreach ($keys as $key => $length) {
            if ($length > 0 && isset($data[$key])) {
                $data[$key] = mb_substr($data[$key], 0, $length);
            } else {
                unset($data[$key]);
            }
        }
    }

    /**
     * Debugging function to print an object.
     *
     * @param mixed $object the object to print
     */
    public static function dieObject($object)
    {
        return;
        /* echo '<xmp style="text-align: left;">';
        print_r($object);
        echo '</xmp><br />';
        exit('END');*/
    }

    /**
     * Generate a signature for the given value.
     *
     * @param string $value the value to sign
     * @param string $pass the password to use for signing
     *
     * @return string the generated signature
     */
    public static function sign($value, $pass)
    {
        return base64_encode(openssl_digest($value . $pass, 'sha256', true));
    }

    /**
     * Get the order status based on the order state and name.
     *
     * @param mixed $orderstate the order state
     * @param string $name the name of the order state
     *
     * @return string the order status
     */
    public static function getOrderStatus($orderstate, $name)
    {
        $ret = 'processing';
        if ('shipped' == strtolower($name)) {
            $ret = 'shipped';
        }
        if (($orderstate instanceof \OrderState) && $orderstate->shipped) {
            $ret = 'shipped';
        }
        if (false !== strpos(strtolower($name), 'cancel')) { // Just a guess
            $ret = 'cancelled';
        }

        return $ret;
    }

    /**
     * Get the payment method based on the module name.
     *
     * @param string $module the module name
     *
     * @return string the payment method
     */
    public static function getPaymentMethod($module)
    {
        switch ($module) {
            case 'servired':
            case 'redsys':
            case 'cc':
            case 'iupay':
            case 'cecatpv':
            case 'ceca':
            case 'bbva':
            case 'paytpv':
            case 'rurlavia':
            case 'univia':
            case 'banesto':
            case 'stripe':
            case 'stripejs':
            case 'banc_sabadell':
            case 'InnovaCommerceTPV':
                return 'CC';
            case 'paypal':
            case 'paypalwithfee':
                return 'PP';
            case 'bankwire':
            case 'cheque':
                return 'TR';
            case 'cod':
            case 'codfee':
            case 'cashondelivery':
            case 'megareembolso':
            case 'seurcashondelivery':
                return 'COD';
            default:
                if (strpos($module, 'sequra') === 0) {
                    return 'SQ';
                }

                return 'O/' . $module;
        }
    }

    // @todo stuff below should be in a separate class

    /**
     * Get the total amount of the cart.
     *
     * @param array $cart the cart data
     *
     * @return array the total amount with tax
     */
    public static function totals($cart)
    {
        $total_with_tax = 0;
        foreach ($cart['items'] as $item) {
            $total_with_tax += isset($item['total_with_tax']) ? $item['total_with_tax'] : 0;
        }

        return ['with_tax' => $total_with_tax];
    }

    /**
     * Check if a module is active.
     *
     * @param string $name the name of the module
     *
     * @return bool true if the module is active, false otherwise
     */
    public static function isModuleActive($name)
    {
        $module = \Module::getInstanceByName($name);
        if ($module && \Module::isInstalled($name)) {
            // @phpstan-ignore-next-line This is a compatibility layer
            if (method_exists('Module', 'isEnabled')) {
                if (\Module::isEnabled($name)) {
                    return true;
                }
            } else {
                if ($module->active) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get the contents of a URL using cURL.
     *
     * @param string $url the URL to fetch
     *
     * @return string the contents of the URL
     */
    public static function curl_get_contents($url)
    {
        $ch = curl_init();
        $timeout = 5;

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);

        $data = curl_exec($ch);

        curl_close($ch);

        return $data;
    }

    /**
     * Strip HTML tags and decode HTML entities in the given item.
     *
     * @param array $item the item to process
     *
     * @return array the processed item with HTML tags stripped and entities decoded
     */
    public static function stripHTML($item)
    {
        array_walk(
            $item,
            function (&$value) {
                if (is_string($value)) {
                    $value = html_entity_decode(strip_tags($value));
                }
            }
        );

        return $item;
    }

    /**
     * Get the order ID by cart ID.
     *
     * @param int $id_cart the cart ID
     *
     * @return int the order ID
     */
    public static function getOrderIdByCartId($id_cart)
    {
        // @phpstan-ignore-next-line This is a compatibility layer
        if (method_exists(\Order::class, 'getIdByCartId')) { // PS >= 1.7.1
            return \Order::getIdByCartId((int) $id_cart);
        } else { // PS < 1.7.1
            // @phpstan-ignore-next-line This is a compatibility layer for PrestaShop < 1.7.1
            return \Order::getOrderByCartId((int) $id_cart);
        }
    }

    /**
     * Get the order by cart ID.
     *
     * @param int $id_cart the cart ID
     *
     * @return \OrderCore the order object
     */
    public static function getOrderByCartId($id_cart)
    {
        // @phpstan-ignore-next-line This is a compatibility layer
        if (method_exists(\Order::class, 'getByCartId')) { // PS >= 1.7.1
            return \Order::getByCartId((int) $id_cart);
        } else { // PS < 1.7.1
            // @phpstan-ignore-next-line This is a compatibility layer for PrestaShop < 1.7.1
            return new \Order(\Order::getOrderByCartId((int) $id_cart));
        }
    }
}
