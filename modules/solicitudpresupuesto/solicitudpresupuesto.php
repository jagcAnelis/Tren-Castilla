<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

require_once __DIR__ . '/src/SolicitudPresupuestoConfig.php';

class SolicitudPresupuesto extends Module implements WidgetInterface
{
    /** Configuration keys */
    public const CONF_EMAIL_TO = 'SP_EMAIL_RECEIVER';
    public const CONF_RATE_SECONDS = 'SP_RATE_SECONDS';
    public const CONF_MIN_SECONDS = 'SP_MIN_SECONDS';

    /** Submit action */
    public const SUBMIT_NAME = 'sp_save_config';

    public function __construct()
    {
        $this->name = 'solicitudpresupuesto';
        $this->tab = 'front_office_features';
        $this->version = '1.7.4';
        $this->author = 'Anelis Nettwork';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Solicitud de presupuesto');
        $this->description = $this->l('Formulario de solicitud de presupuesto en páginas CMS.');
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_,
        ];
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        if (
            !$this->registerHook('displayCMS') ||
            !$this->registerHook('displaySolicitudPresupuesto')
        ) {
            return false;
        }

        if (!\SolicitudPresupuestoConfig::install()) {
            return false;
        }

        return true;
    }

    public function uninstall()
    {
        if (!\SolicitudPresupuestoConfig::uninstall()) {
            return false;
        }

        if (!parent::uninstall()) {
            return false;
        }

        return true;
    }

    public function getContent()
    {
        $html = $this->renderForm();
        $html .= $this->renderUsageInstructions();

        if (Tools::isSubmit(self::SUBMIT_NAME)) {
            $emailTo = (string) Tools::getValue(self::CONF_EMAIL_TO, '');
            $rateSeconds = (int) Tools::getValue(self::CONF_RATE_SECONDS, 60);
            $minSeconds = (int) Tools::getValue(self::CONF_MIN_SECONDS, 3);

            if (empty($emailTo) || !Validate::isEmail($emailTo)) {
                $this->context->controller->errors[] = $this->l('El email de destino no es válido.');
            }

            if ($rateSeconds < 5 || $rateSeconds > 3600) {
                $this->context->controller->errors[] = $this->l('El límite de frecuencia debe estar entre 5 y 3600 segundos.');
            }

            if ($minSeconds < 0 || $minSeconds > 60) {
                $this->context->controller->errors[] = $this->l('El tiempo mínimo de rellenado debe estar entre 0 y 60 segundos.');
            }

            if (empty($this->context->controller->errors)) {
                Configuration::updateValue(self::CONF_EMAIL_TO, $emailTo);
                Configuration::updateValue(self::CONF_RATE_SECONDS, $rateSeconds);
                Configuration::updateValue(self::CONF_MIN_SECONDS, $minSeconds);

                Tools::redirectAdmin(
                    $this->context->link->getAdminLink('AdminModules')
                    . '&configure=' . $this->name
                    . '&conf=6'
                );
            }
        }

        return $html;
    }

    protected function renderForm()
    {
        $fieldsValue = [
            self::CONF_EMAIL_TO => Tools::getValue(self::CONF_EMAIL_TO, Configuration::get(self::CONF_EMAIL_TO)),
            self::CONF_RATE_SECONDS => Tools::getValue(self::CONF_RATE_SECONDS, (int) Configuration::get(self::CONF_RATE_SECONDS)),
            self::CONF_MIN_SECONDS => Tools::getValue(self::CONF_MIN_SECONDS, (int) Configuration::get(self::CONF_MIN_SECONDS)),
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->l('Destination email'),
                        'name' => self::CONF_EMAIL_TO,
                        'required' => true,
                        'desc' => $this->l('Where to receive budget request emails.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Rate limit (seconds)'),
                        'name' => self::CONF_RATE_SECONDS,
                        'required' => true,
                        'desc' => $this->l('Minimum time between submissions per IP/cookie.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Minimum fill time (seconds)'),
                        'name' => self::CONF_MIN_SECONDS,
                        'required' => true,
                        'desc' => $this->l('Bots usually submit instantly; block very fast submits.'),
                    ],
                ],
                'submit' => [
                    'name' => self::SUBMIT_NAME,
                    'title' => $this->l('Save'),
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->table = $this->table;
        $lang = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
        $helper->default_form_language = (int) $lang->id;
        $helper->submit_action = self::SUBMIT_NAME;
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $fieldsValue,
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    public function hookDisplayCMS($params)
    {
        $this->ensureToken();

        $cmsId = isset($params['cms']['id_cms']) ? (int) $params['cms']['id_cms'] : 0;
        $formAction = $this->context->link->getModuleLink($this->name, 'request');

        $this->context->smarty->assign([
            'sp_action' => $formAction,
            'sp_cms_id' => $cmsId,
            'sp_name' => Tools::getValue('sp_name'),
            'sp_email' => Tools::getValue('sp_email'),
            'sp_phone' => Tools::getValue('sp_phone'),
            'sp_reference' => Tools::getValue('sp_reference'),
            'sp_manufacturer' => Tools::getValue('sp_manufacturer'),
            'sp_scale' => Tools::getValue('sp_scale'),
            'sp_description' => Tools::getValue('sp_description'),
            'sp_token' => (string) ($this->context->cookie->spRequestToken ?? ''),
        ]);

        $templatePath = 'views/templates/hook/form.tpl';
        $templateFile = basename($templatePath);
        $resolvedPath = $this->getTemplatePath($templateFile);
        if ($resolvedPath === null) {
            $directPath = _PS_MODULE_DIR_ . $this->name . '/' . $templatePath;
            if (!file_exists($directPath) && (!defined('_PS_MODE_DEV_') || !_PS_MODE_DEV_)) {
                return '';
            }
        }

        $result = $this->display(__FILE__, $templatePath);
        if (is_string($result) && strpos($result, 'No template found') !== false) {
            return (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) ? $result : '';
        }
        return $result;
    }

    public function hookDisplaySolicitudPresupuesto($params)
    {
        $this->ensureToken();

        $cmsId = isset($params['cms']['id_cms']) ? (int) $params['cms']['id_cms'] : (int) Tools::getValue('id_cms', 0);
        $formAction = $this->context->link->getModuleLink($this->name, 'request');

        $this->context->smarty->assign([
            'sp_action' => $formAction,
            'sp_cms_id' => $cmsId,
            'sp_name' => Tools::getValue('sp_name'),
            'sp_email' => Tools::getValue('sp_email'),
            'sp_phone' => Tools::getValue('sp_phone'),
            'sp_reference' => Tools::getValue('sp_reference'),
            'sp_manufacturer' => Tools::getValue('sp_manufacturer'),
            'sp_scale' => Tools::getValue('sp_scale'),
            'sp_description' => Tools::getValue('sp_description'),
            'sp_token' => (string) ($this->context->cookie->spRequestToken ?? ''),
        ]);

        $templatePath = 'views/templates/hook/form.tpl';
        $templateFile = basename($templatePath);
        $resolvedPath = $this->getTemplatePath($templateFile);
        if ($resolvedPath === null) {
            $directPath = _PS_MODULE_DIR_ . $this->name . '/' . $templatePath;
            if (!file_exists($directPath) && (!defined('_PS_MODE_DEV_') || !_PS_MODE_DEV_)) {
                return '';
            }
        }

        $result = $this->display(__FILE__, $templatePath);
        if (is_string($result) && strpos($result, 'No template found') !== false) {
            return (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) ? $result : '';
        }
        return $result;
    }

    /**
     * WidgetInterface implementation
     * 
     * Permite usar el módulo en CMS con:
     *   {widget name="solicitudpresupuesto"}
     */
    public function renderWidget($hookName = null, array $configuration = [])
    {
        if (!$this->active) {
            return '';
        }

        // Reutilizamos la misma lógica que el hook personalizado
        return $this->hookDisplaySolicitudPresupuesto($configuration);
    }

    /**
     * WidgetInterface implementation (no necesitamos variables extra aquí
     * porque reutilizamos hookDisplaySolicitudPresupuesto)
     */
    public function getWidgetVariables($hookName = null, array $configuration = [])
    {
        return [];
    }

    /**
     * Bloque de instrucciones de uso (similar a materialreservation)
     *
     * @return string
     */
    protected function renderUsageInstructions()
    {
        $md = [];
        $md[] = '# Solicitud de presupuesto';
        $md[] = '';
        $md[] = '## 1. Instalación y activación';
        $md[] = '';
        $md[] = '- Instala y activa el módulo `solicitudpresupuesto` desde la lista de módulos.';
        $md[] = '- Configura el **email de recepción** donde se recibirán las solicitudes.';
        $md[] = '';
        $md[] = '## 2. Uso en páginas CMS';
        $md[] = '';
        $md[] = '### Opción A: usar el widget';
        $md[] = '';
        $md[] = 'En el editor de contenido de tu página CMS, inserta:';
        $md[] = '';
        $md[] = '```smarty';
        $md[] = '{widget name=\"solicitudpresupuesto\"}';
        $md[] = '```';
        $md[] = '';
        $md[] = '### Opción B: usar el hook';
        $md[] = '';
        $md[] = '```smarty';
        $md[] = '{hook h=\"displaySolicitudPresupuesto\"}';
        $md[] = '```';
        $md[] = '';
        $md[] = '## 3. Campos del formulario';
        $md[] = '';
        $md[] = '- **Nombre** (obligatorio).';
        $md[] = '- **Correo electrónico** (obligatorio).';
        $md[] = '- **Teléfono** (opcional).';
        $md[] = '- **Referencia, fabricante y escala** (opcionales).';
        $md[] = '- **Descripción del problema** (texto libre).';
        $md[] = '';
        $md[] = '## 4. Seguridad anti‑bots';
        $md[] = '';
        $md[] = '- Token temporal almacenado en cookie (`spRequestToken`) con caducidad.';
        $md[] = '- Campo *honeypot* oculto (`sp_url`) que los bots suelen rellenar.';
        $md[] = '- Tiempo mínimo de rellenado configurado en segundos (`SP_MIN_SECONDS`).';
        $md[] = '- Limitación de frecuencia por cookie e IP (`SP_RATE_SECONDS`).';
        $md[] = '';
        $md[] = 'Puedes ajustar estos valores desde la base de datos o ampliando la pantalla de configuración.';

        $mdText = implode("\n", $md);

        return '
            <div class=\"panel panel-info\">
                <h3>
                    <i class=\"icon-book\"></i> ' . $this->l('Instrucciones de uso') . '
                </h3>
                <div class=\"alert alert-info\" style=\"margin-bottom:15px;\">
                    <i class=\"icon-lightbulb-o\"></i>
                    ' . $this->l('A continuación tienes un bloque de texto en Markdown con las instrucciones para usar este módulo.') . '
                </div>
                <pre style=\"
                    max-height:420px;
                    overflow:auto;
                    background:#1e1e1e;
                    color:#dcdcdc;
                    padding:15px;
                    border-radius:4px;
                    border:1px solid #111;
                    font-family: Menlo, Monaco, Consolas, \'Courier New\', monospace;
                    font-size:12px;
                    line-height:1.5;
                \">' . Tools::safeOutput($mdText) . '</pre>
            </div>
        ';
    }

    /**
     * Inicializa y renueva el token/cookies de seguridad
     */
    protected function ensureToken(): void
    {
        $token = (string) ($this->context->cookie->spRequestToken ?? '');
        $ttl = (int) ($this->context->cookie->spRequestTokenTTL ?? 0);

        if (empty($token) || empty($ttl) || $ttl < time()) {
            $this->createNewToken();
        }

        if (empty($this->context->cookie->spRequestFormStart)) {
            $this->context->cookie->spRequestFormStart = time();
        }
    }

    /**
     * Crea un nuevo token de seguridad
     */
    protected function createNewToken(): void
    {
        $this->context->cookie->spRequestToken = md5(uniqid('', true));
        $this->context->cookie->spRequestTokenTTL = time() + 600;
        $this->context->cookie->spRequestFormStart = time();
    }
}

