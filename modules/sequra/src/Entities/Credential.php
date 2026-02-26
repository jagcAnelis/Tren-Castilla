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

namespace PrestaShop\Module\PrestashopSequra\Entities;

if (!defined('_PS_VERSION_')) {
    exit;
}
/**
 * Credentials
 */
class Credential extends DataTransferObject
{
    /**
     * @var string Merchant ID
     */
    protected $ref;

    /**
     * @var string Country Code
     */
    protected $country;

    /**
     * @var string Currency Code
     */
    protected $currency;

    /**
     * @var string Assets key
     */
    protected $assets_key;

    /**
     * @var array<string> Contract options
     */
    protected $contract_options;

    /**
     * @var array<string> Extra information
     */
    protected $extra_information;

    /**
     * Get Merchant ID
     *
     * @return string Merchant ID
     */
    public function getMerchantId()
    {
        return $this->ref;
    }

    /**
     * Get Country Code
     *
     * @return string Country Code
     */
    public function getCountry()
    {
        return $this->country;
    }

    /**
     * Get Currency Code
     *
     * @return string Currency Code
     */
    public function getCurrency()
    {
        return $this->currency;
    }

    /**
     * Get Assets key
     *
     * @return string Assets key
     */
    public function getAssetsKey()
    {
        return $this->assets_key;
    }

    /**
     * Get Contract options
     *
     * @return array<string> Contract options
     */
    public function getContractOptions()
    {
        return $this->contract_options;
    }

    /**
     * Get Extra information
     *
     * @return array<string> Extra information
     */
    public function getExtraInformation()
    {
        return $this->extra_information;
    }

    /**
     * Constructor
     *
     * @param string $ref Merchant ID
     * @param string $country Country Code
     * @param string $currency Currency Code
     * @param string $assets_key Assets key
     * @param array<string> $contract_options Contract options
     * @param array<string> $extra_information Extra information
     */
    protected function __construct($ref, $country, $currency, $assets_key, $contract_options, $extra_information)
    {
        $this->ref = $ref;
        $this->country = $country;
        $this->currency = $currency;
        $this->assets_key = $assets_key;
        $this->contract_options = $contract_options;
        $this->extra_information = $extra_information;
    }

    /**
     * Creates instance of the data transfer object from an array.
     *
     * @param mixed[] $data raw data used for the object instantiation
     *
     * @return Credential an instance of the data transfer object
     *
     * @noinspection PhpDocSignatureInspection
     */
    public static function fromArray($data)
    {
        $contract_options = [];
        if (isset($data['contract_options']) && is_array($data['contract_options'])) {
            foreach ($data['contract_options'] as $option) {
                $contract_options[] = (string) $option;
            }
        }
        $extra_information = [];
        if (isset($data['extra_information']) && is_array($data['extra_information'])) {
            foreach ($data['extra_information'] as $info) {
                $extra_information[] = (string) $info;
            }
        }

        return new self(
            $data['ref'] ?? '',
            $data['country'] ?? '',
            $data['currency'] ?? '',
            $data['assets_key'] ?? '',
            $contract_options,
            $extra_information
        );
    }

    /**
     * Transforms data transfer object to array.
     *
     * @return mixed[] array representation of data transfer object
     */
    public function toArray()
    {
        return [
            'ref' => $this->ref,
            'country' => $this->country,
            'currency' => $this->currency,
            'assets_key' => $this->assets_key,
            'contract_options' => $this->contract_options,
            'extra_information' => $this->extra_information,
        ];
    }

    /**
     * Check if the contract options allow services
     *
     * @return bool
     */
    public function isEnabledForServices()
    {
        return in_array('services', $this->contract_options, true);
    }

    /**
     * Check if the contract options allow first instalment delay
     *
     * @return bool
     */
    public function isFirstInstalmentDelayAllowed()
    {
        return in_array('allow_first_instalment_delay', $this->contract_options, true);
    }

    /**
     * Check if the contract options allow registration fee
     *
     * @return bool
     */
    public function isRegistrationFeeAllowed()
    {
        return in_array('with_registration', $this->contract_options, true);
    }
}
