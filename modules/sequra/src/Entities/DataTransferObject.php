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
 * Data Transfer Object (DTO) base class.
 */
abstract class DataTransferObject
{
    /**
     * Creates instance of the data transfer object from an array.
     *
     * @param mixed[] $data raw data used for the object instantiation
     *
     * @return DataTransferObject an instance of the data transfer object
     *
     * @noinspection PhpDocSignatureInspection
     */
    abstract public static function fromArray($data);

    /**
     * Creates list of DTOs from a batch of raw data.
     *
     * @param mixed[] $batch batch of raw data
     *
     * @return mixed[] list of DTO instances
     */
    public static function fromBatch($batch)
    {
        $result = [];

        foreach ($batch as $index => $item) {
            $result[$index] = static::fromArray($item);
        }

        return $result;
    }

    /**
     * Transforms batch of data transfer objects to array.
     *
     * @param static[] $batch batch of data transfer objects
     *
     * @return mixed[] transformed data transfer objects batch
     */
    public static function toBatchArray($batch)
    {
        $result = [];

        foreach ($batch as $index => $item) {
            $result[$index] = $item->toArray();
        }

        return $result;
    }

    /**
     * Transforms data transfer object to array.
     *
     * @return mixed[] array representation of data transfer object
     */
    abstract public function toArray();
}
