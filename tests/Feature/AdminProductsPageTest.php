<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminProductsPageTest extends TestCase
{
    private const PRODUCT_NAMES = [
        'GRIP RUNNER 01',
        'STANCE LOW',
        'TRAIL UNIT',
        'CARGO PANT',
        'BOX TEE',
        'UTILITY HOODIE',
        '6-PANEL CAP',
        'ARCHIVE TOTE',
        'VAULT 01',
        'RUNNERS',
    ];

    private const PRODUCT_SLUGS = [
        'grip-runner-01',
        'stance-low',
        'trail-unit',
        'cargo-pant',
        'box-tee',
        'utility-hoodie',
        '6-panel-cap',
        'archive-tote',
        'vault-01',
        'runners',
    ];

    /**
     * Catalog-authoritative values as rendered in the table cells.
     *
     * @var array<string, array{category: string, price: string, stock: string, status: string, button: string}>
     */
    private const EXPECTED_ROWS = [
        'grip-runner-01' => ['category' => 'Footwear', 'price' => 'PHP 4,890.00', 'stock' => '12', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'stance-low' => ['category' => 'Footwear', 'price' => 'PHP 3,950.00', 'stock' => '8', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'trail-unit' => ['category' => 'Footwear', 'price' => 'PHP 5,290.00', 'stock' => '0', 'status' => 'ACTIVE / OUT OF STOCK', 'button' => 'DEACTIVATE'],
        'cargo-pant' => ['category' => 'Apparel', 'price' => 'PHP 2,890.00', 'stock' => '15', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'box-tee' => ['category' => 'Apparel', 'price' => 'PHP 1,490.00', 'stock' => '22', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'utility-hoodie' => ['category' => 'Apparel', 'price' => 'PHP 3,290.00', 'stock' => '10', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        '6-panel-cap' => ['category' => 'Accessories', 'price' => 'PHP 1,190.00', 'stock' => '30', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'archive-tote' => ['category' => 'Accessories', 'price' => 'PHP 1,890.00', 'stock' => '7', 'status' => 'INACTIVE', 'button' => 'DELETE'],
        'vault-01' => ['category' => 'Limited Drops', 'price' => 'PHP 6,500.00', 'stock' => '5', 'status' => 'ACTIVE', 'button' => 'DELETE'],
        'runners' => ['category' => 'Footwear', 'price' => 'PHP 2,490.00', 'stock' => '14', 'status' => 'ACTIVE', 'button' => 'DELETE'],
    ];

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/admin/products')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_products_page_renders_the_catalog_table(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();
        $response->assertViewIs('admin.products.index');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('Products', $this->text($xpath, '//header//h1'));
        $this->assertSame('ADMIN / MANILA', $this->text($xpath, '//header//p'));

        $activeNav = $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current="page"]');
        $this->assertSame(1, $activeNav->count());

        $activeLink = $activeNav->item(0);
        $this->assertInstanceOf(DOMElement::class, $activeLink);
        $this->assertSame('Products', $this->trimmed($activeLink));
        $this->assertSame(
            '/admin/products',
            parse_url($activeLink->getAttribute('href'), PHP_URL_PATH),
        );

        $logoutForm = $xpath->query('//form[.//button[contains(normalize-space(.), "LOGOUT")]]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $logoutForm);
        $this->assertSame('POST', strtoupper($logoutForm->getAttribute('method')));
        $this->assertSame(
            '/admin/logout',
            parse_url($logoutForm->getAttribute('action'), PHP_URL_PATH),
        );

        $token = $xpath->query('.//input[@name="_token"]', $logoutForm)->item(0);
        $this->assertInstanceOf(DOMElement::class, $token);
        $this->assertNotSame('', $token->getAttribute('value'));

        $headers = $xpath->query('//table//thead//th');
        $this->assertSame(7, $headers->count());
        $this->assertSame(
            ['IMAGE', 'PRODUCT', 'CATEGORY', 'PRICE', 'STOCK', 'STATUS', 'ACTIONS'],
            array_map(fn (DOMNode $header): string => trim((string) $header->textContent), iterator_to_array($headers)),
        );

        $rows = $xpath->query('//table//tbody/tr');
        $this->assertSame(10, $rows->count());

        foreach (iterator_to_array($rows) as $index => $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);
            $this->assertSame(7, $cells->count());

            $slug = self::PRODUCT_SLUGS[$index];
            $expected = self::EXPECTED_ROWS[$slug];

            $this->assertSame(self::PRODUCT_NAMES[$index], $this->trimmed($cells->item(1)));
            $this->assertSame($expected['category'], $this->trimmed($cells->item(2)));
            $this->assertSame($expected['price'], $this->trimmed($cells->item(3)));
            $this->assertSame($expected['stock'], $this->trimmed($cells->item(4)));
            $this->assertSame($expected['status'], strtoupper($this->trimmed($cells->item(5))));

            $editLink = $xpath->query('.//a[normalize-space(.)="EDIT"]', $row)->item(0);
            $this->assertInstanceOf(DOMElement::class, $editLink);
            $this->assertSame(
                '/admin/products/'.$slug.'/edit',
                parse_url($editLink->getAttribute('href'), PHP_URL_PATH),
            );

            $actionButton = $xpath->query('.//button', $row)->item(0);
            $this->assertInstanceOf(DOMElement::class, $actionButton);
            $this->assertTrue($actionButton->hasAttribute('disabled'));
            $this->assertSame($expected['button'], $this->trimmed($actionButton));
        }

        $this->assertSame(
            1,
            $xpath->query('//table//tbody//button[@disabled and normalize-space(.)="DEACTIVATE"]')->count(),
        );
        $this->assertSame(
            9,
            $xpath->query('//table//tbody//button[@disabled and normalize-space(.)="DELETE"]')->count(),
        );

        $this->assertSame('10 PRODUCTS  /  SHOWING ALL', $this->footerMeta($xpath));

        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $sidebarInner);
        $this->assertStringContainsString('padding-bottom: 131px', $sidebarInner->getAttribute('style'));
    }

    public function test_category_filter_renders_four_footwear_rows_with_the_category_selected(): void
    {
        $response = $this->adminGet('/admin/products?category=Footwear');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            ['GRIP RUNNER 01', 'STANCE LOW', 'TRAIL UNIT', 'RUNNERS'],
            $this->rowNames($xpath),
        );
        $this->assertSame('4 PRODUCTS  /  SHOWING FILTERED', $this->footerMeta($xpath));

        $selected = $xpath->query('//select[@name="category"]/option[@selected]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $selected);
        $this->assertSame('Footwear', $selected->getAttribute('value'));
        $this->assertSame('CATEGORY: FOOTWEAR', strtoupper($this->trimmed($selected)));
    }

    public function test_status_filter_renders_only_the_inactive_product(): void
    {
        $response = $this->adminGet('/admin/products?status=inactive');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(['ARCHIVE TOTE'], $this->rowNames($xpath));
        $this->assertSame('1 PRODUCTS  /  SHOWING FILTERED', $this->footerMeta($xpath));
    }

    public function test_search_without_matches_renders_the_empty_state(): void
    {
        $response = $this->adminGet('/admin/products?q=zzzz');

        $response->assertOk();
        $response->assertSee('NO PRODUCTS MATCH YOUR FILTERS.');
        $response->assertSee('CLEAR FILTERS');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            1,
            $xpath->query('//*[@data-admin-products-desktop]//p[normalize-space(.)="NO PRODUCTS MATCH YOUR FILTERS."]')->count(),
        );
        $this->assertSame(0, $xpath->query('//table//tbody/tr')->count());
        $this->assertSame('0 PRODUCTS  /  SHOWING FILTERED', $this->footerMeta($xpath));
    }

    public function test_overview_page_keeps_the_default_sidebar_bottom_padding(): void
    {
        $response = $this->adminGet('/admin');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $sidebarInner);

        $style = $sidebarInner->getAttribute('style');
        $this->assertStringContainsString('padding-bottom: 31px', $style);
        $this->assertStringNotContainsString('131px', $style);
    }

    public function test_customer_pages_still_return_ok(): void
    {
        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/shop/grip-runner-01')->assertOk();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertOk();
        $this->get('/confirmation')->assertOk();
    }

    private function adminGet(string $uri): TestResponse
    {
        return $this->withSession([
            config('admin.session_key') => true,
        ])->get($uri);
    }

    /**
     * @return list<string>
     */
    private function rowNames(DOMXPath $xpath): array
    {
        $names = [];

        foreach ($xpath->query('//table//tbody/tr') as $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);
            $this->assertSame(7, $cells->count());

            $names[] = $this->trimmed($cells->item(1));
        }

        return $names;
    }

    private function footerMeta(DOMXPath $xpath): string
    {
        $footer = $xpath->query('//main//p[contains(., "PRODUCTS") and contains(., "SHOWING")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $footer);

        return $this->trimmed($footer);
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

    private function text(DOMXPath $xpath, string $expression): string
    {
        $node = $xpath->query($expression)->item(0);

        $this->assertNotNull($node, sprintf('Missing node for XPath "%s".', $expression));

        return trim((string) $node->textContent);
    }

    private function trimmed(?DOMNode $node): string
    {
        $this->assertNotNull($node);

        return trim((string) $node->textContent);
    }
}
