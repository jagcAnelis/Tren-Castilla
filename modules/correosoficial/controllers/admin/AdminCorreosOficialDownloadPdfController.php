<?php

class AdminCorreosOficialDownloadPdfController extends ModuleAdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->bootstrap = true;
        $this->ajax = true;
        $this->display_header = false;
        $this->display_footer = false;
        $this->display = 'json';
    }

    public function postProcess()
    {
        // Sanitizar nombre
        $filename = basename(Tools::getValue('filename'), '.pdf');
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename) . '.pdf';

        // Ruta segura
        $filepath = _PS_MODULE_DIR_ . 'correosoficial/pdftmp/' . $filename;

        $pdfContent = Tools::file_get_contents($filepath);

        if(!$pdfContent) {
            header('HTTP/1.1 500 Internal Server Error');
            echo 'Error retrieving PDF content.';
            exit;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfContent));
        echo $pdfContent;
        exit;

    }
}