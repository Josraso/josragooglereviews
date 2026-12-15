<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    // Hasta ahora se pedía opinión a todos: se mantiene así hasta que se marquen grupos
    if (Configuration::get('JGR_GROUPS') === false) {
        Configuration::updateValue('JGR_GROUPS', 'all');
    }

    return $module->getUpdater()->registerHooks();
}
