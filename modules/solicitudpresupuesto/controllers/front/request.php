<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class SolicitudpresupuestoRequestModuleFrontController extends ModuleFrontController
{
    /** cookie keys (alineado con el módulo) */
    private const COOKIE_TOKEN = 'spRequestToken';
    private const COOKIE_TOKEN_TTL = 'spRequestTokenTTL';
    private const COOKIE_FORM_START = 'spRequestFormStart';
    private const COOKIE_LAST_SUBMIT = 'spRequestLastSubmit';

    public function postProcess()
    {
        if (!Tools::isSubmit('sp_submit')) {
            return;
        }

        $this->ensureToken();

        $name = trim((string) Tools::getValue('sp_name', ''));
        $email = trim((string) Tools::getValue('sp_email', ''));
        $phone = trim((string) Tools::getValue('sp_phone', ''));
        $reference = trim((string) Tools::getValue('sp_reference', ''));
        $manufacturer = trim((string) Tools::getValue('sp_manufacturer', ''));
        $scale = trim((string) Tools::getValue('sp_scale', ''));
        $description = trim((string) Tools::getValue('sp_description', ''));

        $honeypot = (string) Tools::getValue('sp_url', '');
        $clientToken = (string) Tools::getValue('sp_token', '');
        $serverToken = (string) ($this->context->cookie->{self::COOKIE_TOKEN} ?? '');
        $serverTokenTTL = (int) ($this->context->cookie->{self::COOKIE_TOKEN_TTL} ?? 0);

        // Anti-bot: honeypot + token+TTL
        if ($honeypot !== '' || empty($serverToken) || $clientToken !== $serverToken || $serverTokenTTL < time()) {
            $this->errors[] = $this->module->l('Se ha producido un error al enviar la solicitud, por favor inténtalo de nuevo.', 'request');
            $this->createNewToken();
            return $this->redirectBack(0, 1);
        }

        // Anti-bot: tiempo mínimo de rellenado
        $minSeconds = (int) Configuration::get(\SolicitudPresupuesto::CONF_MIN_SECONDS);
        $start = (int) ($this->context->cookie->{self::COOKIE_FORM_START} ?? 0);
        if ($minSeconds > 0 && $start > 0 && (time() - $start) < $minSeconds) {
            $this->errors[] = $this->module->l('Por favor, espera unos segundos antes de enviar el formulario.', 'request');
            $this->createNewToken();
            return $this->redirectBack(0, 1);
        }

        // Rate limit per cookie + per IP (similar a materialreservation)
        $rateSeconds = (int) Configuration::get(\SolicitudPresupuesto::CONF_RATE_SECONDS);
        if ($rateSeconds < 5) {
            $rateSeconds = 5;
        }

        $lastSubmit = (int) ($this->context->cookie->{self::COOKIE_LAST_SUBMIT} ?? 0);
        if ($lastSubmit > 0 && (time() - $lastSubmit) < $rateSeconds) {
            $this->errors[] = $this->module->l('Has enviado demasiadas solicitudes. Por favor, inténtalo de nuevo más tarde.', 'request');
            $this->createNewToken();
            return $this->redirectBack(0, 1);
        }

        $ip = (string) Tools::getRemoteAddr();
        $cacheKey = 'sp_rate_' . md5($ip);
        if (Cache::isStored($cacheKey)) {
            $ipLast = (int) Cache::retrieve($cacheKey);
            if ($ipLast > 0 && (time() - $ipLast) < $rateSeconds) {
                $this->errors[] = $this->module->l('Has enviado demasiadas solicitudes. Por favor, inténtalo de nuevo más tarde.', 'request');
                $this->createNewToken();
                return $this->redirectBack(0, 1);
            }
        }

        // Validaciones básicas de campos
        if ($name === '' || !Validate::isCleanHtml($name)) {
            $this->errors[] = $this->module->l('El nombre es obligatorio o no es válido.', 'request');
        }
        if ($email === '' || !Validate::isEmail($email)) {
            $this->errors[] = $this->module->l('El correo electrónico no es válido.', 'request');
        }
        if ($phone !== '' && !Validate::isPhoneNumber($phone)) {
            $this->errors[] = $this->module->l('El teléfono no es válido.', 'request');
        }

        if (!empty($this->errors)) {
            $this->createNewToken();
            return $this->redirectBack(0, 1);
        }

        // Destinatario
        $receiverEmail = (string) Configuration::get(\SolicitudPresupuesto::CONF_EMAIL_TO);
        if (empty($receiverEmail) || !Validate::isEmail($receiverEmail)) {
            $receiverEmail = (string) Configuration::get('PS_SHOP_EMAIL');
        }

        if (!Validate::isEmail($receiverEmail)) {
            $this->errors[] = $this->module->l('El email de recepción no está configurado correctamente.', 'request');
            $this->createNewToken();
            return $this->redirectBack(0, 1);
        }

        $templateVars = [
            '{name}' => $name,
            '{email}' => $email,
            '{phone}' => $phone,
            '{reference}' => $reference,
            '{manufacturer}' => $manufacturer,
            '{scale}' => $scale,
            '{description}' => $description,
        ];

        $subject = $this->module->l('Nueva solicitud de presupuesto', 'request');

        PrestaShopLogger::addLog(
            '[SolicitudPresupuesto] Intentando enviar email (front controller) a ' . $receiverEmail . ' desde ' . $email,
            1
        );

        try {
            $sent = Mail::send(
                (int) $this->context->language->id,
                'solicitudpresupuesto',
                $subject,
                $templateVars,
                $receiverEmail,
                null,
                null,
                null,
                null,
                null,
                (string) $this->module->getLocalPath() . 'mails/',
                false,
                (int) $this->context->shop->id,
                $email, // BCC
                $email  // Reply-To
            );
        } catch (\Exception $e) {
            $sent = false;
            PrestaShopLogger::addLog(
                '[SolicitudPresupuesto] Excepción al enviar email (front controller): ' . $e->getMessage(),
                3
            );
        }

        if (!$sent) {
            $this->errors[] = $this->module->l('Ocurrió un error al enviar la solicitud. Si el problema persiste, contacta con nosotros por otro medio.', 'request');
            $this->createNewToken();
            PrestaShopLogger::addLog(
                '[SolicitudPresupuesto] Mail::send devolvió false (front controller) para ' . $receiverEmail,
                3
            );

            // Guardar estado en cookie para mostrar mensaje en la página de origen
            $this->context->cookie->spLastStatus = 'error';

            return $this->redirectBack(0, 1);
        }

        // Envío correcto
        $this->context->cookie->{self::COOKIE_LAST_SUBMIT} = time();
        Cache::store($cacheKey, time());
        $this->createNewToken();

        PrestaShopLogger::addLog(
            '[SolicitudPresupuesto] Email enviado correctamente (front controller) a ' . $receiverEmail . ' (copia a ' . $email . ')',
            1
        );

        // Guardar estado en cookie para mostrar mensaje en la página de origen
        $this->context->cookie->spLastStatus = 'success';

        return $this->redirectBack(1, 0);
    }

    /**
     * Muestra una página intermedia con popup de confirmación/error
     * y luego redirige de vuelta mediante JavaScript.
     *
     * @param int $success 1 si todo fue bien, 0 en caso contrario
     * @param int $error 1 si hubo error, 0 si no
     */
    protected function redirectBack($success = 0, $error = 0)
    {
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $cmsId = (int) Tools::getValue('cms_id', 0);

        // URL de retorno: priorizamos el referer, luego CMS, luego home
        if (!empty($referer) && strpos($referer, '/module/') === false) {
            $redirectUrl = $referer;
        } elseif ($cmsId > 0) {
            $redirectUrl = $this->context->link->getCMSLink($cmsId);
        } else {
            $redirectUrl = $this->context->link->getPageLink('index');
        }

        $redirectUrlSafe = Tools::safeOutput($redirectUrl);

        $isSuccess = (bool) $success;
        $title = $isSuccess
            ? $this->module->l('Solicitud enviada', 'request')
            : $this->module->l('Error al enviar la solicitud', 'request');
        $message = $isSuccess
            ? $this->module->l('Tu solicitud ha sido enviada correctamente. Hemos enviado una copia a tu correo.', 'request')
            : $this->module->l('Ocurrió un error al enviar la solicitud. Si el problema persiste, contacta con nosotros por otro medio.', 'request');

        // Página HTML mínima con popup centrado y auto‑redirigir a los 30 segundos
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html>
<html lang="' . (int) $this->context->language->iso_code . '">
<head>
    <meta charset="utf-8">
    <title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>
    <style>
        html, body { height:100%; }
        body { margin:0; padding:0; font-family: Arial, sans-serif; background: transparent; overflow:hidden; }
        .sp-bg {
            position:fixed; top:0; left:0; width:100%; height:100%;
            border:0; margin:0; padding:0; background:#fff;
        }
        .sp-overlay {
            position:fixed; top:0; left:0; right:0; bottom:0;
            display:flex; align-items:center; justify-content:center;
            background: transparent;
        }
        .sp-popup {
            background:#fff; border-radius:4px; padding:20px 24px; max-width:420px; width:90%;
            box-shadow:0 4px 12px rgba(0,0,0,0.3); text-align:center;
        }
        .sp-popup h1 { margin:0 0 10px; font-size:20px; }
        .sp-popup p { margin:0 0 16px; font-size:14px; }
        .sp-popup button {
            background:#2fb5d2; border:none; color:#fff; padding:8px 16px;
            border-radius:3px; cursor:pointer; font-size:14px;
        }
        .sp-popup button:hover { background:#2493ac; }
        .sp-popup .sp-secondary {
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
                // Auto‑redirigir a los 30 segundos
                setTimeout(go, 30000);
                var btn = document.getElementById("sp-popup-close");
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
    <iframe class="sp-bg" src="' . htmlspecialchars($redirectUrlSafe, ENT_QUOTES, 'UTF-8') . '" title="background" loading="eager"></iframe>
    <div class="sp-overlay">
        <div class="sp-popup">
            <h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>
            <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            <button id="sp-popup-close">' . htmlspecialchars($this->module->l('Volver a la página', 'request'), ENT_QUOTES, 'UTF-8') . '</button>
            <div class="sp-secondary">' . htmlspecialchars($this->module->l('Serás redirigido automáticamente en unos segundos.', 'request'), ENT_QUOTES, 'UTF-8') . '</div>
        </div>
    </div>
</body>
</html>';
        exit;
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
}

