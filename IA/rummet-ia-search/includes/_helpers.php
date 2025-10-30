<?php
if (!defined('ABSPATH')) exit;

function rummet_ia_get_option($key, $default = '') {
    $opts = get_option('rummet_ia_settings', []);
    return isset($opts[$key]) && $opts[$key] !== '' ? $opts[$key] : $default;
}

function rummet_ia_is_button_visible_here() {
    $scope = rummet_ia_get_option('visibility_scope', 'all'); // all|home|manual|property|archives
    if ($scope === 'home' && !is_front_page()) return false;
    if ($scope === 'property' && !is_singular('property')) return false;
    if ($scope === 'archives' && !(is_post_type_archive('property') || is_search() || is_tax())) return false;

    if ($scope === 'manual') {
        $allowed_pages = rummet_ia_get_option('visibility_pages', []);
        if (is_page() && !empty($allowed_pages)) {
            return in_array(get_queried_object_id(), (array)$allowed_pages);
        }
        return false;
    }
    return true;
}
