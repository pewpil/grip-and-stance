<?php

namespace Tests\Feature;

use Tests\TestCase;

class ShopPageTest extends TestCase
{
    public function test_shop_page_renders_listing_copy_catalog_and_metadata(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('SHOP ALL');
        $response->assertSee('09 PRODUCTS / 04 CATEGORIES');
        $response->assertSeeInOrder([
            'GRIP RUNNER 01',
            'STANCE LOW',
            'TRAIL UNIT',
            'CARGO PANT',
            'BOX TEE',
            'UTILITY HOODIE',
            '6-PANEL CAP',
            'VAULT 01',
            'RUNNERS',
        ]);
        $response->assertSee('09 PRODUCTS');
        $response->assertSee('SHOWING ALL');
        $response->assertSee('SORT: PRICE LOW → HIGH');
        $response->assertDontSee('ARCHIVE TOTE');
    }

    public function test_out_of_stock_product_renders_label_and_disabled_cta(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $trailUnitCard = $xpath
            ->query('//article[.//h3[normalize-space(.)="TRAIL UNIT"]]')
            ->item(0);

        $this->assertNotNull($trailUnitCard);
        $this->assertStringContainsString('OUT OF STOCK', $trailUnitCard->textContent);
        $this->assertSame(
            1,
            $xpath->query('.//button[@disabled and normalize-space(.)="OUT OF STOCK"]', $trailUnitCard)->count(),
        );
        $this->assertSame(
            8,
            $xpath->query('//button[not(@disabled) and normalize-space(.)="ADD TO CART"]')->count(),
        );
    }

    public function test_category_filter_renders_only_matching_products(): void
    {
        $response = $this->get('/shop?category=Footwear');

        $response->assertOk();
        $response->assertSeeInOrder([
            'GRIP RUNNER 01',
            'STANCE LOW',
            'TRAIL UNIT',
            'RUNNERS',
        ]);
        $response->assertSee('04 PRODUCTS / 01 CATEGORY');
        $response->assertSee('SHOWING FILTERED');
        $response->assertDontSee('BOX TEE');
    }

    public function test_price_sort_and_category_filter_render_products_in_ascending_price_order(): void
    {
        $response = $this->get('/shop?category=Footwear&sort=price_asc');

        $response->assertOk();
        $response->assertSeeInOrder([
            'RUNNERS',
            'STANCE LOW',
            'GRIP RUNNER 01',
            'TRAIL UNIT',
        ]);
        $response->assertSeeInOrder([
            'PHP 2,490.00',
            'PHP 3,950.00',
            'PHP 4,890.00',
            'PHP 5,290.00',
        ]);
        $response->assertSee('SORT: PRICE LOW → HIGH');
        $response->assertDontSee('BOX TEE');
    }

    public function test_sort_links_preserve_the_selected_category(): void
    {
        $response = $this->get('/shop?category=Footwear&sort=price_asc');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $priceAscHref = $this->linkHrefStartingWith($xpath, 'SORT: PRICE LOW');
        $priceDescHref = $this->linkHrefStartingWith($xpath, 'SORT: PRICE HIGH');

        $this->assertNotNull($priceAscHref);
        $this->assertNotNull($priceDescHref);
        $this->assertSame('Footwear', $this->queryValue($priceAscHref, 'category'));
        $this->assertSame('price_asc', $this->queryValue($priceAscHref, 'sort'));
        $this->assertSame('Footwear', $this->queryValue($priceDescHref, 'category'));
        $this->assertSame('price_desc', $this->queryValue($priceDescHref, 'sort'));
    }

    public function test_no_matching_products_renders_the_empty_state(): void
    {
        $response = $this->get('/shop?q=zzzz');

        $response->assertOk();
        $response->assertSee('NO PRODUCTS MATCH YOUR FILTERS.');
        $response->assertSee('CLEAR FILTERS');
        $response->assertSee('00 PRODUCTS');
        $response->assertSee('00 PRODUCTS / 00 CATEGORIES');
        $response->assertSee('SHOWING FILTERED');
        $response->assertDontSee('ADD TO CART');
    }

    public function test_shop_page_renders_shared_header_footer_landmarks_and_links(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('GS');
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('SAMPLE CONTACT');
        $response->assertSee('SKIP TO CONTENT');
        $response->assertSee('id="content"', false);
        $response->assertSee('href="#top"', false);
        $response->assertSee('href="/#letter"', false);
        $response->assertSee('href="/#articles"', false);
        $response->assertSee(route('shop.index'), false);
        $response->assertSee(route('shop.index', ['category' => 'Footwear']), false);
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);

        $document->loadHTML($html);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorHandling);

        return new \DOMXPath($document);
    }

    private function linkHrefStartingWith(\DOMXPath $xpath, string $text): ?string
    {
        $link = $xpath
            ->query(sprintf('//a[starts-with(normalize-space(.), "%s")]', $text))
            ->item(0);

        return $link instanceof \DOMElement ? $link->getAttribute('href') : null;
    }

    private function queryValue(string $url, string $key): ?string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return is_string($query[$key] ?? null) ? $query[$key] : null;
    }
}
