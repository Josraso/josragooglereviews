<?php
/**
 * Reseñas de Clientes en Google
 *
 * - Encuesta de Google (opt-in) en la página de confirmación del pedido, con los datos
 *   reales del pedido: ID, email, país de entrega, fecha estimada de entrega y GTIN/EAN.
 * - Insignia de Google (merchantwidget) con la puntuación de la tienda, con posición y
 *   márgenes configurables.
 * - Reseñas de la ficha de Google Maps: insignia flotante con estrellas y panel de reseñas,
 *   y bloque de reseñas para colocar en cualquier hook.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosragooglereviewsUpdater.php';
require_once dirname(__FILE__) . '/classes/JgrMaps.php';
require_once dirname(__FILE__) . '/classes/JgrLog.php';
require_once dirname(__FILE__) . '/classes/JgrAdmin.php';
if (!interface_exists('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface')) {
    require_once dirname(__FILE__) . '/classes/JgrWidgetShim.php';
}

class Josragooglereviews extends Module implements PrestaShop\PrestaShop\Core\Module\WidgetInterface
{
    const PREFIX = 'JGR_';

    /** Estilos del diálogo de la encuesta que admite Google */
    public static $optinStyles = array(
        'CENTER_DIALOG' => 'En el centro de la pantalla',
        'BOTTOM_RIGHT_DIALOG' => 'Abajo a la derecha',
        'BOTTOM_LEFT_DIALOG' => 'Abajo a la izquierda',
        'TOP_RIGHT_DIALOG' => 'Arriba a la derecha',
        'TOP_LEFT_DIALOG' => 'Arriba a la izquierda',
        'BOTTOM_TRAY' => 'Bandeja en la parte de abajo',
    );

    /** De dónde sale la fecha estimada de entrega */
    public static $dateSources = array(
        'auto_max' => 'Del módulo Fecha de entrega (último día del plazo); si no tiene fecha, con los días de abajo',
        'auto_min' => 'Del módulo Fecha de entrega (primer día del plazo); si no tiene fecha, con los días de abajo',
        'manual' => 'Siempre con los días de abajo',
    );

    /** Posiciones de la insignia que admite Google */
    public static $badgePositions = array(
        'LEFT_BOTTOM' => 'Abajo a la izquierda',
        'RIGHT_BOTTOM' => 'Abajo a la derecha',
    );

    /** Hooks donde se puede poner el bloque de reseñas de Google Maps */
    public static $blockHooks = array(
        'displayHome' => 'Portada',
        'displayFooterBefore' => 'Encima del pie de página (todas las páginas)',
        'displayFooter' => 'Pie de página (todas las páginas)',
        'displayFooterProduct' => 'Ficha de producto, debajo',
        'displayShoppingCartFooter' => 'Carrito, debajo',
        'displayContentWrapperBottom' => 'Final del contenido (todas las páginas)',
    );

    /** Hook propio para ponerlo donde se quiera en las plantillas */
    const CUSTOM_HOOK = 'displayJosraGoogleReviews';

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
        $this->version = '1.4.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.6.1.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Reseñas de Clientes en Google');
        $this->description = $this->l('Encuesta de Google al terminar el pedido, insignia de vendedor y reseñas de la ficha de Google Maps con estrellas y bloque de reseñas.');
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
        $hooks = array('displayOrderConfirmation', 'displayHeader', self::CUSTOM_HOOK);
        if (version_compare(_PS_VERSION_, '1.7.0.0', '>=')) {
            $hooks[] = 'displayBeforeBodyClosingTag';
        } else {
            $hooks[] = 'displayFooter';
        }

        return array_merge($hooks, $this->selectedBlockHooks(), $this->getUpdater()->getHooks());
    }

    /** Hooks elegidos para el bloque de reseñas */
    public function selectedBlockHooks()
    {
        $saved = Configuration::get(self::PREFIX . 'MAPS_BLOCK_HOOKS');
        $out = array();
        foreach (explode(',', (string) $saved) as $h) {
            if (isset(self::$blockHooks[$h])) {
                $out[] = $h;
            }
        }

        return $out;
    }

    /** Registra los hooks del bloque elegidos y quita los demás de la lista */
    public function syncBlockHooks()
    {
        $selected = $this->selectedBlockHooks();
        foreach (array_keys(self::$blockHooks) as $h) {
            $in = in_array($h, $selected, true);
            if ($h === 'displayFooter' && version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
                continue; // en 1.6 la insignia también usa displayFooter
            }
            if ($in && !$this->isRegisteredInHook($h)) {
                $this->registerHook($h);
            } elseif (!$in && $this->isRegisteredInHook($h)) {
                $this->unregisterHook($h);
            }
        }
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
            'MAPS_PLACE_ID' => '',
            'MAPS_API_KEY' => '',
            'MAPS_REFRESH' => 24,
            'MAPS_MIN_RATING' => 4,
            'MAPS_ORIGINAL' => 0,
            'MAPS_BADGE_ON' => 0,
            'MAPS_BADGE_SIDE_POS' => 'left',
            'MAPS_BADGE_SIDE' => 20,
            'MAPS_BADGE_BOTTOM' => 20,
            'MAPS_BADGE_MSIDE' => 10,
            'MAPS_BADGE_MBOTTOM' => 20,
            'MAPS_BADGE_MOBILE' => 1,
            'MAPS_BADGE_HIDE_CHECKOUT' => 1,
            'MAPS_BADGE_COLOR' => '#1a73e8',
            'MAPS_BADGE_CLICK' => 'panel',
            'MAPS_BADGE_CLOSABLE' => 1,
            'MAPS_PANEL_MAX' => 20,
            'MAPS_BLOCK_ON' => 0,
            'MAPS_BLOCK_HOOKS' => '',
            'MAPS_BLOCK_MAX' => 12,
        );
    }

    public function install()
    {
        if (!parent::install() || !JgrMaps::createTable() || !JgrLog::createTable()) {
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
        Configuration::deleteByName('JGR_MAPS_BLOCK_TITLE');
        Configuration::deleteByName('JGR_MAPS_INFO');
        Configuration::deleteByName('JGR_MAPS_TRY');
        JgrMaps::dropTable();
        JgrLog::dropTable();
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_TS');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_INFO');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_SU');
        Configuration::deleteByName('JOSRAGOOGLEREVIEWS_UPD_LT');

        return parent::uninstall();
    }

    /** Autorreparación (actualizaciones por FTP sin reinstalar): hooks y ajustes que falten */
    public function selfRepair()
    {
        JgrMaps::createTable();
        JgrLog::createTable();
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
        if (!(int) $s['OPTIN_ON']) {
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
        if (!ctype_digit((string) $s['MERCHANT_ID'])) {
            JgrLog::page((int) $order->id, 'skipped', $this->l('falta el ID de Merchant Center'));

            return '';
        }

        $data = $this->buildOptinData($order, $s);
        if (!$data['ok']) {
            JgrLog::page((int) $order->id, 'skipped', implode(' y ', $data['missing']));

            return '';
        }
        JgrLog::page((int) $order->id, 'sent');

        return $this->renderOptin($data['fields']) . $this->renderOptinWatcher((int) $order->id);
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

    /**
     * Vigila en el navegador qué hace Google con la ventana de la encuesta y lo apunta en el registro:
     * shown (Google la hizo visible), not_shown (Google la cargó pero la dejó oculta)
     * o blocked (el script de Google no llegó a cargar: bloqueador, cookies, red).
     */
    protected function renderOptinWatcher($idOrder)
    {
        $url = $this->context->link->getModuleLink($this->name, 'log', array(), true);
        $cfg = json_encode(array('u' => $url, 'o' => (int) $idOrder, 's' => JgrLog::sign($idOrder)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return "<script>\n"
            . "(function (c) {\n"
            . "  var done = false, t0 = Date.now();\n"
            . "  function send(st) {\n"
            . "    if (done) { return; } done = true;\n"
            . "    var body = 'o=' + c.o + '&s=' + c.s + '&st=' + st;\n"
            . "    try { if (navigator.sendBeacon && navigator.sendBeacon(c.u, new Blob([body], {type: 'application/x-www-form-urlencoded'}))) { return; } } catch (e) {}\n"
            . "    try { var x = new XMLHttpRequest(); x.open('POST', c.u, true); x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded'); x.send(body); } catch (e) {}\n"
            . "  }\n"
            . "  function frames() {\n"
            . "    var out = [], l = document.getElementsByTagName('iframe');\n"
            . "    for (var i = 0; i < l.length; i++) { if (String(l[i].src || '').indexOf('customerreviews') !== -1) { out.push(l[i]); } }\n"
            . "    return out;\n"
            . "  }\n"
            . "  var timer = setInterval(function () {\n"
            . "    var f = frames();\n"
            . "    for (var i = 0; i < f.length; i++) {\n"
            . "      var cs = window.getComputedStyle(f[i]);\n"
            . "      if (cs.visibility !== 'hidden' && cs.display !== 'none' && f[i].offsetWidth > 50 && f[i].offsetHeight > 50) { clearInterval(timer); send('shown'); return; }\n"
            . "    }\n"
            . "    if (Date.now() - t0 > 20000) {\n"
            . "      clearInterval(timer);\n"
            . "      send(f.length ? 'not_shown' : 'blocked');\n"
            . "    }\n"
            . "  }, 500);\n"
            . "})(" . $cfg . ");\n"
            . "</script>\n";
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
        $html = '';

        if ($this->mapsActive($s)) {
            if (JgrMaps::isStale($s)) {
                JgrMaps::sync($s, $this->context->language->iso_code, 5);
            }
            $this->addFrontAssets();
        }

        return $html . $this->renderMerchantBadge($s);
    }

    protected function renderMerchantBadge(array $s)
    {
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

    /* ------------------------------------------------------------------ */
    /* Reseñas de Google Maps                                              */
    /* ------------------------------------------------------------------ */

    /** ¿Hay algo de Maps que mostrar? (insignia o bloque activos y datos de conexión puestos) */
    protected function mapsActive(array $s)
    {
        return ((int) $s['MAPS_BADGE_ON'] || (int) $s['MAPS_BLOCK_ON'])
            && trim((string) $s['MAPS_PLACE_ID']) !== '' && trim((string) $s['MAPS_API_KEY']) !== '';
    }

    protected function addFrontAssets()
    {
        $c = $this->context->controller;
        if (method_exists($c, 'registerStylesheet')) {
            $c->registerStylesheet('jgr-front', 'modules/' . $this->name . '/views/css/front.css', array('media' => 'all', 'priority' => 150));
            $c->registerJavascript('jgr-front', 'modules/' . $this->name . '/views/js/front.js', array('position' => 'bottom', 'priority' => 150));
        } else {
            $c->addCSS($this->_path . 'views/css/front.css');
            $c->addJS($this->_path . 'views/js/front.js');
        }
    }

    /** Estrellas en HTML (las rellena el CSS según el porcentaje) */
    public function starsHtml($rating)
    {
        $pct = max(0, min(100, round((float) $rating / 5 * 100, 1)));

        return '<span class="jgr-stars" role="img" aria-label="' . Tools::safeOutput(sprintf($this->l('%s de 5 estrellas'), $this->formatRating($rating))) . '"><span style="width:' . str_replace(',', '.', (string) $pct) . '%"></span></span>';
    }

    public function formatRating($rating)
    {
        return number_format((float) $rating, 1, ',', '');
    }

    /** Variables comunes para la insignia de Maps y el bloque; null si no hay datos */
    protected function mapsVars(array $s, $limit)
    {
        $info = JgrMaps::info();
        if (empty($info['synced_at']) || empty($info['count'])) {
            return null;
        }
        $reviews = JgrMaps::reviews($s, $limit);
        foreach ($reviews as &$r) {
            $r['stars'] = $this->starsHtml($r['rating']);
        }
        unset($r);
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $s['MAPS_BADGE_COLOR']) ? $s['MAPS_BADGE_COLOR'] : '#1a73e8';
        $placeId = !empty($info['place_id']) ? $info['place_id'] : $s['MAPS_PLACE_ID'];

        return array(
            'name' => isset($info['name']) ? $info['name'] : '',
            'rating_txt' => $this->formatRating($info['rating']),
            'stars' => $this->starsHtml($info['rating']),
            'count_txt' => sprintf($this->l('%s reseñas'), number_format((int) $info['count'], 0, ',', '.')),
            'write_url' => JgrMaps::writeReviewUrl($placeId),
            'all_url' => JgrMaps::allReviewsUrl($info, $placeId),
            'reviews' => $reviews,
            'color' => $color,
            'card_tpl' => $this->getLocalPath() . 'views/templates/hook/review_card.tpl',
        );
    }

    /** Insignia flotante de Maps, al final de la página */
    public function hookDisplayBeforeBodyClosingTag($params)
    {
        return $this->renderMapsBadge();
    }

    /** PrestaShop 1.6: la insignia va en el pie */
    public function hookDisplayFooter($params)
    {
        if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
            return $this->renderMapsBadge() . $this->renderWidget('displayFooter', array());
        }

        return $this->renderWidget('displayFooter', array());
    }

    protected function renderMapsBadge()
    {
        $s = $this->getSettings();
        if (!(int) $s['MAPS_BADGE_ON'] || !$this->mapsActive($s)) {
            return '';
        }
        if ((int) $s['MAPS_BADGE_HIDE_CHECKOUT'] && $this->isCheckoutPage()) {
            return '';
        }
        $vars = $this->mapsVars($s, (string) $s['MAPS_BADGE_CLICK'] === 'panel' ? max(1, (int) $s['MAPS_PANEL_MAX']) : 1);
        if (!$vars) {
            return '';
        }
        $vars['side'] = (string) $s['MAPS_BADGE_SIDE_POS'] === 'right' ? 'right' : 'left';
        $vars['side_px'] = (int) $s['MAPS_BADGE_SIDE'];
        $vars['bottom_px'] = (int) $s['MAPS_BADGE_BOTTOM'];
        $vars['mside_px'] = (int) $s['MAPS_BADGE_MSIDE'];
        $vars['mbottom_px'] = (int) $s['MAPS_BADGE_MBOTTOM'];
        $vars['mobile'] = (int) $s['MAPS_BADGE_MOBILE'];
        $vars['click'] = (string) $s['MAPS_BADGE_CLICK'] === 'google' ? 'google' : 'panel';
        $vars['closable'] = (int) $s['MAPS_BADGE_CLOSABLE'];

        $this->context->smarty->assign('jgr', $vars);

        return $this->display(__FILE__, 'views/templates/hook/maps_badge.tpl');
    }

    /* Bloque de reseñas: hooks elegidos, {hook h='displayJosraGoogleReviews'} o {widget name='josragooglereviews'} */

    public function renderWidget($hookName, array $configuration)
    {
        $vars = $this->getWidgetVariables($hookName, $configuration);
        if (!$vars) {
            return '';
        }
        $this->context->smarty->assign('jgr', $vars);

        return $this->display(__FILE__, 'views/templates/hook/maps_block.tpl');
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $s = $this->getSettings();
        if (!(int) $s['MAPS_BLOCK_ON'] || !$this->mapsActive($s)) {
            return array();
        }
        // En un hook normal, solo si está elegido (el hook propio y {widget} siempre)
        if ($hookName && isset(self::$blockHooks[$hookName]) && !in_array($hookName, $this->selectedBlockHooks(), true)) {
            return array();
        }
        $vars = $this->mapsVars($s, max(1, (int) $s['MAPS_BLOCK_MAX']));
        if (!$vars) {
            return array();
        }
        $title = Configuration::get('JGR_MAPS_BLOCK_TITLE', (int) $this->context->language->id);
        $vars['title'] = $title !== false ? (string) $title : '';

        return $vars;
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
    /* Configuración (pestañas en classes/JgrAdmin.php)                    */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $admin = new JgrAdmin($this);

        return $admin->render();
    }

    /** Para JgrAdmin: textos traducibles del módulo */
    public function t($text)
    {
        // l() devuelve el texto ya escapado para HTML; JgrAdmin lo escapa donde toca
        return html_entity_decode($this->l($text), ENT_QUOTES, 'UTF-8');
    }
}
