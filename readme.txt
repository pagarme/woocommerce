=== Stone para WooCommerce ===
Contributors: stone
Tags: payment, stone, ecommerce, brasil, woocommerce
Requires at least: 4.1
Tested up to: 6.9.4
Requires PHP: 7.1
Stable tag: 3.10.2
License: MIT
License URI: https://github.com/pagarme/woocommerce/blob/master/LICENSE

Aceite diversos métodos de pagamento de forma simples e segura utilizando o Stone!

== Description ==
Desenvolvemos um plugin que integra o Woocomerce a Stone de forma prática e segura, assim não é preciso que seu time de tecnologia desenvolva nenhuma linha de código. Basta instalar e configurar o módulo para usar!

== Installation ==
Nosso processo de instalação é simples e bem detalhado:

* [Visão geral sobre nosso plugin](https://docs.pagar.me/docs/woocommerce-introdu%C3%A7%C3%A3o);
* [Requisitos de Instalação](https://docs.pagar.me/docs/requisitos-de-instala%C3%A7%C3%A3o-woocommerce);
* [Instalando o plugin](https://docs.pagar.me/docs/instalando-o-plugin-woocommerce-1);
* [Configurando os meios de pagamento](https://docs.pagar.me/docs/configurando-os-meios-de-pagamento-woocommerce);
* [Configurando a dashboard](https://docs.pagar.me/docs/configurando-a-dashboard-woocommerce).

== Changelog ==
Lançamos versões regularmente com melhorias, correções e atualizações.

= 3.11.0 (15/12/2026) =
Você pode conferir essas atualizações aqui: [Github](https://github.com/pagarme/woocommerce/releases/tag/3.11.0)

* **Melhorias:**
  * Melhorias de performance;
  * Validações; 

= 3.10.2 (04/11/2026) =
Você pode conferir essas atualizações aqui: [Github](https://github.com/pagarme/woocommerce/releases/tag/3.10.2)

* **Melhorias:**
  * Corrigir o valor cobrado em pagamentos com cartão de crédito parcelado com juros. O valor enviado ao Pagar.me não incluía os juros da parcela escolhida, e o cálculo de parcelas tinha resíduos de ponto flutuante. Agora o valor cobrado é o mesmo total com juros exibido no checkout.
