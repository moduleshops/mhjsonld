<?php
/**
 * ModuleShops.com – small "more modules" panel shown on the module's back-office page.
 * No remote calls, no tracking: plain links only.
 *
 * @author    ModuleShops.com
 * @copyright ModuleShops.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ModuleShopsPromo')) {
    class ModuleShopsPromo
    {
        /** shop language prefixes on moduleshops.com (German is the default, without prefix) */
        private static $paths = ['de' => '', 'fr' => 'fr/', 'nl' => 'nl/', 'es' => 'es/', 'it' => 'it/', 'pl' => 'pl/', 'tr' => 'tr/', 'en' => 'gb/', 'gb' => 'gb/'];

        private static $texts = [
            'en' => ['More modules from ModuleShops.com', 'Sell on Kaufland, Cdiscount, bol.com and Etsy directly from PrestaShop: products, offers, stock and orders kept in sync, no monthly SaaS fee.', 'See all modules', 'This module is free and open source (AFL-3.0). Questions? Ask in our topic on the PrestaShop forum.'],
            'fr' => ['Plus de modules de ModuleShops.com', 'Vendez sur Kaufland, Cdiscount, bol.com et Etsy directement depuis PrestaShop : produits, offres, stocks et commandes synchronisés, sans abonnement SaaS.', 'Voir tous les modules', 'Ce module est gratuit et open source (AFL-3.0). Une question ? Posez-la dans notre sujet sur le forum PrestaShop.'],
            'de' => ['Weitere Module von ModuleShops.com', 'Verkaufen Sie auf Kaufland, Cdiscount, bol.com und Etsy direkt aus PrestaShop: Produkte, Angebote, Bestände und Bestellungen synchron, ohne monatliche SaaS-Gebühr.', 'Alle Module ansehen', 'Dieses Modul ist kostenlos und Open Source (AFL-3.0). Fragen? Stellen Sie sie in unserem Thema im PrestaShop-Forum.'],
            'es' => ['Más módulos de ModuleShops.com', 'Venda en Kaufland, Cdiscount, bol.com y Etsy directamente desde PrestaShop: productos, ofertas, stock y pedidos sincronizados, sin cuota SaaS mensual.', 'Ver todos los módulos', 'Este módulo es gratuito y de código abierto (AFL-3.0). ¿Preguntas? Escríbanos en nuestro tema del foro de PrestaShop.'],
            'it' => ['Altri moduli di ModuleShops.com', 'Vendi su Kaufland, Cdiscount, bol.com ed Etsy direttamente da PrestaShop: prodotti, offerte, stock e ordini sincronizzati, senza abbonamento SaaS.', 'Vedi tutti i moduli', 'Questo modulo è gratuito e open source (AFL-3.0). Domande? Scrivi nel nostro topic sul forum PrestaShop.'],
            'nl' => ['Meer modules van ModuleShops.com', 'Verkoop op Kaufland, Cdiscount, bol.com en Etsy rechtstreeks vanuit PrestaShop: producten, aanbiedingen, voorraad en bestellingen gesynchroniseerd, zonder maandelijks SaaS-abonnement.', 'Alle modules bekijken', 'Deze module is gratis en open source (AFL-3.0). Vragen? Stel ze in ons topic op het PrestaShop-forum.'],
            'pl' => ['Więcej modułów od ModuleShops.com', 'Sprzedawaj na Kaufland, Cdiscount, bol.com i Etsy bezpośrednio z PrestaShop: produkty, oferty, stany i zamówienia zsynchronizowane, bez miesięcznego abonamentu SaaS.', 'Zobacz wszystkie moduły', 'Ten moduł jest darmowy i open source (AFL-3.0). Pytania? Napisz w naszym wątku na forum PrestaShop.'],
            'tr' => ['ModuleShops.com\'dan diğer modüller', 'Kaufland, Cdiscount, bol.com ve Etsy\'de doğrudan PrestaShop\'tan satış yapın: ürünler, teklifler, stok ve siparişler senkron, aylık SaaS ücreti yok.', 'Tüm modülleri gör', 'Bu modül ücretsiz ve açık kaynaktır (AFL-3.0). Sorularınızı PrestaShop forumundaki konumuza yazabilirsiniz.'],
        ];

        /**
         * @param string $moduleName technical module name, used as utm_campaign
         * @param string $iso        back-office language iso code
         *
         * @return string HTML panel
         */
        public static function render($moduleName, $iso)
        {
            $iso = Tools::strtolower((string) $iso);
            $t = isset(self::$texts[$iso]) ? self::$texts[$iso] : self::$texts['en'];
            $path = isset(self::$paths[$iso]) ? self::$paths[$iso] : self::$paths['en'];
            $url = 'https://www.moduleshops.com/' . $path . '?utm_source=' . rawurlencode((string) $moduleName)
                . '&utm_medium=backoffice&utm_campaign=free_module';
            $e = function ($s) {
                return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
            };

            return '<div class="panel" id="moduleshops-promo">'
                . '<h3><i class="icon-puzzle-piece"></i> ' . $e($t[0]) . '</h3>'
                . '<p>' . $e($t[1]) . '</p>'
                . '<p><a class="btn btn-default" href="' . $e($url) . '" target="_blank" rel="noopener">' . $e($t[2]) . '</a></p>'
                . '<p class="help-block">' . $e($t[3]) . '</p>'
                . '</div>';
        }
    }
}
