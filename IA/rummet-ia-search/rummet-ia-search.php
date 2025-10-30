<?php
/**
 * Plugin Name: Rummet IA Search
 * Description: Búsqueda por lenguaje natural con botón flotante y burbuja de chat para Houzez → /index.php/departamentos-en-venta/ y /index.php/search-results/.
 * Version: 0.2.0
 * Author: Mick Consulting
 * Text Domain: rummet-ia-search
 */

if (!defined('ABSPATH')) exit;

define('RUMMET_IA_PATH', plugin_dir_path(__FILE__));
define('RUMMET_IA_URL', plugin_dir_url(__FILE__));

require_once RUMMET_IA_PATH . 'includes/_helpers.php';
require_once RUMMET_IA_PATH . 'includes/class-rummet-ia-admin.php';
require_once RUMMET_IA_PATH . 'includes/class-rummet-ia-frontend.php';
require_once RUMMET_IA_PATH . 'includes/class-rummet-ia-ai.php';
require_once RUMMET_IA_PATH . 'includes/class-rummet-ia-urlbuilder.php';

add_action('plugins_loaded', function () {
    RUMMET_IA_Admin::init();
    RUMMET_IA_Frontend::init();
    RUMMET_IA_AI::init();
    RUMMET_IA_URLBuilder::init();
});
