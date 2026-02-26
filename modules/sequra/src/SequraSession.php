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
 * Class SequraSession
 *
 * This class is used to store and retrieve the SeQura order URI in the session.
 */
class SequraSession
{
    /**
     * The name of the session variable used to store the SeQura order URI.
     *
     * @var string
     */
    private static $uri_name = 'sequra_order';

    /**
     * Store the SeQura order URI in the session.
     *
     * @param string $uri the SeQura order URI to store
     */
    public static function storeUri($uri)
    {
        self::getSession()->__set(self::$uri_name, $uri);
    }

    /**
     * Unset the SeQura order URI from the session.
     */
    public static function unsetUri()
    {
        self::getSession()->__unset(self::$uri_name);
    }

    /**
     * Recover the SeQura order URI from the session.
     *
     * @return string|null the SeQura order URI, or null if it is not set
     */
    public static function recoverUri()
    {
        return self::getSession()->__get(self::$uri_name);
    }

    /**
     * Get the session object.
     */
    private static function getSession()
    {
        return \Context::getContext()->cookie;
    }
}
