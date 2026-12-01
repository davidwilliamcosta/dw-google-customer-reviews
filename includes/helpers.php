<?php
if (!defined('ABSPATH')) { exit; }

// Sanitização de opções
function gcr_sanitize_options($input) {
	$sanitized = array();
	$sanitized['merchant_id'] = isset($input['merchant_id']) ? sanitize_text_field($input['merchant_id']) : '';
	$sanitized['enabled'] = (isset($input['enabled']) && $input['enabled'] == '1') ? '1' : '0';
	$sanitized['debug_mode'] = (isset($input['debug_mode']) && $input['debug_mode'] == '1') ? '1' : '0';
	$days = isset($input['delivery_days']) ? absint($input['delivery_days']) : 7;
	$sanitized['delivery_days'] = max(1, $days);
	$allowed_styles = array('CENTER_DIALOG','BOTTOM_RIGHT_DIALOG','BOTTOM_LEFT_DIALOG','TOP_RIGHT_DIALOG','TOP_LEFT_DIALOG');
	$style = isset($input['opt_in_style']) ? sanitize_text_field($input['opt_in_style']) : 'CENTER_DIALOG';
	$sanitized['opt_in_style'] = in_array($style, $allowed_styles, true) ? $style : 'CENTER_DIALOG';
	$sanitized['shipping_methods'] = isset($input['shipping_methods']) ? sanitize_textarea_field($input['shipping_methods']) : '';
	$allowed_positions = array('thankyou','footer','header');
	$position = isset($input['position']) ? sanitize_text_field($input['position']) : 'thankyou';
	$sanitized['position'] = in_array($position, $allowed_positions, true) ? $position : 'thankyou';
	$lang = isset($input['language']) ? sanitize_text_field($input['language']) : '';
	$lang = preg_replace('/[^a-zA-Z\-_]/', '', $lang);
	$sanitized['language'] = $lang;
	$sanitized['payment_urls'] = isset($input['payment_urls']) ? sanitize_textarea_field($input['payment_urls']) : '';
	$sanitized['include_products'] = (isset($input['include_products']) && $input['include_products'] == '1') ? '1' : '0';
	$sanitized['gtin_meta_key'] = isset($input['gtin_meta_key']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', sanitize_text_field($input['gtin_meta_key'])) : '';
	$sanitized['log_enabled'] = (isset($input['log_enabled']) && $input['log_enabled'] == '1') ? '1' : '0';
	$sanitized['log_days'] = isset($input['log_days']) ? min(3650, absint($input['log_days'])) : 90;
	$sanitized['delay_seconds'] = isset($input['delay_seconds']) ? min(60, absint($input['delay_seconds'])) : 7;
	$sanitized['only_completed'] = (isset($input['only_completed']) && $input['only_completed'] == '1') ? '1' : '0';
	return $sanitized;
}

// Descobre o ID do pedido na requisição atual (somente na página de pedido recebido, com chave válida)
function gcr_get_request_order_id() {
	// Vale também para páginas de agradecimento customizadas (ex.: Elementor): a chave do pedido (?key=) é obrigatória e validada
	if (!function_exists('wc_get_order')) { return 0; }
	global $wp;
	$order_id = 0;
	if (isset($wp->query_vars['order-received'])) {
		$order_id = absint($wp->query_vars['order-received']);
	}
	if ($order_id <= 0 && isset($_GET['order_id'])) {
		$order_id = absint(wp_unslash($_GET['order_id']));
	}
	$order_key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
	if ($order_key === '') { return 0; }
	if ($order_id <= 0 && function_exists('wc_get_order_id_by_order_key')) {
		$order_id = absint(wc_get_order_id_by_order_key($order_key));
	}
	if ($order_id <= 0) { return 0; }
	$order = wc_get_order($order_id);
	if (!$order || !$order->key_is_valid($order_key)) { return 0; }
	return $order_id;
}

// Calcula a data de entrega baseada no método de envio
function gcr_calculate_delivery_date($order) {
	$options = get_option('gcr_options');
	$default_days = isset($options['delivery_days']) ? intval($options['delivery_days']) : 7;
	$shipping_methods_config = isset($options['shipping_methods']) ? $options['shipping_methods'] : '';
	$shipping_days = array();
	if (!empty($shipping_methods_config)) {
		$lines = explode("\n", $shipping_methods_config);
		foreach ($lines as $line) {
			$line = trim($line);
			if (!empty($line) && strpos($line, '|') !== false) {
				list($method_name, $days) = explode('|', $line, 2);
				$shipping_days[trim($method_name)] = intval(trim($days));
			}
		}
	}
	$shipping_method = $order->get_shipping_method();
	$days = $default_days;
	foreach ($shipping_days as $method_name => $method_days) {
		if (stripos($shipping_method, $method_name) !== false) {
			$days = $method_days;
			break;
		}
	}
	// Base: data do pedido, mas nunca no passado (o Google exige data futura)
	$order_date = $order->get_date_created();
	$base_ts = $order_date ? $order_date->getTimestamp() : current_time('timestamp', true);
	$base_ts = max($base_ts, current_time('timestamp', true));
	return wp_date('Y-m-d', $base_ts + ((int) $days * DAY_IN_SECONDS));
}

// GTINs (únicos) dos produtos do pedido, para a avaliação de produtos
function gcr_get_order_gtins($order) {
	$options = get_option('gcr_options');
	$meta_key = isset($options['gtin_meta_key']) ? $options['gtin_meta_key'] : '';
	$gtins = array();
	foreach ($order->get_items() as $item) {
		if (!is_callable(array($item, 'get_product'))) { continue; }
		$product = $item->get_product();
		if (!$product) { continue; }
		$gtin = '';
		if ($meta_key !== '') {
			$gtin = $product->get_meta($meta_key);
			if (empty($gtin) && $product->get_parent_id()) { $gtin = get_post_meta($product->get_parent_id(), $meta_key, true); }
		}
		if (empty($gtin) && method_exists($product, 'get_global_unique_id')) {
			$gtin = $product->get_global_unique_id();
			if (empty($gtin) && $product->get_parent_id()) {
				$parent = wc_get_product($product->get_parent_id());
				if ($parent) { $gtin = $parent->get_global_unique_id(); }
			}
		}
		$gtin = preg_replace('/\D/', '', (string) $gtin);
		if ($gtin !== '' && strlen($gtin) >= 8 && strlen($gtin) <= 14) { $gtins[$gtin] = true; }
	}
	return array_keys($gtins);
}
