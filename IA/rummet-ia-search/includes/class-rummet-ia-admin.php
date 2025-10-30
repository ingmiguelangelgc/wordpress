<?php
if (!defined('ABSPATH')) exit;

class RUMMET_IA_Admin {
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'settings']);
    }

    public static function menu() {
        add_menu_page(
            __('Rummet IA Search', 'rummet-ia-search'),
            'Rummet IA Search',
            'manage_options',
            'rummet-ia-settings',
            [__CLASS__, 'page'],
            'dashicons-search',
            65
        );
    }

    public static function settings() {
        register_setting('rummet_ia_group', 'rummet_ia_settings');

        add_settings_section('rummet_ia_main', __('Ajustes', 'rummet-ia-search'), '__return_false', 'rummet-ia-settings');

        $fields = [
            ['api_key', 'API Key (OpenAI)'],
            ['model', 'Modelo', 'gpt-4o-mini'],
            ['results_page', 'Página de resultados por defecto', '/index.php/search-results/'],
            ['default_listing_page_id', 'listing_page_id por defecto', '17680'],
            ['btn_text', 'Texto del botón', 'Buscar con Ia'],
            ['btn_bg', 'Color fondo', '#000000'],
            ['btn_color', 'Color texto', '#ffffff'],
            ['btn_size', 'Tamaño (S|M|L)', 'M'],
            ['btn_radius', 'Radio (px)', '9999'],
            ['position_y', 'Posición Y (%)', '50'],
            ['shadow', 'Sombra (on/off)', 'on'],
            ['synonyms', 'Sinónimos (on/off)', 'on'],
            ['visibility_scope', 'Visibilidad (all|home|manual|property|archives)', 'all'],
        ];

        foreach ($fields as $f) {
            add_settings_field($f[0], $f[1], function() use ($f) {
                $opts = get_option('rummet_ia_settings', []);
                $val = isset($opts[$f[0]]) ? $opts[$f[0]] : ($f[2] ?? '');
                printf('<input type="text" name="rummet_ia_settings[%s]" value="%s" style="width:360px;">', esc_attr($f[0]), esc_attr($val));
            }, 'rummet-ia-settings', 'rummet_ia_main');
        }

        add_settings_field('visibility_pages', 'Páginas (modo manual)', [__CLASS__, 'pages_field'], 'rummet-ia-settings', 'rummet_ia_main');
    }

    public static function pages_field() {
        $opts = get_option('rummet_ia_settings', []);
        $selected = isset($opts['visibility_pages']) ? (array)$opts['visibility_pages'] : [];
        $pages = get_pages(['sort_column' => 'post_title']);

        echo '<select name="rummet_ia_settings[visibility_pages][]" multiple style="width:360px;height:160px;">';
        foreach ($pages as $p) {
            printf('<option value="%d" %s>%s</option>',
                $p->ID,
                in_array($p->ID, $selected) ? 'selected' : '',
                esc_html($p->post_title)
            );
        }
        echo '</select>';
        echo '<p class="description">Se usa cuando Visibilidad = manual.</p>';
    }

    public static function page() {
        echo '<div class="wrap"><h1>Rummet IA Search</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields('rummet_ia_group');
        do_settings_sections('rummet-ia-settings');
        submit_button();
        echo '</form></div>';
    }
}
