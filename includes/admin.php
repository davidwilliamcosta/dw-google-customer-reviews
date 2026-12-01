<?php
if (!defined('ABSPATH')) { exit; }

// Menu admin
add_action('admin_menu', 'gcr_add_admin_menu');
function gcr_add_admin_menu() {
	add_options_page(
		'Google Customer Reviews',
		'Google Reviews',
		'manage_options',
		'google-customer-reviews',
		'gcr_options_page'
	);
}

// Settings
add_action('admin_init', 'gcr_settings_init');
function gcr_settings_init() {
	register_setting('gcr_settings', 'gcr_options', 'gcr_sanitize_options');

	add_settings_section('gcr_section','Configurações do Google Customer Reviews','gcr_settings_section_callback','gcr_settings');

	add_settings_field('gcr_merchant_id','Merchant ID','gcr_merchant_id_render','gcr_settings','gcr_section');
	add_settings_field('gcr_enabled','Ativar módulo','gcr_enabled_render','gcr_settings','gcr_section');
	add_settings_field('gcr_delivery_days','Dias para entrega padrão','gcr_delivery_days_render','gcr_settings','gcr_section');
	add_settings_field('gcr_opt_in_style','Estilo do opt-in','gcr_opt_in_style_render','gcr_settings','gcr_section');
	add_settings_field('gcr_language','Idioma do popup','gcr_language_render','gcr_settings','gcr_section');
	add_settings_field('gcr_shipping_methods','Dias por método de envio','gcr_shipping_methods_render','gcr_settings','gcr_section');
	add_settings_field('gcr_debug_mode','Modo Debug','gcr_debug_mode_render','gcr_settings','gcr_section');
	add_settings_field('gcr_position','Posição do código','gcr_position_render','gcr_settings','gcr_section');
	add_settings_field('gcr_payment_urls','URLs por meio de pagamento','gcr_payment_urls_render','gcr_settings','gcr_section');
	add_settings_field('gcr_only_completed','Exibir apenas pedidos concluídos','gcr_only_completed_render','gcr_settings','gcr_section');
}

function gcr_merchant_id_render() {
	$options = get_option('gcr_options');
	$merchant_id = isset($options['merchant_id']) ? $options['merchant_id'] : '';
	?>
	<input type='text' name='gcr_options[merchant_id]' value='<?php echo esc_attr($merchant_id); ?>' size='40'>
	<p class="description">Seu Merchant ID do Google Merchant Center</p>
	<?php
}

function gcr_enabled_render() {
	$options = get_option('gcr_options');
	$enabled = isset($options['enabled']) ? $options['enabled'] : '0';
	?>
	<input type='checkbox' name='gcr_options[enabled]' value='1' <?php checked($enabled, '1'); ?>>
	<label>Ativar integração do Google Customer Reviews</label>
	<?php
}

function gcr_delivery_days_render() {
	$options = get_option('gcr_options');
	$days = isset($options['delivery_days']) ? $options['delivery_days'] : '7';
	?>
	<input type='number' name='gcr_options[delivery_days]' value='<?php echo esc_attr($days); ?>' min='1' max='365'>
	<p class="description">Número padrão de dias para entrega (usado quando não há método específico)</p>
	<?php
}

function gcr_opt_in_style_render() {
	$options = get_option('gcr_options');
	$style = isset($options['opt_in_style']) ? $options['opt_in_style'] : 'CENTER_DIALOG';
	?>
	<select name='gcr_options[opt_in_style]'>
		<option value='CENTER_DIALOG' <?php selected($style, 'CENTER_DIALOG'); ?>>Diálogo Centralizado</option>
		<option value='BOTTOM_RIGHT_DIALOG' <?php selected($style, 'BOTTOM_RIGHT_DIALOG'); ?>>Diálogo Inferior Direito</option>
		<option value='BOTTOM_LEFT_DIALOG' <?php selected($style, 'BOTTOM_LEFT_DIALOG'); ?>>Diálogo Inferior Esquerdo</option>
		<option value='TOP_RIGHT_DIALOG' <?php selected($style, 'TOP_RIGHT_DIALOG'); ?>>Diálogo Superior Direito</option>
		<option value='TOP_LEFT_DIALOG' <?php selected($style, 'TOP_LEFT_DIALOG'); ?>>Diálogo Superior Esquerdo</option>
	</select>
	<p class="description">Posição do diálogo de opt-in na página</p>
	<?php
}

function gcr_language_render() {
	$options = get_option('gcr_options');
	$lang = isset($options['language']) ? $options['language'] : '';
	?>
	<input type='text' name='gcr_options[language]' value='<?php echo esc_attr($lang); ?>' placeholder='pt-BR' maxlength='10'>
	<p class="description">Informe o código de idioma aceito pelo Google Customer Reviews (ex.: <code>pt-BR</code>, <code>en-US</code>). Deixe em branco para usar o idioma automático do navegador.</p>
	<?php
}

function gcr_shipping_methods_render() {
	$options = get_option('gcr_options');
	$shipping_methods = isset($options['shipping_methods']) ? $options['shipping_methods'] : '';
	?>
	<textarea name='gcr_options[shipping_methods]' rows='6' cols='50' class='large-text'><?php echo esc_textarea($shipping_methods); ?></textarea>
	<p class="description">
		Digite um método de envio por linha no formato: <strong>Nome do Método|Dias</strong><br>
		Exemplo:<br>
		Sedex|3<br>
		PAC|10<br>
		Entrega Expressa|2
	</p>
	<?php
}

function gcr_debug_mode_render() {
	$options = get_option('gcr_options');
	$debug = isset($options['debug_mode']) ? $options['debug_mode'] : '0';
	?>
	<input type='checkbox' name='gcr_options[debug_mode]' value='1' <?php checked($debug, '1'); ?>>
	<label>Ativar modo debug (mostra informações no console do navegador)</label>
	<p class="description">Use para diagnosticar problemas. Desative em produção.</p>
	<?php
}

function gcr_position_render() {
	$options = get_option('gcr_options');
	$position = isset($options['position']) ? $options['position'] : 'thankyou';
	?>
	<select name='gcr_options[position]'>
		<option value='thankyou' <?php selected($position, 'thankyou'); ?>>Após mensagem de confirmação (Padrão)</option>
		<option value='footer' <?php selected($position, 'footer'); ?>>No rodapé da página</option>
		<option value='header' <?php selected($position, 'header'); ?>>No cabeçalho da página</option>
	</select>
	<p class="description">Escolha onde o código será inserido na página de confirmação</p>
	<?php
}

function gcr_payment_urls_render() {
	$options = get_option('gcr_options');
	$payment_urls = isset($options['payment_urls']) ? $options['payment_urls'] : '';
	?>
	<textarea name='gcr_options[payment_urls]' rows='6' cols='50' class='large-text'><?php echo esc_textarea($payment_urls); ?></textarea>
	<p class="description">
		Defina uma URL por linha no formato: <strong>gateway_id|URL</strong>. Para múltiplas URLs, separe por vírgula.<br>
		Ex.: <code>pix|/obrigado-pix,/gracas-pix</code> ou <code>credit_card|/pedido-recebido/cartao</code><br>
		O popup só será exibido quando a URL atual contiver um dos trechos definidos para o gateway do pedido.
	</p>
	<?php
	if (function_exists('WC') && class_exists('WC_Payment_Gateways')) {
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways->get_available_payment_gateways() : array();
		if (!empty($gateways)) {
			echo '<h4>Gateways de pagamento ativos detectados</h4>';
			echo '<table class="widefat" style="max-width:700px">';
			echo '<thead><tr><th style="width:220px">ID (gateway_id)</th><th>Título</th></tr></thead><tbody>';
			foreach ($gateways as $gateway) {
				$gid = isset($gateway->id) ? $gateway->id : '';
				$gtitle = isset($gateway->title) ? $gateway->title : $gid;
				echo '<tr><td><code>' . esc_html($gid) . '</code></td><td>' . esc_html($gtitle) . '</td></tr>';
			}
			echo '</tbody></table>';
			echo '<p class="description">Use o <strong>ID</strong> acima à esquerda no campo (antes do “|”).</p>';
		}
	}
	?>
	<?php
}

function gcr_only_completed_render() {
	$options = get_option('gcr_options');
	$only = isset($options['only_completed']) ? $options['only_completed'] : '0';
	?>
	<input type='checkbox' name='gcr_options[only_completed]' value='1' <?php checked($only, '1'); ?>>
	<label>Renderizar apenas quando o pedido estiver "concluído" ou "processando"</label>
	<p class="description">Útil quando gateways levam a páginas de obrigado antes da confirmação final.</p>
	<?php
}

function gcr_settings_section_callback() {
	echo '<p>Configure as opções do Google Customer Reviews para sua loja WooCommerce.</p>';
	echo '<p>Para obter seu Merchant ID, acesse o <a href="https://merchants.google.com/" target="_blank">Google Merchant Center</a>.</p>';
}

// Página de opções
function gcr_options_page() {
	?>
	<div class="wrap">
		<h1>Google Customer Reviews - Configurações</h1>
		<form action='options.php' method='post'>
			<?php
			settings_fields('gcr_settings');
			do_settings_sections('gcr_settings');
			submit_button();
			?>
		</form>
		<hr>
		<h2>Status da Integração</h2>
		<?php
		$options = get_option('gcr_options');
		$merchant_id = isset($options['merchant_id']) ? $options['merchant_id'] : '';
		$enabled = isset($options['enabled']) ? $options['enabled'] : '0';
		if ($enabled == '1' && !empty($merchant_id)) {
			echo '<p style="color: green; font-weight: bold;">✓ Integração ativa e configurada</p>';
			echo '<p><strong>Merchant ID configurado:</strong> ' . esc_html($merchant_id) . '</p>';
		} elseif ($enabled == '1' && empty($merchant_id)) {
			echo '<p style="color: orange; font-weight: bold;">⚠ Integração ativada mas falta configurar o Merchant ID</p>';
		} else {
			echo '<p style="color: gray;">○ Integração desativada</p>';
		}
		?>
		<h3>Como testar:</h3>
		<ol>
			<li>Certifique-se de que a integração está ativada e o Merchant ID está preenchido</li>
			<li>Ative o "Modo Debug" temporariamente</li>
			<li>Faça um pedido de teste em sua loja</li>
			<li>Acesse a página de confirmação do pedido</li>
			<li>Abra o Console do navegador (F12 → Console) para ver as mensagens de debug</li>
			<li>Você deverá ver o pop-up do Google solicitando permissão para enviar pesquisa</li>
		</ol>
		<h3>Diagnóstico rápido:</h3>
		<p>
			<?php $diag_url = wp_nonce_url(admin_url('options-general.php?page=google-customer-reviews&test=1'), 'gcr_diag', 'gcr_nonce'); ?>
			<a href="<?php echo esc_url($diag_url); ?>" class="button">Executar teste de diagnóstico</a>
		</p>
		<form method="get" action="<?php echo esc_url(admin_url('options-general.php')); ?>" style="margin-top:8px">
			<input type="hidden" name="page" value="google-customer-reviews">
			<input type="hidden" name="test" value="1">
			<?php wp_nonce_field('gcr_diag', 'gcr_nonce'); ?>
			<label for="gcr_test_order"><strong>Testar com pedido ID:</strong></label>
			<input type="number" id="gcr_test_order" name="gcr_test_order" min="1" style="width:120px" />
			<button class="button">Executar</button>
		</form>
		<?php
		if (current_user_can('manage_options') && function_exists('wc_get_order') && isset($_GET['test']) && $_GET['test'] == '1' && isset($_GET['gcr_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['gcr_nonce'])), 'gcr_diag')) {
			echo '<div class="notice notice-info"><p><strong>Resultado do diagnóstico:</strong></p>';
			echo '<ul>';
			echo '<li>WooCommerce ativo: ' . (class_exists('WooCommerce') ? '✓ Sim' : '✗ Não') . '</li>';
			echo '<li>Integração ativada: ' . ($enabled == '1' ? '✓ Sim' : '✗ Não') . '</li>';
			echo '<li>Merchant ID configurado: ' . (!empty($merchant_id) ? '✓ Sim (' . esc_html($merchant_id) . ')' : '✗ Não') . '</li>';
			$orders = array();
			$test_order_id = isset($_GET['gcr_test_order']) ? absint(wp_unslash($_GET['gcr_test_order'])) : 0;
			if ($test_order_id > 0) {
				$maybe = wc_get_order($test_order_id);
				if ($maybe) { $orders = array($maybe); }
			}
			if (empty($orders)) {
				$orders = wc_get_orders(array('limit' => 1, 'orderby' => 'date', 'order' => 'DESC'));
			}
			if (!empty($orders)) {
				$last_order = $orders[0];
				echo '<li>Último pedido: #' . esc_html($last_order->get_order_number()) . ' (ID: ' . intval($last_order->get_id()) . ')</li>';
				echo '<li>Email: ' . esc_html($last_order->get_billing_email()) . '</li>';
				echo '<li>País: ' . esc_html($last_order->get_billing_country()) . '</li>';
				$test_url = $last_order->get_checkout_order_received_url();
				echo '<li><a href="' . esc_url($test_url) . '" target="_blank">Abrir página de confirmação deste pedido</a></li>';
			} else {
				echo '<li>Nenhum pedido encontrado</li>';
			}
			echo '</ul></div>';
		}
		?>
	</div>
	<style>
		.wrap ul { list-style: disc; margin-left: 20px; }
		.wrap ul li { margin: 5px 0; }
	</style>
	<?php
}

// Link de configurações fica registrado no arquivo principal
