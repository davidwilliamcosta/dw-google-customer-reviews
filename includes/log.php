<?php
if (!defined('ABSPATH')) { exit; }

define('GCR_LOG_DB_VERSION', '3');

function gcr_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'gcr_log';
}

// Cria/atualiza a tabela de registros
function gcr_log_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = gcr_log_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta("CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_at datetime NOT NULL,
		status varchar(20) NOT NULL DEFAULT '',
		reason varchar(190) NOT NULL DEFAULT '',
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		order_number varchar(60) NOT NULL DEFAULT '',
		customer_name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		country varchar(10) NOT NULL DEFAULT '',
		delivery_date varchar(10) NOT NULL DEFAULT '',
		products smallint(5) unsigned NOT NULL DEFAULT 0,
		position varchar(20) NOT NULL DEFAULT '',
		url text NULL,
		popup_status varchar(20) NOT NULL DEFAULT '',
		popup_url varchar(255) NOT NULL DEFAULT '',
		popup_closed_at datetime NULL,
		PRIMARY KEY  (id),
		KEY created_at (created_at),
		KEY order_id (order_id),
		KEY status (status)
	) {$charset};");
	update_option('gcr_log_db_version', GCR_LOG_DB_VERSION);
}

// Garante a tabela após atualização do plugin (sem depender do hook de ativação)
add_action('init', function () {
	if (get_option('gcr_log_db_version') !== GCR_LOG_DB_VERSION) { gcr_log_install(); }
});

function gcr_log_enabled() {
	$options = get_option('gcr_options');
	return !isset($options['log_enabled']) || $options['log_enabled'] === '1';
}

// URL da requisição sem a chave do pedido
function gcr_log_current_url() {
	$uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
	$home = wp_parse_url(home_url('/'));
	$origin = (isset($home['scheme']) ? $home['scheme'] : 'https') . '://' . (isset($home['host']) ? $home['host'] : '') . (isset($home['port']) ? ':' . $home['port'] : '');
	return esc_url_raw(remove_query_arg(array('key'), $origin . $uri));
}

/**
 * Registra um evento.
 * $status: 'rendered' (código entregue na página) ou 'skipped' (não exibido, com o motivo em $reason).
 */
function gcr_log_event($order, $status, $reason = '', $extra = array()) {
	if (!gcr_log_enabled() || !$order) { return 0; }
	global $wpdb;
	$options = get_option('gcr_options');
	$name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
	$country = $order->get_shipping_country();
	if (empty($country)) { $country = $order->get_billing_country(); }
	$wpdb->insert(gcr_log_table(), array(
		'created_at'    => current_time('mysql', true),
		'status'        => substr($status, 0, 20),
		'reason'        => substr(sanitize_text_field($reason), 0, 190),
		'order_id'      => (int) $order->get_id(),
		'order_number'  => substr((string) $order->get_order_number(), 0, 60),
		'customer_name' => substr($name, 0, 190),
		'email'         => substr((string) $order->get_billing_email(), 0, 190),
		'country'       => substr((string) $country, 0, 10),
		'delivery_date' => isset($extra['delivery_date']) ? substr($extra['delivery_date'], 0, 10) : '',
		'products'      => isset($extra['products']) ? (int) $extra['products'] : 0,
		'position'      => !empty($extra['position']) ? $extra['position'] : (isset($options['position']) ? $options['position'] : 'thankyou'),
		'url'           => gcr_log_current_url(),
	));
	$log_id = (int) $wpdb->insert_id;
	gcr_log_maybe_purge();
	return $log_id;
}

// Token que autoriza o navegador a atualizar o registro da própria visita
function gcr_log_token($log_id) {
	return wp_hash('gcr_popup|' . (int) $log_id);
}

// Recebe do navegador o resultado do popup (visitante não logado)
add_action('wp_ajax_nopriv_gcr_popup_report', 'gcr_ajax_popup_report');
add_action('wp_ajax_gcr_popup_report', 'gcr_ajax_popup_report');
function gcr_ajax_popup_report() {
	$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
	$token = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
	$status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';
	if ($id <= 0 || !hash_equals(gcr_log_token($id), $token) || !in_array($status, array('shown', 'hidden', 'not_shown', 'closed'), true)) {
		wp_send_json_error(null, 400);
	}
	global $wpdb;
	$table = gcr_log_table();
	if ($status === 'closed') {
		// Popup fechado após ter sido exibido (uma única vez)
		$wpdb->query($wpdb->prepare("UPDATE {$table} SET popup_closed_at = %s WHERE id = %d AND popup_status = 'shown' AND popup_closed_at IS NULL", current_time('mysql', true), $id));
		wp_send_json_success();
	}
	// Só aceita o endereço do popup se for do Google e sem parâmetros (há tokens de sessão)
	$url = '';
	if (!empty($_POST['popup_url'])) {
		$candidate = esc_url_raw(wp_unslash($_POST['popup_url']));
		$parts = wp_parse_url($candidate);
		if (!empty($parts['host']) && $parts['host'] === 'www.google.com') {
			$url = 'https://www.google.com' . (isset($parts['path']) ? $parts['path'] : '');
		}
	}
	// Atualiza uma única vez por visita
	$wpdb->query($wpdb->prepare("UPDATE {$table} SET popup_status = %s, popup_url = %s WHERE id = %d AND popup_status = ''", $status, substr($url, 0, 255), $id));
	wp_send_json_success();
}

// Remove registros antigos (no máximo uma vez por dia)
function gcr_log_maybe_purge() {
	if (get_transient('gcr_log_purged')) { return; }
	set_transient('gcr_log_purged', 1, DAY_IN_SECONDS);
	$options = get_option('gcr_options');
	$days = isset($options['log_days']) ? (int) $options['log_days'] : 90;
	if ($days <= 0) { return; }
	global $wpdb;
	$table = gcr_log_table();
	$wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE created_at < %s", gmdate('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS)));
}

// Limpar todos os registros
add_action('admin_post_gcr_clear_log', function () {
	if (!current_user_can('manage_options')) { wp_die('Sem permissão.'); }
	check_admin_referer('gcr_clear_log');
	global $wpdb;
	$table = gcr_log_table();
	$wpdb->query("TRUNCATE TABLE {$table}");
	wp_safe_redirect(add_query_arg('cleared', '1', admin_url('options-general.php?page=google-customer-reviews&tab=logs')));
	exit;
});
