<?php
if (!defined('ABSPATH')) exit;

class RUMMET_IA_Frontend {
    public static function init() {
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_footer', [__CLASS__, 'render_ui']);
        add_action('wp_ajax_rummet_ia_ai', [__CLASS__, 'ajax_ai']);
        add_action('wp_ajax_nopriv_rummet_ia_ai', [__CLASS__, 'ajax_ai']);
    }

    public static function assets() {
        wp_enqueue_style('rummet-ia-ai', RUMMET_IA_URL.'assets/css/ai.css', [], '0.2.0');
        wp_enqueue_script('rummet-ia-ai', RUMMET_IA_URL.'assets/js/ai.js', ['jquery'], '0.2.0', true);

        wp_localize_script('rummet-ia-ai', 'RUMMET_IA_OPTS', [
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rummet_ia_ai'),
            'btn'   => [
                'text'   => rummet_ia_get_option('btn_text','Buscar con Ia'),
                'bg'     => rummet_ia_get_option('btn_bg','#000'),
                'color'  => rummet_ia_get_option('btn_color','#fff'),
                'size'   => rummet_ia_get_option('btn_size','M'),
                'radius' => (int)rummet_ia_get_option('btn_radius','9999'),
                'y'      => (int)rummet_ia_get_option('position_y','50'),
                'shadow' => rummet_ia_get_option('shadow','on') === 'on',
            ],
        ]);
    }

    public static function render_ui() {
        if (!rummet_ia_is_button_visible_here()) return;
        ?>
        <div id="rummet-ia-fab" class="rummet-ia-fab" aria-controls="rummet-ia-chat" aria-expanded="false"></div>
        <div id="rummet-ia-chat" class="rummet-ia-chat" aria-hidden="true">
            <div class="rummet-ia-chat-header">
                <span>Asistente IA de Rummet</span>
                <button class="rummet-ia-close" aria-label="Cerrar">×</button>
            </div>
            <div class="rummet-ia-chat-body">
                <div class="rummet-ia-bot-msg">Escribe lo que buscas. Ej: “Departamento en venta en Azcapotzalco con 3 recámaras”.</div>
                <div class="rummet-ia-messages"></div>
            </div>
            <div class="rummet-ia-chat-input">
                <input id="rummet-ia-input" type="text" placeholder="Describe tu propiedad ideal...">
                <button id="rummet-ia-send" class="rummet-ia-send">Buscar</button>
            </div>
        </div>
        <?php
    }

    public static function ajax_ai() {
        check_ajax_referer('rummet_ia_ai','nonce');
        $q = isset($_POST['q']) ? wp_strip_all_tags($_POST['q']) : '';
        if (!$q) wp_send_json_error(['msg'=>'Consulta vacía']);

        $json = RUMMET_IA_AI::parse($q);
        if (!$json || !is_array($json)) {
            wp_send_json_error(['msg'=>'No pude entender la búsqueda. Intenta ser más específico.']);
        }

        $url = RUMMET_IA_URLBuilder::build($json);
        if (!$url) wp_send_json_error(['msg'=>'Error construyendo URL.']);

        wp_send_json_success(['url'=>$url]);
    }
}
