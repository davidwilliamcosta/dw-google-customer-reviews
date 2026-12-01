<?php
/**
 * Plugin Name: WooFlow Google Customer Reviews
 * Description: Integração do programa Google Customer Reviews com WooCommerce, incluindo painel de configurações e opções de estilo/posicionamento.
 * Version: 0.2.3
 * Author: David William da Costa
 * Author URI: https://github.com/agenciadw
 * Plugin URI: https://github.com/agenciadw/dw-google-customer-reviews
 * Text Domain: dw-google-customer-reviews
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) { exit; }

// Constantes
if (!defined('DW_GCR_VERSION')) { define('DW_GCR_VERSION', '0.2.3'); }
if (!defined('DW_GCR_TEXTDOMAIN')) { define('DW_GCR_TEXTDOMAIN', 'dw-google-customer-reviews'); }
if (!defined('DW_GCR_PATH')) { define('DW_GCR_PATH', plugin_dir_path(__FILE__)); }
if (!defined('DW_GCR_URL')) { define('DW_GCR_URL', plugin_dir_url(__FILE__)); }
if (!defined('DW_GCR_BASENAME')) { define('DW_GCR_BASENAME', plugin_basename(__FILE__)); }

// Ativação/Desinstalação
function dw_gcr_on_activate() {
	if (!class_exists('WooCommerce')) {
		deactivate_plugins(DW_GCR_BASENAME);
		wp_die(
			esc_html__('Este plugin requer WooCommerce ativo. Ative o WooCommerce e tente novamente.', DW_GCR_TEXTDOMAIN),
			esc_html__('Dependência ausente', DW_GCR_TEXTDOMAIN),
			array('back_link' => true)
		);
	}
}
register_activation_hook(__FILE__, 'dw_gcr_on_activate');

function dw_gcr_on_uninstall() {
	global $wpdb;
	delete_option('gcr_options');
	delete_option('gcr_log_db_version');
	delete_transient('gcr_log_purged');
	$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}gcr_log");
}
register_uninstall_hook(__FILE__, 'dw_gcr_on_uninstall');

// i18n
add_action('plugins_loaded', function () {
	load_plugin_textdomain(DW_GCR_TEXTDOMAIN, false, dirname(DW_GCR_BASENAME) . '/languages');
});

// Includes
require_once DW_GCR_PATH . 'includes/helpers.php';
require_once DW_GCR_PATH . 'includes/log.php';
require_once DW_GCR_PATH . 'includes/admin.php';
require_once DW_GCR_PATH . 'includes/frontend.php';
require_once DW_GCR_PATH . 'includes/invite.php';

// Link de configurações na lista de plugins
add_filter('plugin_action_links_' . DW_GCR_BASENAME, function ($links) {
	$settings_link = '<a href="options-general.php?page=google-customer-reviews">Configurações</a>';
	array_unshift($links, $settings_link);
	return $links;
});
