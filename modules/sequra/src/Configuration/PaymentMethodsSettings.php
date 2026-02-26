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

namespace PrestaShop\Module\PrestashopSequra\Configuration;

use PrestaShop\Module\PrestashopSequra\Entities\DeploymentTarget;
use PrestaShop\Module\PrestashopSequra\PreQualifier;

if (!defined('_PS_VERSION_')) {
    exit;
}
/**
 * Class PaymentMethodsSettings
 */
class PaymentMethodsSettings
{
    /**
     * Raw merchant payment methods
     *
     * @var array
     */
    private static $RawMerchantPaymentMethods = [];

    /**
     * Merchant payment methods
     *
     * @var array
     */
    private static $MerchantPaymentMethods = [];

    /**
     * Product family keys
     *
     * @var array
     */
    private static $productFamilyKeys = [
        'pp10' => 'CARD',       // Paga Ahora
        'fp1' => 'CARD',
        'i1' => 'INVOICE',     // Paga después
        'pp5' => 'INVOICE',
        'pp3' => 'PARTPAYMENT', // Paga fraccionado
        'pp6' => 'PARTPAYMENT',
        'pp9' => 'PARTPAYMENT',
        'sp1' => 'PARTPAYMENT',
    ];

    /**
     * Build unique product code
     *
     * @param array<string> $method payment method
     *
     * @return string
     */
    public static function buildUniqueProductCode($method)
    {
        return $method['product'] .
            (isset($method['campaign']) ? '_' . $method['campaign'] : '');
    }

    /**
     * Build unique i18n product code
     *
     * @param array<string> $method payment method
     *
     * @return string
     */
    public static function buildUniqueI18ProductCode($method)
    {
        return self::buildUniqueProductCode($method) .
            (isset($method['country']) ? '_' . $method['country'] : '');
    }

    /**
     * Get method title from unique product code
     *
     * @param string $product_campaign unique product code
     * @param string|null $order_ref order reference
     * @param DeploymentTarget|null $deploymentTarget deployment target
     * @param string|null $countryCode country code
     *
     * @return string
     */
    public static function getTitleFromUniqueProductCode($product_campaign, $order_ref = null, $deploymentTarget = null, $countryCode = null)
    {
        $product = $product_campaign;
        $campaign = '';
        if (count(explode('_', $product_campaign)) > 1) {
            list($product, $campaign) = explode('_', $product_campaign);
        }

        return self::getTitleFromProductCampaign($product, $campaign, $order_ref, $deploymentTarget, $countryCode);
    }

    /**
     *  Get method title from unique product and campaign
     *
     * @param string $product product
     * @param string $campaign campaign
     * @param string|null $order_ref order reference
     * @param DeploymentTarget|null $deploymentTarget deployment target
     * @param string|null $countryCode country code
     *
     * @return string
     */
    public static function getTitleFromProductCampaign($product, $campaign = null, $order_ref = null, $deploymentTarget = null, $countryCode = null)
    {
        $payment_methods = [];
        if ($order_ref) {
            $payment_methods = self::getPaymentMethods($order_ref, $deploymentTarget, $countryCode);
        } else {
            $payment_methods = self::getMerchantPaymentMethods(false, $countryCode ?? \Sequra::inferCountry());
        }
        foreach ($payment_methods as $method) {
            if ($method['product'] == $product
                && (!$campaign || !isset($method['campaign']) || $method['campaign'] == $campaign)
            ) {
                return $method['title'];
            }
        }

        return 'SeQura';
    }

    /**
     * Get method family for a given method
     *
     * @param array<string> $method payment method
     *
     * @return string
     */
    public static function getFamilyFor($method)
    {
        return self::$productFamilyKeys[$method['product']];
    }

    /**
     * Update active payment methods
     *
     * @param string $country_code country code
     */
    public static function updateActivePaymentMethods($country_code = 'ES')
    {
        $country_code = strtoupper($country_code);
        self::getMerchantPaymentMethods(true, $country_code); // Download methods again.
        $sq_products = self::getMerchantActivePaymentProducts($country_code);
        \Configuration::updateValue(
            'SEQURA_ACTIVE_METHODS_' . $country_code,
            json_encode($sq_products)
        );
        if (in_array('i1', $sq_products)) {
            \Configuration::updateValue('SEQURA_' . $country_code . '_INVOICE_PRODUCT', 'i1');
        }
        if (in_array('pp5', $sq_products)) {
            \Configuration::updateValue('SEQURA_' . $country_code . '_CAMPAIGN_PRODUCT', 'pp5');
        }
        if (!in_array(\Configuration::get('SEQURA_' . $country_code . '_PARTPAYMENT_PRODUCT'), $sq_products)) {
            foreach (self::$productFamilyKeys as $product => $family) {
                if ($family !== 'PARTPAYMENT') {
                    continue;
                }
                if (in_array($product, $sq_products)) {
                    \Configuration::updateValue('SEQURA_' . $country_code . '_PARTPAYMENT_PRODUCT', $product);
                    break;
                }
            }
        }
        \Configuration::updateValue(
            'SEQURA_PARTPAYMENT_PRODUCT_MAX_AMOUNT_' . $country_code,
            self::getMaxAmountForPartPayment($country_code)
        );
    }

    /**
     * Get max amount for part payment
     *
     * @param string $country_code country code
     *
     * @return int
     */
    public static function getMaxAmountForPartPayment($country_code = 'ES')
    {
        $method = array_filter(
            self::getMerchantPaymentMethods(false, $country_code),
            function ($method) use ($country_code) {
                return $method['product'] == \Configuration::get('SEQURA_' . $country_code . '_PARTPAYMENT_PRODUCT');
            }
        );
        $method = array_values($method);
        if (count($method) < 1 || !isset($method[0]['max_amount'])) {
            return -1;
        }

        return (int) $method[0]['max_amount'];
    }

    /**
     * Get active payment products
     *
     * @param string $country_code country code
     *
     * @return array
     */
    public static function getMerchantActivePaymentProducts($country_code = 'ES')
    {
        return array_map(
            function ($method) {
                return $method['product'];
            },
            self::getMerchantPaymentMethods(false, $country_code)
        );
    }

    /**
     * Get merchant payment methods
     *
     * @param bool $force_refresh force refresh
     * @param string $country_code country code
     *
     * @return array
     */
    public static function getMerchantPaymentMethods($force_refresh = false, $country_code = 'ES')
    {
        if ($force_refresh || !self::getStoredPaymentMethods($country_code)) {
            $plugin = \Sequra::getInstance();

            $deploymentTarget = null;
            $credential = null;

            $deploymentTargets = $plugin->getDeploymentTargets();
            for ($i = 0; $i < count($deploymentTargets) && !$deploymentTarget && !$credential; ++$i) {
                $d = $deploymentTargets[$i];
                foreach ($d->getCredentials() as $c) {
                    if ($c->getCountry() == $country_code) {
                        $credential = $c;
                        $deploymentTarget = $d;
                    }
                }
            }

            if (!$deploymentTarget || !$credential) {
                return [];
            }

            $client = $plugin->getClient($deploymentTarget);
            $client->getMerchantPaymentMethods($credential->getMerchantId());

            if (!$client->succeeded()) {
                return [];
            }
            self::$RawMerchantPaymentMethods[$country_code] = $client->getRawResult();
            self::updateStoredPaymentMethods($country_code);
            $json = $client->getJson();
            self::$MerchantPaymentMethods[$country_code] = $json['payment_options'];
        }
        if (!isset(self::$MerchantPaymentMethods[$country_code]) || !self::$MerchantPaymentMethods[$country_code]) {
            $json = self::getStoredPaymentMethods($country_code);
            self::$MerchantPaymentMethods[$country_code] = isset($json['payment_options']) ? $json['payment_options'] : [];
        }

        return self::flattenPaymentOptions(
            self::$MerchantPaymentMethods[$country_code]
        );
    }

    /**
     * Get merchant payment methods compatible with widget
     *
     * @param string $countryCode country code
     * @param float|null $price price
     */
    public static function getMerchantWidgetCompatiblePaymentMethods($countryCode = 'ES', $price = null)
    {
        return array_filter(
            self::getMerchantPaymentMethods(false, $countryCode),
            function ($method) use ($price) {
                return
                    self::getFamilyFor($method) != 'CARD'
                    && PreQualifier::isDateInRange($method)
                    && ($price === null || PreQualifier::isPriceWithinMethodRange(
                        $method,
                        $price,
                        self::getFamilyFor($method) != 'PARTPAYMENT'
                    ));
            }
        );
    }

    /**
     * Get merchant payment methods compatible with widget
     *
     * @param string $countryCode country code
     * @param float|null $price price
     */
    public static function getMerchantMiniWidgetCompatiblePaymentMethods($countryCode = 'ES', $price = null)
    {
        return array_filter(
            self::getMerchantPaymentMethods(false, $countryCode),
            function ($method) use ($price) {
                return $method['product'] == 'pp3'
                    && PreQualifier::isDateInRange($method)
                    && ($price === null || PreQualifier::isPriceWithinMethodRange($method, $price, false));
            }
        );
    }

    /**
     * Get payment methods for a given order reference
     *
     * @param string $order_ref order reference
     * @param DeploymentTarget|null $deploymentTarget deployment target
     * @param string|null $countryCode country code
     *
     * @return array
     */
    public static function getPaymentMethods($order_ref, $deploymentTarget, $countryCode)
    {
        $client = \Sequra::getInstance()->getClient($deploymentTarget);

        $merchantId = '';
        if ($countryCode && $deploymentTarget) {
            $credential = $deploymentTarget->getCredentialByCountry($countryCode);
            $merchantId = $credential ? $credential->getMerchantId() : '';
        }

        $client->getPaymentMethods($order_ref, [], $merchantId);
        $json = $client->getJson();

        return self::flattenPaymentOptions(
            $json['payment_options']
        );
    }

    /**
     * Create a flat array with all methods in all options.
     *
     * @param array $options payment options to faltten
     *
     * @return array
     */
    private static function flattenPaymentOptions($options)
    {
        return $options ?
            array_reduce(
                $options,
                function ($methods, $family) {
                    $family['methods'] = array_map(
                        function ($method) {
                            $method['family'] = self::getFamilyFor($method);

                            return $method;
                        },
                        $family['methods']
                    );

                    return array_merge(
                        $methods,
                        $family['methods']
                    );
                },
                []
            )
            : [];
    }

    /**
     * Get stored payment methods
     *
     * @param string $country_code country code
     *
     * @return array
     */
    private static function getStoredPaymentMethods($country_code)
    {
        if (!isset(self::$RawMerchantPaymentMethods[$country_code]) || !self::$RawMerchantPaymentMethods[$country_code]) {
            self::$RawMerchantPaymentMethods[$country_code] = \Configuration::get('SEQURA_PAYMENT_METHODS_' . $country_code);
            if (mb_strlen(self::$RawMerchantPaymentMethods[$country_code], '8bit') < 4096 && file_exists(self::$RawMerchantPaymentMethods[$country_code])) {
                self::$RawMerchantPaymentMethods[$country_code] = \Tools::file_get_contents(self::$RawMerchantPaymentMethods[$country_code]);
            }
        }

        return json_decode(self::$RawMerchantPaymentMethods[$country_code], true);
    }

    /**
     * Update stored payment methods
     *
     * @param string $country_code country code
     *
     * @return void
     */
    private static function updateStoredPaymentMethods($country_code)
    {
        if (mb_strlen(self::$RawMerchantPaymentMethods[$country_code], '8bit') > 64000) {
            $tmp_file = tempnam(sys_get_temp_dir(), 'sq_pms_' . $country_code);
            file_put_contents($tmp_file, self::$RawMerchantPaymentMethods);
            self::$RawMerchantPaymentMethods[$country_code] = $tmp_file;
        }
        \Configuration::updateValue(
            'SEQURA_PAYMENT_METHODS_' . $country_code,
            self::$RawMerchantPaymentMethods[$country_code]
        );
    }
}
