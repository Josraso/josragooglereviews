<?php
/**
 * Registro de la encuesta de Google por pedido: si se mandó, por qué no, y qué
 * contestó el navegador del cliente (Google enseñó la ventana, la dejó oculta o
 * su script no llegó a cargar).
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JgrLog
{
    /** Orden de importancia: un estado no se pisa con otro de menos valor */
    protected static $rank = array('skipped' => 0, 'sent' => 1, 'blocked' => 2, 'not_shown' => 3, 'shown' => 4);

    public static function table()
    {
        return _DB_PREFIX_ . 'jgr_optin_log';
    }

    public static function createTable()
    {
        return Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . self::table() . '` (
            `id_order` INT UNSIGNED NOT NULL,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
            `status` VARCHAR(16) NOT NULL DEFAULT \'\',
            `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
            `views` INT UNSIGNED NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_order`),
            KEY `shop_date` (`id_shop`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public static function dropTable()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . self::table() . '`');
    }

    /** Firma para que solo la página de confirmación de ese pedido pueda avisar */
    public static function sign($idOrder)
    {
        return Tools::substr(hash_hmac('sha256', 'jgr-optin|' . (int) $idOrder, _COOKIE_KEY_), 0, 20);
    }

    /** Al pintar la página de confirmación (servidor) */
    public static function page($idOrder, $status, $reason = '')
    {
        $idOrder = (int) $idOrder;
        $row = self::get($idOrder);
        $now = date('Y-m-d H:i:s');
        if (!$row) {
            return Db::getInstance()->insert('jgr_optin_log', array(
                'id_order' => $idOrder,
                'id_shop' => (int) Context::getContext()->shop->id,
                'status' => pSQL($status),
                'reason' => pSQL(Tools::substr((string) $reason, 0, 255)),
                'views' => 1,
                'date_add' => $now,
                'date_upd' => $now,
            ));
        }
        $data = array('views' => (int) $row['views'] + 1, 'date_upd' => $now);
        if (self::rank($status) >= self::rank($row['status']) || $status === 'skipped') {
            // Si se recarga la página, un estado del navegador ya recibido no se pierde
            if (!in_array($row['status'], array('shown', 'not_shown', 'blocked'), true) || $status === 'skipped') {
                $data['status'] = pSQL($status);
                $data['reason'] = pSQL(Tools::substr((string) $reason, 0, 255));
            }
        }

        return Db::getInstance()->update('jgr_optin_log', $data, '`id_order` = ' . $idOrder);
    }

    /** Aviso del navegador del cliente */
    public static function report($idOrder, $status)
    {
        $idOrder = (int) $idOrder;
        if (!in_array($status, array('shown', 'not_shown', 'blocked'), true)) {
            return false;
        }
        $row = self::get($idOrder);
        if (!$row || $row['status'] === 'skipped' || self::rank($status) < self::rank($row['status'])) {
            return false;
        }

        return Db::getInstance()->update('jgr_optin_log', array(
            'status' => pSQL($status),
            'date_upd' => date('Y-m-d H:i:s'),
        ), '`id_order` = ' . $idOrder);
    }

    public static function get($idOrder)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . self::table() . '` WHERE `id_order` = ' . (int) $idOrder);

        return $row ?: null;
    }

    protected static function rank($status)
    {
        return isset(self::$rank[$status]) ? self::$rank[$status] : 0;
    }

    /** Últimos registros con el email y la referencia del pedido */
    public static function latest($limit)
    {
        return Db::getInstance()->executeS(
            'SELECT l.*, o.`reference`, c.`email`
             FROM `' . self::table() . '` l
             LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON o.`id_order` = l.`id_order`
             LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = o.`id_customer`
             WHERE l.`id_shop` = ' . (int) Context::getContext()->shop->id . '
             ORDER BY l.`date_add` DESC
             LIMIT ' . max(1, (int) $limit)
        ) ?: array();
    }

    /** Cuántos de cada estado en los últimos $days días */
    public static function summary($days)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `status`, COUNT(*) AS n FROM `' . self::table() . '`
             WHERE `id_shop` = ' . (int) Context::getContext()->shop->id . '
               AND `date_add` >= \'' . pSQL(date('Y-m-d H:i:s', time() - (int) $days * 86400)) . '\'
             GROUP BY `status`'
        ) ?: array();
        $out = array('skipped' => 0, 'sent' => 0, 'blocked' => 0, 'not_shown' => 0, 'shown' => 0);
        foreach ($rows as $r) {
            if (isset($out[$r['status']])) {
                $out[$r['status']] = (int) $r['n'];
            }
        }

        return $out;
    }
}
