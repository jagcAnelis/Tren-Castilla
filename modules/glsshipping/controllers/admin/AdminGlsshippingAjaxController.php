<?php
/**
* 2019-2024 GLS
*
* NOTICE OF LICENSE
*
*  @author    GLS
*  @copyright 2019-2024
*  @license   GNU General Public License version 2
*
* You can not resell or redistribute this software.
*/
include_once(_PS_MODULE_DIR_.'glsshipping/glsshipping.php');

class AdminGlsshippingAjaxController extends ModuleAdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->ajax = true;
    }

    public function ajaxProcessMergetags()
    {
		
        global $cookie;

        $manejador = new glsshipping();
		if(isset($_GET['ids_order_envio'])) {
            $ids_order_envio = $_GET['ids_order_envio'];
        }   
		$manejador->imprimirEtiquetasMasivo($ids_order_envio);
        $response = [
            'success' => true
        ];

        // Devolver la respuesta en formato JSON
        die(json_encode($response));
    }
}
