<?php

class AdminMrwCarrierGenerateLabelController extends ModuleAdminController
{

    // you can use symfony DI to inject services
    public function __construct()
    {
        parent::__construct();

        $numbers = $_REQUEST['number'];
        $order_id = $_REQUEST['order_id'];
        
        $context = new MrwCarrier();

        $numbers = preg_replace('/[^0-9A-Z]/', '', $numbers);
        
        if ($context->isNationalShipping($order_id)) {
            $this->generateLabel($numbers, $context);
        } else {
            $this->generateLabelInt($numbers, $context);
        }
    }
    
    public function generateLabel($numbers, $context)
    {
        //Descargar etiqueta
        $filename = $numbers .'.pdf';
        $filepath = _PS_MODULE_DIR_ . 'mrwcarrier/' . $filename;
        $pdfFile = $context->getPDF64National($numbers);

        $context->generateLabelsPDF ($filepath, $pdfFile);
        $context->downloadLabels($filename, $filepath);
        $context->deleteLabelsFile($filepath);

    }

    public function generateLabelInt($numbers, $context)
    {
        //Descargar etiqueta
        $filename = $numbers .'.pdf';
        $filepath = _PS_MODULE_DIR_ . 'mrwcarrier' . $filename;
        $pdfFile = $context->getPDF64International($numbers);

        $context->generateLabelsPDF ($filepath, $pdfFile);
        $context->downloadLabels($filename, $filepath);
        $context->deleteLabelsFile($filepath);
        
    }
}