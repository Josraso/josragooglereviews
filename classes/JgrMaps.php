<?php
/**
 * Reseñas de la ficha de Google Maps (Perfil de Empresa) con la API de Places (New).
 *
 * - Lee puntuación media, número total de reseñas, enlace de la ficha y las reseñas
 *   que devuelve Google (como mucho 5 por consulta).
 * - Las reseñas se van guardando en la tabla jgr_review, así que con el tiempo se
 *   juntan más de las 5 que da Google cada vez.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JgrMaps
{
    const API_URL = 'https://places.googleapis.com/v1/places/';
    const FIELD_MASK = 'id,displayName,rating,userRatingCount,googleMapsUri,reviews';

    /** Si una sincronización automática falla, no se reintenta hasta pasado este tiempo */
    const RETRY_AFTER_FAIL = 3600;

    public static function table()
    {
        return _DB_PREFIX_ . 'jgr_review';
    }

    public static function createTable()
    {
        return Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . self::table() . '` (
            `id_jgr_review` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
            `review_key` VARCHAR(191) NOT NULL,
            `author` VARCHAR(255) NOT NULL DEFAULT \'\',
            `author_uri` VARCHAR(500) NOT NULL DEFAULT \'\',
            `photo_uri` VARCHAR(500) NOT NULL DEFAULT \'\',
            `rating` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `text` TEXT NULL,
            `original_text` TEXT NULL,
            `lang` VARCHAR(10) NOT NULL DEFAULT \'\',
            `publish_time` DATETIME NULL DEFAULT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_jgr_review`),
            UNIQUE KEY `shop_review` (`id_shop`, `review_key`),
            KEY `shop_time` (`id_shop`, `publish_time`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public static function dropTable()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . self::table() . '`');
    }

    /** Datos de la ficha guardados en la última sincronización (o array vacío) */
    public static function info($idShop = null)
    {
        $raw = (string) Configuration::get('JGR_MAPS_INFO', null, null, $idShop);
        $info = $raw !== '' ? json_decode(base64_decode($raw), true) : null;

        return is_array($info) ? $info : array();
    }

    protected static function saveInfo(array $info)
    {
        Configuration::updateValue('JGR_MAPS_INFO', base64_encode(json_encode($info)));
    }

    /**
     * ¿Toca sincronizar? Según las horas configuradas y, si la última falló, una hora después.
     */
    public static function isStale(array $s)
    {
        if (trim((string) $s['MAPS_PLACE_ID']) === '' || trim((string) $s['MAPS_API_KEY']) === '') {
            return false;
        }
        $info = self::info();
        $now = time();
        $lastTry = (int) Configuration::get('JGR_MAPS_TRY');
        if ($lastTry > $now - self::RETRY_AFTER_FAIL && !empty($info['error'])) {
            return false;
        }
        $hours = max(1, (int) $s['MAPS_REFRESH']);
        if (empty($info['synced_at']) || (int) $info['synced_at'] < $now - $hours * 3600) {
            // No volver a intentar en cada visita mientras una sincronización está en marcha
            return $lastTry <= $now - 120;
        }

        return false;
    }

    /**
     * Pide la ficha a Google y guarda puntuación, total y reseñas.
     *
     * @return true|string true o el motivo del fallo
     */
    public static function sync(array $s, $iso, $timeout = 8)
    {
        $placeId = trim((string) $s['MAPS_PLACE_ID']);
        $key = trim((string) $s['MAPS_API_KEY']);
        if ($placeId === '' || $key === '') {
            return 'Falta el Place ID o la clave de la API de Google.';
        }
        Configuration::updateValue('JGR_MAPS_TRY', time());

        $iso = Tools::strtolower((string) $iso);
        $url = self::API_URL . rawurlencode($placeId) . '?languageCode=' . rawurlencode($iso !== '' ? $iso : 'es');
        $result = self::request($url, $key, $timeout);
        $info = self::info();

        if (!is_array($result)) {
            $info['error'] = $result;
            $info['error_at'] = time();
            self::saveInfo($info);

            return $result;
        }

        $info = array(
            'name' => isset($result['displayName']['text']) ? (string) $result['displayName']['text'] : '',
            'rating' => isset($result['rating']) ? round((float) $result['rating'], 1) : 0,
            'count' => isset($result['userRatingCount']) ? (int) $result['userRatingCount'] : 0,
            'uri' => isset($result['googleMapsUri']) ? (string) $result['googleMapsUri'] : '',
            'place_id' => isset($result['id']) ? (string) $result['id'] : $placeId,
            'synced_at' => time(),
            'fetched' => 0,
            'error' => '',
        );

        $idShop = (int) Context::getContext()->shop->id;
        $db = Db::getInstance();
        if (!empty($result['reviews']) && is_array($result['reviews'])) {
            foreach ($result['reviews'] as $r) {
                if (empty($r['name'])) {
                    continue;
                }
                $publish = null;
                if (!empty($r['publishTime']) && ($ts = strtotime((string) $r['publishTime'])) !== false) {
                    $publish = date('Y-m-d H:i:s', $ts);
                }
                $row = array(
                    'id_shop' => $idShop,
                    'review_key' => pSQL(Tools::substr((string) $r['name'], 0, 191)),
                    'author' => pSQL(isset($r['authorAttribution']['displayName']) ? Tools::substr((string) $r['authorAttribution']['displayName'], 0, 255) : ''),
                    'author_uri' => pSQL(isset($r['authorAttribution']['uri']) ? Tools::substr((string) $r['authorAttribution']['uri'], 0, 500) : ''),
                    'photo_uri' => pSQL(isset($r['authorAttribution']['photoUri']) ? Tools::substr((string) $r['authorAttribution']['photoUri'], 0, 500) : ''),
                    'rating' => isset($r['rating']) ? max(0, min(5, (int) $r['rating'])) : 0,
                    'text' => pSQL(isset($r['text']['text']) ? (string) $r['text']['text'] : '', true),
                    'original_text' => pSQL(isset($r['originalText']['text']) ? (string) $r['originalText']['text'] : '', true),
                    'lang' => pSQL(isset($r['text']['languageCode']) ? Tools::substr((string) $r['text']['languageCode'], 0, 10) : ''),
                    'date_upd' => date('Y-m-d H:i:s'),
                );
                if ($publish !== null) {
                    $row['publish_time'] = $publish;
                }
                // REPLACE (no ON_DUPLICATE_KEY, que no existe en PrestaShop 1.7): la reseña se actualiza si ya estaba
                $db->insert('jgr_review', $row, false, false, Db::REPLACE);
                ++$info['fetched'];
            }
        }
        self::saveInfo($info);

        return true;
    }

    /**
     * @return array|string respuesta de Google o el motivo del fallo
     */
    protected static function request($url, $key, $timeout)
    {
        if (!function_exists('curl_init')) {
            return 'Falta la extensión curl de PHP en este servidor.';
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => array(
                'X-Goog-Api-Key: ' . $key,
                'X-Goog-FieldMask: ' . self::FIELD_MASK,
                'Referer: ' . Tools::getShopDomainSsl(true) . __PS_BASE_URI__,
            ),
        ));
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $raw === false ? curl_error($ch) : '';
        curl_close($ch);

        if ($raw === false) {
            return 'No se pudo contactar con Google (' . $error . ').';
        }
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            return 'Google no respondió correctamente (código ' . $code . ').';
        }
        if ($code !== 200 || isset($json['error'])) {
            $msg = isset($json['error']['message']) ? (string) $json['error']['message'] : 'sin detalle';
            $status = isset($json['error']['status']) ? (string) $json['error']['status'] : '';
            $hint = '';
            if ($status === 'PERMISSION_DENIED' || $code === 403) {
                $hint = ' Revisa que la clave tenga activada la «Places API (New)», que el proyecto tenga facturación y que, si la clave está restringida, permita este servidor.';
            } elseif ($status === 'INVALID_ARGUMENT' || $status === 'NOT_FOUND' || $code === 404) {
                $hint = ' Revisa el Place ID: tiene que ser el de la ficha de Google Maps de la tienda (empieza normalmente por «ChIJ»).';
            }

            return 'Google ha rechazado la consulta (' . $code . ($status !== '' ? ' ' . $status : '') . '): ' . $msg . '.' . $hint;
        }

        return $json;
    }

    /**
     * Reseñas guardadas para mostrar.
     *
     * @return array author, author_uri, photo_uri, rating, text, date (dd/mm/aaaa)
     */
    public static function reviews(array $s, $limit)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . self::table() . '`
             WHERE `id_shop` = ' . (int) Context::getContext()->shop->id . '
               AND `rating` >= ' . max(1, (int) $s['MAPS_MIN_RATING']) . '
             ORDER BY `publish_time` DESC, `id_jgr_review` DESC
             LIMIT ' . max(1, (int) $limit)
        );
        $out = array();
        foreach ($rows ?: array() as $r) {
            $text = (int) $s['MAPS_ORIGINAL'] && trim((string) $r['original_text']) !== '' ? $r['original_text'] : $r['text'];
            $out[] = array(
                'author' => $r['author'] !== '' ? $r['author'] : 'Cliente de Google',
                'author_uri' => $r['author_uri'],
                'photo_uri' => $r['photo_uri'],
                'initial' => Tools::strtoupper(Tools::substr(trim((string) $r['author']) !== '' ? $r['author'] : 'G', 0, 1)),
                'rating' => (int) $r['rating'],
                'text' => (string) $text,
                'date' => $r['publish_time'] ? date('d/m/Y', strtotime($r['publish_time'])) : '',
            );
        }

        return $out;
    }

    public static function countStored()
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . self::table() . '` WHERE `id_shop` = ' . (int) Context::getContext()->shop->id
        );
    }

    /** Enlace para escribir una reseña en la ficha */
    public static function writeReviewUrl($placeId)
    {
        return 'https://search.google.com/local/writereview?placeid=' . rawurlencode((string) $placeId);
    }

    /** Enlace a todas las reseñas */
    public static function allReviewsUrl(array $info, $placeId)
    {
        return !empty($info['uri']) ? (string) $info['uri'] : 'https://search.google.com/local/reviews?placeid=' . rawurlencode((string) $placeId);
    }
}
