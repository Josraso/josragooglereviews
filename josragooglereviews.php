<?php
/**
 * Reseñas de Clientes en Google
 *
 * - Encuesta de Google (opt-in) en la página de confirmación del pedido, con los datos
 *   reales del pedido: ID, email, país de entrega, fecha estimada de entrega y GTIN/EAN.
 * - Insignia de Google (merchantwidget) con la puntuación de la tienda, con posición y
 *   márgenes configurables.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosragooglereviewsUpdater.php';

class Josragooglereviews extends Module
{
    const PREFIX = 'JGR_';

    /** Estilos del diálogo de la encuesta que admite Google */
    protected static $optinStyles = array(
        'CENTER_DIALOG' => 'En el centro de la pantalla',
        'BOTTOM_RIGHT_DIALOG' => 'Abajo a la derecha',
        'BOTTOM_LEFT_DIALOG' => 'Abajo a la izquierda',
        'TOP_RIGHT_DIALOG' => 'Arriba a la derecha',
        'TOP_LEFT_DIALOG' => 'Arriba a la izquierda',
        'BOTTOM_TRAY' => 'Bandeja en la parte de abajo',
    );

    /** De dónde sale la fecha estimada de entrega */
    protected static $dateSources = array(
        'auto_max' => 'Del módulo Fecha de entrega (último día del plazo); si no tiene fecha, con los días de abajo',
        'auto_min' => 'Del módulo Fecha de entrega (primer día del plazo); si no tiene fecha, con los días de abajo',
        'manual' => 'Siempre con los días de abajo',
    );

    /** Posiciones de la insignia que admite Google */
    protected static $badgePositions = array(
        'LEFT_BOTTOM' => 'Abajo a la izquierda',
        'RIGHT_BOTTOM' => 'Abajo a la derecha',
    );

    /** Idiomas de la encuesta que admite Google (código de PrestaShop => código de Google) */
    protected static $langs = array(
        'es' => 'es', 'ca' => 'es', 'gl' => 'es', 'eu' => 'es', 'mx' => 'es-419', 'ar' => 'ar',
        'en' => 'en', 'gb' => 'en-GB', 'fr' => 'fr', 'de' => 'de', 'it' => 'it', 'pt' => 'pt-PT',
        'br' => 'pt-BR', 'nl' => 'nl', 'pl' => 'pl', 'cs' => 'cs', 'da' => 'da', 'sv' => 'sv',
        'no' => 'no', 'fi' => 'fi', 'tr' => 'tr', 'ru' => 'ru', 'ja' => 'ja', 'id' => 'id',
        'zh' => 'zh-CN', 'tw' => 'zh-TW', 'ga' => 'ga',
    );

    public function __construct()
    {
        $this->name = 'josragooglereviews';
        $this->tab = 'front_office_features';
        $this->version = '1.2.1';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.6.1.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Reseñas de Clientes en Google');
        $this->description = $this->l('Encuesta de Google al terminar el pedido, con los datos reales del pedido, e insignia con la puntuación de la tienda.');
        $this->confirmUninstall = $this->l('Se dejará de pedir opinión a los clientes y se quitará la insignia. ¿Seguro?');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function getUpdater()
    {
        return new JosragooglereviewsUpdater($this);
    }

    protected function getModuleHooks()
    {
        return array_merge(
            array('displayOrderConfirmation', 'displayHeader'),
            $this->getUpdater()->getHooks()
        );
    }

    public static function defaults()
    {
        return array(
            'MERCHANT_ID' => '',
            'OPTIN_ON' => 1,
            'OPTIN_STYLE' => 'CENTER_DIALOG',
            'DATE_SOURCE' => 'auto_max',
            'DAYS' => 3,
            'WORKDAYS' => 1,
            'HOLIDAYS' => '',
            'SEND_GTIN' => 1,
            'GROUPS' => 'all',
            'BADGE_ON' => 0,
            'BADGE_POS' => 'LEFT_BOTTOM',
            'BADGE_SIDE' => 36,
            'BADGE_BOTTOM' => 36,
            'BADGE_MSIDE' => 16,
            'BADGE_MBOTTOM' => 46,
            'BADGE_MOBILE' => 1,
            'BADGE_HIDE_CHECKOUT' => 1,
        );
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        foreach (self::defaults() as $key => $value) {
            if (Configuration::get(self::PREFIX . $key) === false) {
                Configuration::updateValue(self::PREFIX . $key, $value);
            }
        }
        foreach ($this->getModuleHooks() as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        foreach (array_keys(self::defaults()) as $key) {
            Configuration::deleteByName(self::PREFIX . $key);
        }
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_TS');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_INFO');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_SU');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_LT');

        return parent::uninstall();
    }

    /** Autorreparación (actualizaciones por FTP sin reinstalar): hooks y ajustes que falten */
    protected function selfRepair()
    {
        foreach ($this->getModuleHooks() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $this->registerHook($hook);
            }
        }
        foreach (self::defaults() as $key => $value) {
            if (Configuration::get(self::PREFIX . $key) === false) {
                Configuration::updateValue(self::PREFIX . $key, $value);
            }
        }
    }

    /** Ajustes guardados mezclados con los valores por defecto */
    public function getSettings()
    {
        $out = array();
        foreach (self::defaults() as $key => $value) {
            $saved = Configuration::get(self::PREFIX . $key);
            $out[$key] = $saved === false ? $value : $saved;
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Hooks del actualizador                                              */
    /* ------------------------------------------------------------------ */

    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Encuesta en la confirmación del pedido                              */
    /* ------------------------------------------------------------------ */

    public function hookDisplayOrderConfirmation($params)
    {
        $s = $this->getSettings();
        if (!(int) $s['OPTIN_ON'] || !ctype_digit((string) $s['MERCHANT_ID'])) {
            return '';
        }

        $order = null;
        if (isset($params['order']) && $params['order'] instanceof Order) {
            $order = $params['order'];
        } elseif (isset($params['objOrder']) && $params['objOrder'] instanceof Order) {
            $order = $params['objOrder']; // PrestaShop 1.6
        }
        if (!$order || !Validate::isLoadedObject($order)) {
            return '';
        }

        $data = $this->buildOptinData($order, $s);
        if (!$data['ok']) {
            return '';
        }

        return $this->renderOptin($data['fields']);
    }

    /**
     * Datos que se envían a Google para un pedido.
     *
     * @return array ok, fields (lo que se envía) y missing (por qué no se puede enviar)
     */
    public function buildOptinData(Order $order, array $s)
    {
        $missing = array();

        $customer = new Customer((int) $order->id_customer);
        $email = Validate::isLoadedObject($customer) ? (string) $customer->email : '';
        if ($email === '' || !Validate::isEmail($email)) {
            $missing[] = $this->l('el cliente del pedido no tiene un email válido');
        }
        if (Validate::isLoadedObject($customer) && !$this->groupAllowed((int) $customer->id_default_group, $s)) {
            $group = new Group((int) $customer->id_default_group, (int) $this->context->language->id);
            $missing[] = sprintf($this->l('el grupo del cliente (%s) no está marcado en «Enviar a estos grupos»'), Validate::isLoadedObject($group) ? $group->name : (int) $customer->id_default_group);
        }

        $country = $this->orderCountryIso($order);
        if ($country === '') {
            $missing[] = $this->l('no se encuentra el país de la dirección de entrega');
        }

        $fields = array(
            'merchant_id' => (int) $s['MERCHANT_ID'],
            'order_id' => (string) $order->id,
            'email' => $email,
            'delivery_country' => $country,
            'estimated_delivery_date' => $this->deliveryDate($order, $s),
            'opt_in_style' => isset(self::$optinStyles[$s['OPTIN_STYLE']]) ? $s['OPTIN_STYLE'] : 'CENTER_DIALOG',
        );

        if ((int) $s['SEND_GTIN']) {
            $gtins = $this->orderGtins($order);
            if ($gtins) {
                $fields['products'] = array();
                foreach ($gtins as $gtin) {
                    $fields['products'][] = array('gtin' => $gtin);
                }
            }
        }

        return array('ok' => !$missing, 'fields' => $fields, 'missing' => $missing);
    }

    /** ¿Se pide opinión a los clientes de este grupo (grupo por defecto del cliente)? */
    public function groupAllowed($idGroup, array $s)
    {
        if ((string) $s['GROUPS'] === 'all') {
            return true;
        }

        return in_array((int) $idGroup, $this->allowedGroups($s), true);
    }

    /** Grupos marcados; 'all' (sin guardar aún) = todos */
    protected function allowedGroups(array $s)
    {
        if ((string) $s['GROUPS'] === 'all') {
            $ids = array();
            foreach (Group::getGroups((int) $this->context->language->id) as $g) {
                $ids[] = (int) $g['id_group'];
            }

            return $ids;
        }

        return array_values(array_filter(array_map('intval', explode(',', (string) $s['GROUPS']))));
    }

    protected function renderOptin(array $fields)
    {
        $json = json_encode($fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $lang = $this->googleLang();

        $html = "\n<!-- Reseñas de Clientes en Google -->\n<script>\n";
        if ($lang !== '') {
            $html .= 'window.___gcfg = window.___gcfg || {}; window.___gcfg.lang = ' . json_encode($lang) . ";\n";
        }
        $html .= "window.renderOptIn = function () {\n"
            . "  window.gapi.load('surveyoptin', function () {\n"
            . '    window.gapi.surveyoptin.render(' . $json . ");\n"
            . "  });\n"
            . "};\n"
            . "</script>\n"
            . '<script src="https://apis.google.com/js/platform.js?onload=renderOptIn" async defer></script>' . "\n";

        return $html;
    }

    /** Idioma de la encuesta según el idioma de la tienda; vacío = el del navegador */
    protected function googleLang()
    {
        $iso = Tools::strtolower((string) $this->context->language->iso_code);

        return isset(self::$langs[$iso]) ? self::$langs[$iso] : '';
    }

    protected function orderCountryIso(Order $order)
    {
        foreach (array((int) $order->id_address_delivery, (int) $order->id_address_invoice) as $idAddress) {
            if ($idAddress <= 0) {
                continue;
            }
            $address = new Address($idAddress);
            if (Validate::isLoadedObject($address) && (int) $address->id_country > 0) {
                $iso = Tools::strtoupper((string) Country::getIsoById((int) $address->id_country));
                if (preg_match('/^[A-Z]{2}$/', $iso)) {
                    return $iso;
                }
            }
        }

        return '';
    }

    /**
     * Fecha estimada de entrega: la que guardó el módulo Fecha de entrega (dateofdelivery)
     * para el pedido, si está instalado y se ha elegido así; si no, los días configurados.
     */
    public function deliveryDate(Order $order, array $s)
    {
        $info = $this->deliveryDateInfo($order, $s);

        return $info['date'];
    }

    /** @return array date (aaaa-mm-dd) y source (de dónde sale, para la configuración) */
    public function deliveryDateInfo(Order $order, array $s)
    {
        $source = isset(self::$dateSources[$s['DATE_SOURCE']]) ? $s['DATE_SOURCE'] : 'auto_max';
        if ($source !== 'manual') {
            $row = $this->dateofdeliveryRow((int) $order->id);
            if ($row) {
                $date = $source === 'auto_min' ? $row['date_min'] : $row['date_max'];
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) && $date !== '0000-00-00') {
                    return array(
                        'date' => $date,
                        'source' => !empty($row['pending'])
                            ? $this->l('módulo Fecha de entrega (el pago aún no había llegado; se calculó con la fecha del pedido)')
                            : $this->l('módulo Fecha de entrega'),
                    );
                }
            }
        }

        return array(
            'date' => $this->estimatedDeliveryDate($order, $s),
            'source' => $source === 'manual'
                ? $this->l('días configurados aquí')
                : $this->l('días configurados aquí (el módulo Fecha de entrega no tiene fecha para este pedido)'),
        );
    }

    /** Fila del pedido en la tabla del módulo dateofdelivery, o null si no está o no tiene */
    protected function dateofdeliveryRow($idOrder)
    {
        if ($idOrder <= 0 || !Module::isInstalled('dateofdelivery') || !Module::isEnabled('dateofdelivery')) {
            return null;
        }
        $table = _DB_PREFIX_ . 'dateofdelivery_order';
        try {
            $exists = Db::getInstance()->executeS('SHOW TABLES LIKE \'' . pSQL($table) . '\'');
            if (!$exists) {
                return null;
            }
            $row = Db::getInstance()->getRow('SELECT `date_min`, `date_max`, `pending` FROM `' . $table . '` WHERE `id_order` = ' . (int) $idOrder);
        } catch (Exception $e) {
            return null;
        }

        return is_array($row) && $row ? $row : null;
    }

    /**
     * Fecha estimada de entrega: fecha del pedido + los días configurados,
     * contando solo días laborables si así se ha elegido (sin sábados, domingos ni festivos).
     */
    public function estimatedDeliveryDate(Order $order, array $s)
    {
        $tz = new DateTimeZone(Configuration::get('PS_TIMEZONE') ? Configuration::get('PS_TIMEZONE') : 'Europe/Madrid');
        try {
            $date = new DateTime((string) $order->date_add, $tz);
        } catch (Exception $e) {
            $date = new DateTime('now', $tz);
        }

        $days = max(0, (int) $s['DAYS']);
        $workdays = (int) $s['WORKDAYS'];
        $holidays = $this->parseHolidays((string) $s['HOLIDAYS']);

        $guard = 0;
        while ($days > 0 && $guard < 400) {
            $date->modify('+1 day');
            ++$guard;
            if ($workdays && $this->isHoliday($date, $holidays)) {
                continue;
            }
            --$days;
        }

        return $date->format('Y-m-d');
    }

    protected function isHoliday(DateTime $date, array $holidays)
    {
        if ((int) $date->format('N') >= 6) {
            return true;
        }

        return in_array($date->format('d/m'), $holidays['yearly'], true)
            || in_array($date->format('d/m/Y'), $holidays['dated'], true);
    }

    /**
     * Festivos, uno por línea: dd/mm (todos los años) o dd/mm/aaaa (solo ese año).
     *
     * @return array yearly, dated e invalid (líneas que no se entienden)
     */
    public function parseHolidays($text)
    {
        $out = array('yearly' => array(), 'dated' => array(), 'invalid' => array());
        foreach (preg_split('/[\r\n,;]+/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('#^(\d{1,2})/(\d{1,2})(?:/(\d{4}))?$#', $line, $m)
                && checkdate((int) $m[2], (int) $m[1], isset($m[3]) ? (int) $m[3] : 2024)) {
                $dm = sprintf('%02d/%02d', $m[1], $m[2]);
                if (isset($m[3])) {
                    $out['dated'][] = $dm . '/' . $m[3];
                } else {
                    $out['yearly'][] = $dm;
                }
            } else {
                $out['invalid'][] = $line;
            }
        }

        return $out;
    }

    /** GTIN (EAN13/UPC) válidos de las líneas del pedido, sin repetir */
    public function orderGtins(Order $order)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `product_ean13`, `product_upc` FROM `' . _DB_PREFIX_ . 'order_detail`
             WHERE `id_order` = ' . (int) $order->id
        );
        $out = array();
        foreach ($rows ?: array() as $row) {
            foreach (array('product_ean13', 'product_upc') as $col) {
                $gtin = isset($row[$col]) ? trim((string) $row[$col]) : '';
                if (self::isValidGtin($gtin)) {
                    $out[$gtin] = true;
                    break;
                }
            }
        }

        return array_keys($out);
    }

    /** GTIN-8, 12, 13 o 14 con dígito de control correcto */
    public static function isValidGtin($code)
    {
        $code = (string) $code;
        if (!preg_match('/^\d{8}$|^\d{12,14}$/', $code) || preg_match('/^0+$/', $code)) {
            return false;
        }
        $digits = str_split($code);
        $check = (int) array_pop($digits);
        $sum = 0;
        $weight = 3;
        for ($i = count($digits) - 1; $i >= 0; --$i) {
            $sum += (int) $digits[$i] * $weight;
            $weight = $weight === 3 ? 1 : 3;
        }

        return (10 - ($sum % 10)) % 10 === $check;
    }

    /* ------------------------------------------------------------------ */
    /* Insignia                                                            */
    /* ------------------------------------------------------------------ */

    public function hookDisplayHeader($params)
    {
        $s = $this->getSettings();
        if (!(int) $s['BADGE_ON'] || !ctype_digit((string) $s['MERCHANT_ID'])) {
            return '';
        }
        if (!(int) $s['BADGE_MOBILE'] && $this->isMobile()) {
            return '';
        }
        if ((int) $s['BADGE_HIDE_CHECKOUT'] && $this->isCheckoutPage()) {
            return '';
        }

        $options = array(
            'merchant_id' => (int) $s['MERCHANT_ID'],
            'position' => isset(self::$badgePositions[$s['BADGE_POS']]) ? $s['BADGE_POS'] : 'LEFT_BOTTOM',
            'sideMargin' => max(0, (int) $s['BADGE_SIDE']),
            'bottomMargin' => max(0, (int) $s['BADGE_BOTTOM']),
            'mobileSideMargin' => max(0, (int) $s['BADGE_MSIDE']),
            'mobileBottomMargin' => max(0, (int) $s['BADGE_MBOTTOM']),
        );
        $json = json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return "\n<!-- Insignia de Reseñas de Clientes en Google -->\n"
            . '<script id="merchantWidgetScript" src="https://www.gstatic.com/shopping/merchant/merchantwidget.js" defer></script>' . "\n"
            . "<script>\n"
            . "(function () {\n"
            . "  var s = document.getElementById('merchantWidgetScript');\n"
            . "  if (!s) { return; }\n"
            . "  s.addEventListener('load', function () { window.merchantwidget.start(" . $json . "); });\n"
            . "})();\n"
            . "</script>\n";
    }

    protected function isMobile()
    {
        if (method_exists($this->context, 'isMobile')) {
            return (bool) $this->context->isMobile();
        }
        if (method_exists($this->context, 'getMobileDevice')) {
            return (bool) $this->context->getMobileDevice();
        }

        return false;
    }

    /** Carrito, checkout (nativo o josracheckout) y confirmación del pedido */
    protected function isCheckoutPage()
    {
        $c = isset($this->context->controller) ? $this->context->controller : null;
        if (!$c) {
            return false;
        }
        if (isset($c->php_self) && in_array($c->php_self, array('cart', 'order', 'order-opc', 'order-confirmation'), true)) {
            return true;
        }
        if (stripos(get_class($c), 'Josracheckout') === 0) {
            return true;
        }
        if (isset($c->module) && is_object($c->module) && $c->module->name === 'josracheckout') {
            return true;
        }

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    protected function configUrl()
    {
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) : '';

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . ($adminDir !== '' ? $adminDir . '/' : '')
            . 'index.php?controller=AdminModules&configure=' . $this->name
            . '&tab_module=' . $this->tab . '&module_name=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }

    public function getContent()
    {
        $updater = $this->getUpdater();
        $output = $updater->processRequest();
        $this->selfRepair();

        if (Tools::isSubmit('submitJgrSettings')) {
            $output .= $this->saveSettings();
        }
        if (Tools::isSubmit('submitJgrCheck')) {
            $output .= $this->renderRequirementsCheck();
        }

        $s = $this->getSettings();
        if (!ctype_digit((string) $s['MERCHANT_ID'])) {
            $output .= $this->displayWarning($this->l('Falta el ID de Merchant Center: hasta que lo pongas no sale ni la encuesta ni la insignia.'));
        }

        $forms = $this->renderHelp() . $this->renderForm() . $this->renderPreview() . $this->renderCheckPanel();

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

    protected function saveSettings()
    {
        $errors = array();
        $d = self::defaults();
        $values = array();

        $merchant = trim((string) Tools::getValue('MERCHANT_ID'));
        if ($merchant !== '' && !ctype_digit($merchant)) {
            $errors[] = $this->l('El ID de Merchant Center solo lleva números (lo ves arriba a la izquierda en Merchant Center). No se ha guardado nada.');
        }
        $values['MERCHANT_ID'] = $merchant;

        $groups = array();
        foreach (Group::getGroups((int) $this->context->language->id) as $g) {
            if ($this->checkboxOn('GROUP_' . (int) $g['id_group'])) {
                $groups[] = (int) $g['id_group'];
            }
        }
        $values['GROUPS'] = implode(',', $groups);
        $noGroups = !$groups;

        foreach (array('OPTIN_ON', 'WORKDAYS', 'SEND_GTIN', 'BADGE_ON', 'BADGE_MOBILE', 'BADGE_HIDE_CHECKOUT') as $key) {
            $values[$key] = (int) Tools::getValue($key, 0) ? 1 : 0;
        }

        $style = (string) Tools::getValue('OPTIN_STYLE');
        $values['OPTIN_STYLE'] = isset(self::$optinStyles[$style]) ? $style : $d['OPTIN_STYLE'];
        $source = (string) Tools::getValue('DATE_SOURCE');
        $values['DATE_SOURCE'] = isset(self::$dateSources[$source]) ? $source : $d['DATE_SOURCE'];
        $pos = (string) Tools::getValue('BADGE_POS');
        $values['BADGE_POS'] = isset(self::$badgePositions[$pos]) ? $pos : $d['BADGE_POS'];

        $days = trim((string) Tools::getValue('DAYS'));
        if (!ctype_digit($days) || (int) $days > 90) {
            $errors[] = $this->l('Los días hasta la entrega tienen que ser un número entre 0 y 90. No se ha guardado nada.');
        }
        $values['DAYS'] = (int) $days;

        $holidays = (string) Tools::getValue('HOLIDAYS');
        $parsed = $this->parseHolidays($holidays);
        if ($parsed['invalid']) {
            $errors[] = sprintf(
                $this->l('Estos festivos no se entienden: %s. Ponlos como dd/mm (todos los años) o dd/mm/aaaa, uno por línea. No se ha guardado nada.'),
                implode(', ', array_map('Tools::safeOutput', $parsed['invalid']))
            );
        }
        $values['HOLIDAYS'] = trim($holidays);

        foreach (array('BADGE_SIDE', 'BADGE_BOTTOM', 'BADGE_MSIDE', 'BADGE_MBOTTOM') as $key) {
            $v = trim((string) Tools::getValue($key));
            if (!ctype_digit($v) || (int) $v > 2000) {
                $errors[] = $this->l('Los márgenes de la insignia son píxeles: un número entre 0 y 2000. No se ha guardado nada.');
                break;
            }
            $values[$key] = (int) $v;
        }

        if ($errors) {
            return $this->displayError(implode('<br>', array_unique($errors)));
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue(self::PREFIX . $key, $value);
        }

        return $this->displayConfirmation($this->l('Configuración guardada.'))
            . ($noGroups && $values['OPTIN_ON'] ? $this->displayWarning($this->l('No has marcado ningún grupo de clientes: la encuesta no le saldrá a nadie.')) : '');
    }

    protected function renderHelp()
    {
        return '<div class="panel"><div class="panel-heading"><i class="icon-star"></i> ' . $this->l('Cómo funciona') . '</div>'
            . '<p>' . $this->l('Al terminar un pedido, Google pregunta al cliente si quiere valorar la tienda. Si acepta, unos días después de la fecha estimada de entrega Google le envía un correo con la encuesta. Esas valoraciones dan las estrellas de vendedor en Google Shopping y en los anuncios, y son las que muestra la insignia.') . '</p>'
            . '<ul>'
            . '<li>' . $this->l('La encuesta sale en todos los pedidos. El EAN13 o UPC de los productos es opcional: si lo tienen, Google también puede pedir que se valoren esos productos.') . '</li>'
            . '<li>' . $this->l('Las estrellas de la insignia salen en gris hasta que haya suficientes valoraciones (Google pide unas 100 en los últimos 12 meses). Mientras tanto la insignia dice que no hay puntuaciones.') . '</li>'
            . '<li>' . $this->l('Requisitos de Google: todas las páginas deben empezar por <!DOCTYPE html>, la tienda debe ir por HTTPS y la confirmación del pedido debe estar en el propio dominio. No funciona puesto con Google Tag Manager: este módulo lo pone directo en la página.') . '</li>'
            . '<li>' . $this->l('Google solo permite colocar la insignia abajo, a la izquierda o a la derecha, y separarla del borde con los márgenes. No admite otros colores.') . '</li>'
            . '</ul></div>';
    }

    protected function renderForm()
    {
        $switch = function ($name, $label, $desc = '') {
            $f = array(
                'type' => 'switch',
                'name' => $name,
                'label' => $label,
                'is_bool' => true,
                'values' => array(
                    array('id' => $name . '_on', 'value' => 1, 'label' => 'Sí'),
                    array('id' => $name . '_off', 'value' => 0, 'label' => 'No'),
                ),
            );
            if ($desc !== '') {
                $f['desc'] = $desc;
            }

            return $f;
        };
        $options = function (array $list) {
            $out = array();
            foreach ($list as $id => $name) {
                $out[] = array('id' => $id, 'name' => $name);
            }

            return array('query' => $out, 'id' => 'id', 'name' => 'name');
        };

        $submit = array('title' => $this->l('Guardar'), 'name' => 'submitJgrSettings');

        $fieldsForms = array(
            array('form' => array(
                'legend' => array('title' => $this->l('Cuenta de Google'), 'icon' => 'icon-google'),
                'input' => array(
                    array(
                        'type' => 'text',
                        'name' => 'MERCHANT_ID',
                        'label' => $this->l('ID de Merchant Center'),
                        'class' => 'fixed-width-xl',
                        'desc' => $this->l('El número que sale arriba a la izquierda en Merchant Center.'),
                    ),
                ),
                'submit' => $submit,
            )),
            array('form' => array(
                'legend' => array('title' => $this->l('Encuesta al terminar el pedido'), 'icon' => 'icon-check'),
                'input' => array(
                    $switch('OPTIN_ON', $this->l('Mostrar la encuesta')),
                    array(
                        'type' => 'select',
                        'name' => 'OPTIN_STYLE',
                        'label' => $this->l('Dónde sale el aviso'),
                        'options' => $options(self::$optinStyles),
                    ),
                    array(
                        'type' => 'select',
                        'name' => 'DATE_SOURCE',
                        'label' => $this->l('Fecha estimada de entrega'),
                        'options' => $options(self::$dateSources),
                        'desc' => Module::isInstalled('dateofdelivery') && Module::isEnabled('dateofdelivery')
                            ? $this->l('El módulo Fecha de entrega está instalado: se usa la fecha que calcula para cada pedido según el transportista y la zona. Si un pedido no la tiene (transportista sin plazo o productos sin stock), se usan los días de abajo.')
                            : $this->l('El módulo Fecha de entrega no está instalado o está desactivado: se usan los días de abajo.'),
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'DAYS',
                        'label' => $this->l('Días hasta la entrega'),
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Se suman a la fecha del pedido para calcular la fecha estimada de entrega cuando no la da el módulo Fecha de entrega. Google manda el correo de la encuesta unos días después de esa fecha.'),
                    ),
                    $switch('WORKDAYS', $this->l('Contar solo días laborables'), $this->l('Sin sábados, domingos ni los festivos de abajo.')),
                    array(
                        'type' => 'textarea',
                        'name' => 'HOLIDAYS',
                        'label' => $this->l('Festivos'),
                        'rows' => 5,
                        'class' => 'fixed-width-xxl',
                        'desc' => $this->l('Uno por línea. dd/mm para los que se repiten cada año (25/12) o dd/mm/aaaa para uno concreto (02/04/2027).'),
                    ),
                    array(
                        'type' => 'checkbox',
                        'name' => 'GROUP',
                        'label' => $this->l('Enviar a estos grupos'),
                        'values' => array(
                            'query' => $this->groupOptions(),
                            'id' => 'id',
                            'name' => 'name',
                        ),
                        'desc' => $this->l('Solo se pide opinión a los clientes cuyo grupo por defecto esté marcado. Por ejemplo, desmarca talleres o distribuidores si no quieres que valoren.'),
                    ),
                    $switch('SEND_GTIN', $this->l('Enviar el EAN de los productos'), $this->l('Solo se envían los EAN13 o UPC con el dígito de control correcto. Los productos sin EAN no impiden la encuesta.')),
                ),
                'submit' => $submit,
            )),
            array('form' => array(
                'legend' => array('title' => $this->l('Insignia con la puntuación'), 'icon' => 'icon-star'),
                'input' => array(
                    $switch('BADGE_ON', $this->l('Mostrar la insignia')),
                    array(
                        'type' => 'select',
                        'name' => 'BADGE_POS',
                        'label' => $this->l('Posición'),
                        'options' => $options(self::$badgePositions),
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'BADGE_BOTTOM',
                        'label' => $this->l('Altura desde abajo (ordenador)'),
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Súbela si tapa otro botón, por ejemplo el de las cookies o el chat. Google pone 36.'),
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'BADGE_SIDE',
                        'label' => $this->l('Separación del lateral (ordenador)'),
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Google pone 36.'),
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'BADGE_MBOTTOM',
                        'label' => $this->l('Altura desde abajo (móvil)'),
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Google pone 46.'),
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'BADGE_MSIDE',
                        'label' => $this->l('Separación del lateral (móvil)'),
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Google pone 16.'),
                    ),
                    $switch('BADGE_MOBILE', $this->l('Mostrarla en el móvil')),
                    $switch('BADGE_HIDE_CHECKOUT', $this->l('Ocultarla en el carrito y la compra'), $this->l('Para que no moleste mientras el cliente paga.')),
                ),
                'submit' => $submit,
            )),
        );

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->configUrl();
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->show_toolbar = false;
        $helper->submit_action = 'submitJgrSettings';

        $values = $this->getSettings();
        $allowed = $this->allowedGroups($values);
        foreach ($this->groupOptions() as $g) {
            $values['GROUP_' . $g['id']] = Tools::isSubmit('submitJgrSettings')
                ? ($this->checkboxOn('GROUP_' . $g['id']) ? 1 : 0)
                : (in_array((int) $g['id'], $allowed, true) ? 1 : 0);
        }
        if (Tools::isSubmit('submitJgrSettings')) {
            foreach (array_keys($values) as $key) {
                $values[$key] = Tools::getValue($key, $values[$key]);
            }
        }
        $helper->tpl_vars = array('fields_value' => $values);

        return $helper->generateForm($fieldsForms);
    }

    /** Las casillas de HelperForm envían «on» (no 1) y nada si no están marcadas */
    protected function checkboxOn($name)
    {
        $v = Tools::getValue($name, '');

        return $v !== '' && $v !== '0' && $v !== false;
    }

    protected function groupOptions()
    {
        $out = array();
        foreach (Group::getGroups((int) $this->context->language->id) as $g) {
            $out[] = array('id' => (int) $g['id_group'], 'name' => $g['name']);
        }

        return $out;
    }

    /** Lo que se mandaría a Google con el último pedido de la tienda */
    protected function renderPreview()
    {
        $idOrder = (int) Db::getInstance()->getValue(
            'SELECT MAX(`id_order`) FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_shop` = ' . (int) $this->context->shop->id
        );
        $head = '<div class="panel"><div class="panel-heading"><i class="icon-eye"></i> ' . $this->l('Datos que se envían a Google (último pedido)') . '</div>';
        if ($idOrder <= 0) {
            return $head . '<p>' . $this->l('Todavía no hay pedidos en esta tienda.') . '</p></div>';
        }
        $order = new Order($idOrder);
        $data = $this->buildOptinData($order, $this->getSettings());
        $f = $data['fields'];
        $dateInfo = $this->deliveryDateInfo($order, $this->getSettings());

        $rows = array(
            $this->l('Pedido') => $f['order_id'] . ' (' . Tools::displayDate($order->date_add) . ')',
            $this->l('Email') => $f['email'],
            $this->l('País de entrega') => $f['delivery_country'],
            $this->l('Fecha estimada de entrega') => date('d/m/Y', strtotime($f['estimated_delivery_date'])) . ' — ' . $dateInfo['source'],
            $this->l('EAN de los productos') => !empty($f['products'])
                ? implode(', ', array_map(function ($p) { return $p['gtin']; }, $f['products']))
                : ((int) $this->getSettings()['SEND_GTIN'] ? $this->l('ninguno válido en este pedido (la encuesta sale igual)') : $this->l('desactivado')),
        );
        $html = $head . '<table class="table"><tbody>';
        foreach ($rows as $label => $value) {
            $html .= '<tr><th style="width:240px">' . Tools::safeOutput($label) . '</th><td>' . Tools::safeOutput($value) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        if (!$data['ok']) {
            $html .= '<div class="alert alert-warning">' . $this->l('Con este pedido no saldría la encuesta porque') . ' ' . Tools::safeOutput(implode(' y ', $data['missing'])) . '.</div>';
        }

        return $html . '</div>';
    }

    protected function renderCheckPanel()
    {
        return '<form method="post" action="' . Tools::safeOutput($this->configUrl()) . '">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-search"></i> ' . $this->l('Comprobar los requisitos de Google') . '</div>'
            . '<p>' . $this->l('Descarga la portada de la tienda y mira si empieza por <!DOCTYPE html> y si va por HTTPS.') . '</p>'
            . '<div class="panel-footer"><button type="submit" name="submitJgrCheck" value="1" class="btn btn-default"><i class="icon-search"></i> ' . $this->l('Comprobar ahora') . '</button></div>'
            . '</div></form>';
    }

    protected function renderRequirementsCheck()
    {
        $url = $this->context->link->getPageLink('index', true);
        $msgs = array();
        $errors = array();

        if (stripos($url, 'https://') !== 0) {
            $errors[] = $this->l('La tienda no va por HTTPS: Google lo exige en la página de confirmación. Actívalo en Parámetros de la tienda > General.');
        }

        $body = false;
        $error = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; josra-check)',
            ));
            $body = curl_exec($ch);
            if ($body === false) {
                $error = curl_error($ch);
            }
            curl_close($ch);
        } else {
            $body = @file_get_contents($url);
            $error = 'sin respuesta';
        }

        if ($body === false || $body === '') {
            $errors[] = sprintf($this->l('No se pudo descargar %1$s para comprobarlo (%2$s). Mira a mano con «Ver código fuente» que la primera línea sea <!DOCTYPE html>.'), $url, $error);
        } elseif (preg_match('/^<!doctype html>/i', $body)) {
            $msgs[] = $this->l('La portada empieza por <!DOCTYPE html>, como pide Google.');
        } elseif (preg_match('/<!doctype html>/i', $body, $m, PREG_OFFSET_CAPTURE)) {
            $before = substr($body, 0, $m[0][1]);
            $what = strncmp($before, "\xEF\xBB\xBF", 3) === 0
                ? $this->l('una marca BOM invisible (algún archivo PHP o plantilla guardado como «UTF-8 con BOM»)')
                : $this->l('espacios, saltos de línea o un comentario');
            $errors[] = sprintf($this->l('La portada tiene <!DOCTYPE html>, pero antes hay %s. Google pide que sea lo primero de la página.'), $what);
        } else {
            $errors[] = $this->l('La portada no tiene <!DOCTYPE html>. Hay que añadirlo en la primera línea de la plantilla del tema (layout).');
        }

        $out = '';
        if ($msgs) {
            $out .= $this->displayConfirmation(implode('<br>', array_map('Tools::safeOutput', $msgs)));
        }
        if ($errors) {
            $out .= $this->displayError(implode('<br>', array_map('Tools::safeOutput', $errors)));
        }

        return $out;
    }
}
