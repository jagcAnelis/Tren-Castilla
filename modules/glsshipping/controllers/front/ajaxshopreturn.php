<?php
/**
* 2019-2020 GLS
*
* NOTICE OF LICENSE
*
*  @author    GLS
*  @copyright 2019-2020 YDRAL.COM
*  @license   GNU General Public License version 2
*
* You can not resell or redistribute this software.
*/
include_once(_PS_MODULE_DIR_.'glsshipping/glsshipping.php');


class GlsshippingAjaxshopreturnModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        if (!$this->isXmlHttpRequest()) {
            Tools::redirect(__PS_BASE_URI__);
        }
		switch (Tools::getValue('action')) {
            case 'gls_save_parcel_devolucion':
			
				$manejador = new glsshipping();
				
				$manejador->saveShopReturn();

				/* 
				$order_id = Tools::getValue('order_id');
				$codigo = Tools::getValue('codigo');
				$nombre_parcel = Tools::getValue('nombre_parcel');
				$nombre = Tools::getValue('nombre');
				$direccion = Tools::getValue('direccion');
				$cp = Tools::getValue('cp');
				$localidad = Tools::getValue('localidad');
				$pais = Tools::getValue('pais');
				$email = Tools::getValue('email');
				$phone = Tools::getValue('phone'); 
				*/
				
				break;
			case 'gls_get_parcels_admin':
				$nombre = Tools::getValue('nombre');
				$calle  = Tools::getValue('calle');
				$ciudad = Tools::getValue('ciudad');
				$cp     = Tools::getValue('cp');
				$pais   = Tools::getValue('pais');

				$direccion_completa = $calle .','. $cp .','. $ciudad;
				//echo $direccion_completa;
				$manejador = new glsshipping();
				$parcels = $manejador->getParcelShopProximos($direccion_completa,$pais);
				
				header('Content-Type: application/json; charset=utf-8');
				echo json_encode([
					'success' => true,
					'parcels' => $parcels,
				], JSON_UNESCAPED_UNICODE);
				exit;
				break;
        }
        exit;
    }
}
