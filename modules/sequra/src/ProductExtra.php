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
 * Class ProductExtra
 */
class ProductExtra
{
    /**
     * \Product's Id
     *
     * @var int
     */
    protected $id_product;

    /**
     * Module
     *
     * @var \Sequra
     */
    protected $module;

    /**
     * ProductExtra constructor.
     *
     * @param int $id_product
     */
    public function __construct($id_product)
    {
        $this->id_product = (int) $id_product;
    }

    /**
     * Get product id
     *
     * @return int
     */
    public function getIdProduct()
    {
        return $this->id_product;
    }

    /**
     * Set product id
     *
     * @param int $id_product
     */
    public function setIdProduct(int $id_product)
    {
        $this->$id_product = (int) $id_product;
    }

    /**
     * Check if the product should be treated as a service
     *
     * @param int|null $id_shop
     *
     * @return bool|string
     */
    public function shouldTreatAsService($id_shop = null)
    {
        if (\Configuration::get('SEQURA_FOR_SERVICES') && $this->getProductIsService()) {
            return $this->getProductServiceEndDate();
        }
        if (!\Configuration::get('SEQURA_FOR_SERVICES') && $this->getProductIsVirtual()) {
            return $this->getProductServiceEndDate();
        }

        return false;
    }

    /**
     * Check if the product is banned
     *
     * @return bool
     */
    public function getProductIsBanned()
    {
        $product = new \Product((int) $this->id_product);

        $banned_cats = array_filter(
            explode(',', \Configuration::get('SEQURA_BANNED_CAT_IDS')),
            ['\PrestaShop\Module\PrestashopSequra\SequraTools', 'isInt']
        );

        // Check banned categories. Also look for banned categories that are parents of the product's categories
        foreach ($product->getParentCategories() as $categories) {
            if (isset($categories['id_category']) && in_array($categories['id_category'], $banned_cats)) {
                return true;
            }
        }

        return $this->isIndividuallyBanned();
    }

    /**
     * Check if the product is individually banned
     *
     * @return bool
     */
    public function isIndividuallyBanned()
    {
        // Banned product
        $sql = 'SELECT sequra_is_banned FROM  `' . _DB_PREFIX_ .
            'product` where id_product = "' . (int) $this->id_product . '"';

        return \Db::getInstance()->getValue($sql);
    }

    /**
     * Check if the product is a service
     *
     * @return bool
     */
    public function getProductIsService()
    {
        $sql = 'SELECT sequra_is_service FROM  `' . _DB_PREFIX_ .
            'product` where id_product = "' . (int) $this->id_product . '"';

        return \Db::getInstance()->getValue($sql);
    }

    /**
     * Check if the product is virtual
     *
     * @return bool
     */
    public function getProductIsVirtual()
    {
        $product = new \Product((int) $this->id_product);

        return $product->getType() == \Product::PTYPE_VIRTUAL;
    }

    /**
     * Get the product service end date
     *
     * @return string
     */
    public function getProductServiceEndDate()
    {
        $sql = 'SELECT sequra_service_end_date FROM  `' . _DB_PREFIX_ . 'product` where id_product = "' . (int) $this->id_product . '"';
        $date = \Db::getInstance()->getValue($sql);
        if (preg_match('/' . SequraTools::ISO8601_PATTERN . '/', $date)) {
            return $date;
        }

        return \Configuration::get('SEQURA_FOR_SERVICES_END_DATE');
    }

    /**
     * Get the product first charge date
     *
     * @return string
     */
    public function getProductFirstChargeDate()
    {
        $sql = 'SELECT sequra_desired_first_charge_date FROM  `' . _DB_PREFIX_ . 'product` where id_product = "' . (int) $this->id_product . '"';
        $date = \Db::getInstance()->getValue($sql);
        if (preg_match('/' . SequraTools::ISO8601_PATTERN . '/', $date)) {
            return $date;
        }

        return '';
    }

    /**
     * Get the product registration amount
     *
     * @return float
     */
    public function getProductRegistrationAmount()
    {
        $sql = 'SELECT sequra_registration_amount FROM  `' . _DB_PREFIX_ . 'product` where id_product = "' . (int) $this->id_product . '"';

        return (float) \Db::getInstance()->getValue($sql);
    }

    /**
     * Get the product service end date
     *
     * @return bool
     */
    public function save($module)
    {
        $this->module = $module;

        return $this->storeValue(
            'sequra_is_banned',
            \Tools::getValue('sequra_is_banned', false) ? 1 : 0
        )
        && $this->saveServiceData(
            \Tools::getValue('sequra_is_service'),
            \Tools::getValue('sequra_service_end_date')
        )
        && $this->saveInstalmentDelayData(
            \Tools::getValue('sequra_desired_first_charge_date', null),
            \Tools::getValue('sequra_registration_amount', 0)
        );
    }

    /**
     * Save the product data
     *
     * @param bool $sequra_is_service
     * @param string $service_end_date
     *
     * @return bool
     */
    private function saveServiceData($sequra_is_service, $service_end_date)
    {
        if ($sequra_is_service) {
            $this->storeValue('sequra_is_service', 1);
            if (!$this->setProductServiceEndDate($service_end_date)) {
                $logger = new \PrestaShopLogger();
                $logger->addLog(
                    sprintf(
                        'An error occurred while updating. %s is not valid in a valid ISO8601 format',
                        $service_end_date
                    )
                );

                return false;
            }
        } else {
            return $this->storeValue('sequra_is_service', false);
        }

        return true;
    }

    /**
     * Save the instalment delay data
     *
     * @param string $desired_first_charge_date
     * @param float $registration_amount
     *
     * @return bool
     */
    private function saveInstalmentDelayData($desired_first_charge_date, $registration_amount)
    {
        if ($desired_first_charge_date && !$this->setDesiredFirstChargeDate($desired_first_charge_date)) {
            \Context::getContext()->controller->errors[] =
                sprintf(
                    $this->module->l(
                        'An error occurred while updating. %s is not valid in a valid ISO8601 format'
                    ),
                    $desired_first_charge_date
                );

            return false;
        }

        return $this->storeValue('sequra_registration_amount', $registration_amount);
    }

    /**
     * Set the product service end date
     *
     * @param string $service_end_date
     *
     * @return bool
     */
    private function setProductServiceEndDate($service_end_date)
    {
        if (!preg_match('/' . SequraTools::ISO8601_PATTERN . '/', $service_end_date)) {
            return false;
        }

        return $this->storeValue('sequra_service_end_date', $service_end_date);
    }

    /**
     * Set the desired first charge date
     *
     * @param string $desired_first_charge_date
     *
     * @return bool
     */
    private function setDesiredFirstChargeDate($desired_first_charge_date)
    {
        if (!preg_match('/' . SequraTools::ISO8601_PATTERN . '/', $desired_first_charge_date)) {
            return false;
        }

        return $this->storeValue('sequra_desired_first_charge_date', $desired_first_charge_date);
    }

    /**
     * Store the value in the database
     *
     * @param string $field
     * @param mixed $value
     *
     * @return bool
     */
    private function storeValue($field, $value)
    {
        return \Db::getInstance()->update(
            'product',
            [
                $field => pSQL($value),
                'date_upd' => date('Y-m-d H:i:s'),
            ],
            'id_product = ' . (int) $this->id_product,
            1,
            true
        );
    }
}
