<?php
/**
 * PrestaShop 1.6 no tiene WidgetInterface: se declara aquí para que el módulo cargue igual.
 * En 1.7 o superior no se usa (existe la del núcleo).
 *
 * @author josra
 */

namespace PrestaShop\PrestaShop\Core\Module;

if (!defined('_PS_VERSION_')) {
    exit;
}

if (!interface_exists('PrestaShop\PrestaShop\Core\Module\WidgetInterface', false)) {
    interface WidgetInterface
    {
        public function renderWidget($hookName, array $configuration);

        public function getWidgetVariables($hookName, array $configuration);
    }
}
