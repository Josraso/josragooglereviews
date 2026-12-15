<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_1($module)
{
    // En la 1.2.0 los grupos marcados no se guardaban y quedaba la lista vacía:
    // se vuelve a «todos» para que la encuesta siga saliendo
    if ((string) Configuration::get('JGR_GROUPS') === '') {
        Configuration::updateValue('JGR_GROUPS', 'all');
    }

    return $module->getUpdater()->registerHooks();
}
