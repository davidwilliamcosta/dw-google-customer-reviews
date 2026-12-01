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

	add_settings_section('gcr_section_general','','__return_false','gcr_settings');
	add_settings_section('gcr_section_delivery','','__return_false','gcr_settings');
	add_settings_section('gcr_section_products','','__return_false','gcr_settings');
	add_settings_section('gcr_section_display','','__return_false','gcr_settings');

	add_settings_field('gcr_enabled','Ativar módulo','gcr_enabled_render','gcr_settings','gcr_section_general');
	add_settings_field('gcr_merchant_id','Merchant ID','gcr_merchant_id_render','gcr_settings','gcr_section_general');
	add_settings_field('gcr_language','Idioma do popup','gcr_language_render','gcr_settings','gcr_section_general');
	add_settings_field('gcr_debug_mode','Modo Debug','gcr_debug_mode_render','gcr_settings','gcr_section_general');

	add_settings_field('gcr_delivery_days','Dias para entrega padrão','gcr_delivery_days_render','gcr_settings','gcr_section_delivery');
	add_settings_field('gcr_shipping_methods','Dias por método de envio','gcr_shipping_methods_render','gcr_settings','gcr_section_delivery');

	add_settings_field('gcr_include_products','Avaliação de produtos','gcr_include_products_render','gcr_settings','gcr_section_products');
	add_settings_field('gcr_gtin_meta_key','Meta key do GTIN (opcional)','gcr_gtin_meta_key_render','gcr_settings','gcr_section_products');

	add_settings_field('gcr_opt_in_style','Estilo do opt-in','gcr_opt_in_style_render','gcr_settings','gcr_section_display');
	add_settings_field('gcr_delay','Atraso para exibir o popup','gcr_delay_render','gcr_settings','gcr_section_display');
	add_settings_field('gcr_position','Posição do código','gcr_position_render','gcr_settings','gcr_section_display');
	add_settings_field('gcr_payment_urls','URLs por meio de pagamento','gcr_payment_urls_render','gcr_settings','gcr_section_display');
	add_settings_section('gcr_section_log','','__return_false','gcr_settings');
	add_settings_field('gcr_log_enabled','Registrar exibições','gcr_log_enabled_render','gcr_settings','gcr_section_log');
	add_settings_field('gcr_log_days','Guardar por (dias)','gcr_log_days_render','gcr_settings','gcr_section_log');

	add_settings_field('gcr_only_completed','Exibir apenas pedidos concluídos','gcr_only_completed_render','gcr_settings','gcr_section_display');
}

// Remove avisos de outros plugins/WordPress somente na página do plugin
add_action('in_admin_header', 'gcr_hide_foreign_notices', 1000);
function gcr_hide_foreign_notices() {
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if (!$screen || $screen->id !== 'settings_page_google-customer-reviews') { return; }
	remove_all_actions('admin_notices');
	remove_all_actions('all_admin_notices');
	remove_all_actions('user_admin_notices');
	remove_all_actions('network_admin_notices');
}

// CSS do painel (somente na página do plugin)
add_action('admin_enqueue_scripts', 'gcr_admin_assets');
function gcr_admin_assets($hook) {
	if ($hook !== 'settings_page_google-customer-reviews') { return; }
	wp_enqueue_style('gcr-admin', DW_GCR_URL . 'assets/css/admin.css', array(), DW_GCR_VERSION);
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

function gcr_delay_render() {
	$options = get_option('gcr_options');
	$delay = isset($options['delay_seconds']) ? (int) $options['delay_seconds'] : 7;
	?>
	<input type='number' name='gcr_options[delay_seconds]' value='<?php echo esc_attr($delay); ?>' min='0' max='60'> segundos
	<p class="description">Tempo de espera antes de abrir o popup, para o cliente ler a página de agradecimento. Use 0 para abrir na hora. O link de convite manual abre sem atraso.</p>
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
			echo '<table class="widefat striped gcr-gateways">';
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

function gcr_include_products_render() {
	$options = get_option('gcr_options');
	$on = isset($options['include_products']) ? $options['include_products'] : '0';
	?>
	<input type='checkbox' name='gcr_options[include_products]' value='1' <?php checked($on, '1'); ?>>
	<label>Incluir os produtos do pedido (GTIN) na pesquisa</label>
	<p class="description">Requer o programa de avaliações de produtos ativo no Google Merchant Center e GTIN cadastrado nos produtos (campo nativo "GTIN, UPC, EAN ou ISBN" do WooCommerce). Produtos sem GTIN são ignorados.</p>
	<?php
}

function gcr_gtin_meta_key_render() {
	$options = get_option('gcr_options');
	$key = isset($options['gtin_meta_key']) ? $options['gtin_meta_key'] : '';
	?>
	<input type='text' name='gcr_options[gtin_meta_key]' value='<?php echo esc_attr($key); ?>' placeholder='_gtin' class='regular-text'>
	<p class="description">Use apenas se o seu GTIN estiver em um campo personalizado (meta key). Em branco, usa o campo nativo do WooCommerce.</p>
	<?php
}

function gcr_log_enabled_render() {
	?>
	<input type='checkbox' name='gcr_options[log_enabled]' value='1' <?php checked(gcr_log_enabled()); ?>>
	<label>Registrar cada exibição do convite (pedido, cliente, URL)</label>
	<p class="description">Mostra na aba Registros se o código foi gerado na página. Não indica se o popup apareceu para o cliente, pois isso depende do Google e do navegador.</p>
	<?php
}

function gcr_log_days_render() {
	$options = get_option('gcr_options');
	$days = isset($options['log_days']) ? (int) $options['log_days'] : 90;
	?>
	<input type='number' name='gcr_options[log_days]' value='<?php echo esc_attr($days); ?>' min='0' max='3650'>
	<p class="description">Registros mais antigos são apagados automaticamente. Use 0 para nunca apagar.</p>
	<?php
}

// Aba Registros
function gcr_render_log_tab() {
	global $wpdb;
	$table = gcr_log_table();
	$per_page = 20;
	$paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
	$status = (isset($_GET['status']) && in_array($_GET['status'], array('rendered', 'skipped'), true)) ? $_GET['status'] : '';
	$search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
	$where = '1=1';
	$args = array();
	if ($status !== '') { $where .= ' AND status = %s'; $args[] = $status; }
	if ($search !== '') {
		$like = '%' . $wpdb->esc_like($search) . '%';
		$where .= ' AND (order_number LIKE %s OR email LIKE %s OR customer_name LIKE %s OR url LIKE %s)';
		array_push($args, $like, $like, $like, $like);
	}
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
	$total = (int) (empty($args) ? $wpdb->get_var($count_sql) : $wpdb->get_var($wpdb->prepare($count_sql, $args)));
	$rows_sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results($wpdb->prepare($rows_sql, array_merge($args, array($per_page, ($paged - 1) * $per_page))));
	$pages = max(1, (int) ceil($total / $per_page));
	$base = admin_url('options-general.php?page=google-customer-reviews&tab=logs');
	?>
	<?php if (isset($_GET['cleared'])): ?><div class="notice notice-success inline"><p>Registros apagados.</p></div><?php endif; ?>
	<div class="gcr-card">
		<h2>Registros de exibição</h2>
		<p class="gcr-card-desc"><?php echo intval($total); ?> registro(s). Horários no fuso do site. "Exibido" significa que o código do Google foi entregue na página. A coluna "Popup do Google" é informada pelo navegador do cliente: Visível, Criado mas oculto, Não apareceu ou Sem resposta (ex.: página fechada antes de 10 s ou JavaScript bloqueado). Quando o popup é fechado, o horário aparece; o Google não informa se o cliente respondeu Sim ou Não (veja isso no Merchant Center).</p>
		<form method="get" action="<?php echo esc_url(admin_url('options-general.php')); ?>" class="gcr-inline-form">
			<input type="hidden" name="page" value="google-customer-reviews">
			<input type="hidden" name="tab" value="logs">
			<select name="status">
				<option value="">Todos os status</option>
				<option value="rendered" <?php selected($status, 'rendered'); ?>>Exibido</option>
				<option value="skipped" <?php selected($status, 'skipped'); ?>>Ignorado</option>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Pedido, e-mail, nome ou URL">
			<button class="button">Filtrar</button>
		</form>
		<table class="widefat striped gcr-log-table" style="margin-top:14px">
			<thead><tr><th>Data</th><th>Status</th><th>Pedido</th><th>Cliente</th><th>País</th><th>Entrega</th><th>Prod.</th><th>URL da página</th><th>Popup do Google</th></tr></thead>
			<tbody>
			<?php if (empty($rows)): ?>
				<tr><td colspan="9">Nenhum registro.</td></tr>
			<?php else: foreach ($rows as $r):
				$ts = strtotime($r->created_at . ' UTC');
				$o = function_exists('wc_get_order') ? wc_get_order((int) $r->order_id) : false;
				$edit = $o ? $o->get_edit_order_url() : '';
				$invite = $o ? gcr_invite_url($o) : '';
				?>
				<tr>
					<td><?php echo esc_html(wp_date('d/m/Y H:i', $ts)); ?></td>
					<td>
						<?php if ($r->status === 'rendered'): ?><span class="gcr-badge is-ok">Exibido</span>
						<?php else: ?><span class="gcr-badge is-bad">Ignorado</span><?php if ($r->reason !== ''): ?><br><small><?php echo esc_html($r->reason); ?></small><?php endif; ?>
						<?php endif; ?>
					</td>
					<td><?php echo $edit ? '<a href="' . esc_url($edit) . '">#' . esc_html($r->order_number) . '</a>' : '#' . esc_html($r->order_number); ?></td>
					<td><?php echo esc_html($r->customer_name); ?><br><small><?php echo esc_html($r->email); ?></small></td>
					<td><?php echo esc_html($r->country); ?></td>
					<td><?php echo esc_html($r->delivery_date); ?></td>
					<td><?php echo intval($r->products); ?></td>
					<td style="word-break:break-all" title="<?php echo esc_attr($r->url); ?>"><?php echo esc_html(wp_parse_url($r->url, PHP_URL_PATH)); ?><?php if ($invite): ?><br><button type="button" class="button button-small" style="margin-top:4px" data-gcr-copy="<?php echo esc_attr($invite); ?>">Copiar convite</button><?php endif; ?></td>
					<td>
						<?php if ($r->status !== 'rendered'): ?>—
						<?php elseif ($r->popup_status === 'shown'): ?><span class="gcr-badge is-ok">Visível</span>
						<?php elseif ($r->popup_status === 'hidden'): ?><span class="gcr-badge is-warn">Criado, mas oculto</span>
						<?php elseif ($r->popup_status === 'not_shown'): ?><span class="gcr-badge is-bad">Não apareceu</span>
						<?php else: ?><span class="gcr-badge">Sem resposta</span><?php endif; ?>
						<?php if (!empty($r->popup_closed_at)): ?><br><small>Fechado às <?php echo esc_html(wp_date('H:i:s', strtotime($r->popup_closed_at . ' UTC'))); ?> (Sim ou Não: o Google não informa)</small><?php endif; ?>
						<?php if (!empty($r->popup_url)): ?><br><small style="word-break:break-all"><?php echo esc_html($r->popup_url); ?></small><?php endif; ?>
					</td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>
		<?php if ($pages > 1): ?>
			<p style="margin-top:12px">
				<?php if ($paged > 1): ?><a class="button" href="<?php echo esc_url(add_query_arg(array('paged' => $paged - 1, 'status' => $status, 's' => $search), $base)); ?>">&laquo; Anterior</a><?php endif; ?>
				<span style="margin:0 8px">Página <?php echo intval($paged); ?> de <?php echo intval($pages); ?></span>
				<?php if ($paged < $pages): ?><a class="button" href="<?php echo esc_url(add_query_arg(array('paged' => $paged + 1, 'status' => $status, 's' => $search), $base)); ?>">Próxima &raquo;</a><?php endif; ?>
			</p>
		<?php endif; ?>
	</div>
	<p class="description" style="margin:8px 0">A URL da página é registrada sem a chave do pedido, então não serve para reabrir o popup. Para convidar o cliente de novo, use "Copiar convite".</p>
	<script>
	document.addEventListener('click', function(e) {
		var b = e.target.closest('[data-gcr-copy]');
		if (!b) { return; }
		var t = b.getAttribute('data-gcr-copy');
		if (navigator.clipboard) { navigator.clipboard.writeText(t); } else { var i = document.createElement('input'); i.value = t; document.body.appendChild(i); i.select(); document.execCommand('copy'); i.remove(); }
		b.textContent = 'Copiado';
	});
	</script>
	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('Apagar todos os registros?');">
		<input type="hidden" name="action" value="gcr_clear_log">
		<?php wp_nonce_field('gcr_clear_log'); ?>
		<button class="button">Apagar todos os registros</button>
	</form>
	<?php
}

function gcr_settings_section_callback() {
	echo '<p>Configure as opções do Google Customer Reviews para sua loja WooCommerce.</p>';
	echo '<p>Para obter seu Merchant ID, acesse o <a href="https://merchants.google.com/" target="_blank">Google Merchant Center</a>.</p>';
}


// Renderiza os campos de uma seção dentro de um card
function gcr_render_card($section_id, $title, $desc = '') {
	echo '<div class="gcr-card"><h2>' . esc_html($title) . '</h2>';
	if ($desc !== '') { echo '<p class="gcr-card-desc">' . wp_kses_post($desc) . '</p>'; }
	echo '<table class="form-table" role="presentation">';
	do_settings_fields('gcr_settings', $section_id);
	echo '</table></div>';
}

// Página de opções
function gcr_options_page() {
	if (!current_user_can('manage_options')) { return; }
	$tab = 'settings';
	if (isset($_GET['tab']) && in_array($_GET['tab'], array('diagnostic', 'logs'), true)) { $tab = $_GET['tab']; }
	$base = admin_url('options-general.php?page=google-customer-reviews');
	$options = get_option('gcr_options');
	$merchant_id = isset($options['merchant_id']) ? $options['merchant_id'] : '';
	$enabled = isset($options['enabled']) ? $options['enabled'] : '0';
	$plugin_data = function_exists('get_plugin_data') ? get_plugin_data(DW_GCR_PATH . 'google-customer-reviews.php', false, false) : array();
	$version = !empty($plugin_data['Version']) ? $plugin_data['Version'] : '';
	?>
	<div class="wrap gcr-wrap">
		<h1 class="screen-reader-text">Google Customer Reviews</h1>
		<?php settings_errors(); ?>
		<div class="gcr-brand">
			<div class="gcr-brand-main">
				<strong>WooFlow Google Customer Reviews</strong>
				<span class="gcr-brand-description">Convite de avaliação do Google Customer Reviews na finalização da compra.</span>
			</div>
			<?php if ($version): ?><span class="gcr-brand-version">v<?php echo esc_html($version); ?></span><?php endif; ?>
		</div>
		<nav class="gcr-mainnav">
			<a class="gcr-navitem <?php echo $tab === 'settings' ? 'is-active' : ''; ?>" href="<?php echo esc_url($base); ?>">Configurações</a>
			<a class="gcr-navitem <?php echo $tab === 'diagnostic' ? 'is-active' : ''; ?>" href="<?php echo esc_url($base . '&tab=diagnostic'); ?>">Diagnóstico</a>
			<a class="gcr-navitem <?php echo $tab === 'logs' ? 'is-active' : ''; ?>" href="<?php echo esc_url($base . '&tab=logs'); ?>">Registros</a>
		</nav>

		<?php if ($tab === 'settings'): ?>
			<div class="gcr-card">
				<div class="gcr-status">
					<?php if ($enabled == '1' && !empty($merchant_id)): ?>
						<span class="gcr-status-icon is-ok">✓</span>
						<div><div class="gcr-status-title">Integração ativa e configurada</div><div class="gcr-status-sub">Merchant ID: <?php echo esc_html($merchant_id); ?></div></div>
					<?php elseif ($enabled == '1'): ?>
						<span class="gcr-status-icon is-warn">!</span>
						<div><div class="gcr-status-title">Falta configurar o Merchant ID</div><div class="gcr-status-sub">A integração está ativada, mas não será exibida sem o Merchant ID.</div></div>
					<?php else: ?>
						<span class="gcr-status-icon is-off">○</span>
						<div><div class="gcr-status-title">Integração desativada</div><div class="gcr-status-sub">Ative o módulo e informe o Merchant ID para começar.</div></div>
					<?php endif; ?>
				</div>
			</div>
			<form action="options.php" method="post">
				<?php settings_fields('gcr_settings'); ?>
				<?php
				gcr_render_card('gcr_section_general', 'Geral', 'Para obter seu Merchant ID, acesse o <a href="https://merchants.google.com/" target="_blank" rel="noopener">Google Merchant Center</a>.');
				gcr_render_card('gcr_section_delivery', 'Entrega', 'Usada para calcular a data estimada de entrega enviada ao Google.');
				gcr_render_card('gcr_section_products', 'Avaliação de produtos', 'Além da loja, o cliente também pode avaliar os produtos comprados.');
				gcr_render_card('gcr_section_log', 'Registros', 'Guarda pedido, cliente e URL de cada vez que o convite é gerado (ou o motivo de não ter sido). Contém dados pessoais dos clientes.');
				gcr_render_card('gcr_section_display', 'Exibição', 'Define onde, como e para quais pedidos o convite é mostrado.');
				?>
				<div class="gcr-savebar"><?php submit_button('Salvar configurações'); ?></div>
			</form>
		<?php elseif ($tab === 'logs'): ?>
			<?php gcr_render_log_tab(); ?>
		<?php else: ?>
			<?php
			$run = function_exists('wc_get_order') && isset($_GET['test']) && $_GET['test'] == '1' && isset($_GET['gcr_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['gcr_nonce'])), 'gcr_diag');
			?>
			<div class="gcr-card">
				<h2>Como testar</h2>
				<ol class="gcr-steps">
					<li>Certifique-se de que a integração está ativada e o Merchant ID preenchido</li>
					<li>Ative o "Modo Debug" temporariamente</li>
					<li>Faça um pedido de teste e acesse a página de confirmação</li>
					<li>Abra o Console do navegador (F12 → Console) para ver as mensagens</li>
					<li>Você deverá ver o pop-up do Google solicitando permissão para enviar a pesquisa</li>
				</ol>
			</div>
			<div class="gcr-card">
				<h2>Diagnóstico rápido</h2>
				<form method="get" action="<?php echo esc_url(admin_url('options-general.php')); ?>" class="gcr-inline-form">
					<input type="hidden" name="page" value="google-customer-reviews">
					<input type="hidden" name="tab" value="diagnostic">
					<input type="hidden" name="test" value="1">
					<?php wp_nonce_field('gcr_diag', 'gcr_nonce', false); ?>
					<label for="gcr_test_order"><strong>Testar com pedido ID:</strong></label>
					<input type="number" id="gcr_test_order" name="gcr_test_order" min="1" style="width:140px" placeholder="último pedido">
					<button class="button button-primary">Executar teste</button>
				</form>
				<?php if ($run):
					$yes = '<span class="gcr-badge is-ok">Sim</span>';
					$no = '<span class="gcr-badge is-bad">Não</span>';
					$orders = array();
					$test_order_id = isset($_GET['gcr_test_order']) ? absint(wp_unslash($_GET['gcr_test_order'])) : 0;
					if ($test_order_id > 0) {
						$maybe = wc_get_order($test_order_id);
						if ($maybe) { $orders = array($maybe); }
					}
					if (empty($orders)) { $orders = wc_get_orders(array('limit' => 1, 'orderby' => 'date', 'order' => 'DESC')); }
					?>
					<ul class="gcr-check-list">
						<li><span>WooCommerce ativo</span><?php echo class_exists('WooCommerce') ? $yes : $no; ?></li>
						<li><span>Integração ativada</span><?php echo $enabled == '1' ? $yes : $no; ?></li>
						<li><span>Merchant ID configurado</span><span><?php echo !empty($merchant_id) ? $yes . ' ' . esc_html($merchant_id) : $no; ?></span></li>
						<?php if (!empty($orders)): $o = $orders[0]; ?>
							<li><span>Pedido testado</span><span>#<?php echo esc_html($o->get_order_number()); ?> (ID <?php echo intval($o->get_id()); ?>)</span></li>
							<li><span>E-mail</span><span><?php echo esc_html($o->get_billing_email()); ?></span></li>
							<li><span>País de entrega</span><span><?php echo esc_html($o->get_shipping_country() ? $o->get_shipping_country() : $o->get_billing_country()); ?></span></li>
							<li><span>Data estimada de entrega</span><span><?php echo esc_html(gcr_calculate_delivery_date($o)); ?></span></li>
							<?php $gt = gcr_get_order_gtins($o); $total_items = count($o->get_items()); ?>
							<li><span>Produtos com GTIN válido</span><span><?php echo intval(count($gt)); ?> de <?php echo intval($total_items); ?> itens<?php echo !empty($gt) ? ' (' . esc_html(implode(', ', $gt)) . ')' : ''; ?></span></li>
							<li><span>Página de confirmação</span><a href="<?php echo esc_url($o->get_checkout_order_received_url()); ?>" target="_blank" rel="noopener">Abrir</a></li>
						<?php else: ?>
							<li><span>Nenhum pedido encontrado</span></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

// Link de configurações fica registrado no arquivo principal
