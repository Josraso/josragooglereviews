<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_0($module)
{
    // Registro de la encuesta por pedido
    if (!JgrLog::createTable()) {
        return false;
    }

    return $module->getUpdater()->registerHooks();
}
