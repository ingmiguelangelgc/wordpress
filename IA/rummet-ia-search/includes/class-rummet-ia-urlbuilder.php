<?php
if (!defined('ABSPATH')) exit;

class RUMMET_IA_URLBuilder {
    public static function init(){}

    public static function build(array $j) {
        $types = [];
        if (!empty($j['type']) && is_array($j['type'])) {
            foreach ($j['type'] as $t) {
                $t = sanitize_title($t);
                if ($t !== '') $types[$t] = true;
            }
            $types = array_values(array_keys($types));
        }

        if (count($types) === 1) {
            $base = home_url('/index.php/departamentos-en-venta/');
        } elseif (count($types) > 1) {
            $base = home_url('/index.php/search-results/');
        } else {
            $base = home_url('/index.php/search-results/');
        }

        $pairs = [];
        self::add_pair($pairs, 'listing_page_id', rummet_ia_get_option('default_listing_page_id','17680'));
        self::add_pair($pairs, 'paged', '0');

        $arrayKeys = ['status','type','states','location','label'];
        foreach ($arrayKeys as $k) {
            if (!empty($j[$k]) && is_array($j[$k])) {
                foreach ($j[$k] as $val) {
                    $val = is_string($val) ? sanitize_title($val) : $val;
                    if ($val === '' || $val === null) continue;
                    self::add_pair($pairs, $k.'[]', $val);
                }
            }
        }

        $map = [
            'bedrooms'  => 'bedrooms',
            'bathrooms' => 'bathrooms',
            'min_price' => 'min-price',
            'max_price' => 'max-price',
            'min_area'  => 'min-area',
            'max_area'  => 'max-area',
            'keyword'   => 'keyword',
        ];

        foreach ($map as $in => $out) {
            if (!isset($j[$in])) continue;
            $val = $j[$in];

            if (in_array($in, ['min_price','max_price','min_area','max_area','bedrooms','bathrooms'], true)) {
                $val = (int)preg_replace('/[^\d]/', '', (string)$val);
            } else {
                $val = is_string($val) ? trim($val) : $val;
            }
            if ($val === '' || $val === null) continue;
            self::add_pair($pairs, $out, $val);
        }

        $query = implode('&', $pairs);
        return $base . (strpos($base, '?') === false ? '?' : '&') . $query;
    }

    private static function add_pair(array &$pairs, $key, $value) {
        $pairs[] = rawurlencode($key) . '=' . rawurlencode((string)$value);
    }
}
