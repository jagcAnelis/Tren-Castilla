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
 * Environment details
 */
class EnvironmentDetails extends DataTransferObject
{
    /**
     * @var string API base URL
     */
    protected $api_base_url;

    /**
     * @var string Assets base URL
     */
    protected $assets_base_url;

    /**
     * Get API base URL
     *
     * @return string API base URL
     */
    public function getApiBaseUrl()
    {
        return $this->api_base_url;
    }

    /**
     * Get Assets base URL
     *
     * @return string Assets base URL
     */
    public function getAssetsBaseUrl()
    {
        return $this->assets_base_url;
    }

    /**
     * Creates instance of the data transfer object.
     *
     * @param string $api_base_url API base URL
     * @param string $assets_base_url Assets base URL
     */
    public function __construct($api_base_url, $assets_base_url)
    {
        $this->api_base_url = $api_base_url;
        $this->assets_base_url = $assets_base_url;
    }

    /**
     * Creates instance of the data transfer object from an array.
     *
     * @param mixed[] $data raw data used for the object instantiation
     *
     * @return EnvironmentDetails an instance of the data transfer object
     *
     * @noinspection PhpDocSignatureInspection
     */
    public static function fromArray($data)
    {
        return new self(
            $data['api_base_url'] ?? '',
            $data['assets_base_url'] ?? ''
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
            'api_base_url' => $this->api_base_url,
            'assets_base_url' => $this->assets_base_url,
        ];
    }
}
