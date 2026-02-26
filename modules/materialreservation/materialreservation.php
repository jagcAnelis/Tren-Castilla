<?php
/**
 * Material reservation form (front office page)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class Materialreservation extends Module implements WidgetInterface
{
    /** Configuration keys */
    public const CONF_EMAIL_TO = 'MR_EMAIL_TO';
    public const CONF_RATE_SECONDS = 'MR_RATE_SECONDS';
    public const CONF_MIN_SECONDS = 'MR_MIN_SECONDS';

    /** Submit action */
    public const SUBMIT_NAME = 'mr_save_config';

    public function __construct()
    {
        $this->name = 'materialreservation';
        $this->tab = 'front_office_features';
        $this->version = '1.7.4';
        $this->author = 'Anelis';
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Material reservation form');
        $this->description = $this->l('Adds a secure public page with a material reservation form.');
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_,
        ];
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayMaterialReservation')
            && Configuration::updateValue(self::CONF_EMAIL_TO, (string) Configuration::get('PS_SHOP_EMAIL'))
            && Configuration::updateValue(self::CONF_RATE_SECONDS, 60)
            && Configuration::updateValue(self::CONF_MIN_SECONDS, 3);
    }

    public function uninstall()
    {
        return Configuration::deleteByName(self::CONF_EMAIL_TO)
            && Configuration::deleteByName(self::CONF_RATE_SECONDS)
            && Configuration::deleteByName(self::CONF_MIN_SECONDS)
            && parent::uninstall();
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
                $this->context->controller->errors[] = $this->l('Invalid destination email.');
            }

            if ($rateSeconds < 5 || $rateSeconds > 3600) {
                $this->context->controller->errors[] = $this->l('Rate limit must be between 5 and 3600 seconds.');
            }

            if ($minSeconds < 0 || $minSeconds > 60) {
                $this->context->controller->errors[] = $this->l('Minimum submit time must be between 0 and 60 seconds.');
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
                        'desc' => $this->l('Where to receive reservation requests.'),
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

    /**
     * Simple usage instructions block (Markdown text inside a panel).
     *
     * @return string
     */
    protected function renderUsageInstructions()
    {
        $md = [];
        $md[] = '# Reserva de material';
        $md[] = '';
        $md[] = '## 1. Instalación y activación';
        $md[] = '';
        $md[] = '- Instala y activa el módulo `materialreservation` desde la lista de módulos.';
        $md[] = '- Configura el **email de destino** donde se recibirán las solicitudes.';
        $md[] = '';
        $md[] = '## 2. Uso en páginas CMS';
        $md[] = '';
        $md[] = '### Opción A: Usar el hook en el contenido CMS';
        $md[] = '';
        $md[] = 'En el editor HTML de tu página CMS, inserta:';
        $md[] = '';
        $md[] = '```smarty';
        $md[] = '{hook h=\'displayMaterialReservation\'}';
        $md[] = '```';
        $md[] = '';
        $md[] = 'O usando el tag widget:';
        $md[] = '';
        $md[] = '```smarty';
        $md[] = '{widget name="materialreservation"}';
        $md[] = '```';
        $md[] = '';
        $md[] = '### Opción B: URL directa de la página';
        $md[] = '';
        $md[] = 'La página pública del formulario también está disponible en:';
        $md[] = '';
        $md[] = '  - `/index.php?fc=module&module=materialreservation&controller=reserve`';
        $md[] = '';
        $md[] = 'Puedes crear un enlace a esa URL desde cualquier página CMS.';
        $md[] = '';
        $md[] = '## 3. Campos del formulario';
        $md[] = '';
        $md[] = '- **Nombre**: campo de texto obligatorio.';
        $md[] = '- **Correo electrónico**: email de contacto, obligatorio.';
        $md[] = '- **Teléfono**: teléfono de contacto, obligatorio.';
        $md[] = '- **Material a reservar**: área de texto donde el cliente describe el material.';
        $md[] = '';
        $md[] = '## 4. Seguridad y anti‑bots';
        $md[] = '';
        $md[] = '- **Token temporal** almacenado en cookie, con caducidad.';
        $md[] = '- **Honeypot** (campo oculto) que los bots suelen rellenar y se bloquean.';
        $md[] = '- **Tiempo mínimo de rellenado** configurado en segundos.';
        $md[] = '- **Limitación de frecuencia** por IP y cookie (rate limit).';
        $md[] = '';
        $md[] = '## 5. Plantillas de correo';
        $md[] = '';
        $md[] = '- Las plantillas de email se encuentran en:';
        $md[] = '  - `modules/materialreservation/mails/es/material_reservation.{txt,html}`';
        $md[] = '  - `modules/materialreservation/mails/en/material_reservation.{txt,html}`';
        $md[] = '';
        $md[] = 'Puedes personalizar el texto de estos emails respetando las variables:';
        $md[] = '';
        $md[] = '- `{mr_name}`';
        $md[] = '- `{mr_email}`';
        $md[] = '- `{mr_phone}`';
        $md[] = '- `{mr_material}`';
        $md[] = '- `{shop_name}`';

        $mdText = implode("\n", $md);

        return '
            <div class="panel panel-info">
                <h3>
                    <i class="icon-book"></i> ' . $this->l('Usage instructions (Markdown)') . '
                    <span class="badge" style="background-color:#3c8dbc;margin-left:8px;">
                        ' . $this->l('Read‑only guide') . '
                    </span>
                </h3>
                <div class="alert alert-info" style="margin-bottom:15px;">
                    <i class="icon-lightbulb-o"></i>
                    ' . $this->l('Below you have a Markdown block with all the instructions to use this module. You can copy it and paste it in your documentation or a CMS page.') . '
                </div>
                <pre style="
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
                ">' . Tools::safeOutput($mdText) . '</pre>
                <p style="margin-top:8px;font-size:11px;color:#777;">
                    <i class="icon-copy"></i>
                    ' . $this->l('Tip: Select all (Ctrl/Cmd + A) inside the dark area and copy (Ctrl/Cmd + C) to reuse this Markdown.') . '
                </p>
            </div>
        ';
    }

    /**
     * Render widget for CMS pages
     * 
     * @param string|null $hookName
     * @param array $configuration
     * @return string
     */
    public function renderWidget($hookName = null, array $configuration = [])
    {
        if (!$this->active) {
            return '';
        }
        
        $this->smarty->assign($this->getWidgetVariables($hookName, $configuration));
        
        return $this->fetch('module:' . $this->name . '/views/templates/widget/reservation_form.tpl');
    }

    /**
     * Get widget variables
     * 
     * @param string|null $hookName
     * @param array $configuration
     * @return array
     */
    public function getWidgetVariables($hookName = null, array $configuration = [])
    {
        // Ensure token exists
        $cookieToken = 'mrReserveToken';
        $cookieTokenTTL = 'mrReserveTokenTTL';
        $cookieFormStart = 'mrReserveFormStart';
        
        $token = (string) ($this->context->cookie->{$cookieToken} ?? '');
        $ttl = (int) ($this->context->cookie->{$cookieTokenTTL} ?? 0);

        if (empty($token) || empty($ttl) || $ttl < time()) {
            $this->createNewToken();
            $token = (string) $this->context->cookie->{$cookieToken};
        }

        if (empty($this->context->cookie->{$cookieFormStart})) {
            $this->context->cookie->{$cookieFormStart} = time();
        }

        $notifications = [
            'messages' => [],
            'nw_error' => false,
        ];

        if (Tools::getValue('mr_success') === '1') {
            $notifications['messages'][] = $this->l('Request sent successfully.');
            $notifications['nw_error'] = false;
        }

        return [
            'token' => $token,
            'form_action' => $this->context->link->getModuleLink($this->name, 'reserve'),
            'search_url' => $this->context->link->getModuleLink($this->name, 'reserve', ['action' => 'searchProducts']),
            'id_module' => $this->id,
            'mr' => [
                'name' => Tools::safeOutput((string) Tools::getValue('mr_name', '')),
                'email' => Tools::safeOutput((string) Tools::getValue('mr_email', $this->context->customer->email ?? '')),
                'phone' => Tools::safeOutput((string) Tools::getValue('mr_phone', '')),
            ],
            'notifications' => $notifications,
            'mr_honeypot' => 'url',
        ];
    }

    /**
     * Create new security token
     * 
     * @return $this
     */
    protected function createNewToken()
    {
        $this->context->cookie->mrReserveToken = md5(uniqid('', true));
        $this->context->cookie->mrReserveTokenTTL = time() + 600;
        $this->context->cookie->mrReserveFormStart = time();
        return $this;
    }
}

