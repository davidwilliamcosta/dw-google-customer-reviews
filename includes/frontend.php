<?php
if (!defined('ABSPATH')) { exit; }

// Render principal
function gcr_add_optin_code($order_id, $force = false) {
	if (!$order_id || !function_exists('wc_get_order')) { return; }
	$options = get_option('gcr_options');
	$enabled = isset($options['enabled']) ? $options['enabled'] : '0';
	$merchant_id = isset($options['merchant_id']) ? $options['merchant_id'] : '';
	$debug_mode = isset($options['debug_mode']) ? $options['debug_mode'] : '0';
	if ($enabled != '1' || empty($merchant_id)) {
		if ($debug_mode == '1') { echo '<!-- Google Customer Reviews: Integração desativada ou Merchant ID não configurado -->'; }
		return;
	}
	// Evita processar o mesmo pedido duas vezes na mesma página (hook do tema + reserva no rodapé)
	static $processed = array();
	if (isset($processed[$order_id])) { return; }
	$processed[$order_id] = true;
	$order = wc_get_order($order_id);
	if (!$order) {
		if ($debug_mode == '1') { echo '<!-- Google Customer Reviews: Pedido não encontrado -->'; }
		return;
	}
	$email = $order->get_billing_email();
	$country = $order->get_shipping_country();
	if (empty($country)) { $country = $order->get_billing_country(); }
	$order_number = $order->get_order_number();
	$delivery_date = gcr_calculate_delivery_date($order);
	$opt_in_style = isset($options['opt_in_style']) ? $options['opt_in_style'] : 'CENTER_DIALOG';
	$language = isset($options['language']) ? $options['language'] : '';

	// Gate por URL do gateway
	$payment_method = $order->get_payment_method();
	$payment_urls_conf = isset($options['payment_urls']) ? $options['payment_urls'] : '';
	if (!$force && !empty($payment_method) && !empty($payment_urls_conf)) {
		$allowed_map = array();
		$lines = explode("\n", $payment_urls_conf);
		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === '' || strpos($line, '|') === false) { continue; }
			list($gw, $urlpart) = explode('|', $line, 2);
			$gw = trim($gw);
			$urlpart = trim($urlpart);
			if ($gw !== '' && $urlpart !== '') { $allowed_map[$gw] = $urlpart; }
		}
		if (isset($allowed_map[$payment_method])) {
			$current_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
			$current_url = home_url($current_uri);
			$expected_raw = $allowed_map[$payment_method];
			$expected_list = array_map('trim', explode(',', $expected_raw));
			$matched = false;
			foreach ($expected_list as $expected) {
				if ($expected !== '' && strpos($current_url, $expected) !== false) { $matched = true; break; }
			}
			if (!$matched) {
				gcr_log_event($order, 'skipped', 'URL não corresponde ao gateway ' . $payment_method, array('delivery_date' => $delivery_date));
				if ($debug_mode == '1') { echo '<!-- Google Customer Reviews: URL atual não corresponde à configurada para o gateway ' . esc_html($payment_method) . ' -->'; }
				return;
			}
		}
	}

	// Somente quando concluído
	$only_completed = isset($options['only_completed']) ? $options['only_completed'] : '0';
	if (!$force && $only_completed === '1' && !in_array($order->get_status(), apply_filters('gcr_allowed_statuses', array('completed', 'processing')), true)) {
		gcr_log_event($order, 'skipped', 'Status do pedido não permitido: ' . $order->get_status(), array('delivery_date' => $delivery_date));
		if ($debug_mode == '1') { echo '<!-- Google Customer Reviews: pedido com status não permitido (status: ' . esc_html($order->get_status()) . ') -->'; }
		return;
	}

	$products = array();
	if (isset($options['include_products']) && $options['include_products'] === '1') {
		foreach (gcr_get_order_gtins($order) as $gtin) { $products[] = array('gtin' => (string) $gtin); }
	}

	$delay = $force ? 0 : (isset($options['delay_seconds']) ? min(60, absint($options['delay_seconds'])) : 7);
	$log_id = gcr_log_event($order, 'rendered', '', array('delivery_date' => $delivery_date, 'products' => count($products), 'position' => $force ? 'invite' : ''));

	?>
	<?php if ($language !== ''): ?>
	<script>
		window.___gcfg = window.___gcfg || {};
		window.___gcfg.lang = '<?php echo esc_js($language); ?>';
	</script>
	<?php endif; ?>
	<script>
		window.renderOptIn = function() {
			if (window.__gcrOptInScheduled) { return; }
			window.__gcrOptInScheduled = true;
			<?php if ($debug_mode == '1'): ?>
			console.log('Google API carregada, popup em <?php echo (int) $delay; ?> s...');
			<?php endif; ?>
			window.setTimeout(function() {
			window.gapi.load('surveyoptin', function() {
				try {
					window.gapi.surveyoptin.render({
						"merchant_id": <?php echo ctype_digit((string) $merchant_id) ? (string) $merchant_id : wp_json_encode($merchant_id); ?>,
						"order_id": "<?php echo esc_js($order_number); ?>",
						"email": "<?php echo esc_js($email); ?>",
						"delivery_country": "<?php echo esc_js($country); ?>",
						"estimated_delivery_date": "<?php echo esc_js($delivery_date); ?>"<?php if ($opt_in_style !== 'CENTER_DIALOG'): ?>,
						"opt_in_style": "OPT_IN_STYLE_<?php echo esc_js($opt_in_style); ?>"<?php endif; ?><?php if (!empty($products)): ?>,
						"products": <?php echo wp_json_encode($products); ?>
<?php endif; ?>
					});
					<?php if ($debug_mode == '1'): ?>
					console.log('Widget renderizado com sucesso!');
					<?php endif; ?>
				} catch(e) {
					<?php if ($debug_mode == '1'): ?>
					console.error('Erro ao renderizar widget:', e);
					<?php endif; ?>
				}
			});
			}, <?php echo (int) $delay * 1000; ?>);
		};
		if (window.gapi) { window.renderOptIn(); }
	</script>
	<script src="https://apis.google.com/js/platform.js?onload=renderOptIn" async defer></script>
	<?php if (!empty($log_id)): ?>
	<script>
		// Verifica se o popup do Google apareceu e informa o servidor (registro de exibições)
		(function() {
			var cfg = { url: <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, id: <?php echo (int) $log_id; ?>, token: <?php echo wp_json_encode(gcr_log_token($log_id)); ?> };
			var done = false, tries = 0, extra = <?php echo (int) $delay * 2; ?>;
			var base = Array.prototype.slice.call(document.getElementsByTagName('iframe'));
			function isVisible(el) {
				var r = el.getBoundingClientRect(), cs = window.getComputedStyle(el);
				return r.width >= 150 && r.height >= 60 && cs.visibility !== 'hidden' && cs.display !== 'none' && cs.opacity !== '0';
			}
			function inspect() {
				var res = { status: 'not_shown', url: '', el: null }, frames = document.getElementsByTagName('iframe');
				for (var i = 0; i < frames.length; i++) {
					var f = frames[i], src = f.src || '';
					var google = src.indexOf('https://www.google.com/shopping') === 0;
					var created = base.indexOf(f) === -1;
					<?php if ($debug_mode == '1'): ?>
					if (tries === 0 || tries === 19) { console.log('Google Customer Reviews: iframe', src.split('?')[0] || '(sem src)', f.getBoundingClientRect().width + 'x' + f.getBoundingClientRect().height, created ? 'novo' : 'existente'); }
					<?php endif; ?>
					if (google && !res.url) { res.url = src.split('?')[0]; }
					if (!(google || created)) { continue; }
					if (isVisible(f)) { res.status = 'shown'; res.el = f; break; }
					res.status = 'hidden';
				}
				return res;
			}
			function post(status, url) {
				var d = new FormData();
				d.append('action', 'gcr_popup_report');
				d.append('id', cfg.id);
				d.append('token', cfg.token);
				d.append('status', status);
				d.append('popup_url', url || '');
				<?php if ($debug_mode == '1'): ?>
				console.log('Google Customer Reviews: popup =', status, url || '');
				<?php endif; ?>
				if (navigator.sendBeacon) { navigator.sendBeacon(cfg.url, d); }
				else if (window.fetch) { fetch(cfg.url, { method: 'POST', body: d, keepalive: true }); }
			}
			var shownEl = null, closed = false;
			var timer = setInterval(function() {
				tries++;
				var res = inspect();
				if (!done && (res.status === 'shown' || tries >= 20 + extra)) {
					done = true;
					post(res.status, res.url);
					if (res.status === 'shown') { shownEl = res.el; }
				}
				if (done) {
					// Popup fechado (o Google não informa se foi "Sim" ou "Não")
					if (shownEl && !closed && (!document.contains(shownEl) || !isVisible(shownEl))) { closed = true; post('closed', ''); clearInterval(timer); }
					else if (!shownEl || tries > 1200 + extra) { clearInterval(timer); }
				}
			}, 500);
		})();
	</script>
	<?php endif; ?>
	<?php
}

// Hooks de posicionamento
add_action('woocommerce_thankyou', 'gcr_add_optin_thankyou', 10, 1);
function gcr_add_optin_thankyou($order_id) {
	$options = get_option('gcr_options');
	$position = isset($options['position']) ? $options['position'] : 'thankyou';
	if ($position == 'thankyou') { gcr_add_optin_code($order_id); }
}

add_action('wp_footer', 'gcr_add_optin_footer');
function gcr_add_optin_footer() {
	$options = get_option('gcr_options');
	$position = isset($options['position']) ? $options['position'] : 'thankyou';
	// Na posição padrão, o rodapé serve de reserva quando o tema/página não dispara woocommerce_thankyou
	if ($position == 'footer' || $position == 'thankyou') {
		$order_id = gcr_get_request_order_id();
		if ($order_id > 0) { gcr_add_optin_code($order_id); }
	}
}

add_action('wp_head', 'gcr_add_optin_header');
function gcr_add_optin_header() {
	$options = get_option('gcr_options');
	$position = isset($options['position']) ? $options['position'] : 'thankyou';
	if ($position == 'header') {
		$order_id = gcr_get_request_order_id();
		if ($order_id > 0) { gcr_add_optin_code($order_id); }
	}
}
