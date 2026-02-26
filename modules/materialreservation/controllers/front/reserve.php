<?php

class MaterialreservationReserveModuleFrontController extends ModuleFrontController
{
    /** cookie keys */
    private const COOKIE_TOKEN = 'mrReserveToken';
    private const COOKIE_TOKEN_TTL = 'mrReserveTokenTTL';
    private const COOKIE_FORM_START = 'mrReserveFormStart';
    private const COOKIE_LAST_SUBMIT = 'mrReserveLastSubmit';

    public function init()
    {
        parent::init();
        
        // Check if this is an AJAX request for product search
        if (Tools::getValue('action') === 'searchProducts' || Tools::getValue('ajax') == 1) {
            $this->ajax = true;
        }
    }

    public function postProcess()
    {
        // Check if this is an AJAX request for product search
        if (Tools::getValue('action') === 'searchProducts') {
            $this->ajaxProcessSearchProducts();
            return;
        }

        if (!Tools::isSubmit('submitMaterialReservation')) {
            return;
        }

        $this->processReservation();
    }

    public function initContent()
    {
        parent::initContent();

        $this->ensureToken();

        $notifications = [
            'messages' => [],
            'nw_error' => false,
        ];

        if (Tools::getValue('mr_success') === '1') {
            $notifications['messages'][] = $this->module->l('Request sent successfully.', 'reserve');
            $notifications['nw_error'] = false;
        } elseif (!empty($this->errors)) {
            $notifications['messages'] = $this->errors;
            $notifications['nw_error'] = true;
        }

        $this->context->smarty->assign([
            'mr' => [
                'name' => Tools::safeOutput((string) Tools::getValue('mr_name', '')),
                'email' => Tools::safeOutput((string) Tools::getValue('mr_email', $this->context->customer->email ?? '')),
                'phone' => Tools::safeOutput((string) Tools::getValue('mr_phone', '')),
                'token' => (string) $this->context->cookie->{self::COOKIE_TOKEN},
            ],
            'notifications' => $notifications,
            'search_url' => $this->context->link->getModuleLink($this->module->name, 'reserve', ['action' => 'searchProducts']),
            // honeypot field name used in tpl
            'mr_honeypot' => 'url',
        ]);

        $this->setTemplate('module:materialreservation/views/templates/front/reserve.tpl');
    }

    private function ensureToken(): void
    {
        $token = (string) ($this->context->cookie->{self::COOKIE_TOKEN} ?? '');
        $ttl = (int) ($this->context->cookie->{self::COOKIE_TOKEN_TTL} ?? 0);

        if (empty($token) || empty($ttl) || $ttl < time()) {
            $this->createNewToken();
        }

        if (empty($this->context->cookie->{self::COOKIE_FORM_START})) {
            $this->context->cookie->{self::COOKIE_FORM_START} = time();
        }
    }

    private function createNewToken(): void
    {
        $this->context->cookie->{self::COOKIE_TOKEN} = md5(uniqid('', true));
        $this->context->cookie->{self::COOKIE_TOKEN_TTL} = time() + 600;
        $this->context->cookie->{self::COOKIE_FORM_START} = time();
    }

    private function processReservation(): void
    {
        $this->ensureToken();

        $name = trim((string) Tools::getValue('mr_name', ''));
        $email = trim((string) Tools::getValue('mr_email', ''));
        $phone = trim((string) Tools::getValue('mr_phone', ''));
        $productIds = Tools::getValue('mr_products', []);
        $honeypot = (string) Tools::getValue('url', '');
        $clientToken = (string) Tools::getValue('token', '');
        $serverToken = (string) ($this->context->cookie->{self::COOKIE_TOKEN} ?? '');
        $serverTokenTTL = (int) ($this->context->cookie->{self::COOKIE_TOKEN_TTL} ?? 0);

        // Anti-bot: honeypot + token+TTL
        if ($honeypot !== '' || empty($serverToken) || $clientToken !== $serverToken || $serverTokenTTL < time()) {
            $this->errors[] = $this->module->l('An error occurred while sending the request, please try again.', 'reserve');
            $this->createNewToken();
            return;
        }

        // Anti-bot: minimum fill time
        $minSeconds = (int) Configuration::get(Materialreservation::CONF_MIN_SECONDS);
        $start = (int) ($this->context->cookie->{self::COOKIE_FORM_START} ?? 0);
        if ($minSeconds > 0 && $start > 0 && (time() - $start) < $minSeconds) {
            $this->errors[] = $this->module->l('Please wait a moment and try again.', 'reserve');
            $this->createNewToken();
            return;
        }

        // Rate limit per cookie + per IP (Cache)
        $rateSeconds = (int) Configuration::get(Materialreservation::CONF_RATE_SECONDS);
        if ($rateSeconds < 5) {
            $rateSeconds = 5;
        }

        $lastSubmit = (int) ($this->context->cookie->{self::COOKIE_LAST_SUBMIT} ?? 0);
        if ($lastSubmit > 0 && (time() - $lastSubmit) < $rateSeconds) {
            $this->errors[] = $this->module->l('Too many requests. Please try again later.', 'reserve');
            $this->createNewToken();
            return;
        }

        $ip = (string) Tools::getRemoteAddr();
        $cacheKey = 'mr_rate_' . md5($ip);
        if (Cache::isStored($cacheKey)) {
            $ipLast = (int) Cache::retrieve($cacheKey);
            if ($ipLast > 0 && (time() - $ipLast) < $rateSeconds) {
                $this->errors[] = $this->module->l('Too many requests. Please try again later.', 'reserve');
                $this->createNewToken();
                return;
            }
        }

        // Validate fields
        if ($name === '' || !Validate::isCleanHtml($name)) {
            $this->errors[] = $this->module->l('Invalid name.', 'reserve');
        }
        if ($email === '' || !Validate::isEmail($email)) {
            $this->errors[] = $this->module->l('Invalid email address.', 'reserve');
        }
        if ($phone === '' || !Validate::isPhoneNumber($phone)) {
            $this->errors[] = $this->module->l('Invalid phone number.', 'reserve');
        }
        
        // Validate products
        $products = [];
        if (!is_array($productIds) || empty($productIds)) {
            $this->errors[] = $this->module->l('Please select at least one product.', 'reserve');
        } else {
            foreach ($productIds as $idProduct) {
                $idProduct = (int) $idProduct;
                if ($idProduct > 0) {
                    $product = new Product($idProduct, false, (int) $this->context->language->id);
                    if (Validate::isLoadedObject($product)) {
                        $products[] = [
                            'id' => $idProduct,
                            'name' => $product->name,
                            'reference' => $product->reference ?: '-',
                        ];
                    }
                }
            }
            if (empty($products)) {
                $this->errors[] = $this->module->l('Please select at least one valid product.', 'reserve');
            }
        }

        if (!empty($this->errors)) {
            $this->createNewToken();
            return;
        }

        $emailTo = (string) Configuration::get(Materialreservation::CONF_EMAIL_TO);
        if (empty($emailTo) || !Validate::isEmail($emailTo)) {
            $emailTo = (string) Configuration::get('PS_SHOP_EMAIL');
        }

        // Build products list HTML
        $productsList = '<ul style="list-style: none; padding: 0;">';
        foreach ($products as $product) {
            $productsList .= '<li style="margin-bottom: 8px; padding: 8px; background: #f5f5f5; border-left: 3px solid #007bff;">';
            $productsList .= '<strong>' . Tools::htmlentitiesUTF8($product['name']) . '</strong><br />';
            $productsList .= '<span style="color: #666; font-size: 0.9em;">' . $this->module->l('Reference:', 'reserve') . ' ' . Tools::htmlentitiesUTF8($product['reference']) . '</span>';
            $productsList .= '</li>';
        }
        $productsList .= '</ul>';

        $vars = [
            '{mr_name}' => Tools::htmlentitiesUTF8($name),
            '{mr_email}' => Tools::htmlentitiesUTF8($email),
            '{mr_phone}' => Tools::htmlentitiesUTF8($phone),
            '{mr_products}' => $productsList,
            '{mr_products_count}' => count($products),
            '{shop_name}' => Tools::htmlentitiesUTF8((string) Configuration::get('PS_SHOP_NAME')),
        ];

        $sent = Mail::Send(
            (int) $this->context->language->id,
            'material_reservation',
            $this->module->l('Material reservation request', 'reserve'),
            $vars,
            $emailTo,
            null,
            null,
            null,
            null,
            null,
            (string) $this->module->getLocalPath() . 'mails/',
            false,
            (int) $this->context->shop->id,
            $email, // BCC al solicitante
            $email  // Reply-To
        );

        if (!$sent) {
            $this->errors[] = $this->module->l('An error occurred while sending the request, please try again later.', 'reserve');
            $this->createNewToken();
            return;
        }

        $this->context->cookie->{self::COOKIE_LAST_SUBMIT} = time();
        Cache::store($cacheKey, time());
        $this->createNewToken();

        // Mostrar popup de confirmación con la página de fondo y luego volver
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $cmsId = (int) Tools::getValue('cms_id', 0);

        if (!empty($referer) && strpos($referer, '/module/') === false) {
            $redirectUrl = $referer;
        } elseif ($cmsId > 0) {
            $redirectUrl = $this->context->link->getCMSLink($cmsId);
        } else {
            $redirectUrl = $this->context->link->getModuleLink($this->module->name, 'reserve');
        }

        $redirectUrlSafe = Tools::safeOutput($redirectUrl);

        $title = $this->module->l('Reservation request sent', 'reserve');
        $message = $this->module->l('Your reservation request has been sent successfully. We have also sent you a copy by email.', 'reserve');

        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html>
<html lang="' . htmlspecialchars($this->context->language->iso_code, ENT_QUOTES, 'UTF-8') . '">
<head>
    <meta charset="utf-8">
    <title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>
    <style>
        html, body { height:100%; }
        body { margin:0; padding:0; font-family: Arial, sans-serif; background: transparent; overflow:hidden; }
        .mr-bg {
            position:fixed; top:0; left:0; width:100%; height:100%;
            border:0; margin:0; padding:0; background:#fff;
        }
        .mr-overlay {
            position:fixed; top:0; left:0; right:0; bottom:0;
            display:flex; align-items:center; justify-content:center;
            background: transparent;
        }
        .mr-popup {
            background:#fff; border-radius:4px; padding:20px 24px; max-width:420px; width:90%;
            box-shadow:0 4px 12px rgba(0,0,0,0.3); text-align:center;
        }
        .mr-popup h1 { margin:0 0 10px; font-size:20px; }
        .mr-popup p { margin:0 0 16px; font-size:14px; }
        .mr-popup button {
            background:#2fb5d2; border:none; color:#fff; padding:8px 16px;
            border-radius:3px; cursor:pointer; font-size:14px;
        }
        .mr-popup button:hover { background:#2493ac; }
        .mr-popup .mr-secondary {
            margin-top:8px; font-size:12px; color:#666;
        }
    </style>
    <script>
        (function() {
            var redirectUrl = ' . json_encode($redirectUrlSafe) . ';
            function go() {
                window.location.href = redirectUrl;
            }
            window.addEventListener("DOMContentLoaded", function() {
                setTimeout(go, 30000);
                var btn = document.getElementById("mr-popup-close");
                if (btn) {
                    btn.addEventListener("click", function(e) {
                        e.preventDefault();
                        go();
                    });
                }
            });
        })();
    </script>
</head>
<body>
    <iframe class="mr-bg" src="' . htmlspecialchars($redirectUrlSafe, ENT_QUOTES, 'UTF-8') . '" title="background" loading="eager"></iframe>
    <div class="mr-overlay">
        <div class="mr-popup">
            <h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>
            <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            <button id="mr-popup-close">' . htmlspecialchars($this->module->l('Back to page', 'reserve'), ENT_QUOTES, 'UTF-8') . '</button>
            <div class="mr-secondary">' . htmlspecialchars($this->module->l('You will be redirected automatically in a few seconds.', 'reserve'), ENT_QUOTES, 'UTF-8') . '</div>
        </div>
    </div>
</body>
</html>';
        exit;
    }

    /**
     * AJAX: Search products by name or reference
     */
    public function ajaxProcessSearchProducts()
    {
        $query = trim((string) Tools::getValue('q', ''));
        
        if (empty($query) || Tools::strlen($query) < 2) {
            ob_end_clean();
            header('Content-Type: application/json');
            die(json_encode(['products' => []]));
        }

        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $limit = 20;

        $sql = 'SELECT DISTINCT p.`id_product`, pl.`name`, p.`reference`
                FROM `' . _DB_PREFIX_ . 'product` p
                ' . Shop::addSqlAssociation('product', 'p') . '
                LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl 
                    ON (pl.`id_product` = p.`id_product` 
                        AND pl.`id_lang` = ' . (int) $idLang . ' 
                        ' . Shop::addSqlRestrictionOnLang('pl') . ')
                WHERE (pl.`name` LIKE \'%' . pSQL($query) . '%\' 
                    OR p.`reference` LIKE \'%' . pSQL($query) . '%\')
                    AND p.`active` = 1
                    AND product_shop.`active` = 1
                ORDER BY pl.`name` ASC
                LIMIT ' . (int) $limit;

        $results = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
        $products = [];

        if ($results) {
            foreach ($results as $row) {
                $products[] = [
                    'id' => (int) $row['id_product'],
                    'name' => $row['name'],
                    'reference' => $row['reference'] ?: '-',
                ];
            }
        }

        ob_end_clean();
        header('Content-Type: application/json');
        die(json_encode(['products' => $products]));
    }
}

