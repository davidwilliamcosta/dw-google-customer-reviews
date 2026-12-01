<?php
if (!defined('ABSPATH')) { exit; }

// Token do link de convite (depende do pedido e da chave do pedido; não é adivinhável)
function gcr_invite_token($order) {
	return wp_hash('gcr_invite|' . $order->get_id() . '|' . $order->get_order_key());
}

function gcr_invite_url($order) {
	return add_query_arg(array(
		'gcr_invite' => $order->get_id(),
		'gcr_k'      => gcr_invite_token($order),
	), home_url('/'));
}

function gcr_invite_message($order) {
	$name = $order->get_billing_first_name();
	$text = sprintf('Olá%s! Obrigado pela sua compra na %s. Conte como foi sua experiência respondendo ao convite do Google neste link: %s', $name ? ' ' . $name : '', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES), gcr_invite_url($order));
	return apply_filters('gcr_invite_message', $text, $order);
}

// Página pública do convite: abre o popup do Google para o pedido, sem depender do tema
add_action('template_redirect', 'gcr_invite_page');
function gcr_invite_page() {
	if (!isset($_GET['gcr_invite']) || !function_exists('wc_get_order')) { return; }
	$order_id = absint($_GET['gcr_invite']);
	$token = isset($_GET['gcr_k']) ? sanitize_text_field(wp_unslash($_GET['gcr_k'])) : '';
	$order = $order_id ? wc_get_order($order_id) : false;
	nocache_headers();
	header('X-Robots-Tag: noindex, nofollow');
	if (!$order || $token === '' || !hash_equals(gcr_invite_token($order), $token)) {
		wp_die('Link de convite inválido ou expirado.', 'Convite inválido', array('response' => 403));
	}
	$site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html('Avalie sua compra — ' . $site); ?></title>
	<style>
		body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#f6f7f7; font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; color:#1f2937; }
		.gcr-invite { max-width:440px; margin:24px; padding:32px; background:#fff; border:1px solid #dcdcde; border-radius:12px; text-align:center; }
		.gcr-invite h1 { font-size:20px; margin:0 0 10px; }
		.gcr-invite p { font-size:14px; line-height:1.6; color:#4b5563; margin:0; }
	</style>
</head>
<body>
	<div class="gcr-invite">
		<h1>Obrigado pela sua compra!</h1>
		<p>Responda ao convite do Google que vai aparecer na tela para nos contar como foi sua experiência na <?php echo esc_html($site); ?>.</p>
	</div>
	<?php gcr_add_optin_code($order->get_id(), true); ?>
</body>
</html>
	<?php
	exit;
}

// Caixa no pedido
add_action('add_meta_boxes', 'gcr_invite_add_metabox');
function gcr_invite_add_metabox() {
	$screens = array('shop_order');
	if (function_exists('wc_get_page_screen_id')) { $screens[] = wc_get_page_screen_id('shop-order'); }
	foreach (array_unique($screens) as $screen) {
		add_meta_box('gcr_invite', 'Google Customer Reviews', 'gcr_invite_metabox', $screen, 'side', 'default');
	}
}

function gcr_invite_metabox($post_or_order) {
	$order = ($post_or_order instanceof WC_Order) ? $post_or_order : wc_get_order($post_or_order->ID);
	if (!$order) { return; }
	$options = get_option('gcr_options');
	if (empty($options['enabled']) || $options['enabled'] !== '1' || empty($options['merchant_id'])) {
		echo '<p>Ative a integração e informe o Merchant ID em Configurações → Google Reviews para gerar o convite.</p>';
		return;
	}
	$url = gcr_invite_url($order);
	$send_url = wp_nonce_url(admin_url('admin-post.php?action=gcr_send_invite&order_id=' . $order->get_id()), 'gcr_send_invite_' . $order->get_id());
	$phone = preg_replace('/\D/', '', (string) $order->get_billing_phone());
	if ($phone !== '' && strlen($phone) <= 11) { $phone = '55' . $phone; }
	?>
	<p style="margin-top:0">Link que abre o convite de avaliação do Google para este pedido:</p>
	<input type="text" readonly value="<?php echo esc_attr($url); ?>" onfocus="this.select()" style="width:100%">
	<p style="margin:8px 0 0">
		<button type="button" class="button" onclick="var i=this.parentNode.previousElementSibling;i.select();navigator.clipboard?navigator.clipboard.writeText(i.value):document.execCommand('copy');this.textContent='Copiado';">Copiar link</button>
		<a class="button" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Abrir</a>
	</p>
	<p style="margin:8px 0 0">
		<a class="button button-primary" href="<?php echo esc_url($send_url); ?>" onclick="return confirm('Enviar o convite por e-mail para <?php echo esc_js($order->get_billing_email()); ?>?');">Enviar por e-mail</a>
		<?php if ($phone !== ''): ?>
		<a class="button" href="<?php echo esc_url('https://wa.me/' . $phone . '?text=' . rawurlencode(gcr_invite_message($order))); ?>" target="_blank" rel="noopener">WhatsApp</a>
		<?php endif; ?>
	</p>
	<p class="description">O Google só envia a pesquisa se o cliente clicar em "Sim" no popup.</p>
	<?php
}

// Envio do convite por e-mail
add_action('admin_post_gcr_send_invite', 'gcr_invite_send');
function gcr_invite_send() {
	$order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
	if (!current_user_can('edit_shop_orders') && !current_user_can('manage_woocommerce')) { wp_die('Sem permissão.'); }
	check_admin_referer('gcr_send_invite_' . $order_id);
	$order = $order_id ? wc_get_order($order_id) : false;
	if (!$order) { wp_die('Pedido não encontrado.'); }
	$to = $order->get_billing_email();
	if (!is_email($to)) { wp_die('O pedido não tem um e-mail válido.'); }
	$site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
	$name = $order->get_billing_first_name();
	$url = gcr_invite_url($order);
	$subject = apply_filters('gcr_invite_subject', 'Conte como foi sua compra na ' . $site, $order);
	$body = '<p>Olá' . ($name ? ' ' . esc_html($name) : '') . ',</p>'
		. '<p>Obrigado pela sua compra na ' . esc_html($site) . ' (pedido #' . esc_html($order->get_order_number()) . ').</p>'
		. '<p>Se quiser, conte como foi sua experiência respondendo ao convite do Google neste link:</p>'
		. '<p><a href="' . esc_url($url) . '">' . esc_html__('Responder ao convite', 'dw-google-customer-reviews') . '</a></p>'
		. '<p>É opcional: o Google só envia a pesquisa se você aceitar no popup.</p>';
	$sent = wp_mail($to, $subject, apply_filters('gcr_invite_body', $body, $order), array('Content-Type: text/html; charset=UTF-8'));
	$order->add_order_note($sent ? 'Convite de avaliação do Google enviado por e-mail para ' . $to . '.' : 'Falha ao enviar o convite de avaliação do Google por e-mail.');
	wp_safe_redirect($order->get_edit_order_url());
	exit;
}
