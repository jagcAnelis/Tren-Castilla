<?php

use CorreosOficial\Models\CorreosOficialCarrierProduct;
use CorreosOficial\Models\CorreosOficialProduct;
use CorreosOficial\Models\CorreosOficialProductShop;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__).'/../../vendor/ecommerce_common_lib/DetectPlatform.php';
require_once dirname(__FILE__).'/../../vendor/ecommerce_common_lib/config.inc.php';
require_once dirname(__FILE__).'/../../vendor/ecommerce_common_lib/Dao/CorreosOficialProductsDao.php';	
require_once dirname(__FILE__).'/../../vendor/ecommerce_common_lib/Dao/CorreosOficialDAO.php';
require_once dirname(__FILE__).'/../../vendor/ecommerce_common_lib/functions.php';

require_once dirname(__FILE__).'/../../classes/CorreosOficialCarrier.php';

class AdminCorreosOficialProductsProcessController extends ModuleAdminController
{
    /**
     * @var module
     */
    public $module;
    
    private $info1;
    private $info2;
    private $info3;
    private $info4;

    public function __construct()
    {
        parent::__construct();
        $this->info1=$this->l('Products created as carriers in your shop');
        $this->info3=$this->l('Products created as carriers in your shop. You have selected products that were already in your store. Have been activated');
        $this->info2=$this->l('You have selected products that were already in your store. Have been activated');
        $this->info4=$this->l('There aren\'t active products as carriers in your shop.');

        // Obtenemos un objetoDao
        // $this->dao = new CorreosOficialProductsDao();

        parent::__construct(); 

        switch (Tools::getValue('action')) {
            case 'CorreosProductsForm':
                $this->updateProducts();
                break;
            case 'getActiveProducts':
                $this->getActiveProducts();
                break;
            default:
                throw new Exception('ERROR CORREOS OFICIAL 14502: No se ha indicado un "action" para el formulario.');
        }

    }

    public function updateProducts(){
        
        $products = Tools::getValue('products');
        $return   = array();
		
        // Resetea la tabla productos poniendo a 0 el active de ese id_shop
        CorreosOficialProduct::resetProducts($this->context->shop->id);

        if ($products){

            // Reseteamos los carriers de correos en ps_carrier a active 0
            CorreosOficialCarrier::resetCarriers($this->context->shop->id);

            $existing_products = 0;
            $added_product     = 0;

            foreach ($products as $id_product => $active){
                
                // insertamos/actualizamos los carriers en correos_oficial_products_shop con active = 1
                if($productShop = (new CorreosOficialProductShop())->getByProductAndShop($id_product, $this->context->shop->id)){
                    $productShop->set_active(1);
                    $productShop->set_id_shop($this->context->shop->id);
                    $productShop->update();
                }else{
                    $productShop = new CorreosOficialProductShop();
                    $productShop->set_id_product($id_product);
                    $productShop->set_active(1);
                    $productShop->set_id_shop($this->context->shop->id);
                    $productShop->add();
                }

                $product = new CorreosOficialProduct($id_product);
                $co_carrier = new CorreosOficialCarrier();
                
                // con carrierExist ponemos en ps_carrier active = 1 en caso de que exista
                if (!$co_carrier->carrierExists($product->get_name())){
                    
                    // Si no existe lo añadimos a ps_carrier
                    $ps_carrier = $co_carrier->addCarrier($product);

                    // Añadimos el carrier en la table correos_oficial_carriers_products
                    $carrier_product = new CorreosOficialCarrierProduct();
                    $carrier_product->set_id_carrier($ps_carrier->id);
                    $carrier_product->set_id_product($id_product);
                    $carrier_product->set_id_zone(0); // 0 para todas las zonas
                    $carrier_product->set_id_shop($this->context->shop->id);
                    $carrier_product->add();

                    $added_product++;
                }
                else {
                    $id_carrier = $co_carrier->getCarrierID($product->get_name());

                    // Añadimos el id_carrier en la table correos_oficial_products (Single Shop)
                    $co_carrier->updateProductCorreosOficial($id_carrier[0]['id_carrier'], $id_product);

                    // Actualizamos el carrier en la table correos_oficial_carriers_products
                    $carrier_product = (new CorreosOficialCarrierProduct())->getByCarrierAndShop($id_carrier[0]['id_carrier'], $this->context->shop->id);

                    if (!$carrier_product) {
                        // No existe, lo creamos
                        $carrier_product = new CorreosOficialCarrierProduct();
                        $carrier_product->set_id_carrier($id_carrier[0]['id_carrier']);
                        $carrier_product->set_id_product($id_product);
                        $carrier_product->set_id_zone(0); // 0 para todas las zonas
                        $carrier_product->set_id_shop($this->context->shop->id); // si necesitas definirlo
                        $carrier_product->add();
                    } else {
                        // Ya existe, actualizamos
                        $carrier_product->set_id_carrier($id_carrier[0]['id_carrier']);
                        $carrier_product->set_id_product($id_product);
                        $carrier_product->update();
                    }

                    $existing_products++;
                }

                // para multitienda actualizamos la db ps_carrier_shop
                if (Configuration::get('PS_MULTISHOP_FEATURE_ACTIVE')) {
                    $id_carrier = $co_carrier->getCarrierID($product->get_name());
                    $co_carrier->updateCarrierShop($id_carrier[0]['id_carrier'], $this->context->shop->id);
                }

            }


            // Products created as carriers in your shop');
            if ($existing_products==0){
                $return['info']='INFO 14503';
                $return['desc']=$this->info1;
            }
            // You have selected products that were already in your store.
            // Have been activated
            else if ($existing_products>0 && $added_product==0){
                $return['info']='INFO 14506';
                $return['desc']=$this->info2;
            }
            // Products created as carriers in your shop.
            // You have selected products that were already in your store.
            // Have been activated
            else {
                $return['info']='INFO 14504';
                $return['desc']=$this->info3;
            }
            die(json_encode($return));
       }
       // There aren\'t active products as carriers in your shop.
       else {
            CorreosOficialCarrier::resetCarriers($this->context->shop->id);
            $return['info']='INFO 14505';
            $return['desc']=$this->info4;
            die(json_encode($return));
       }
    }

    public function getActiveProducts()
    {
        $products = (new CorreosOficialProduct())->getActiveProducts($this->context->shop->id);
        die(json_encode($products));
    }

}
