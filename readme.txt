=== WooFlow Google Customer Reviews ===
Contributors: agenciadw
Tags: woocommerce, google customer reviews, avaliacoes, merchant center
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integração do Google Customer Reviews com o WooCommerce: convite de avaliação da loja e dos produtos após a compra, com painel, registros e convite manual por pedido.

== Description ==

* Convite de avaliação do Google Customer Reviews na página de pedido recebido (ou no rodapé/cabeçalho).
* Avaliação de produtos por GTIN (campo nativo do WooCommerce ou meta key personalizada).
* Data estimada de entrega por método de envio, país de entrega do pedido, idioma e estilo do popup.
* Regras de exibição por gateway/URL e por status do pedido.
* Aba Registros: pedido, cliente, URL e se o popup do Google apareceu no navegador.
* Convite manual por pedido: link para copiar, enviar por e-mail ou WhatsApp.
* Painel no padrão visual do WooFlow.

Requer o programa Avaliações de clientes ativo no Google Merchant Center e o site cadastrado para o Merchant ID informado.

== Installation ==

1. Envie a pasta do plugin para `wp-content/plugins/` e ative (requer WooCommerce).
2. Acesse Configurações → Google Reviews, ative o módulo e informe o Merchant ID.
3. Use a aba Diagnóstico para conferir os dados de um pedido.

== Changelog ==

= 0.2.3 =
* Novo: atraso para exibir o popup (padrão 7 segundos, configurável de 0 a 60), para o cliente ler a página de agradecimento. O convite manual abre sem atraso.

= 0.2.2 =
* Registros: detecta quando o popup do Google é fechado e mostra o horário (o Google não informa se foi Sim ou Não).
* Registros: a URL da página deixa de ser um link (não traz a chave do pedido) e ganha o botão "Copiar convite" por pedido.

= 0.2.1 =
* Corrige o convite em páginas de agradecimento customizadas (ex.: Elementor, Mercado Pago): o pedido é identificado por ?order_id= e ?key= válidos em qualquer página.
* Na posição padrão, o rodapé passa a servir de reserva quando o hook woocommerce_thankyou não é disparado.
* Evita processar o mesmo pedido duas vezes na mesma página.

= 0.2.0 =
* Segurança: nas posições rodapé/cabeçalho o pedido só é lido na página de pedido recebido com a chave válida (antes ?order_id= expunha e-mail e país de qualquer pedido).
* Corrige data estimada de entrega no passado, erro fatal sem data de criação do pedido e uso do país de cobrança em vez do de entrega.
* Envia o merchant_id como número e omite o estilo padrão, como no snippet oficial do Google.
* Novo: avaliação de produtos por GTIN.
* Novo: idioma do popup.
* Novo: aba Registros, com detecção no navegador de o popup ter aparecido.
* Novo: convite manual por pedido (link, e-mail, WhatsApp).
* Novo painel no padrão WooFlow, sem avisos de outros plugins.
* "Somente concluídos" passa a aceitar também pedidos em processamento.

= 0.1.0 =
* Versão inicial.
