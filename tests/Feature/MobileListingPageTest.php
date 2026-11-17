<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileListingPageTest extends TestCase
{
    public function test_mobile_listing_renders_intro_search_sort_and_swipe_hints(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $intro = $this->mobileIntro($xpath);

        $this->assertSame(
            'SHOP ALL',
            $this->normalizedText($this->first('.//h1[@id="mobile-listing-heading"]', $xpath, $intro)),
        );
        $this->assertSame(
            '09 PRODUCTS / 04 CATEGORIES',
            $this->normalizedText($this->first('.//p', $xpath, $intro)),
        );

        $search = $this->first(
            '//*[@data-mobile-listing]//input[@id="mobile-product-search"]',
            $xpath,
        );

        $this->assertSame('SEARCH PRODUCTS', $search->getAttribute('placeholder'));

        $sortSummary = $this->first(
            '//*[@data-mobile-listing]//summary[normalize-space(.)="SORT: PRICE LOW → HIGH"]',
            $xpath,
        );

        $this->assertSame('SORT: PRICE LOW → HIGH', $this->normalizedText($sortSummary));

        $this->assertSame(
            1,
            $xpath->query('//*[@data-mobile-listing]//p[normalize-space(.)="SWIPE →"]')->count(),
        );
    }

    #[DataProvider('mobileChips')]
    public function test_mobile_listing_renders_category_chip_with_count_and_link(
        string $label,
        ?string $category,
    ): void {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $nav = $this->first('//*[@data-mobile-listing]//nav[@aria-label="Filter by category"]', $xpath);

        $chip = $this->first(sprintf('.//a[normalize-space(.)="%s"]', $label), $xpath, $nav);

        $expectedHref = $category === null
            ? route('shop.index')
            : route('shop.index', ['category' => $category]);

        $this->assertSame($expectedHref, $chip->getAttribute('href'));
    }

    public function test_mobile_listing_renders_five_category_chips(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            5,
            $xpath->query('//*[@data-mobile-listing]//nav[@aria-label="Filter by category"]//a')->count(),
        );
    }

    public function test_mobile_listing_renders_nine_cards_with_six_visible_and_three_extras_hidden(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $items = $this->mobileGridItems($xpath);

        $this->assertSame(9, $items->count());

        $expectedOrder = [
            'GRIP RUNNER 01',
            'STANCE LOW',
            'TRAIL UNIT',
            'CARGO PANT',
            'BOX TEE',
            'UTILITY HOODIE',
            '6-PANEL CAP',
            'VAULT 01',
            'RUNNERS',
        ];

        foreach ($items as $index => $item) {
            $this->assertInstanceOf(DOMElement::class, $item);

            $name = $this->normalizedText($this->first('.//h3', $xpath, $item));

            $this->assertSame($expectedOrder[$index], $name, sprintf('Unexpected card at index %d.', $index));
            $this->assertSame(1, $xpath->query('.//article', $item)->count());

            if ($index < 6) {
                $this->assertFalse($item->hasAttribute('hidden'), sprintf('%s should be visible.', $name));
                $this->assertFalse(
                    $item->hasAttribute('data-mobile-extra-product'),
                    sprintf('%s should not be an extra card.', $name),
                );

                continue;
            }

            $this->assertTrue($item->hasAttribute('hidden'), sprintf('%s should start hidden.', $name));
            $this->assertTrue(
                $item->hasAttribute('data-mobile-extra-product'),
                sprintf('%s should be marked as an extra card.', $name),
            );
        }
    }

    public function test_mobile_trail_unit_card_shows_out_of_stock_without_badge_or_enabled_cta(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $card = $this->first(
            '//*[@data-mobile-listing]//article[.//h3[normalize-space(.)="TRAIL UNIT"]]',
            $xpath,
        );

        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="OUT OF STOCK"]', $card)->count(),
        );

        $cta = $this->first('.//button[@disabled]', $xpath, $card);

        $this->assertSame('button', $cta->getAttribute('type'));
        $this->assertStringStartsWith('OUT OF STOCK', $this->normalizedText($cta));

        $this->assertSame(0, $xpath->query('.//button[not(@disabled)]', $card)->count());
        $this->assertSame(
            0,
            $xpath->query('.//button[starts-with(normalize-space(.), "ADD TO CART")]', $card)->count(),
        );
        $this->assertSame(
            0,
            $xpath->query('.//span[normalize-space(.)="OUT OF STOCK"]', $card)->count(),
        );
    }

    public function test_mobile_listing_renders_load_more_when_more_than_six_products(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $button = $this->first('//*[@data-mobile-listing]//*[@data-mobile-load-more]', $xpath);

        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertStringStartsWith('LOAD MORE PRODUCTS', $this->normalizedText($button));

        $this->assertSame(
            1,
            $xpath->query('//*[@data-mobile-listing]//*[@data-mobile-load-more-wrapper]')->count(),
        );
    }

    public function test_mobile_footwear_filter_renders_four_cards_without_extras_or_load_more(): void
    {
        $response = $this->get('/shop?category=Footwear');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $items = $this->mobileGridItems($xpath);

        $this->assertSame(4, $items->count());

        $names = [];
        foreach ($items as $item) {
            $this->assertInstanceOf(DOMElement::class, $item);
            $names[] = $this->normalizedText($this->first('.//h3', $xpath, $item));
        }

        $this->assertSame(['GRIP RUNNER 01', 'STANCE LOW', 'TRAIL UNIT', 'RUNNERS'], $names);

        $this->assertSame(
            0,
            $xpath->query('//*[@data-mobile-listing]//*[@data-mobile-extra-product]')->count(),
        );
        $this->assertSame(
            0,
            $xpath->query('//*[@data-mobile-listing]//*[@data-mobile-load-more]')->count(),
        );
    }

    public function test_mobile_footwear_filter_shows_filtered_meta_and_active_chip(): void
    {
        $response = $this->get('/shop?category=Footwear');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $intro = $this->mobileIntro($xpath);

        $this->assertSame(
            'SHOP ALL',
            $this->normalizedText($this->first('.//h1[@id="mobile-listing-heading"]', $xpath, $intro)),
        );
        $this->assertSame(
            '04 PRODUCTS / 01 CATEGORY',
            $this->normalizedText($this->first('.//p', $xpath, $intro)),
        );

        $nav = $this->first('//*[@data-mobile-listing]//nav[@aria-label="Filter by category"]', $xpath);

        $chip = $this->first('.//a[normalize-space(.)="FOOTWEAR 4"]', $xpath, $nav);

        $this->assertSame('page', $chip->getAttribute('aria-current'));
        $this->assertSame(1, $xpath->query('.//a[@aria-current]', $nav)->count());
    }

    public function test_mobile_listing_preserves_combined_filters_in_chip_sort_and_search_links(): void
    {
        $response = $this->get('/shop?category=Footwear&q=runner&sort=price_desc');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $chips = $xpath->query(
            '//*[@data-mobile-listing]//nav[@aria-label="Filter by category"]//a',
        );

        $this->assertSame(5, $chips->count());

        foreach ($chips as $chip) {
            $this->assertInstanceOf(DOMElement::class, $chip);

            $href = $chip->getAttribute('href');

            $this->assertSame('runner', $this->queryValue($href, 'q'));
            $this->assertSame('price_desc', $this->queryValue($href, 'sort'));
        }

        $sortOptions = $xpath->query('//*[@data-mobile-listing]//details//a');

        $this->assertSame(3, $sortOptions->count());

        foreach ($sortOptions as $sortOption) {
            $this->assertInstanceOf(DOMElement::class, $sortOption);

            $href = $sortOption->getAttribute('href');

            $this->assertSame('Footwear', $this->queryValue($href, 'category'));
            $this->assertSame('runner', $this->queryValue($href, 'q'));
        }

        $form = $this->first('//*[@data-mobile-listing]//form[@role="search"]', $xpath);

        $categoryInput = $this->first('.//input[@type="hidden"][@name="category"]', $xpath, $form);
        $sortInput = $this->first('.//input[@type="hidden"][@name="sort"]', $xpath, $form);

        $this->assertSame('Footwear', $categoryInput->getAttribute('value'));
        $this->assertSame('price_desc', $sortInput->getAttribute('value'));
    }

    public function test_mobile_listing_preserves_zero_search_term_in_chip_and_sort_links(): void
    {
        $response = $this->get('/shop?q=0');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $chips = $xpath->query(
            '//*[@data-mobile-listing]//nav[@aria-label="Filter by category"]//a',
        );
        $sortOptions = $xpath->query('//*[@data-mobile-listing]//details//a');

        $this->assertSame(5, $chips->count());
        $this->assertSame(3, $sortOptions->count());

        foreach ([$chips, $sortOptions] as $links) {
            foreach ($links as $link) {
                $this->assertInstanceOf(DOMElement::class, $link);

                $this->assertSame('0', $this->queryValue($link->getAttribute('href'), 'q'));
            }
        }
    }

    public function test_mobile_no_match_search_renders_empty_state_without_cards(): void
    {
        $response = $this->get('/shop?q=zzzz');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $grid = $this->mobileGrid($xpath);

        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="NO PRODUCTS MATCH YOUR FILTERS."]', $grid)->count(),
        );

        $clear = $this->first('.//a[normalize-space(.)="CLEAR FILTERS"]', $xpath, $grid);

        $this->assertSame(route('shop.index'), $clear->getAttribute('href'));

        $this->assertSame(0, $xpath->query('.//article', $grid)->count());
        $this->assertSame(
            0,
            $xpath->query('//*[@data-mobile-listing]//*[@data-mobile-load-more]')->count(),
        );
    }

    public function test_mobile_price_sort_keeps_label_and_orders_cards_by_ascending_price(): void
    {
        $response = $this->get('/shop?sort=price_asc');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $sortSummary = $this->first(
            '//*[@data-mobile-listing]//summary[normalize-space(.)="SORT: PRICE LOW → HIGH"]',
            $xpath,
        );

        $this->assertSame('SORT: PRICE LOW → HIGH', $this->normalizedText($sortSummary));

        $items = $this->mobileGridItems($xpath);

        $names = [];
        $cents = [];
        foreach ($items as $item) {
            $this->assertInstanceOf(DOMElement::class, $item);

            $names[] = $this->normalizedText($this->first('.//h3', $xpath, $item));

            $price = $this->normalizedText(
                $this->first('.//p[starts-with(normalize-space(.), "PHP ")]', $xpath, $item),
            );

            $cents[] = (int) preg_replace('/\D/', '', $price);
        }

        $this->assertSame([
            '6-PANEL CAP',
            'BOX TEE',
            'RUNNERS',
            'CARGO PANT',
            'UTILITY HOODIE',
            'STANCE LOW',
            'GRIP RUNNER 01',
            'TRAIL UNIT',
            'VAULT 01',
        ], $names);

        $ascending = $cents;
        sort($ascending);

        $this->assertSame($ascending, $cents);
    }

    public function test_shop_page_renders_mobile_and_desktop_compositions_in_the_same_document(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $desktop = $this->first(
            '//main/div[contains(concat(" ", normalize-space(@class), " "), " hidden md:block ")]',
            $xpath,
        );
        $mobile = $this->first('//main/div[@data-mobile-listing]', $xpath);

        $this->assertSame(9, $xpath->query('.//article', $desktop)->count());
        $this->assertSame(9, $xpath->query('.//article', $mobile)->count());

        $desktopList = $this->first('.//h2[normalize-space(.)="Products"]/following-sibling::ul', $xpath, $desktop);

        $this->assertSame(9, $xpath->query('./li', $desktopList)->count());

        $this->assertStringContainsString(
            'GRIP RUNNER 01',
            $this->normalizedText($desktop),
        );
        $this->assertStringContainsString(
            'VAULT 01',
            $this->normalizedText($desktop),
        );
    }

    public function test_home_page_still_renders_the_mobile_composition(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(1, $xpath->query('//*[@id="mobile-hero"]')->count());
        $this->assertSame(1, $xpath->query('//*[@id="mobile-featured"]')->count());
    }

    public function test_customer_and_admin_smoke_pages_return_ok(): void
    {
        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/shop/grip-runner-01')->assertOk();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertOk();
        $this->get('/confirmation')->assertOk();
        $this->get('/admin/login')->assertOk();
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function mobileChips(): array
    {
        return [
            'all products' => ['ALL 9', null],
            'footwear' => ['FOOTWEAR 4', 'Footwear'],
            'apparel' => ['APPAREL 3', 'Apparel'],
            'accessories' => ['ACCESSORIES 1', 'Accessories'],
            'limited drops' => ['LIMITED 1', 'Limited Drops'],
        ];
    }

    private function mobileIntro(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//*[@data-mobile-listing]//section[@aria-labelledby="mobile-listing-heading"]',
            $xpath,
        );
    }

    private function mobileGrid(DOMXPath $xpath): DOMElement
    {
        return $this->first(
            '//*[@data-mobile-listing]//section[@aria-labelledby="mobile-products-heading"]',
            $xpath,
        );
    }

    private function mobileGridItems(DOMXPath $xpath): DOMNodeList
    {
        return $xpath->query('.//ul/li', $this->mobileGrid($xpath));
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
        return trim((string) preg_replace('/\s+/', ' ', $node->textContent));
    }

    private function queryValue(string $url, string $key): ?string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return is_string($query[$key] ?? null) ? $query[$key] : null;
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
