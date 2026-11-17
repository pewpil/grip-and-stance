<?php

namespace Tests\Feature;

use DOMElement;
use DOMXPath;
use Tests\TestCase;

class ShopDetailPageTest extends TestCase
{
    public function test_product_detail_page_renders_name_price_stock_and_location(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();
        $response->assertSee('GRIP RUNNER 01');
        $response->assertSee('PHP 4,890.00');
        $response->assertSee('IN STOCK / 12 AVAILABLE');
        $response->assertSee('SKU GR-01');
        $response->assertSee('MANILA, PHILIPPINES');
    }

    public function test_product_detail_page_renders_description_and_spec_line(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();
        $response->assertSee('A low-profile runner built for daily distance. Suede and mesh upper, grounded by a sculpted rubber outsole. Designed in Manila for wherever the day takes you.');
        $response->assertSee('Low top / suede / rubber / SS26');
    }

    public function test_product_detail_page_renders_related_products_in_catalog_order(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();
        $response->assertSeeInOrder(['STANCE LOW', 'TRAIL UNIT', 'RUNNERS']);

        $xpath = $this->xpath((string) $response->getContent());
        $relatedSection = $xpath
            ->query('//section[.//h2[normalize-space(.)="YOU MAY ALSO LIKE"]]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $relatedSection);

        $relatedNames = [];

        foreach ($xpath->query('.//h3', $relatedSection) as $heading) {
            $relatedNames[] = trim($heading->textContent);
        }

        $this->assertSame(['STANCE LOW', 'TRAIL UNIT', 'RUNNERS'], $relatedNames);

        $relatedLinks = [];

        foreach ($xpath->query('.//a[@href]', $relatedSection) as $link) {
            $relatedLinks[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
        }

        $this->assertSame(
            ['/shop/stance-low', '/shop/trail-unit', '/shop/runners'],
            $relatedLinks,
        );
    }

    public function test_product_detail_page_renders_inner_footer_without_the_site_footer_contact(): void
    {
        $response = $this->get('/shop/grip-runner-01');

        $response->assertOk();
        $response->assertDontSee('SAMPLE CONTACT: HELLO@GRIPANDSTANCE.PH / +63 900 000 0000');

        $xpath = $this->xpath((string) $response->getContent());

        $wordmark = $xpath
            ->query('//footer//p[contains(normalize-space(.), "GRIP & STANCE")]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $wordmark);
        $this->assertStringContainsString('GRIP & STANCE', $wordmark->textContent);

        $footerNav = $xpath
            ->query('//footer//nav[@aria-label="Footer"]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $footerNav);

        $labels = [];
        $hrefs = [];

        foreach ($xpath->query('.//a[@href]', $footerNav) as $link) {
            $labels[] = trim($link->textContent);
            $hrefs[] = $link->getAttribute('href');
        }

        $this->assertSame(['INSTAGRAM', 'TIKTOK', 'X', 'JOURNAL'], $labels);
        $this->assertSame(
            ['https://www.instagram.com/', 'https://www.tiktok.com/', 'https://x.com/', '/#articles'],
            $hrefs,
        );
    }

    public function test_shop_listing_renders_a_card_link_to_the_product_detail_page(): void
    {
        $response = $this->get('/shop');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $cardLink = $xpath
            ->query('//article//h3/a[normalize-space(.)="GRIP RUNNER 01"]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $cardLink);
        $this->assertSame(
            '/shop/grip-runner-01',
            parse_url($cardLink->getAttribute('href'), PHP_URL_PATH),
        );
    }

    public function test_out_of_stock_product_detail_renders_out_of_stock_actions(): void
    {
        $response = $this->get('/shop/trail-unit');

        $response->assertOk();
        $response->assertSee('OUT OF STOCK / 0');
        $response->assertSee('THIS PRODUCT IS CURRENTLY OUT OF STOCK.');

        $xpath = $this->xpath((string) $response->getContent());

        $viewSimilar = $xpath
            ->query('//a[contains(normalize-space(.), "VIEW SIMILAR")]')
            ->item(0);

        $this->assertInstanceOf(DOMElement::class, $viewSimilar);

        $href = $viewSimilar->getAttribute('href');
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

        $this->assertSame('/shop', parse_url($href, PHP_URL_PATH));
        $this->assertSame(['category' => 'Footwear'], $query);

        $this->assertSame(
            2,
            // One disabled CTA per breakpoint: desktop and mobile.
            $xpath->query('//button[@disabled and contains(normalize-space(.), "ADD TO CART")]')->count(),
        );
    }

    public function test_out_of_stock_product_detail_omits_quantity_controls(): void
    {
        $response = $this->get('/shop/trail-unit');

        $response->assertOk();
        $response->assertDontSee('QUANTITY');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(0, $xpath->query('//*[@id="product-quantity-label"]')->count());
        $this->assertSame(0, $xpath->query('//*[@data-quantity-stepper]')->count());
        $this->assertSame(0, $xpath->query('//*[@data-quantity-increase]')->count());
        $this->assertSame(0, $xpath->query('//*[@data-quantity-decrease]')->count());
    }

    public function test_inactive_product_detail_returns_not_found(): void
    {
        $this->get('/shop/archive-tote')->assertNotFound();
    }

    public function test_unknown_product_detail_returns_not_found(): void
    {
        $this->get('/shop/does-not-exist')->assertNotFound();
    }

    public function test_home_and_shop_pages_still_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new \DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);

        $document->loadHTML($html);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorHandling);

        return new DOMXPath($document);
    }
}
