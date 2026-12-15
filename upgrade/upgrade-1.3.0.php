<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_3_0($module)
{
    // Tabla de reseñas de Google Maps, ajustes nuevos y hooks nuevos (insignia y hook propio)
    if (!JgrMaps::createTable()) {
        return false;
    }
    $module->selfRepair();

    return $module->getUpdater()->registerHooks();
}
