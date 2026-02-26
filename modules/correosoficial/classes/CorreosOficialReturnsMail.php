<?php

require_once dirname(__FILE__) . '/../vendor/ecommerce_common_lib/SendEmail.inc.php';
require_once dirname(__FILE__) . '/../vendor/ecommerce_common_lib/CorreosOficialUtils.php';

class CorreosOficialReturnsMail
{
    private $label_pdfs = [];
	private $cn23_pdfs = [];

    public $module;
    protected $context;
    protected $idLang;
    protected $idShop;
    protected $shop_name;

    public function __construct()
    {
        $this->module  = Module::getInstanceByName('correosoficial');
        $this->context = Context::getContext();
        $this->idLang = (int) Context::getContext()->language->id;
        $this->idShop = (int) Context::getContext()->shop->id;
        $this->shop_name = Configuration::get('PS_SHOP_NAME');
    }

    public function sendEmail($payload) {
        $ps_order = new Order($payload['order_id']);

		if (!$ps_order || empty($payload['customer_email'])) {
			return false;
		}

        $this->prepareTempFolder();

		// Guardar etiquetas (puede ser una o varias)
		if (!empty($payload['label'])) {
			$labels = is_array($payload['label']) ? $payload['label'] : [$payload['label']];
			foreach ($labels as $label_base64) {
				$this->label_pdfs[] = $this->saveBase64Pdf($label_base64, 'label_');
			}
		}

        // Guardar CN23 (puede ser uno o varios)
        if (!empty($payload['cn23'])) {
            $cn23_list = is_array($payload['cn23']) ? $payload['cn23'] : [$payload['cn23']];
            foreach ($cn23_list as $cn23_base64) {
                $this->cn23_pdfs[] = $this->saveBase64Pdf($cn23_base64, 'cn23_');
            }
        }

        // Etiquetas adjuntas
        $attachments = [];
        foreach ($this->label_pdfs as $label) {
            $attachments[] = [
                'content' => file_get_contents($label),
                'name'    => uniqid('label_') . '.pdf',
                'mime'    => 'application/pdf',
            ];
        };

        // CN23 adjuntos
        foreach ($this->cn23_pdfs as $cn23) {
            $attachments[] = [
                'content' => file_get_contents($cn23),
                'name'    => uniqid('cn23_') . '.pdf',
                'mime'    => 'application/pdf',
            ];
        };

        $subject = $this->module->l('Return package information', 'correosoficialreturnsmail').
            " - ".$this->module->l('Order: ', 'correosoficialreturnsmail'). ' ' . $payload['order_id'];


        // Mandamos correo
        $result = Mail::Send(
            $this->idLang,
            'to_recipient', // nombre del archivo sin extensión
            $subject, // puede ser traducido con $this->l('...')
            $this->getEmailVars($payload), // array con las variables de la plantilla
            $payload['customer_email'],
            $this->shop_name,
            null, // from email (usa configuración por defecto si es null)
            null, // from name
            $attachments, // archivo adjunto
            null, // modo de envío (por defecto: mail, si usas SMTP está en configuración)
            _PS_MODULE_DIR_ . $this->module->name . '/mails/', // ruta a las plantillas
            false, // die si hay error
            $this->idShop
        );

        // Eliminar archivos temporales en la carpeta de caché
        $files = glob( _PS_CACHE_DIR_ . 'correos_oficial_pdftmp/' . '*'); // obtiene todos los archivos y carpetas

        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file); // elimina el archivo
            }
        }

        return $result;

    }

    private function prepareTempFolder() {
		$temp_folder = _PS_CACHE_DIR_ . 'correos_oficial_pdftmp';
		if (!file_exists($temp_folder)) {
			mkdir($temp_folder, 0755, true);
		}
	}

    private function saveBase64Pdf($base64, $prefix) {
        $temp_folder = _PS_CACHE_DIR_ . 'correos_oficial_pdftmp';
		$filepath = $temp_folder . '/' . uniqid($prefix, true) . '.pdf';
		file_put_contents($filepath, base64_decode($base64));
		return $filepath;
	}

    private function getEmailVars($payload) {
        
        $templateVars = [
            '{recipient_return_hello}' => $this->module->l('Hello', 'correosoficialreturnsmail'),
            '{recipient_return_thanks}' => $this->module->l('Thank you', 'correosoficialreturnsmail'),
            '{recipient_return_bye}' => $this->module->l('Sincerely', 'correosoficialreturnsmail'),
            '{recipient_return_footer}' => $this->shop_name,
            '{shop_name}' => $this->shop_name,
            '{sender_email}' => $payload['sender_email'],
            '{shipping_number}' => $payload['shipping_number'],
        ];

        if($payload['company'] == 'Correos'){

            $recipient_return_doc_cn23 = $this->module->l('CN23/CP71 Documentation', 'correosoficialreturnsmail');
            $recipient_return_text1    = $this->module->l('Attached is a label that you can print out and attach to the package. If you prefer, you can write down the package code', 'correosoficialreturnsmail');
            $recipient_return_text2    = $this->module->l('and provide it at your nearest post office or contact us to arrange collection. If in this email you receive the', 'correosoficialreturnsmail');
            $recipient_return_text3    = $this->module->l('must accompany the shipment printed and signed by you', 'correosoficialreturnsmail');

            $templateVars['{blockCorreos}'] = $recipient_return_text1 . " (<b>".$payload['shipping_number']."</b>) " .
                $recipient_return_text2 . " <b>".$recipient_return_doc_cn23."</b> " .
                $recipient_return_text3 . ".";

        }else{
            $templateVars['{blockCorreos}'] = "";
        }

        if($payload['company'] == 'CEX'){

            $recipient_return_pickup_date = $payload['pickup_date'];
            $recipient_return_pickup_time = $payload['sender_from_time'];
            $recipient_return_text1_cex  = $this->module->l('We would like to inform you that the', 'correosoficialreturnsmail');
            $recipient_return_text2_cex  = $this->module->l('from the', 'correosoficialreturnsmail');
            $recipient_return_text3_cex  = $this->module->l('Correos Express will proceed to carry out a collection requested by', 'correosoficialreturnsmail');
            $recipient_return_text4_cex  = $this->module->l('we kindly ask you, in order to avoid any unnecessary delays please have the shipment ready before the driver picks it up. Please find enclosed the label to be printed and attached to the package', 'correosoficialreturnsmail');
            $recipient_return_text5_cex  = $this->module->l('Once the shipment is made, you can track it using the following code:', 'correosoficialreturnsmail');
            $recipient_return_text6_cex  = $this->module->l('at', 'correosoficialreturnsmail');
            $recipient_return_text7_cex  = $this->module->l('Track your shipping - correosexpress.com', 'correosoficialreturnsmail');

            $recipient_return_recommendations   = $this->module->l('RECOMMENDATIONS', 'correosoficialreturnsmail');
            $recipient_return_recommendation_info = $this->module->l('In order to ensure that the service is performed correctly and that your shipments are not delayed, we recommend that you', 'correosoficialreturnsmail');
            $recipient_return_recommendation1   = $this->module->l('Have prepared any documentation accompanying the goods', 'correosoficialreturnsmail');
            $recipient_return_recommendation2   = $this->module->l('The goods must be perfectly closed and sealed before the indicated collection time', 'correosoficialreturnsmail');
            $recipient_return_recommendation3   = $this->module->l('On the outside of the box, in a visible place, attach the label included in this mailing', 'correosoficialreturnsmail');

            $templateVars['{blockCEX}'] = $recipient_return_text1_cex . 
                                          " <b>" . $recipient_return_pickup_date . "</b> " . 
                                          $recipient_return_text2_cex . " " .
                                          $recipient_return_pickup_time . "H " .
                                          $recipient_return_text3_cex .
                                          " <b>" . $this->shop_name . "</b> " .
                                          $recipient_return_text4_cex . 
                                          "<br /><br />" .
                                          $recipient_return_text5_cex . " " .
                                          $recipient_return_text6_cex .
                                          '<a href="https://s.correosexpress.com/">' . $recipient_return_text7_cex . '</a>' . 
                                          "<br /><br />" .
                                          "<b>" . $payload['shipping_number'] . "</b> " . 
                                          "<br /><br />" .
                                          "<u>" . $recipient_return_recommendations . "</u> " .
                                          $recipient_return_recommendation_info . 
                                          "<br /><br />" .
                                          "<li>" . $recipient_return_recommendation1 . "</li>" . 
                                          "<br />" .
                                          "<li>" . $recipient_return_recommendation2 . "</li>" . 
                                          "<br />" .
                                          "<li>" . $recipient_return_recommendation3 . "</li>";

        }else{
            $templateVars['{blockCEX}'] = "";
        }

        return $templateVars;
    }

}
