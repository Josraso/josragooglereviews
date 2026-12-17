<?php
/**
 * Configuración del módulo por pestañas.
 *
 * Cada pestaña guarda solo sus propios ajustes, así que guardar una no toca las demás.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JgrAdmin
{
    /** @var Josragooglereviews */
    protected $module;

    /** @var Context */
    protected $context;

    protected $tab;

    public function __construct($module)
    {
        $this->module = $module;
        $this->context = Context::getContext();
        $tab = (string) Tools::getValue('jgr_tab', 'general');
        $this->tab = isset($this->tabs()[$tab]) ? $tab : 'general';
    }

    protected function l($text)
    {
        return $this->module->t($text);
    }

    protected function tabs()
    {
        return array(
            'general' => array('label' => 'General', 'icon' => 'icon-cogs'),
            'optin' => array('label' => 'Encuesta tras el pedido', 'icon' => 'icon-check'),
            'badge' => array('label' => 'Insignia de vendedor', 'icon' => 'icon-certificate'),
            'maps' => array('label' => 'Google Maps: conexión', 'icon' => 'icon-map-marker'),
            'maps_badge' => array('label' => 'Google Maps: insignia', 'icon' => 'icon-star'),
            'maps_block' => array('label' => 'Google Maps: bloque de reseñas', 'icon' => 'icon-comments'),
            'log' => array('label' => 'Registro de la encuesta', 'icon' => 'icon-list'),
            'check' => array('label' => 'Comprobar', 'icon' => 'icon-search'),
        );
    }

    /** Ajustes de cada pestaña: clave => tipo y límites */
    protected function schema($tab)
    {
        $px = array('type' => 'int', 'min' => 0, 'max' => 2000);
        $all = array(
            'general' => array(
                'MERCHANT_ID' => array('type' => 'digits'),
            ),
            'optin' => array(
                'OPTIN_ON' => array('type' => 'bool'),
                'OPTIN_STYLE' => array('type' => 'select', 'options' => Josragooglereviews::$optinStyles),
                'GROUPS' => array('type' => 'groups'),
                'DATE_SOURCE' => array('type' => 'select', 'options' => Josragooglereviews::$dateSources),
                'DAYS' => array('type' => 'int', 'min' => 0, 'max' => 90),
                'WORKDAYS' => array('type' => 'bool'),
                'HOLIDAYS' => array('type' => 'holidays'),
                'SEND_GTIN' => array('type' => 'bool'),
            ),
            'badge' => array(
                'BADGE_ON' => array('type' => 'bool'),
                'BADGE_POS' => array('type' => 'select', 'options' => Josragooglereviews::$badgePositions),
                'BADGE_BOTTOM' => $px,
                'BADGE_SIDE' => $px,
                'BADGE_MBOTTOM' => $px,
                'BADGE_MSIDE' => $px,
                'BADGE_MOBILE' => array('type' => 'bool'),
                'BADGE_HIDE_CHECKOUT' => array('type' => 'bool'),
            ),
            'maps' => array(
                'MAPS_PLACE_ID' => array('type' => 'token', 'label' => 'el Place ID'),
                'MAPS_API_KEY' => array('type' => 'token', 'label' => 'la clave de la API'),
                'MAPS_REFRESH' => array('type' => 'select', 'options' => $this->refreshOptions()),
                'MAPS_MIN_RATING' => array('type' => 'select', 'options' => $this->minRatingOptions()),
                'MAPS_ORIGINAL' => array('type' => 'bool'),
            ),
            'maps_badge' => array(
                'MAPS_BADGE_ON' => array('type' => 'bool'),
                'MAPS_BADGE_SIDE_POS' => array('type' => 'select', 'options' => $this->sideOptions()),
                'MAPS_BADGE_BOTTOM' => $px,
                'MAPS_BADGE_SIDE' => $px,
                'MAPS_BADGE_MBOTTOM' => $px,
                'MAPS_BADGE_MSIDE' => $px,
                'MAPS_BADGE_COLOR' => array('type' => 'color'),
                'MAPS_BADGE_CLICK' => array('type' => 'select', 'options' => $this->clickOptions()),
                'MAPS_PANEL_MAX' => array('type' => 'int', 'min' => 1, 'max' => 100),
                'MAPS_BADGE_MOBILE' => array('type' => 'bool'),
                'MAPS_BADGE_HIDE_CHECKOUT' => array('type' => 'bool'),
                'MAPS_BADGE_CLOSABLE' => array('type' => 'bool'),
            ),
            'maps_block' => array(
                'MAPS_BLOCK_ON' => array('type' => 'bool'),
                'MAPS_BLOCK_TITLE' => array('type' => 'lang_text'),
                'MAPS_BLOCK_HOOKS' => array('type' => 'hooks'),
                'MAPS_BLOCK_MAX' => array('type' => 'int', 'min' => 1, 'max' => 100),
            ),
            'check' => array(),
        );

        return isset($all[$tab]) ? $all[$tab] : array();
    }

    protected function refreshOptions()
    {
        return array('6' => 'Cada 6 horas', '12' => 'Cada 12 horas', '24' => 'Una vez al día', '48' => 'Cada 2 días', '168' => 'Una vez a la semana');
    }

    protected function minRatingOptions()
    {
        return array('1' => 'Todas', '2' => '2 estrellas o más', '3' => '3 estrellas o más', '4' => '4 estrellas o más', '5' => 'Solo las de 5 estrellas');
    }

    protected function sideOptions()
    {
        return array('left' => 'Abajo a la izquierda', 'right' => 'Abajo a la derecha');
    }

    protected function clickOptions()
    {
        return array('panel' => 'Abre un panel con las reseñas', 'google' => 'Abre la ficha de Google');
    }

    public function configUrl($tab = null)
    {
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) : '';

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . ($adminDir !== '' ? $adminDir . '/' : '')
            . 'index.php?controller=AdminModules&configure=' . $this->module->name
            . '&tab_module=' . $this->module->tab . '&module_name=' . $this->module->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules')
            . '&jgr_tab=' . ($tab !== null ? $tab : $this->tab);
    }

    /* ------------------------------------------------------------------ */
    /* Página                                                              */
    /* ------------------------------------------------------------------ */

    public function render()
    {
        $updater = $this->module->getUpdater();
        $output = $updater->processRequest();
        $this->module->selfRepair();

        if (Tools::isSubmit('submitJgrSave')) {
            $output .= $this->save();
        }
        if (Tools::isSubmit('submitJgrSync')) {
            $output .= $this->syncNow();
        }
        if (Tools::isSubmit('submitJgrCheck')) {
            $output .= $this->requirementsCheck();
        }

        $s = $this->module->getSettings();
        if (!ctype_digit((string) $s['MERCHANT_ID']) && in_array($this->tab, array('general', 'optin', 'badge'), true)) {
            $output .= $this->module->displayWarning($this->l('Falta el ID de Merchant Center (pestaña General): hasta que lo pongas no sale ni la encuesta ni la insignia de vendedor.'));
        }

        $content = $this->renderTabs() . $this->renderTabContent();

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $content
            : $output . $content . $panel;
    }

    protected function renderTabs()
    {
        $html = '<div class="panel"><div class="panel-heading"><i class="icon-star"></i> '
            . Tools::safeOutput($this->module->displayName) . ' <span class="badge">v' . Tools::safeOutput($this->module->version) . '</span></div>'
            . '<ul class="nav nav-tabs">';
        foreach ($this->tabs() as $key => $t) {
            $html .= '<li class="' . ($key === $this->tab ? 'active' : '') . '"><a href="' . Tools::safeOutput($this->configUrl($key)) . '">'
                . '<i class="' . $t['icon'] . '"></i> ' . Tools::safeOutput($this->l($t['label'])) . '</a></li>';
        }

        return $html . '</ul></div>';
    }

    protected function renderTabContent()
    {
        switch ($this->tab) {
            case 'optin':
                return $this->renderForm($this->optinInputs(), 'Encuesta tras el pedido', 'icon-check') . $this->renderPreview();
            case 'badge':
                return $this->renderBadgeHelp() . $this->renderForm($this->badgeInputs(), 'Insignia de vendedor (Merchant Center)', 'icon-certificate');
            case 'maps':
                return $this->renderMapsHelp() . $this->renderMapsStatus() . $this->renderForm($this->mapsInputs(), 'Conexión con la ficha de Google Maps', 'icon-map-marker');
            case 'maps_badge':
                return $this->renderMapsNotReady() . $this->renderForm($this->mapsBadgeInputs(), 'Insignia flotante con las estrellas de Google Maps', 'icon-star');
            case 'maps_block':
                return $this->renderMapsNotReady() . $this->renderBlockHelp() . $this->renderForm($this->mapsBlockInputs(), 'Bloque de reseñas de Google Maps', 'icon-comments');
            case 'log':
                return $this->renderLog();
            case 'check':
                return $this->renderCheckPanel();
            default:
                return $this->renderHelp() . $this->renderForm($this->generalInputs(), 'Cuenta de Google Merchant Center', 'icon-google');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Guardar                                                             */
    /* ------------------------------------------------------------------ */

    protected function save()
    {
        $schema = $this->schema($this->tab);
        if (!$schema) {
            return '';
        }
        $before = $this->module->getSettings();
        $values = array();
        $langValues = array();
        $errors = array();
        $warnings = array();

        foreach ($schema as $key => $def) {
            switch ($def['type']) {
                case 'bool':
                    $values[$key] = (int) Tools::getValue($key, 0) ? 1 : 0;
                    break;
                case 'int':
                    $v = trim((string) Tools::getValue($key));
                    if (!ctype_digit($v) || (int) $v < $def['min'] || (int) $v > $def['max']) {
                        $errors[] = sprintf($this->l('«%1$s» tiene que ser un número entre %2$d y %3$d.'), $this->fieldLabel($key), $def['min'], $def['max']);
                    }
                    $values[$key] = (int) $v;
                    break;
                case 'select':
                    $v = (string) Tools::getValue($key);
                    $values[$key] = isset($def['options'][$v]) ? $v : (string) $before[$key];
                    break;
                case 'digits':
                    $v = trim((string) Tools::getValue($key));
                    if ($v !== '' && !ctype_digit($v)) {
                        $errors[] = $this->l('El ID de Merchant Center solo lleva números (lo ves arriba a la izquierda en Merchant Center).');
                    }
                    $values[$key] = $v;
                    break;
                case 'token':
                    $v = trim((string) Tools::getValue($key));
                    if ($v !== '' && !preg_match('/^[A-Za-z0-9_\-]{10,300}$/', $v)) {
                        $errors[] = sprintf($this->l('Revisa %s: solo lleva letras, números, guiones y guiones bajos, sin espacios.'), $def['label']);
                    }
                    $values[$key] = $v;
                    break;
                case 'color':
                    $v = trim((string) Tools::getValue($key));
                    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                        $errors[] = $this->l('El color tiene que ir como #RRGGBB, por ejemplo #1a73e8.');
                    }
                    $values[$key] = Tools::strtolower($v);
                    break;
                case 'holidays':
                    $v = (string) Tools::getValue($key);
                    $parsed = $this->module->parseHolidays($v);
                    if ($parsed['invalid']) {
                        $errors[] = sprintf(
                            $this->l('Estos festivos no se entienden: %s. Ponlos como dd/mm (todos los años) o dd/mm/aaaa, uno por línea.'),
                            implode(', ', array_map('Tools::safeOutput', $parsed['invalid']))
                        );
                    }
                    $values[$key] = trim($v);
                    break;
                case 'groups':
                    $ids = array();
                    foreach ($this->groupOptions() as $g) {
                        if ($this->checkboxOn('GROUP_' . (int) $g['id'])) {
                            $ids[] = (int) $g['id'];
                        }
                    }
                    if (!$ids && Tools::getValue('OPTIN_ON')) {
                        $warnings[] = $this->l('No has marcado ningún grupo de clientes: la encuesta no le saldrá a nadie.');
                    }
                    $values[$key] = implode(',', $ids);
                    break;
                case 'hooks':
                    $hooks = array();
                    foreach (array_keys(Josragooglereviews::$blockHooks) as $h) {
                        if ($this->checkboxOn('BHOOK_' . $h)) {
                            $hooks[] = $h;
                        }
                    }
                    $values[$key] = implode(',', $hooks);
                    break;
                case 'lang_text':
                    foreach (Language::getLanguages(false) as $lang) {
                        $langValues[$key][(int) $lang['id_lang']] = trim(strip_tags((string) Tools::getValue($key . '_' . (int) $lang['id_lang'])));
                    }
                    break;
            }
        }

        if ($errors) {
            return $this->module->displayError(implode('<br>', array_unique($errors)) . '<br>' . $this->l('No se ha guardado nada.'));
        }

        foreach ($values as $key => $value) {
            Configuration::updateValue(Josragooglereviews::PREFIX . $key, $value);
        }
        foreach ($langValues as $key => $value) {
            Configuration::updateValue(Josragooglereviews::PREFIX . $key, $value);
        }
        if ($this->tab === 'maps_block') {
            $this->module->syncBlockHooks();
        }

        $out = $this->module->displayConfirmation($this->l('Configuración guardada.'));
        foreach ($warnings as $w) {
            $out .= $this->module->displayWarning($w);
        }

        // Con Place ID o clave nuevos se comprueba la conexión en ese momento
        if ($this->tab === 'maps' && $values['MAPS_PLACE_ID'] !== '' && $values['MAPS_API_KEY'] !== ''
            && ($values['MAPS_PLACE_ID'] !== $before['MAPS_PLACE_ID'] || $values['MAPS_API_KEY'] !== $before['MAPS_API_KEY'])) {
            if ($values['MAPS_PLACE_ID'] !== $before['MAPS_PLACE_ID']) {
                // Otra ficha: las reseñas guardadas de la anterior ya no valen
                Db::getInstance()->delete('jgr_review', '`id_shop` = ' . (int) $this->context->shop->id);
            }
            $out .= $this->syncNow();
        }

        return $out;
    }

    protected function syncNow()
    {
        $s = $this->module->getSettings();
        $result = JgrMaps::sync($s, $this->defaultIso(), 15);
        if ($result !== true) {
            return $this->module->displayError(Tools::safeOutput($result));
        }
        $info = JgrMaps::info();

        return $this->module->displayConfirmation(sprintf(
            $this->l('Conectado con la ficha «%1$s»: %2$s estrellas con %3$s reseñas. Google ha enviado %4$d reseñas con texto (ya hay %5$d guardadas).'),
            Tools::safeOutput($info['name']),
            $this->module->formatRating($info['rating']),
            number_format((int) $info['count'], 0, ',', '.'),
            (int) $info['fetched'],
            JgrMaps::countStored()
        ));
    }

    protected function defaultIso()
    {
        $lang = new Language((int) Configuration::get('PS_LANG_DEFAULT'));

        return Validate::isLoadedObject($lang) ? $lang->iso_code : 'es';
    }

    protected function fieldLabel($key)
    {
        foreach (array('optinInputs', 'badgeInputs', 'mapsInputs', 'mapsBadgeInputs', 'mapsBlockInputs', 'generalInputs') as $m) {
            foreach ($this->$m() as $input) {
                if (isset($input['name']) && $input['name'] === $key) {
                    return $input['label'];
                }
            }
        }

        return $key;
    }

    /** Las casillas de HelperForm envían «on» (no 1) y nada si no están marcadas */
    protected function checkboxOn($name)
    {
        $v = Tools::getValue($name, '');

        return $v !== '' && $v !== '0' && $v !== false;
    }

    /* ------------------------------------------------------------------ */
    /* Formularios                                                         */
    /* ------------------------------------------------------------------ */

    protected function sw($name, $label, $desc = '')
    {
        $f = array(
            'type' => 'switch',
            'name' => $name,
            'label' => $this->l($label),
            'is_bool' => true,
            'values' => array(
                array('id' => $name . '_on', 'value' => 1, 'label' => $this->l('Sí')),
                array('id' => $name . '_off', 'value' => 0, 'label' => $this->l('No')),
            ),
        );
        if ($desc !== '') {
            $f['desc'] = $this->l($desc);
        }

        return $f;
    }

    protected function select($name, $label, array $list, $desc = '')
    {
        $q = array();
        foreach ($list as $id => $n) {
            $q[] = array('id' => $id, 'name' => $this->l($n));
        }
        $f = array('type' => 'select', 'name' => $name, 'label' => $this->l($label), 'options' => array('query' => $q, 'id' => 'id', 'name' => 'name'));
        if ($desc !== '') {
            $f['desc'] = $desc;
        }

        return $f;
    }

    protected function px($name, $label, $desc = '')
    {
        return array('type' => 'text', 'name' => $name, 'label' => $this->l($label), 'suffix' => 'px', 'class' => 'fixed-width-sm', 'desc' => $this->l($desc));
    }

    protected function generalInputs()
    {
        return array(
            array(
                'type' => 'text',
                'name' => 'MERCHANT_ID',
                'label' => $this->l('ID de Merchant Center'),
                'class' => 'fixed-width-xl',
                'desc' => $this->l('El número que sale arriba a la izquierda en Merchant Center. Lo usan la encuesta y la insignia de vendedor.'),
            ),
        );
    }

    protected function optinInputs()
    {
        $dodOn = Module::isInstalled('dateofdelivery') && Module::isEnabled('dateofdelivery');

        return array(
            $this->sw('OPTIN_ON', 'Mostrar la encuesta'),
            $this->select('OPTIN_STYLE', 'Dónde sale el aviso', Josragooglereviews::$optinStyles),
            array(
                'type' => 'checkbox',
                'name' => 'GROUP',
                'label' => $this->l('Enviar a estos grupos'),
                'values' => array('query' => $this->groupOptions(), 'id' => 'id', 'name' => 'name'),
                'desc' => $this->l('Solo se pide opinión a los clientes cuyo grupo por defecto esté marcado. Por ejemplo, desmarca talleres o distribuidores si no quieres que valoren.'),
            ),
            $this->select('DATE_SOURCE', 'Fecha estimada de entrega', Josragooglereviews::$dateSources, $dodOn
                ? $this->l('El módulo Fecha de entrega está instalado: se usa la fecha que calcula para cada pedido según el transportista y la zona. Si un pedido no la tiene (transportista sin plazo o productos sin stock), se usan los días de abajo.')
                : $this->l('El módulo Fecha de entrega no está instalado o está desactivado: se usan los días de abajo.')),
            array(
                'type' => 'text',
                'name' => 'DAYS',
                'label' => $this->l('Días hasta la entrega'),
                'class' => 'fixed-width-sm',
                'desc' => $this->l('Se suman a la fecha del pedido cuando no la da el módulo Fecha de entrega. Google manda el correo de la encuesta unos días después de esa fecha.'),
            ),
            $this->sw('WORKDAYS', 'Contar solo días laborables', 'Sin sábados, domingos ni los festivos de abajo.'),
            array(
                'type' => 'textarea',
                'name' => 'HOLIDAYS',
                'label' => $this->l('Festivos'),
                'rows' => 5,
                'class' => 'fixed-width-xxl',
                'desc' => $this->l('Uno por línea. dd/mm para los que se repiten cada año (25/12) o dd/mm/aaaa para uno concreto (02/04/2027).'),
            ),
            $this->sw('SEND_GTIN', 'Enviar el EAN de los productos', 'Solo se envían los EAN13 o UPC con el dígito de control correcto. Los productos sin EAN no impiden la encuesta.'),
        );
    }

    protected function badgeInputs()
    {
        return array(
            $this->sw('BADGE_ON', 'Mostrar la insignia'),
            $this->select('BADGE_POS', 'Posición', Josragooglereviews::$badgePositions),
            $this->px('BADGE_BOTTOM', 'Altura desde abajo (ordenador)', 'Súbela si tapa otro botón, por ejemplo el de las cookies o el chat. Google pone 36.'),
            $this->px('BADGE_SIDE', 'Separación del lateral (ordenador)', 'Google pone 36.'),
            $this->px('BADGE_MBOTTOM', 'Altura desde abajo (móvil)', 'Google pone 46.'),
            $this->px('BADGE_MSIDE', 'Separación del lateral (móvil)', 'Google pone 16.'),
            $this->sw('BADGE_MOBILE', 'Mostrarla en el móvil'),
            $this->sw('BADGE_HIDE_CHECKOUT', 'Ocultarla en el carrito y la compra', 'Para que no moleste mientras el cliente paga.'),
        );
    }

    protected function mapsInputs()
    {
        return array(
            array(
                'type' => 'text',
                'name' => 'MAPS_PLACE_ID',
                'label' => $this->l('Place ID de la ficha'),
                'class' => 'fixed-width-xxl',
                'desc' => $this->l('Empieza por «ChIJ». Paso 1 de la guía de arriba.'),
            ),
            array(
                'type' => 'text',
                'name' => 'MAPS_API_KEY',
                'label' => $this->l('Clave de la API de Google'),
                'class' => 'fixed-width-xxl',
                'desc' => $this->l('Empieza por «AIza». Paso 2 de la guía de arriba. Solo la usa el servidor de la tienda: no se muestra en la web.'),
            ),
            $this->select('MAPS_REFRESH', 'Actualizar los datos', $this->refreshOptions(), $this->l('Cada consulta cuenta en tu cuenta de Google Cloud; una al día apenas gasta. Las reseñas que van llegando se guardan, así que con el tiempo se juntan más de las 5 que da Google cada vez.')),
            $this->select('MAPS_MIN_RATING', 'Reseñas que se muestran', $this->minRatingOptions(), $this->l('La puntuación media y el total siempre son los de Google, con todas las reseñas.')),
            $this->sw('MAPS_ORIGINAL', 'Texto en el idioma original', 'Si está en No, Google da el texto traducido al idioma de la tienda.'),
        );
    }

    protected function mapsBadgeInputs()
    {
        return array(
            $this->sw('MAPS_BADGE_ON', 'Mostrar la insignia', 'Recuadro flotante con el logo de Google, la puntuación, las estrellas y el número de reseñas.'),
            $this->select('MAPS_BADGE_SIDE_POS', 'Posición', $this->sideOptions()),
            $this->px('MAPS_BADGE_BOTTOM', 'Altura desde abajo (ordenador)', 'Súbela o bájala para que no tape el botón de cookies o el chat.'),
            $this->px('MAPS_BADGE_SIDE', 'Separación del lateral (ordenador)'),
            $this->px('MAPS_BADGE_MBOTTOM', 'Altura desde abajo (móvil)'),
            $this->px('MAPS_BADGE_MSIDE', 'Separación del lateral (móvil)'),
            array('type' => 'color', 'name' => 'MAPS_BADGE_COLOR', 'label' => $this->l('Color'), 'desc' => $this->l('Raya de arriba de la insignia y del panel, botones y avatares sin foto. Formato #RRGGBB.')),
            $this->select('MAPS_BADGE_CLICK', 'Al pulsar la insignia', $this->clickOptions()),
            array('type' => 'text', 'name' => 'MAPS_PANEL_MAX', 'label' => $this->l('Reseñas en el panel'), 'class' => 'fixed-width-sm', 'desc' => $this->l('Las más recientes de las que hay guardadas.')),
            $this->sw('MAPS_BADGE_MOBILE', 'Mostrarla en el móvil'),
            $this->sw('MAPS_BADGE_HIDE_CHECKOUT', 'Ocultarla en el carrito y la compra'),
            $this->sw('MAPS_BADGE_CLOSABLE', 'El cliente puede cerrarla', 'Con una × pequeña; no vuelve a salir hasta que cierre el navegador.'),
        );
    }

    protected function mapsBlockInputs()
    {
        $hooks = array();
        foreach (Josragooglereviews::$blockHooks as $h => $label) {
            $hooks[] = array('id' => $h, 'name' => $this->l($label));
        }

        return array(
            $this->sw('MAPS_BLOCK_ON', 'Mostrar el bloque'),
            array('type' => 'text', 'name' => 'MAPS_BLOCK_TITLE', 'label' => $this->l('Título'), 'lang' => true, 'desc' => $this->l('Opcional. Por ejemplo: «Lo que dicen nuestros clientes».')),
            array(
                'type' => 'checkbox',
                'name' => 'BHOOK',
                'label' => $this->l('Dónde sale'),
                'values' => array('query' => $hooks, 'id' => 'id', 'name' => 'name'),
                'desc' => $this->l('Además de en estos sitios, puedes ponerlo donde quieras (ver el recuadro de arriba).'),
            ),
            array('type' => 'text', 'name' => 'MAPS_BLOCK_MAX', 'label' => $this->l('Reseñas en el bloque'), 'class' => 'fixed-width-sm', 'desc' => $this->l('Las más recientes de las que hay guardadas; se pasan con las flechas.')),
        );
    }

    protected function renderForm(array $inputs, $title, $icon)
    {
        $helper = new HelperForm();
        $helper->module = $this->module;
        $helper->name_controller = $this->module->name;
        $helper->identifier = 'id_module';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->configUrl();
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->show_toolbar = false;
        $helper->submit_action = 'submitJgrSave';

        $s = $this->module->getSettings();
        $values = $s;
        $posted = Tools::isSubmit('submitJgrSave');

        $allowed = (string) $s['GROUPS'] === 'all' ? array_map(function ($g) {
            return (int) $g['id'];
        }, $this->groupOptions()) : array_map('intval', explode(',', (string) $s['GROUPS']));
        foreach ($this->groupOptions() as $g) {
            $values['GROUP_' . $g['id']] = $posted ? ($this->checkboxOn('GROUP_' . $g['id']) ? 1 : 0) : (in_array((int) $g['id'], $allowed, true) ? 1 : 0);
        }
        $selectedHooks = $this->module->selectedBlockHooks();
        foreach (array_keys(Josragooglereviews::$blockHooks) as $h) {
            $values['BHOOK_' . $h] = $posted ? ($this->checkboxOn('BHOOK_' . $h) ? 1 : 0) : (in_array($h, $selectedHooks, true) ? 1 : 0);
        }
        foreach (Language::getLanguages(false) as $lang) {
            $id = (int) $lang['id_lang'];
            $v = Configuration::get('JGR_MAPS_BLOCK_TITLE', $id);
            $values['MAPS_BLOCK_TITLE'][$id] = $posted ? (string) Tools::getValue('MAPS_BLOCK_TITLE_' . $id) : ($v !== false ? (string) $v : '');
        }
        if ($posted) {
            foreach ($this->schema($this->tab) as $key => $def) {
                if (!in_array($def['type'], array('groups', 'hooks', 'lang_text', 'bool'), true)) {
                    $values[$key] = Tools::getValue($key, $values[$key]);
                }
            }
        }
        $helper->tpl_vars = array('fields_value' => $values, 'languages' => $helper->languages, 'id_language' => $this->context->language->id);

        return $helper->generateForm(array(array('form' => array(
            'legend' => array('title' => $this->l($title), 'icon' => $icon),
            'input' => $inputs,
            'submit' => array('title' => $this->l('Guardar'), 'name' => 'submitJgrSave'),
        ))));
    }

    protected function groupOptions()
    {
        $out = array();
        foreach (Group::getGroups((int) $this->context->language->id) as $g) {
            $out[] = array('id' => (int) $g['id_group'], 'name' => $g['name']);
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Paneles de ayuda y estado                                           */
    /* ------------------------------------------------------------------ */

    protected function panel($title, $icon, $body)
    {
        return '<div class="panel"><div class="panel-heading"><i class="' . $icon . '"></i> ' . Tools::safeOutput($this->l($title)) . '</div>' . $body . '</div>';
    }

    protected function renderHelp()
    {
        return $this->panel('Qué hace cada parte', 'icon-info-circle',
            '<p><strong>' . $this->l('Google tiene dos sistemas de opiniones que no se mezclan:') . '</strong></p><ul>'
            . '<li><strong>' . $this->l('Reseñas de Clientes en Google (Merchant Center)') . '</strong>: '
            . Tools::safeOutput($this->l('al terminar un pedido Google pregunta al cliente si quiere valorar la tienda y, unos días después de la entrega, le manda la encuesta. Dan las estrellas de vendedor en Google Shopping y en los anuncios. Pestañas «Encuesta tras el pedido» e «Insignia de vendedor».')) . '</li>'
            . '<li><strong>' . $this->l('Reseñas de la ficha de Google Maps (Perfil de Empresa)') . '</strong>: '
            . Tools::safeOutput($this->l('las que dejan los clientes en Maps. Se muestran en la web con una insignia flotante con estrellas y un bloque de reseñas. Pestañas «Google Maps».')) . '</li>'
            . '</ul>'
            . '<p>' . Tools::safeOutput($this->l('Requisitos de Google para la encuesta: las páginas empiezan por <!DOCTYPE html>, la tienda va por HTTPS, la confirmación del pedido está en el propio dominio y no se pone con Google Tag Manager (este módulo lo pone directo). Puedes comprobarlo en la pestaña «Comprobar».')) . '</p>'
        );
    }

    protected function renderBadgeHelp()
    {
        return $this->panel('Cómo funciona esta insignia', 'icon-info-circle',
            '<p>' . Tools::safeOutput($this->l('Es el widget oficial de Google con la puntuación de vendedor de Merchant Center. Google solo la pinta si tiene datos suficientes de «Calidad de la tienda» para el país del visitante y la valoración de envíos y devoluciones está por encima de «Buena»; si no, no se ve nada aunque el código esté bien puesto. Solo admite posición abajo a la izquierda o a la derecha y márgenes, no colores.')) . '</p>'
            . '<p>' . Tools::safeOutput($this->l('Si quieres enseñar la puntuación de Google Maps, usa la pestaña «Google Maps: insignia».')) . '</p>'
        );
    }

    protected function renderMapsHelp()
    {
        $li = function ($html) {
            return '<li style="margin-bottom:6px">' . $html . '</li>';
        };
        $a = function ($url, $text) {
            return '<a href="' . $url . '" target="_blank" rel="noopener"><strong>' . $text . '</strong></a>';
        };

        return $this->panel('Guía: cómo conseguir los dos datos (una sola vez, unos 10 minutos)', 'icon-book',
            '<h4>1. ' . $this->l('Place ID de la ficha → casilla «Place ID de la ficha»') . '</h4><ol>'
            . $li(sprintf($this->l('Abre el %s de Google.'), $a('https://developers.google.com/maps/documentation/places/web-service/place-id', $this->l('buscador de Place ID'))))
            . $li($this->l('En el mapa, escribe el nombre del negocio como sale en Google Maps (por ejemplo «Sevimotor») y elígelo en la lista.'))
            . $li($this->l('Sale un globo con el nombre y debajo <strong>Place ID: ChIJ…</strong>. Copia ese código entero y pégalo abajo, en «Place ID de la ficha».'))
            . '</ol>'
            . '<h4>2. ' . $this->l('Clave de Google → casilla «Clave de la API de Google»') . '</h4><ol>'
            . $li(sprintf($this->l('Entra en %s con la cuenta de Google de la empresa y acepta las condiciones si las pide.'), $a('https://console.cloud.google.com/', 'Google Cloud Console')))
            . $li($this->l('Arriba a la izquierda, junto al logo, pulsa el selector de proyecto > <strong>Proyecto nuevo</strong>. Ponle un nombre (por ejemplo «Reseñas tienda») y <strong>Crear</strong>. Comprueba que queda seleccionado arriba.'))
            . $li(sprintf($this->l('Activa la facturación del proyecto en %s (pide una tarjeta). Google regala 1.000 consultas al mes de este tipo; el módulo hace una al día, unas 30 al mes, así que no se cobra nada.'), $a('https://console.cloud.google.com/billing', $this->l('Facturación'))))
            . $li(sprintf($this->l('Abre %s y pulsa <strong>Habilitar</strong>. Tiene que ser la que pone «(New)».'), $a('https://console.cloud.google.com/apis/library/places.googleapis.com', 'Places API (New)')))
            . $li(sprintf($this->l('Ve a %s > <strong>Crear credenciales</strong> > <strong>Clave de API</strong>. Copia la clave que sale (empieza por «AIza…») y pégala abajo, en «Clave de la API de Google».'), $a('https://console.cloud.google.com/apis/credentials', $this->l('APIs y servicios > Credenciales'))))
            . $li($this->l('Recomendado: en esa misma clave pulsa <strong>Editar</strong>. En «Restricciones de API» marca <strong>Restringir clave</strong> y elige solo «Places API (New)». En «Restricciones de aplicaciones» deja <strong>Ninguna</strong> o pon la IP del servidor; no elijas «Sitios web», porque la consulta la hace el servidor de la tienda y no el navegador. Guarda.'))
            . $li($this->l('Opcional, para estar tranquilo con el gasto: en Places API (New) > <strong>Cuotas</strong>, baja el límite diario de peticiones a 50.'))
            . '</ol>'
            . '<h4>3. ' . $this->l('Guardar') . '</h4>'
            . '<p>' . $this->l('Pega los dos datos abajo y pulsa <strong>Guardar</strong>: el módulo se conecta en ese momento y arriba sale la ficha, la nota y cuántas reseñas trae. Si Google contesta con un error, sale el motivo (clave sin la API activada, sin facturación, Place ID mal copiado…). Luego activa la insignia o el bloque en sus pestañas.') . '</p>'
            . '<p class="help-block">' . $this->l('Google da la nota media, el total y como mucho 5 reseñas de texto por consulta. El módulo las va guardando, así que con los días se juntan más.') . '</p>'
        );
    }

    protected function renderMapsStatus()
    {
        $info = JgrMaps::info();
        $body = '';
        if (empty($info['synced_at']) && empty($info['error'])) {
            $body .= '<p>' . $this->l('Todavía no se ha conectado con Google. Pon el Place ID y la clave abajo y guarda.') . '</p>';
        } else {
            if (!empty($info['synced_at'])) {
                $body .= '<table class="table"><tbody>'
                    . '<tr><th style="width:240px">' . $this->l('Ficha') . '</th><td>' . Tools::safeOutput(isset($info['name']) ? $info['name'] : '') . (!empty($info['uri']) ? ' <a href="' . Tools::safeOutput($info['uri']) . '" target="_blank" rel="noopener">' . $this->l('abrir en Google Maps') . '</a>' : '') . '</td></tr>'
                    . '<tr><th>' . $this->l('Puntuación') . '</th><td>' . $this->module->formatRating($info['rating']) . ' / 5 · ' . number_format((int) $info['count'], 0, ',', '.') . ' ' . $this->l('reseñas') . '</td></tr>'
                    . '<tr><th>' . $this->l('Reseñas de texto guardadas') . '</th><td>' . JgrMaps::countStored() . '</td></tr>'
                    . '<tr><th>' . $this->l('Última actualización') . '</th><td>' . date('d/m/Y H:i', (int) $info['synced_at']) . '</td></tr>'
                    . '</tbody></table>';
            }
            if (!empty($info['error'])) {
                $body .= '<div class="alert alert-danger">' . (!empty($info['error_at']) ? date('d/m/Y H:i', (int) $info['error_at']) . ': ' : '') . Tools::safeOutput($info['error']) . '</div>';
            }
        }

        return '<form method="post" action="' . Tools::safeOutput($this->configUrl()) . '">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-refresh"></i> ' . $this->l('Estado de la conexión') . '</div>' . $body
            . '<div class="panel-footer"><button type="submit" name="submitJgrSync" value="1" class="btn btn-default"><i class="icon-refresh"></i> ' . $this->l('Actualizar ahora') . '</button></div>'
            . '</div></form>';
    }

    protected function renderMapsNotReady()
    {
        $s = $this->module->getSettings();
        $info = JgrMaps::info();
        if (trim((string) $s['MAPS_PLACE_ID']) === '' || trim((string) $s['MAPS_API_KEY']) === '' || empty($info['synced_at'])) {
            return $this->module->displayWarning(sprintf(
                $this->l('Primero conecta la ficha en la pestaña %s: hasta entonces no se muestra nada en la tienda.'),
                '<a href="' . Tools::safeOutput($this->configUrl('maps')) . '">' . $this->l('Google Maps: conexión') . '</a>'
            ));
        }

        return '';
    }

    protected function renderBlockHelp()
    {
        return $this->panel('Ponerlo donde quieras', 'icon-info-circle',
            '<p>' . Tools::safeOutput($this->l('Además de los sitios de la lista, el bloque sale donde pongas una de estas líneas en una plantilla del tema (por ejemplo en el tema hijo):')) . '</p>'
            . '<pre>{hook h=\'' . Josragooglereviews::CUSTOM_HOOK . '\'}</pre>'
            . '<pre>{widget name=\'josragooglereviews\'}</pre>'
            . '<p>' . Tools::safeOutput($this->l('En las páginas hechas con el maquetador del tema (Elementor de Warehouse), usa el elemento de módulo o widget de PrestaShop y elige este módulo.')) . '</p>'
        );
    }

    /** Lo que se mandaría a Google con el último pedido de la tienda */
    protected function renderPreview()
    {
        $idOrder = (int) Db::getInstance()->getValue(
            'SELECT MAX(`id_order`) FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_shop` = ' . (int) $this->context->shop->id
        );
        if ($idOrder <= 0) {
            return $this->panel('Datos que se envían a Google (último pedido)', 'icon-eye', '<p>' . $this->l('Todavía no hay pedidos en esta tienda.') . '</p>');
        }
        $s = $this->module->getSettings();
        $order = new Order($idOrder);
        $data = $this->module->buildOptinData($order, $s);
        $f = $data['fields'];
        $dateInfo = $this->module->deliveryDateInfo($order, $s);

        $rows = array(
            $this->l('Pedido') => $f['order_id'] . ' (' . Tools::displayDate($order->date_add) . ')',
            $this->l('Email') => $f['email'],
            $this->l('País de entrega') => $f['delivery_country'],
            $this->l('Fecha estimada de entrega') => date('d/m/Y', strtotime($f['estimated_delivery_date'])) . ' — ' . $dateInfo['source'],
            $this->l('EAN de los productos') => !empty($f['products'])
                ? implode(', ', array_map(function ($p) {
                    return $p['gtin'];
                }, $f['products']))
                : ((int) $s['SEND_GTIN'] ? $this->l('ninguno válido en este pedido (la encuesta sale igual)') : $this->l('desactivado')),
        );
        $html = '<table class="table"><tbody>';
        foreach ($rows as $label => $value) {
            $html .= '<tr><th style="width:240px">' . Tools::safeOutput($label) . '</th><td>' . Tools::safeOutput($value) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        if (!$data['ok']) {
            $html .= '<div class="alert alert-warning">' . $this->l('Con este pedido no saldría la encuesta porque') . ' ' . Tools::safeOutput(implode(' y ', $data['missing'])) . '.</div>';
        }

        return $this->panel('Datos que se envían a Google (último pedido)', 'icon-eye', $html);
    }

    protected function renderLog()
    {
        $labels = array(
            'shown' => array('Google la enseñó', 'success'),
            'not_shown' => array('Google la cargó pero no la enseñó', 'warning'),
            'blocked' => array('No cargó el script de Google', 'danger'),
            'sent' => array('Enviada, sin respuesta del navegador', 'info'),
            'skipped' => array('No se envió', 'default'),
        );
        $sum = JgrLog::summary(30);
        $total = array_sum($sum);

        $html = '<p>' . Tools::safeOutput($this->l('Cada vez que un cliente llega a la página de confirmación del pedido se apunta aquí qué pasó con la encuesta. El navegador del cliente avisa si Google llegó a enseñar la ventana o la dejó oculta.')) . '</p>'
            . '<ul>'
            . '<li><span class="label label-success">' . $this->l('Google la enseñó') . '</span> ' . Tools::safeOutput($this->l('la ventana de Google se hizo visible en la pantalla del cliente. Si el cliente acepta o no, Google no se lo dice a la tienda.')) . '</li>'
            . '<li><span class="label label-warning">' . $this->l('Google la cargó pero no la enseñó') . '</span> ' . Tools::safeOutput($this->l('el script se cargó bien, pero Google decidió no mostrarla (programa no activo en Merchant Center, cliente que ya respondió, etc.).')) . '</li>'
            . '<li><span class="label label-danger">' . $this->l('No cargó el script de Google') . '</span> ' . Tools::safeOutput($this->l('el navegador no llegó a cargar lo de Google: bloqueador de anuncios, bloqueo de cookies o red lenta.')) . '</li>'
            . '<li><span class="label label-info">' . $this->l('Enviada, sin respuesta del navegador') . '</span> ' . Tools::safeOutput($this->l('se puso la encuesta en la página pero el cliente la cerró antes de 20 segundos o su navegador no pudo avisar.')) . '</li>'
            . '<li><span class="label label-default">' . $this->l('No se envió') . '</span> ' . Tools::safeOutput($this->l('el módulo no la puso, y el motivo sale en la tabla (grupo de cliente no marcado, falta el email…).')) . '</li>'
            . '</ul>';

        $html .= '<h4>' . sprintf(Tools::safeOutput($this->l('Últimos 30 días: %d pedidos')), $total) . '</h4><p>';
        foreach ($labels as $k => $l) {
            $html .= '<span class="label label-' . $l[1] . '" style="margin-right:8px;font-size:13px">' . Tools::safeOutput($this->l($l[0])) . ': ' . (int) $sum[$k] . '</span>';
        }
        $html .= '</p>';

        $rows = JgrLog::latest(100);
        if (!$rows) {
            $html .= '<div class="alert alert-info">' . $this->l('Todavía no hay ningún pedido registrado. Se empieza a apuntar desde esta versión.') . '</div>';
        } else {
            $html .= '<table class="table"><thead><tr><th>' . $this->l('Pedido') . '</th><th>' . $this->l('Fecha') . '</th><th>' . $this->l('Email') . '</th><th>' . $this->l('Resultado') . '</th><th>' . $this->l('Motivo') . '</th><th>' . $this->l('Visitas a la confirmación') . '</th></tr></thead><tbody>';
            foreach ($rows as $r) {
                $l = isset($labels[$r['status']]) ? $labels[$r['status']] : array($r['status'], 'default');
                $html .= '<tr><td>' . (int) $r['id_order'] . '</td>'
                    . '<td>' . date('d/m/Y H:i', strtotime($r['date_add'])) . '</td>'
                    . '<td>' . Tools::safeOutput((string) $r['email']) . '</td>'
                    . '<td><span class="label label-' . $l[1] . '">' . Tools::safeOutput($this->l($l[0])) . '</span></td>'
                    . '<td>' . Tools::safeOutput((string) $r['reason']) . '</td>'
                    . '<td>' . (int) $r['views'] . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        return $this->panel('Registro de la encuesta (últimos 100 pedidos)', 'icon-list', $html);
    }

    protected function renderCheckPanel()
    {
        return '<form method="post" action="' . Tools::safeOutput($this->configUrl()) . '">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-search"></i> ' . $this->l('Comprobar los requisitos de Google') . '</div>'
            . '<p>' . Tools::safeOutput($this->l('Descarga la portada de la tienda y mira si empieza por <!DOCTYPE html> y si va por HTTPS.')) . '</p>'
            . '<div class="panel-footer"><button type="submit" name="submitJgrCheck" value="1" class="btn btn-default"><i class="icon-search"></i> ' . $this->l('Comprobar ahora') . '</button></div>'
            . '</div></form>';
    }

    protected function requirementsCheck()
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
            $out .= $this->module->displayConfirmation(implode('<br>', array_map('Tools::safeOutput', $msgs)));
        }
        if ($errors) {
            $out .= $this->module->displayError(implode('<br>', array_map('Tools::safeOutput', $errors)));
        }

        return $out;
    }
}
