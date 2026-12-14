<?php
/**
 * JSON-LD Rich Snippets – free PrestaShop module (PS 1.7, 8, 9).
 * Adds Product and BreadcrumbList structured data (schema.org JSON-LD) for Google rich results.
 *
 * NOTICE OF LICENSE
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0)
 * that is bundled with this package in the file LICENSE.md.
 * It is also available at https://opensource.org/licenses/AFL-3.0
 *
 * @author    ModuleShops.com <info@moduleshops.com>
 * @copyright ModuleShops.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ModuleShopsPromo.php';

class MhJsonLd extends Module
{
    public function __construct()
    {
        $this->name = 'mhjsonld';
        $this->tab = 'seo';
        $this->version = '1.2.0';
        $this->author = 'ModuleShops.com';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('JSON-LD Rich Snippets (Product + Breadcrumb)');
        $this->description = $this->l('Adds Product and Breadcrumb JSON-LD schema to improve Google rich results (PS 1.7, 8, 9).');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader');
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    public function getContent()
    {
        $info = '<div class="panel"><h3><i class="icon-code"></i> ' . $this->displayName . '</h3>'
            . '<p>' . $this->l('No configuration needed. The module adds Product schema on product pages and BreadcrumbList schema on all pages with a breadcrumb.') . '</p>'
            . '<p>' . $this->l('Check a product page with the Google Rich Results Test to see the structured data.') . '</p></div>';

        return $info . ModuleShopsPromo::render($this->name, $this->context->language->iso_code);
    }

    public function hookDisplayHeader($params)
    {
        $context = Context::getContext();
        if (!$context || !isset($context->controller)) {
            return '';
        }

        $controller = $context->controller;
        $pageName = '';
        if (isset($controller->php_self) && $controller->php_self) {
            $pageName = (string)$controller->php_self;
        } elseif (method_exists($controller, 'getPageName')) {
            $pageName = (string)$controller->getPageName();
        }

        $schemas = [];

        // Breadcrumb schema (works on most pages)
        $breadcrumb = $this->buildBreadcrumbSchema($context);
        if (!empty($breadcrumb)) {
            $schemas[] = $breadcrumb;
        }

        // Product schema only on product pages
        $isProductPage = ($pageName === 'product');
        if ($isProductPage) {
            $productSchema = $this->buildProductSchema($controller, $context);
            if (!empty($productSchema)) {
                $schemas[] = $productSchema;
            }
        }

        if (empty($schemas)) {
            return '';
        }

        $jsonFlags = 0;
        if (defined('JSON_UNESCAPED_SLASHES')) $jsonFlags |= JSON_UNESCAPED_SLASHES;
        if (defined('JSON_UNESCAPED_UNICODE')) $jsonFlags |= JSON_UNESCAPED_UNICODE;

        $payload = json_encode($schemas, $jsonFlags);
        if (!$payload) {
            return '';
        }

        $context->smarty->assign([
            'mhjsonld_payload' => $payload,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/jsonld.tpl');
    }

    /**
     * Breadcrumb schema
     * IMPORTANT: Do NOT call FrontController::getBreadcrumbLinks() directly (it is protected in some PS versions).
     * Instead read Smarty 'breadcrumb' variable which is public and stable across themes.
     */
    private function buildBreadcrumbSchema($context)
    {
        $links = [];

        try {
            if (isset($context->smarty) && method_exists($context->smarty, 'getTemplateVars')) {
                $bc = $context->smarty->getTemplateVars('breadcrumb');
                if (is_array($bc)) {
                    // Common shape: ['links' => [ ['title'=>..., 'url'=>...], ... ]]
                    if (isset($bc['links']) && is_array($bc['links'])) {
                        $links = $bc['links'];
                    }
                    // Sometimes: ['items' => ...] or direct array
                    if (empty($links) && isset($bc['items']) && is_array($bc['items'])) {
                        $links = $bc['items'];
                    }
                }
            }
        } catch (Exception $e) {
            $links = [];
        }

        // Fallback: at least Home
        if (empty($links)) {
            $links[] = [
                'title' => $this->l('Home'),
                'url' => $context->link->getPageLink('index', true, (int)$context->language->id),
            ];
        }

        $itemList = [];
        $pos = 1;
        foreach ($links as $l) {
            $name = '';
            $url = '';

            if (is_array($l)) {
                // Accept different keys used by themes
                if (isset($l['title'])) $name = (string)$l['title'];
                elseif (isset($l['name'])) $name = (string)$l['name'];

                if (isset($l['url'])) $url = (string)$l['url'];
                elseif (isset($l['link'])) $url = (string)$l['link'];
                elseif (isset($l['item'])) $url = (string)$l['item'];
            }

            if ($name === '' || $url === '') {
                continue;
            }

            $itemList[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $name,
                'item' => $url,
            ];
        }

        if (count($itemList) < 1) {
            return [];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $itemList,
        ];
    }

    private function buildProductSchema($controller, $context)
    {
        $idProduct = 0;
        if (method_exists($controller, 'getProduct')) {
            try {
                $p = $controller->getProduct();
                if ($p && isset($p->id)) {
                    $idProduct = (int)$p->id;
                }
            } catch (Exception $e) {
                $idProduct = 0;
            }
        }
        if (!$idProduct) {
            $idProduct = (int)Tools::getValue('id_product');
        }
        if ($idProduct <= 0) {
            return [];
        }

        $idLang = (int)$context->language->id;
        $product = new Product($idProduct, true, $idLang);
        if (!Validate::isLoadedObject($product)) {
            return [];
        }

        // Current combination (if any)
        $idProductAttribute = (int)Tools::getValue('id_product_attribute');
        if ($idProductAttribute <= 0) {
            $idProductAttribute = 0;
        }

        $productUrl = $context->link->getProductLink($product, null, null, null, $idLang);
        $name = (string)$product->name;

        $desc = '';
        if (!empty($product->description_short)) {
            $desc = trim(strip_tags((string)$product->description_short));
        } elseif (!empty($product->description)) {
            $desc = trim(strip_tags((string)$product->description));
        }

        // Identifier fields (prefer combination if selected)
        $sku = '';
        $mpn = '';

        $baseRef = !empty($product->reference) ? (string)$product->reference : '';
        $baseEan = !empty($product->ean13) ? (string)$product->ean13 : '';
        $baseUpc = !empty($product->upc) ? (string)$product->upc : '';
        $baseIsbn = !empty($product->isbn) ? (string)$product->isbn : '';

        $combRef = '';
        $combEan = '';
        $combUpc = '';
        $combIsbn = '';

        if ($idProductAttribute > 0) {
            try {
                $comb = new Combination($idProductAttribute);
                if (Validate::isLoadedObject($comb)) {
                    if (!empty($comb->reference)) $combRef = (string)$comb->reference;
                    if (!empty($comb->ean13)) $combEan = (string)$comb->ean13;
                    if (!empty($comb->upc)) $combUpc = (string)$comb->upc;
                    if (!empty($comb->isbn)) $combIsbn = (string)$comb->isbn;
                }
            } catch (Exception $e) {}
        }

        $sku = $combRef ?: $baseRef;
        $mpn = $sku;

        // Choose GTIN preference: EAN > UPC > ISBN (only digits)
        $gtinCandidate = $combEan ?: $baseEan;
        if ($gtinCandidate === '') {
            $gtinCandidate = $combUpc ?: $baseUpc;
        }
        if ($gtinCandidate === '' && ($combIsbn || $baseIsbn)) {
            $gtinCandidate = $combIsbn ?: $baseIsbn;
        }
        $gtinCandidate = preg_replace('/\D+/', '', (string)$gtinCandidate);

        // Images
        $images = [];
        try {
            $imgRows = $product->getImages($idLang);
            if (is_array($imgRows)) {
                foreach ($imgRows as $img) {
                    if (!isset($img['id_image'])) continue;
                    $images[] = $context->link->getImageLink($product->link_rewrite, (int)$img['id_image'], ImageType::getFormattedName('large'));
                }
            }
        } catch (Exception $e) {
            $images = [];
        }
        if (empty($images)) {
            try {
                $cover = Product::getCover($idProduct);
                if ($cover && isset($cover['id_image'])) {
                    $images[] = $context->link->getImageLink($product->link_rewrite, (int)$cover['id_image'], ImageType::getFormattedName('large'));
                }
            } catch (Exception $e) {}
        }

        // Brand
        $brandName = '';
        if (!empty($product->manufacturer_name)) {
            $brandName = (string)$product->manufacturer_name;
        } elseif (!empty($product->id_manufacturer)) {
            $m = new Manufacturer((int)$product->id_manufacturer, $idLang);
            if (Validate::isLoadedObject($m)) {
                $brandName = (string)$m->name;
            }
        }

        // Price & currency (combination-aware)
        $currencyIso = isset($context->currency->iso_code) ? (string)$context->currency->iso_code : 'EUR';
        $price = (float)Product::getPriceStatic($idProduct, true, ($idProductAttribute ?: null), 2);
        $priceStr = number_format($price, 2, '.', '');

        // Availability (combination-aware)
        $availability = 'https://schema.org/OutOfStock';
        $allowOosp = false;

        try {
            $idShop = (int)$context->shop->id;
            if (isset($product->out_of_stock)) {
                $oosFlag = (int)$product->out_of_stock;
                if ($oosFlag === 1) $allowOosp = true;
                if ($oosFlag === 2) {
                    $global = (int)Configuration::get('PS_ORDER_OUT_OF_STOCK');
                    $allowOosp = ($global === 1);
                }
            }

            if ($idProductAttribute > 0) {
                $qty = (int)StockAvailable::getQuantityAvailableByProduct($idProduct, $idProductAttribute, $idShop);
            } else {
                $qty = (int)StockAvailable::getQuantityAvailableByProduct($idProduct, 0, $idShop);
            }

            if ($qty > 0) {
                $availability = 'https://schema.org/InStock';
            } elseif ($allowOosp) {
                $availability = 'https://schema.org/BackOrder';
            } else {
                $availability = 'https://schema.org/OutOfStock';
            }
        } catch (Exception $e) {}

        // priceValidUntil: end of next year
        $year = (int)date('Y') + 1;
        $priceValidUntil = $year . '-12-31';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
            'url' => $productUrl,
        ];

        if (!empty($images)) $schema['image'] = $images;
        if (!empty($desc)) $schema['description'] = $desc;
        if (!empty($sku)) $schema['sku'] = $sku;
        if (!empty($mpn)) $schema['mpn'] = $mpn;

        if (!empty($brandName)) {
            $schema['brand'] = [
                '@type' => 'Brand',
                'name' => $brandName,
            ];
        }

        // GTIN mapping by length
        if ($gtinCandidate !== '') {
            $len = Tools::strlen($gtinCandidate);
            if ($len === 8) $schema['gtin8'] = $gtinCandidate;
            elseif ($len === 12) $schema['gtin12'] = $gtinCandidate;
            elseif ($len === 13) $schema['gtin13'] = $gtinCandidate;
            elseif ($len === 14) $schema['gtin14'] = $gtinCandidate;
        }

        $schema['offers'] = [
            '@type' => 'Offer',
            'url' => $productUrl,
            'priceCurrency' => $currencyIso,
            'price' => $priceStr,
            'priceValidUntil' => $priceValidUntil,
            'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition',
        ];

        $rating = $this->tryBuildAggregateRating($idProduct, $context);
        if (!empty($rating)) {
            $schema['aggregateRating'] = $rating;
        }

        return $schema;
    }

    private function tryBuildAggregateRating($idProduct, $context)
    {
        $ratingValue = 0.0;
        $reviewCount = 0;

        try {
            if (Module::isInstalled('productcomments') && Module::isEnabled('productcomments')) {
                if (class_exists('ProductComment')) {
                    if (method_exists('ProductComment', 'getAverageGrade')) {
                        $ratingValue = (float)ProductComment::getAverageGrade((int)$idProduct);
                    }
                    if (method_exists('ProductComment', 'getCommentNumber')) {
                        $reviewCount = (int)ProductComment::getCommentNumber((int)$idProduct);
                    }
                }
            }
        } catch (Exception $e) {
            return [];
        }

        if ($ratingValue <= 0 || $reviewCount <= 0) {
            return [];
        }

        if ($ratingValue < 1) $ratingValue = 1;
        if ($ratingValue > 5) $ratingValue = 5;

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($ratingValue, 1, '.', ''),
            'reviewCount' => (string)$reviewCount,
        ];
    }
}
