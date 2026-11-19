<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileProductDetailsPageTest extends TestCase
{
    public function test_mobile_header_renders_cart_and_menu_at_the_mobile_block(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->mobileHeader($xpath);

        $cart = $this->first('.//a[starts-with(normalize-space(.), "CART (0)")]', $xpath, $header);

        $this->assertSame(route('cart.index'), $cart->getAttribute('href'));

        $menu = $this->first('.//button[normalize-space(.)="MENU"]', $xpath, $header);

        $this->assertSame('button', $menu->getAttribute('type'));
        $this->assertSame('false', $menu->getAttribute('aria-expanded'));
    }

    public function test_mobile_product_summary_renders_category_stock_name_and_price(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $this->assertSame(1, $xpath->query('.//p[normalize-space(.)="FOOTWEAR"]', $section)->count());
        $this->assertSame(1, $xpath->query('.//p[normalize-space(.)="IN STOCK / 12"]', $section)->count());

        $this->assertSame(
            'GRIP RUNNER 01',
            $this->normalizedText($this->first('.//h1[@id="mobile-product-heading"]', $xpath, $section)),
        );

        $this->assertSame(1, $xpath->query('.//p[normalize-space(.)="PHP 4,890.00"]', $section)->count());
    }

    public function test_mobile_product_description_renders_paragraph_and_uppercase_spec_line(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $description = $this->first('.//div[.//p[starts-with(normalize-space(.), "A low-profile runner")]]', $xpath, $section);
        $paragraphs = $xpath->query('./p', $description);

        $this->assertSame(2, $paragraphs->count());

        $this->assertSame(
            'A low-profile runner built for daily distance. Suede and mesh upper, grounded by a sculpted rubber outsole. Designed in Manila for wherever the day takes you.',
            $this->normalizedText($this->element($paragraphs->item(0))),
        );

        $spec = $this->element($paragraphs->item(1));

        $this->assertSame('LOW TOP / SUEDE / RUBBER / SS26', strtoupper($this->normalizedText($spec)));
        $this->assertStringContainsString('uppercase', ' '.$spec->getAttribute('class').' ');
    }

    public function test_mobile_product_renders_quantity_stepper_and_add_to_cart_button(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $this->assertSame(
            'QUANTITY',
            $this->normalizedText($this->first('.//p[@id="mobile-product-quantity-label"]', $xpath, $section)),
        );

        $stepper = $this->first('.//*[@data-quantity-stepper]', $xpath, $section);

        $this->assertSame('group', $stepper->getAttribute('role'));
        $this->assertSame('12', $stepper->getAttribute('data-max'));
        $this->assertSame('mobile-product-quantity-label', $stepper->getAttribute('aria-labelledby'));

        $decrease = $this->first('.//button[@data-quantity-decrease]', $xpath, $stepper);

        $this->assertSame('button', $decrease->getAttribute('type'));
        $this->assertSame('Decrease quantity', $decrease->getAttribute('aria-label'));
        $this->assertSame('−', $this->normalizedText($decrease));

        $this->assertSame(
            '1',
            $this->normalizedText($this->first('.//output[@data-quantity-value]', $xpath, $stepper)),
        );

        $increase = $this->first('.//button[@data-quantity-increase]', $xpath, $stepper);

        $this->assertSame('button', $increase->getAttribute('type'));
        $this->assertSame('Increase quantity', $increase->getAttribute('aria-label'));
        $this->assertSame('+', $this->normalizedText($increase));

        $addToCart = $this->first(
            './/button[starts-with(normalize-space(.), "ADD TO CART")]',
            $xpath,
            $section,
        );

        $this->assertSame('button', $addToCart->getAttribute('type'));
        $this->assertFalse($addToCart->hasAttribute('disabled'));
    }

    public function test_mobile_product_renders_nationwide_delivery_and_returns_meta(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $meta = $this->first(
            './/p[starts-with(normalize-space(.), "NATIONWIDE DELIVERY INCLUDED")]',
            $xpath,
            $section,
        );

        $this->assertSame(
            'NATIONWIDE DELIVERY INCLUDED / 30-DAY RETURNS',
            $this->normalizedText($meta),
        );
    }

    public function test_mobile_related_products_render_heading_swipe_hint_and_three_cards(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileRelated($xpath);

        $this->assertSame(
            'YOU MAY ALSO LIKE',
            $this->normalizedText($this->first('.//h2[@id="mobile-related-heading"]', $xpath, $section)),
        );
        $this->assertSame(
            'SWIPE →',
            $this->normalizedText($this->first('.//p[@aria-hidden="true"]', $xpath, $section)),
        );

        $carousel = $this->mobileRelatedCarousel($xpath);
        $items = $xpath->query('.//ul/li', $carousel);

        $this->assertSame(3, $items->count());

        $expectedNames = ['STANCE LOW', 'TRAIL UNIT', 'RUNNERS'];

        foreach ($items as $index => $item) {
            $this->assertInstanceOf(DOMElement::class, $item);
            $this->assertStringContainsString('w-[148px]', ' '.$item->getAttribute('class').' ');
            $this->assertSame(
                $expectedNames[$index],
                $this->normalizedText($this->first('.//h3', $xpath, $item)),
            );
        }
    }

    public function test_mobile_trail_unit_related_card_renders_disabled_out_of_stock_cta(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $card = $this->first(
            './/li[.//h3[normalize-space(.)="TRAIL UNIT"]]',
            $xpath,
            $this->mobileRelatedCarousel($xpath),
        );

        $cta = $this->first('.//button', $xpath, $card);

        $this->assertSame('button', $cta->getAttribute('type'));
        $this->assertTrue($cta->hasAttribute('disabled'));
        $this->assertStringStartsWith('OUT OF STOCK', $this->normalizedText($cta));
        $this->assertSame(0, $xpath->query('.//button[not(@disabled)]', $card)->count());
    }

    public function test_mobile_footer_renders_brand_socials_and_contact(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $footer = $this->mobileFooter($xpath);
        $text = $this->normalizedText($footer);

        $this->assertStringContainsString('GRIP & STANCE®', $text);
        $this->assertStringContainsString(
            'SAMPLE CONTACT: hello@gripandstance.test / +63 900 000 0000',
            $text,
        );

        $socials = [
            'INSTAGRAM' => 'https://www.instagram.com/',
            'TIKTOK' => 'https://www.tiktok.com/',
            'X' => 'https://x.com/',
        ];

        foreach ($socials as $label => $href) {
            $link = $this->first(sprintf('.//a[normalize-space(.)="%s"]', $label), $xpath, $footer);

            $this->assertSame($href, $link->getAttribute('href'));
        }
    }

    public function test_details_mobile_header_uses_10px_cart_and_menu_labels(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->mobileHeader($xpath);
        $controls = [
            'CART' => $this->first('.//a[starts-with(normalize-space(.), "CART (")]', $xpath, $header),
            'MENU' => $this->first('.//button[normalize-space(.)="MENU"]', $xpath, $header),
        ];

        foreach ($controls as $label => $control) {
            $this->assertTrue(
                $this->hasClassToken($control, 'site-header__mobile-action--size-10'),
                sprintf('%s should use the 10px mobile label size.', $label),
            );
        }
    }

    public function test_details_mobile_header_centers_cart_and_menu_labels(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->mobileHeader($xpath);
        $controls = [
            'CART' => $this->first('.//a[starts-with(normalize-space(.), "CART (")]', $xpath, $header),
            'MENU' => $this->first('.//button[normalize-space(.)="MENU"]', $xpath, $header),
        ];

        foreach ($controls as $label => $control) {
            $this->assertTrue(
                $this->hasClassToken($control, 'is-centered'),
                sprintf('%s should be centered inside the mobile header block.', $label),
            );
        }
    }

    #[DataProvider('mobileHeaderPages')]
    public function test_home_and_listing_mobile_headers_use_9px_left_aligned_labels(string $path): void
    {
        $response = $this->get($path);

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $header = $this->mobileHeader($xpath);
        $controls = [
            'CART' => $this->first('.//a[starts-with(normalize-space(.), "CART (")]', $xpath, $header),
            'MENU' => $this->first('.//button[normalize-space(.)="MENU"]', $xpath, $header),
        ];

        foreach ($controls as $label => $control) {
            $this->assertTrue(
                $this->hasClassToken($control, 'site-header__mobile-action--size-9'),
                sprintf('%s should use the 9px mobile label size on %s.', $label, $path),
            );
            $this->assertFalse($this->hasClassToken($control, 'site-header__mobile-action--size-10'));
            $this->assertFalse($this->hasClassToken($control, 'is-centered'));
        }
    }

    public function test_related_carousel_mobile_cards_use_7_5px_stock_labels(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $cards = $xpath->query('.//article', $this->mobileRelatedCarousel($xpath));

        $this->assertSame(3, $cards->count());

        foreach ($cards as $card) {
            $this->assertInstanceOf(DOMElement::class, $card);

            $stockLabel = $this->mobileCardStockLabel($xpath, $card);
            $name = $this->normalizedText($this->first('.//h3', $xpath, $card));

            $this->assertTrue(
                $this->hasClassToken($stockLabel, 'mobile-product-card__stock--compact'),
                sprintf('%s should use the compact 7.5px stock label.', $name),
            );
            $this->assertTrue($this->hasClassToken($stockLabel, 'mobile-product-card__stock'));
        }
    }

    #[DataProvider('mobileCardPages')]
    public function test_home_and_listing_mobile_cards_use_9px_stock_labels(
        string $path,
        string $cardsExpression,
    ): void {
        $response = $this->get($path);

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $cards = $xpath->query($cardsExpression);

        $this->assertGreaterThan(0, $cards->count());

        foreach ($cards as $card) {
            $this->assertInstanceOf(DOMElement::class, $card);

            $stockLabel = $this->mobileCardStockLabel($xpath, $card);
            $name = $this->normalizedText($this->first('.//h3', $xpath, $card));

            $this->assertTrue(
                $this->hasClassToken($stockLabel, 'mobile-product-card__stock'),
                sprintf('%s should keep the 9px stock label on %s.', $name, $path),
            );
            $this->assertFalse($this->hasClassToken($stockLabel, 'mobile-product-card__stock--compact'));
        }
    }

    public function test_single_category_product_without_related_products_omits_the_mobile_related_section(): void
    {
        $response = $this->get('/shop/6-panel-cap');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);

        $this->assertSame(
            1,
            $xpath->query(
                './/div[contains(concat(" ", normalize-space(@class), " "), " h-[440px] ")]',
                $mobile,
            )->count(),
        );
        $this->assertSame(
            1,
            $xpath->query('.//section[@aria-labelledby="mobile-product-heading"]', $mobile)->count(),
        );
        $this->assertSame(
            '6-PANEL CAP',
            $this->normalizedText($this->first('.//h1[@id="mobile-product-heading"]', $xpath, $mobile)),
        );

        $this->assertSame(
            0,
            $xpath->query('.//section[@aria-labelledby="mobile-related-heading"]', $mobile)->count(),
        );
        $this->assertSame(
            0,
            $xpath->query('.//*[@aria-label="Related products carousel"]', $mobile)->count(),
        );
        $this->assertStringNotContainsString('YOU MAY ALSO LIKE', $this->normalizedText($mobile));

        $this->assertSame(0, $xpath->query('.//*[@data-layout-error]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[contains(@class, "layout-error")]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[contains(normalize-space(.), "ERROR")]', $mobile)->count());
    }

    public function test_out_of_stock_mobile_composition_renders_stock_note_and_disabled_cta(): void
    {
        $response = $this->get('/shop/trail-unit');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $this->assertSame(1, $xpath->query('.//p[normalize-space(.)="OUT OF STOCK / 0"]', $section)->count());
        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="THIS PRODUCT IS CURRENTLY OUT OF STOCK."]', $section)->count(),
        );

        $cta = $this->first('.//button[@disabled]', $xpath, $section);

        $this->assertSame('button', $cta->getAttribute('type'));
        $this->assertStringStartsWith('ADD TO CART', $this->normalizedText($cta));
        $this->assertSame(0, $xpath->query('.//button[not(@disabled)]', $section)->count());
    }

    public function test_out_of_stock_mobile_composition_links_view_similar_to_footwear(): void
    {
        $response = $this->get('/shop/trail-unit');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $section = $this->mobileProductInfo($xpath);

        $viewSimilar = $this->first(
            './/a[starts-with(normalize-space(.), "VIEW SIMILAR")]',
            $xpath,
            $section,
        );

        $href = $viewSimilar->getAttribute('href');

        $this->assertSame('/shop', parse_url($href, PHP_URL_PATH));

        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

        $this->assertSame(['category' => 'Footwear'], $query);
    }

    public function test_out_of_stock_mobile_composition_omits_quantity_controls(): void
    {
        $response = $this->get('/shop/trail-unit');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobileComposition($xpath);

        $this->assertSame(0, $xpath->query('.//*[@id="mobile-product-quantity-label"]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[@data-quantity-stepper]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[@data-quantity-decrease]', $mobile)->count());
        $this->assertSame(0, $xpath->query('.//*[@data-quantity-increase]', $mobile)->count());
    }

    public function test_desktop_composition_still_renders_desktop_detail_and_related_products(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $desktop = $this->desktopComposition($xpath);

        $this->assertSame(
            'GRIP RUNNER 01',
            $this->normalizedText($this->first('.//h1', $xpath, $desktop)),
        );
        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="IN STOCK / 12 AVAILABLE"]', $desktop)->count(),
        );

        $related = $this->first(
            './/section[.//h2[normalize-space(.)="YOU MAY ALSO LIKE"]]',
            $xpath,
            $desktop,
        );

        $names = [];

        foreach ($xpath->query('.//h3', $related) as $heading) {
            $names[] = $this->normalizedText($heading);
        }

        $this->assertSame(['STANCE LOW', 'TRAIL UNIT', 'RUNNERS'], $names);
    }

    public function test_desktop_detail_renders_desktop_footer_and_hidden_mobile_footer_in_the_same_document(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $desktopFooter = $this->first(
            '//footer//div[contains(concat(" ", normalize-space(@class), " "), " inner-footer__desktop ")]',
            $xpath,
        );

        $this->assertSame(
            1,
            $xpath->query(
                './/div[contains(concat(" ", normalize-space(@class), " "), " inner-footer__inner ")]',
                $desktopFooter,
            )->count(),
        );

        $footerNav = $this->first('.//nav[@aria-label="Footer"]', $xpath, $desktopFooter);

        $labels = [];

        foreach ($xpath->query('.//a', $footerNav) as $link) {
            $labels[] = $this->normalizedText($link);
        }

        $this->assertSame(['INSTAGRAM', 'TIKTOK', 'X', 'JOURNAL'], $labels);

        $mobileFooter = $this->mobileFooter($xpath);

        $this->assertStringContainsString(' mobile-footer ', ' '.$mobileFooter->getAttribute('class').' ');
        $this->assertStringContainsString(
            'SAMPLE CONTACT: hello@gripandstance.test / +63 900 000 0000',
            $this->normalizedText($mobileFooter),
        );
    }

    public function test_customer_pages_return_ok(): void
    {
        $this->get('/')->assertOk();

        $this->get('/shop')->assertOk();

        $this->get('/cart')->assertOk();

        $this->get('/checkout')->assertOk();

        $this->get('/confirmation')->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mobileHeaderPages(): array
    {
        return [
            'home' => ['/'],
            'listing' => ['/shop'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mobileCardPages(): array
    {
        return [
            'home' => ['/', '//*[@id="mobile-featured"]//article'],
            'listing' => ['/shop', '//*[@data-mobile-listing]//article'],
        ];
    }

    private function mobileComposition(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//main/div[contains(concat(" ", normalize-space(@class), " "), " md:hidden ")][.//h1[@id="mobile-product-heading"]]',
            $xpath,
        );
    }

    private function desktopComposition(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//main/div[contains(concat(" ", normalize-space(@class), " "), " hidden md:block ")]',
            $xpath,
        );
    }

    private function mobileHeader(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//header//div[contains(concat(" ", normalize-space(@class), " "), " site-header__mobile ")][.//button[normalize-space(.)="MENU"]]',
            $xpath,
        );
    }

    private function mobileFooter(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//footer//div[contains(concat(" ", normalize-space(@class), " "), " mobile-footer ")][.//nav[@aria-label="Social"]]',
            $xpath,
        );
    }

    private function mobileProductInfo(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            './/section[@aria-labelledby="mobile-product-heading"]',
            $xpath,
            $this->mobileComposition($xpath),
        );
    }

    private function mobileRelated(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            './/section[@aria-labelledby="mobile-related-heading"]',
            $xpath,
            $this->mobileComposition($xpath),
        );
    }

    private function mobileRelatedCarousel(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            './/*[@role="group"][@aria-label="Related products carousel"]',
            $xpath,
            $this->mobileRelated($xpath),
        );
    }

    private function mobileCardStockLabel(DOMXPath $xpath, DOMElement $card): DOMElement
    {
        return $this->first(
            './/p[normalize-space(.)="IN STOCK" or normalize-space(.)="OUT OF STOCK"]',
            $xpath,
            $card,
        );
    }

    private function hasClassToken(DOMElement $element, string $token): bool
    {
        $classes = preg_split('/\s+/', trim($element->getAttribute('class'))) ?: [];

        return in_array($token, $classes, true);
    }

    private function element(?DOMNode $node): DOMElement
    {
        $this->assertInstanceOf(DOMElement::class, $node);

        return $node;
    }

    private function first(string $expression, DOMXPath $xpath, ?DOMNode $context = null): DOMElement
    {
        $node = $context === null
            ? $xpath->query($expression)->item(0)
            : $xpath->query($expression, $context)->item(0);

        $this->assertInstanceOf(
            DOMElement::class,
            $node,
            sprintf('Expected an element matching "%s".', $expression),
        );

        return $node;
    }

    private function normalizedText(DOMNode $node): string
    {
        $text = str_replace("\u{00A0}", ' ', $node->textContent);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);

        $document->loadHTML($html);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorHandling);

        return new DOMXPath($document);
    }
}
