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
 * Deployment target
 */
class DeploymentTarget extends DataTransferObject
{
    /**
     * @var string ID
     */
    protected $id;

    /**
     * @var string Name
     */
    protected $name;

    /**
     * @var EnvironmentDetails Live environment details
     */
    protected $live;

    /**
     * @var EnvironmentDetails Sandbox environment details
     */
    protected $sandbox;

    /**
     * @var Credential[] Credentials
     */
    protected $credentials;

    /**
     * @var string Username
     */
    protected $username;

    /**
     * @var string Password
     */
    protected $password;

    /**
     * @var string Mode in use (sandbox/live)
     */
    protected $mode;

    /**
     * Get ID
     *
     * @return string
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Get Name
     *
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Get Live environment details
     *
     * @return EnvironmentDetails
     */
    public function getLive()
    {
        return $this->live;
    }

    /**
     * Get Sandbox environment details
     *
     * @return EnvironmentDetails
     */
    public function getSandbox()
    {
        return $this->sandbox;
    }

    /**
     * Set Sandbox environment details
     *
     * @param EnvironmentDetails $sandbox
     */
    public function setSandbox($sandbox)
    {
        $this->sandbox = $sandbox;
    }

    /**
     * Set Live environment details
     *
     * @param EnvironmentDetails $live
     */
    public function setLive($live)
    {
        $this->live = $live;
    }

    /**
     * Set Name
     *
     * @param string $name
     */
    public function setName($name)
    {
        $this->name = $name;
    }

    /**
     * Get Credentials
     *
     * @return Credential[]
     */
    public function getCredentials()
    {
        return $this->credentials;
    }

    /**
     * Set Credentials and verify if the same country is used by other credentials to avoid duplicates
     *
     * @param Credential[] $credentials
     * @param DeploymentTarget[] $others
     */
    public function setCredentials($credentials, $others = [])
    {
        $this->credentials = $credentials;
        // TODO: check if this logic is needed
        // $this->credentials = [];
        // foreach ($credentials as $c1) {
        //     $exists = false;
        //     for ($i=0; $i < count($others) && !$exists; $i++) {
        //         $other = $others[$i];
        //         for ($j=0; $j < count($other->getCredentials()) && !$exists; $j++) {
        //             $c2 = $other->getCredentials()[$j];
        //             if($c1->getCountry() === $c2->getCountry()) {
        //                 $exists = true;
        //                 break;
        //             }
        //         }
        //     }
        //     if (!$exists) {
        //         $this->credentials[] = $c1;
        //     }
        // }
    }

    /**
     * Get Username
     *
     * @return string
     */
    public function getUsername()
    {
        return $this->username;
    }

    /**
     * Set Username
     *
     * @param string $username
     */
    public function setUsername($username)
    {
        $this->username = $username;
    }

    /**
     * Get Password
     *
     * @return string
     */
    public function getPassword()
    {
        return $this->password;
    }

    /**
     * Set Password
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password = $password;
    }

    /**
     * Get Mode
     *
     * @return string
     */
    public function getMode()
    {
        return $this->mode;
    }

    /**
     * Set Mode
     *
     * @param string $mode
     */
    public function setMode($mode)
    {
        $this->mode = $mode;
    }

    /**
     * Constructor
     *
     * @param string $id Deployment target ID
     * @param string $name Deployment target name
     * @param EnvironmentDetails $live Live environment details
     * @param EnvironmentDetails $sandbox Sandbox environment details
     * @param Credential[] $credentials Credentials
     * @param string $username Username
     * @param string $password Password
     * @param string $mode Mode in use (sandbox/live)
     */
    public function __construct(
        $id,
        $name,
        $live,
        $sandbox,
        $credentials = [],
        $username = '',
        $password = '',
        $mode = 'sandbox'
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->live = $live;
        $this->sandbox = $sandbox;
        $this->username = $username;
        $this->password = $password;
        $this->mode = $mode;
        $this->setCredentials($credentials);
    }

    /**
     * Creates instance of the data transfer object from an array.
     *
     * @param mixed[] $data raw data used for the object instantiation
     *
     * @return DeploymentTarget an instance of the data transfer object
     *
     * @noinspection PhpDocSignatureInspection
     */
    public static function fromArray($data)
    {
        return new self(
            $data['id'] ?? '',
            $data['name'] ?? '',
            EnvironmentDetails::fromArray($data['live'] ?? []),
            EnvironmentDetails::fromArray($data['sandbox'] ?? []),
            Credential::fromBatch($data['credentials'] ?? []),
            $data['username'] ?? '',
            $data['password'] ?? '',
            $data['mode'] ?? 'sandbox'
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
            'id' => $this->id,
            'name' => $this->name,
            'live' => $this->live->toArray(),
            'sandbox' => $this->sandbox->toArray(),
            'credentials' => Credential::toBatchArray($this->credentials),
            'username' => $this->username,
            'password' => $this->password,
            'mode' => $this->mode,
            'validCredentials' => $this->areCredentialsValid(),
            'showPassword' => false,
        ];
    }

    /**
     * Check if credentials are valid
     *
     * @return bool
     */
    public function areCredentialsValid()
    {
        return !empty($this->credentials);
    }

    /**
     * Get API base URL based on the mode
     *
     * @return string API base URL
     */
    public function getApiBaseUrl()
    {
        return $this->mode === 'live' ? $this->live->getApiBaseUrl() : $this->sandbox->getApiBaseUrl();
    }

    /**
     * Get Assets base URL based on the mode
     *
     * @return string Assets base URL
     */
    public function getAssetsBaseUrl()
    {
        return $this->mode === 'live' ? $this->live->getAssetsBaseUrl() : $this->sandbox->getAssetsBaseUrl();
    }

    /**
     * Check if the mode is sandbox
     *
     * @return bool
     */
    public function isSandbox()
    {
        return $this->mode === 'sandbox';
    }

    /**
     * Get credential by country
     *
     * @param string $country Country code
     *
     * @return Credential|null
     */
    public function getCredentialByCountry($country)
    {
        foreach ($this->credentials as $credential) {
            if ($credential->getCountry() === $country) {
                return $credential;
            }
        }

        return null;
    }

    /**
     * Get credential by merchant ID
     *
     * @param string $merchant_id Merchant ID
     *
     * @return Credential|null
     */
    public function getCredentialByMerchantId($merchant_id)
    {
        foreach ($this->credentials as $credential) {
            if ($credential->getMerchantId() === $merchant_id) {
                return $credential;
            }
        }

        return null;
    }

    /**
     * Get active environment based on the mode
     *
     * @return EnvironmentDetails
     */
    public function getActiveEnvironment()
    {
        return $this->isSandbox() ? $this->sandbox : $this->live;
    }
}
