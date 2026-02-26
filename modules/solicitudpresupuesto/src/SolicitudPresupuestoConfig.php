<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class SolicitudPresupuestoConfig
{
    const CONFIG_EMAIL_RECEIVER = 'SP_EMAIL_RECEIVER';
    const CONFIG_RATE_SECONDS = 'SP_RATE_SECONDS';
    const CONFIG_MIN_SECONDS = 'SP_MIN_SECONDS';

    public static function install()
    {
        return Configuration::updateValue(self::CONFIG_EMAIL_RECEIVER, Configuration::get('PS_SHOP_EMAIL'))
            && Configuration::updateValue(self::CONFIG_RATE_SECONDS, 60)
            && Configuration::updateValue(self::CONFIG_MIN_SECONDS, 3);
    }

    public static function uninstall()
    {
        return Configuration::deleteByName(self::CONFIG_EMAIL_RECEIVER)
            && Configuration::deleteByName(self::CONFIG_RATE_SECONDS)
            && Configuration::deleteByName(self::CONFIG_MIN_SECONDS);
    }

    public static function getReceiverEmail()
    {
        return Configuration::get(self::CONFIG_EMAIL_RECEIVER);
    }

    public static function setReceiverEmail($email)
    {
        return Configuration::updateValue(self::CONFIG_EMAIL_RECEIVER, $email);
    }
}

