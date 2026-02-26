<?php

class AdminMrwCarrierController extends ModuleAdminController
{

  public function __construct()
  {
    // Set variables
    //Is not working when list count <=1
    $this->name = 'mrwcarrier';

    $id_shop = 0;
    $shopContext = Shop::getContext();

    if (Context::getContext()->shop && Context::getContext()->shop->id) {
      $id_shop = (int) Context::getContext()->shop->id;
    } elseif (Shop::CONTEXT_SHOP == $shopContext || Shop::CONTEXT_GROUP == $shopContext) {
      $contextShopId = (int) Shop::getContextShopID(true);
      if ($contextShopId) {
        $id_shop = $contextShopId;
      }
    } elseif (!Shop::isFeatureActive()) {
      $id_shop = (int) Configuration::get('PS_SHOP_DEFAULT');
    }

    $this->table = 'order';

    $this->className = 'MrwCarrier';

    $this->page_header_toolbar_title = "Descarga masiva de etiquetas para MRW";
    
    $this->_select = 'm.send_num_mrw, s.name as nameS, c.name as nameC';
    $this->_join = 'LEFT JOIN `' . _DB_PREFIX_ . 'carrier` c ON a.`id_carrier` = c.`id_carrier` LEFT JOIN `' . _DB_PREFIX_ . 'mrwcarrier_mrw` m ON a.`id_order` = m.`order_id` LEFT JOIN `' . _DB_PREFIX_ . 'order_state_lang` AS s ON a.current_state = s.id_order_state AND a.id_lang = s.id_lang';

    $this->_where = '';
    if ($id_shop) {
      $this->_where .= ' AND a.id_shop=' . (int) $id_shop;
    }
    $this->_where .= ' AND (a.date_add >= DATE_SUB(NOW(), INTERVAL 30 DAY))';

    list($contextGroupId, $contextShopIdForConfig) = $this->resolveConfigContext($id_shop);

    $mrwCarrierRefsRaw = Configuration::get('MRWCARRIER_CARRIER_ID_MRW', null, $contextGroupId, $contextShopIdForConfig);
    if ($mrwCarrierRefsRaw === false || $mrwCarrierRefsRaw === null || $mrwCarrierRefsRaw === '') {
      $mrwCarrierRefsRaw = Configuration::get('MRWCARRIER_CARRIER_ID_MRW');
    }
    $mrwCarrierRefs = [];
    if (!empty($mrwCarrierRefsRaw)) {
      foreach (explode(',', $mrwCarrierRefsRaw) as $ref) {
        $ref = (int) trim($ref);
        if ($ref > 0) {
          $mrwCarrierRefs[] = $ref;
        }
      }
    }

    $carrierClauses = [];
    $hasCarrierReferenceColumn = $this->hasOrderCarrierReferenceColumn();
    if (!empty($mrwCarrierRefs)) {
      $referenceFilters = array();
      if ($hasCarrierReferenceColumn) {
        $referenceFilters[] = 'a.id_carrier_reference IN (' . implode(',', $mrwCarrierRefs) . ')';
      }
      $referenceFilters[] = 'c.id_reference IN (' . implode(',', $mrwCarrierRefs) . ')';
      $referenceFilters[] = 'c.name LIKE "%MRW%"';
      $carrierClauses[] = '(' . implode(' OR ', $referenceFilters) . ')';
    }

    if (!empty($carrierClauses)) {
      $this->_where .= ' AND (' . implode(' OR ', $carrierClauses) . ')';
    } else {
      $this->_where .= ' AND c.name LIKE "%MRW%"';
    }
    $this->_orderBy = 'id_order';
    $this->_orderWay = 'desc';
    $this->_defaultOrderBy = 'id_order';
    $this->_filterHaving;

    //var_dump($this);

    $this->list_no_link = true;

    $this->fields_list = array(
      'id_order' => array('title' => $this->l('Id order'), 'width' => 20),
      'reference' => array('title' => $this->l('Referencia'), 'width' => 140),
      'date_add' => array('title' => $this->l('Fecha'), 'width' => 140, 'type' => 'date'),
      'nameC' => array('title' => $this->l('Carrier name'), 'width' => 140,  'filter_key' => 'c!name'),
      'nameS' => array('title' => $this->l('Status'), 'width' => 140, 'filter_key' => 's!name',),
      //'s.name' => array('title' => $this->l('Status'), 'width' => 140, 'search' => false),
      'send_num_mrw' => array('title' => $this->l('Número de envío'), 'width' => 140, 'callback' => 'printLabelLink')
    );

    $this->addRowAction('view');

    $this->force_show_bulk_actions = true;

    $this->bulk_actions = array(
      'generateLabels' => array('text' => $this->l('Generar etiquetas'), 'confirm' => $this->l('Generar etiquetas de los elementos seleccionados? (En caso de que la etiqueta ya haya sido generada no se generará una nueva')),
      'downloadLabels' => array('text' => $this->l('Descargar etiquetas'), 'confirm' => $this->l('Descargar etiquetas de los elementos seleccionados? (En caso de no haberse generado la etiqueta se generará antes de descargarse)'))
    );

    // Enable bootstrap
    $this->bootstrap = true;

    //return Tools::dieObject($this);

    // Call of the parent constructor method
    parent::__construct();
  }

  //Don't show toolbar buttons
  public function initToolbar()
  {
    parent::initToolbar();
    unset($this->toolbar_btn['new']);
  }

  //Go to order id page. rewrites displayViewLink function
  public function displayViewLink($token = null, $id, $name = null)
  {
    $link = $this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => $id, 'vieworder' => 1]);
    return '<a href="' . $link . '" class="btn btn-default"><i class="icon-search-plus"></i> Ver pedido</a>';
  }

  //Download label. mrw_num_send callback
  public function printLabelLink($value, $row)
  {
    $link = $this->context->link->getAdminLink('AdminMrwCarrierGenerateLabel') . '&number=' . $value . '&order_id=' . $row['id_order'];
    
    //if (file_exists(_PS_ROOT_DIR_ . "/download/ticket_mrw/" . $value . ".pdf")){
    return '<a href="' . $link . '" target="_blank">' . $value . ' </a>';
    //}else return '<p>' . $value . '</p>';
  }

  protected function processBulkgenerateLabels()
  {
    //Variable instantiation
    $context = new MrwCarrier();
    $tn_array = [];
    $msg = [];
    $tracking_numbers = [];

    if (empty($this->boxes)) {
      return Tools::dieObject("Debe seleccionar al menos un envío");
    } else {

      foreach ($this->boxes as $order_id) {

        //If the label already exists
        if (!$context->getPedidoMRW($order_id)) {

          $id_order_state_send = Configuration::get($context->rename . 'BEFORE_SENDING_MRW');
          $id_order_stateOK = Configuration::get($context->rename . 'AFTER_SENDING_MRW');

          if ($context->isNationalShipping($order_id)) {
            //Send request to webservice
            $context->sendCarrierMRW($order_id, false);

            if ($context->getEtiquetaEnvio($this->getTrackingNumber($order_id), $order_id, '1')) {
              $context->setNeworderstate($order_id, $id_order_stateOK);
            }
          } else {
            //Send request to webservice
            $context->sendCarrierMRWInt($order_id, false);

            if ($context->getEtiquetaEnvioInt($this->getTrackingNumber($order_id), $order_id, '1')) {
              $context->setNeworderstate($order_id, $id_order_stateOK);
            }
          }
        }
      }
    }
  }

  protected function processBulkdownloadLabels()
  {

    //Variable instantiation
    $context = new MrwCarrier();
    $tn_array = [];
    $msg = [];
    $tracking_numbers = [];
    $tracking_numbers_int = [];

    if (empty($this->boxes)) {
      return Tools::dieObject("Debe seleccionar al menos un envío");
    } else {

      foreach ($this->boxes as $order_id) {

        //If the label already exists
        if ($context->getPedidoMRW($order_id)) {

          //Generate label in download/ticket_mrw

          $mrw_tracking_number = $this->getTrackingNumber($order_id);

          $msg[] = "El número de envío del pedido " . $order_id . " es " . $mrw_tracking_number;

          //If the label doesn't exists
        } else {

          $id_order_state_send = Configuration::get($context->rename . 'BEFORE_SENDING_MRW');
          $id_order_stateOK = Configuration::get($context->rename . 'AFTER_SENDING_MRW');

          if ($context->isNationalShipping($order_id)) {
            //Send request to webservice
            $context->sendCarrierMRW($order_id, false);

            //If there is label ok (Generate label in download/ticket_mrw), change order state
            if ($context->getEtiquetaEnvio($this->getTrackingNumber($order_id), $order_id, '1')) {
              $context->setNeworderstate($order_id, $id_order_stateOK);
            }
          } else {
            //Send request to webservice
            $context->sendCarrierMRWInt($order_id, false);

            //If there is label ok (Generate label in download/ticket_mrw), change order state
            if ($context->getEtiquetaEnvioInt($this->getTrackingNumber($order_id), $order_id, '1')) {
              $context->setNeworderstate($order_id, $id_order_stateOK);
            }
          }
        }
      }

      //For each id_order check if exists mrw_send_num and call getEnvios Web service.
      foreach ($this->boxes as $key => $order_id) {
        if ($context->isNationalShipping($order_id)) {
          $tracking_numbers[] = $this->getTrackingNumber($order_id);
        } else {
          $tracking_numbers_int[] = $this->getTrackingNumber($order_id);
        }
      }

      //National labels
      if (!empty($tracking_numbers)) {
        $tracking_numbers = implode(',', $tracking_numbers);
        $data64Nac = $context->getPDF64National($tracking_numbers);
        $filenameNac = 'MRWNacLabels.pdf';
        $filepathNac = _PS_MODULE_DIR_ . $this->name . '/' . $filenameNac;
      }
      

      //International labels
      if (!empty($tracking_numbers_int)) {
        $tracking_numbers_int = implode(',', $tracking_numbers_int);
        $filenameInt = 'MRWIntLabels.pdf';
        $filepathInt = _PS_MODULE_DIR_ . $this->name . '/' . $filenameInt;
        $data64Int = $context->getPDF64International($tracking_numbers_int);
      }
      
      //Zip file
      $filenameZIP = 'MRWLabels.zip';
      $filepathZIP = _PS_MODULE_DIR_ . $this->name . '/' . $filenameZIP;
      

      if (!empty($tracking_numbers) && $data64Nac) {
        $context->generateLabelsPDF($filepathNac, $data64Nac);
      } 
      if (!empty($tracking_numbers_int) && $data64Int) {
        $context->generateLabelsPDF($filepathInt, $data64Int);
      } 

    }

      //Descarga de etiquetas.
      if (!empty($tracking_numbers) && !empty($tracking_numbers_int)) {
        $context->generateLabelsZIP($filepathZIP, $filenameZIP, $filepathNac, $filepathInt);
        $context->downloadLabels($filenameZIP, $filepathZIP);
        $context->deleteLabelsFile($filepathNac);
        $context->deleteLabelsFile($filepathInt);
        $context->deleteLabelsFile($filepathZIP);
      } else if (!empty($tracking_numbers) && empty($tracking_numbers_int)) {
        $context->downloadLabels($filenameNac, $filepathNac);
        $context->deleteLabelsFile($filepathNac);
      } else if (empty($tracking_numbers) && !empty($tracking_numbers_int)) {
        $context->downloadLabels($filenameInt, $filepathInt);
        $context->deleteLabelsFile($filepathInt);
      } 

      //$link = $this->context->link->getAdminLink('AdminMrwCarrier');      
      //Tools::redirect($link);
  }

  protected function getTrackingNumber($order_id)
  {

    $sql_mrw_carrier =
      'SELECT * FROM `' . _DB_PREFIX_ . $this->name . '_mrw`
                 where order_id = ' . $order_id;

    if ($order_id != '') {
      $row = Db::getInstance()->getRow($sql_mrw_carrier);
    }

    if ($row['send_num_mrw'] == NULL || $row['send_num_mrw'] == '') {
      return null;
    } else return $row['send_num_mrw'];
  }

    protected function getRow($order_id)
  {

    $sql_mrw_carrier =
      'SELECT * FROM `' . _DB_PREFIX_ . $this->name . '_mrw`
                 where order_id = ' . $order_id;

    if ($order_id != '') {
      $row = Db::getInstance()->getRow($sql_mrw_carrier);
    }
    if ($row) {
      return $row;
    } else return null;
  }

  protected function getLabels($tracking_numbers)
  {

    $context = new MrwCarrier();

    $defultSubscriber = $context->getDefaultSubscriber(1);


    //PHP5 soap instance
    try {
      if ($defultSubscriber["environment"] == "mrw_pre") {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
          $clientMRW = new SoapClient('https://sagec-test.mrw.es/MRWEnvio.asmx?WSDL');
        } else {
          $clientMRW = new SoapClient('https://sagec-test.mrw.es/MRWEnvio.asmx?WSDL');
        }
      } else {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
          $clientMRW = new SoapClient('https://sagec.mrw.es/MRWEnvio.asmx?WSDL');
        } else {
          $clientMRW = new SoapClient('https://sagec.mrw.es/MRWEnvio.asmx?WSDL');
        }
      }
    } catch (SoapFault $e) {
      printf("Error creating soap client: %s<br />\n", $e->__toString());
      return false;
    }

    ## CABECERAS E IDENTIFICACION ##

    // Config data
    $headers = array(
      'CodigoFranquicia' => $defultSubscriber["agency"], //Obligatorio
      'CodigoAbonado' => $defultSubscriber["subscriber"], //Obligatorio
      'CodigoDepartamento' => $defultSubscriber["department"], //Opcional - Se puede omitir si no se han creado departamentos en sistemas de MRW.
      'UserName' => $defultSubscriber["user"], //Obligatorio
      'Password' => $defultSubscriber["password"] //Obligatorio
    );

    $msg2[] = "getLabels:-> Cargamos headers";

    ## PARAMETROS DEL ENVIO ##

    $params = array(
      'request' => array(
        'NumeroEnvio' => $tracking_numbers,
        'SeparadorNumerosEnvio' => ',',
        'FechaInicioEnvio' => '',
        'FechaFinEnvio' => '',
        'TipoEtiquetaEnvio' => '0',
        'ReportTopMargin' => '1100',
        'ReportLeftMargin' => '650',
      ),
    );

    $msg2[] = "getLabels:-> Cargamos parámetros";

    // Loading headers
    $header = new SoapHeader('http://www.mrw.es/', 'AuthInfo', $headers);
    $clientMRW->__setSoapHeaders($header);

    //$filename = date("d-m-Y-His") . '.pdf';

    try {
      $responseCode = $clientMRW->EtiquetaEnvio($params);
    } catch (SoapFault $exception) {
      return false;
    }

    if ($responseCode->GetEtiquetaEnvioResult->Estado == 0) {
      return false;
    }

    unset($clientMRW);

    return $responseCode->GetEtiquetaEnvioResult->EtiquetaFile;
  }

  protected function getLabelsInt($tracking_numbers)
  {

    $context = new MrwCarrier();

    $defultSubscriber = $context->getDefaultSubscriber(1);


    //PHP5 soap instance
    try {
      if ($defultSubscriber["environment"] == "mrw_pre") {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
          $clientMRW = new SoapClient('https://sagec-test.mrw.es/MRWEnvio.asmx?WSDL');
        } else {
          $clientMRW = new SoapClient('https://sagec-test.mrw.es/MRWEnvio.asmx?WSDL');
        }
      } else {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
          $clientMRW = new SoapClient('https://sagec.mrw.es/MRWEnvio.asmx?WSDL');
        } else {
          $clientMRW = new SoapClient('https://sagec.mrw.es/MRWEnvio.asmx?WSDL');
        }
      }
    } catch (SoapFault $e) {
      printf("Error creating soap client: %s<br />\n", $e->__toString());
      return false;
    }

    ## CABECERAS E IDENTIFICACION ##

    // Config data
    $headers = array(
      'CodigoFranquicia' => $defultSubscriber["agency"], //Obligatorio
      'CodigoAbonado' => $defultSubscriber["subscriber"], //Obligatorio
      'CodigoDepartamento' => $defultSubscriber["department"], //Opcional - Se puede omitir si no se han creado departamentos en sistemas de MRW.
      'UserName' => $defultSubscriber["user"], //Obligatorio
      'Password' => $defultSubscriber["password"] //Obligatorio
    );

    $msg2[] = "getLabels:-> Cargamos headers";

    ## PARAMETROS DEL ENVIO ##

    $params = array(
      'request' => array(
        'NumeroEnvio' => $tracking_numbers,
        'SeparadorNumerosEnvio' => ',',
        'FechaInicioEnvio' => '',
        'FechaFinEnvio' => '',
        'TipoEtiquetaEnvio' => '0',
        'ReportTopMargin' => '20',
        'ReportLeftMargin' => '20',
      ),
    );

    $msg2[] = "getLabels:-> Cargamos parámetros";

    // Loading headers
    $header = new SoapHeader('http://www.mrw.es/', 'AuthInfo', $headers);
    $clientMRW->__setSoapHeaders($header);

    //$filename = date("d-m-Y-His") . '.pdf';
    //$path = _PS_DOWNLOAD_DIR_ . 'ticket_mrw/';

    try {
      $responseCode = $clientMRW->EtiquetaEnvioInternacional($params);
    } catch (SoapFault $exception) {
      return false;
    }

    if ($responseCode->GetEtiquetaEnvioInternacionalResult->Estado == 0) {
      return false;
    }

    unset($clientMRW);

    return $responseCode->GetEtiquetaEnvioInternacionalResult->EtiquetaFile;
  }

  protected function resolveConfigContext($id_shop)
  {
    if ($id_shop) {
      $shop = new Shop($id_shop);
      if (Validate::isLoadedObject($shop)) {
        return array($shop->id_shop_group, $shop->id);
      }
    }

    $contextShopId = (int) Shop::getContextShopID(true);
    if ($contextShopId) {
      $shop = new Shop($contextShopId);
      if (Validate::isLoadedObject($shop)) {
        return array($shop->id_shop_group, $shop->id);
      }
    }

    $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT');
    if ($defaultShopId) {
      $shop = new Shop($defaultShopId);
      if (Validate::isLoadedObject($shop)) {
        return array($shop->id_shop_group, $shop->id);
      }
    }

    return array(null, null);
  }

  protected function hasOrderCarrierReferenceColumn()
  {
    static $hasColumn = null;
    if ($hasColumn === null) {
      $sql = 'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = "' . _DB_PREFIX_ . 'orders" AND COLUMN_NAME = "id_carrier_reference" AND TABLE_SCHEMA = "' . _DB_NAME_ . '"';
      $hasColumn = (bool) Db::getInstance()->getValue($sql);
    }
    return $hasColumn;
  }

  //bug correction for 1.7 version. Override of function l.
  protected function l($string, $class = null, $addslashes = false, $htmlentities = true)
  {
    if (_PS_VERSION_ >= '1.7') {
      return Context::getContext()->getTranslator()->trans($string);
    } else {
      return parent::l($string, $class, $addslashes, $htmlentities);
    }
  }

  

  
}
