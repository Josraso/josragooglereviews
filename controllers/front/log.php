<?php
/**
 * Aviso del navegador del cliente: qué pasó con la ventana de la encuesta de Google.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosragooglereviewsLogModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    public function initContent()
    {
        $idOrder = (int) Tools::getValue('o');
        $sig = (string) Tools::getValue('s');
        $status = (string) Tools::getValue('st');

        if ($idOrder > 0 && hash_equals(JgrLog::sign($idOrder), $sig)) {
            JgrLog::report($idOrder, $status);
        }
        header('Content-Type: application/json');
        exit('{"ok":true}');
    }
}
