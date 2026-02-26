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
 * Class PreQualifier
 */
class PreQualifier
{
    /**
     * Module name
     *
     * @var string
     */
    protected static $MODULE_NAME = 'sequra';

    /**
     * Module compatible with services
     *
     * @var bool
     */
    protected static $SERVICE_COMPATIBLE = true;

    /**
     * Cart
     *
     * @var \Cart
     */
    private $cart;

    /**
     * Module
     *
     * @var \Sequra|false
     */
    private $module;

    /**
     * PreQualifier constructor.
     *
     * @param \Cart $cart
     */
    public function __construct($cart)
    {
        $this->cart = $cart;
        $this->module = \Module::getInstanceByName(static::$MODULE_NAME);
    }

    /**
     * Check if the module is available and the cart is eligible
     *
     * @return bool
     */
    public function passes()
    {
        return
            static::available($this->module)
            && $this->isCartEligible()
            && static::availableForIP();
    }

    /**
     * Check if the module is available for the product page
     *
     * @param int $id_product
     *
     * @return bool
     */
    public static function canDisplayWidgetInProductPage($id_product)
    {
        $logger = new Logger();

        if (!$id_product) {
            $logger->logInfo("Product not eligible for widget. Bad ID:$id_product", __FUNCTION__, __CLASS__);

            return false;
        }
        if (!self::availableForIP()) {
            return false;
        }

        $sq_product_extra = new ProductExtra($id_product);
        if ($sq_product_extra->getProductIsBanned()) {
            $logger->logInfo("Product ID:$id_product is banned", __FUNCTION__, __CLASS__);

            return false;
        }
        if (!\Configuration::get('SEQURA_FOR_SERVICES')
            && $sq_product_extra->getProductIsVirtual()
        ) {
            $logger->logInfo("Product ID:$id_product not eligible for widget. Is virtual", __FUNCTION__, __CLASS__);

            return false;
        }

        return true;
    }

    /**
     * Check if the module is available for the category page
     *
     * @param string $countryCode
     * @param \Category $currentCategory
     *
     * @return bool
     */
    public static function canDisplayMiniWidgetsInCategoryPage($countryCode, $currentCategory)
    {
        $logger = new Logger();

        if (!self::availableForIP()) {
            return false;
        }

        $isEnabled = (bool) \Configuration::get('SEQURA_' . $countryCode . '_PARTPAYMENT_CATEGORIES_SHOW') || (bool) \Configuration::get('SEQURA_PARTPAYMENT_CATEGORIES_SHOW');
        if (!$isEnabled) {
            $logger->logInfo('Category not eligible for widget. Not enabled', __FUNCTION__, __CLASS__);

            return false;
        }

        $banned_cats = array_filter(
            explode(',', \Configuration::get('SEQURA_BANNED_CAT_IDS')),
            ['\PrestaShop\Module\PrestashopSequra\SequraTools', 'isInt']
        );

        // Check if current category is banned. Also look for banned categories that are parents of the current category
        foreach ($currentCategory->getParentsCategories() as $categories) {
            if (isset($categories['id_category']) && in_array($categories['id_category'], $banned_cats)) {
                $logger->logInfo('Category not eligible for widget. Banned category', __FUNCTION__, __CLASS__);

                return false;
            }
        }

        return true;
    }

    /**
     * Check if the module is available for the cart page
     *
     * @param string $countryCode
     * @param \Cart $cart
     *
     * @return bool
     */
    public static function canDisplayMiniWidgetsInCart($countryCode, $cart, $isMiniCart = false)
    {
        $logger = new Logger();

        if (!self::availableForIP()) {
            return false;
        }

        $cartEnabled = (bool) \Configuration::get('SEQURA_' . $countryCode . '_PARTPAYMENT_CART_SHOW') || (bool) \Configuration::get('SEQURA_PARTPAYMENT_CART_SHOW');
        $miniCartEnabled = (bool) \Configuration::get('SEQURA_' . $countryCode . '_PARTPAYMENT_MINICART_SHOW') || (bool) \Configuration::get('SEQURA_PARTPAYMENT_MINICART_SHOW');

        if ((!$cartEnabled && !$isMiniCart) || (!$miniCartEnabled && $isMiniCart)) {
            $logger->logInfo('Cart not eligible for widget. Not enabled', __FUNCTION__, __CLASS__);

            return false;
        }

        foreach ($cart->getProducts() as $cartItem) {
            $productExtra = new ProductExtra($cartItem['id_product']);
            if ($productExtra->getProductIsBanned()) {
                $logger->logInfo('Cart not eligible for widget. Banned products', __FUNCTION__, __CLASS__);

                return false;
            }
            if (!\Configuration::get('SEQURA_FOR_SERVICES')
                && $productExtra->getProductIsVirtual()
            ) {
                $logger->logInfo('Cart not eligible for widget. Is virtual', __FUNCTION__, __CLASS__);

                return false;
            }
        }

        return true;
    }

    /**
     * Check if the price is within the method range
     *
     * @param array $method
     * @param float $price
     * @param bool $check_min
     *
     * @return bool
     */
    public static function isPriceWithinMethodRange($method, $price, $check_min = true)
    {
        $price *= 100;
        $max = $method['max_amount'];
        $min = $method['min_amount'];
        $too_much = is_numeric($max) && $max > 0 && $price > $max;
        $too_low = (is_numeric($min) && $min > 0 && $price < $min) && $check_min;

        return !$too_much && !$too_low;
    }

    /**
     * Check if the date is within the method range
     *
     * @param array $method
     *
     * @return bool
     */
    public static function isDateInRange($method)
    {
        $to_date = isset($method['ends_at']) ? strtotime($method['ends_at']) : 0;
        $from_date = isset($method['starts_at']) ? strtotime($method['starts_at']) : 0;

        return (!$from_date || time() >= $from_date)
            && (!$to_date || time() <= $to_date);
    }

    /**
     * Can show the banner
     *
     * @param string $key
     *
     * @return bool
     */
    public static function canShowBanner($key)
    {
        $show_banner = \ConfigurationCore::get($key, null, null, null, 0);

        return $show_banner && self::canDisplayInfo();
    }

    /**
     * Can display the info
     *
     * @param float|null $price
     *
     * @return bool
     */
    public static function canDisplayInfo($price = null)
    {
        // For this plugin widgets are added on page footer (footer.tpl)
        return false;
    }

    /**
     * Check if the module is available
     *
     * @param \Sequra $module
     *
     * @return bool
     */
    public static function available($module)
    {
        if ($module && \Module::isInstalled(static::$MODULE_NAME)) {
            $available = true;
            if (\Configuration::get('SEQURA_FOR_SERVICES')) {
                $available = static::$SERVICE_COMPATIBLE;
            }

            if (\Module::isEnabled(static::$MODULE_NAME)) {
                return $available;
            }
        }

        $logger = new Logger();
        $logger->logInfo('Module is not installed or enabled', __FUNCTION__, __CLASS__);

        return false;
    }

    /**
     * Check if the module is available for the current IP
     *
     * @return bool
     */
    public static function availableForIP()
    {
        $allowed_ips = preg_split('/[\s*,]/', \Configuration::get('SEQURA_ALLOW_IP'), -1, PREG_SPLIT_NO_EMPTY);

        $is_allowed = empty($allowed_ips) || in_array($_SERVER['REMOTE_ADDR'], $allowed_ips) || isset($_COOKIE['SEQURA_INTEGRATOR']);

        if (!$is_allowed) {
            $logger = new Logger();
            $logger->logInfo('IP not allowed', __FUNCTION__, __CLASS__);
        }

        return $is_allowed;
    }

    /**
     * Check if the cart is eligible
     *
     * @return bool
     */
    private function isCartEligible()
    {
        $banned_products = array_filter(
            $this->cart->getProducts(),
            function ($cart_item) {
                $sq_product_extra = new ProductExtra($cart_item['id_product']);

                return $sq_product_extra->getProductIsBanned();
            }
        );

        $is_eligible = count($banned_products) == 0;
        if (!$is_eligible) {
            $logger = new Logger();
            $logger->logInfo('Cart not eligible for widget. Banned products', __FUNCTION__, __CLASS__);
        }

        return $is_eligible;
    }

    /**
     * Check if the country is allowed
     *
     * @return bool
     */
    public function allowedCountry()
    {
        $address = new \Address((int) $this->cart->id_address_delivery);
        $country = new \Country((int) $address->id_country);

        return in_array(strtoupper($country->iso_code), $this->module->getCountries());
    }
}
