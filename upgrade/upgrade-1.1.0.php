<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    if (Configuration::get('JGR_DATE_SOURCE') === false) {
        Configuration::updateValue('JGR_DATE_SOURCE', 'auto_max');
    }

    return $module->getUpdater()->registerHooks();
}
