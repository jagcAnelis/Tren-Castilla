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
 * Class Identification
 */
class Identification
{
    /**
     * SSL
     *
     * @var bool
     */
    public $ssl = true;

    /**
     * Module
     *
     * @var \Sequra
     */
    private $module;

    /**
     * Context
     *
     * @var \Context
     */
    private $context;

    /**
     * Constructor
     *
     * @param \Sequra $module
     */
    public function __construct($module)
    {
        $this->module = $module;
        $this->context = \Context::getContext();
    }

    /**
     * Check if the identification is ready
     *
     * @param bool $reuse
     *
     * @return bool
     */
    public function sequraIsReady($reuse = false)
    {
        if ($reuse && SequraSession::recoverUri()) {
            return true;
        }
        $builder = $this->module->getOrderBuilder();

        $address = new \Address($this->context->cart->id_address_delivery);
        $country = new \Country($address->id_country);
        $deploymentTarget = $this->module->getDeploymentTarget($country->iso_code);

        $client = $this->module->getClient($deploymentTarget);
        $client->startSolicitation($builder->build());
        SequraSession::storeUri($client->getOrderUri());

        return $client->succeeded();
    }

    /**
     * Display the identification form
     *
     * @param \FrontController $controller
     */
    public function displayForStandardPurchase($controller)
    {
        $identity_form = null;
        if ($this->sequraIsReady()) {
            $options = [
                'product' => $this->module->getProduct(),
                'ajax' => \Tools::getValue('ajax', false),
                'campaign' => $this->module->getCampaign(),
            ];

            $address = new \Address($this->context->cart->id_address_delivery);
            $country = new \Country($address->id_country);
            $deploymentTarget = $this->module->getDeploymentTarget($country->iso_code);
            $credential = $deploymentTarget ? $deploymentTarget->getCredentialByCountry($country->iso_code) : null;

            $client = $this->module->getClient($deploymentTarget);

            $identity_form = $client->getIdentificationForm(
                SequraSession::recoverUri(),
                $options,
                $credential ? $credential->getMerchantId() : ''
            );
        }
        $name = $this->module->getConfigName();
        $this->context->smarty->assign([
            'service_name' => \Configuration::get($name . '_NAME'),
            'identity_form' => $identity_form,
        ]);
        $this->display($controller);
    }

    /**
     * Display the identification form
     *
     * @param \FrontController $controller
     */
    public function display($controller)
    {
        $this->abortIfUnavailableOrCookieMissing();

        $this->setVariables();
        $template = 'module:sequra/views/templates/front/identification.tpl';
        $controller->setTemplate($template);
    }

    /**
     * Set the variables for the template
     */
    public function setVariables()
    {
        $this->context->smarty->assign($this->context->cart->getSummaryDetails());
        $this->module->setVariables($this->context->cart);
    }

    /**
     * Abort if the identification is unavailable or the cookie is missing
     */
    private function abortIfUnavailableOrCookieMissing()
    {
        if (!SequraSession::recoverUri()) {
            \Tools::redirect('index.php?controller=order');
        }
        $this->abortIfUnavailable();
    }

    /**
     * Abort if the identification is unavailable
     */
    private function abortIfUnavailable()
    {
        $qualifier = new PreQualifier($this->context->cart);
        if (!$qualifier->passes()) {
            \Tools::redirect('index.php?controller=order');
        }
    }
}
