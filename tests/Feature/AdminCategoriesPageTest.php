<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminCategoriesPageTest extends TestCase
{
    private const DEMO_EMAIL = 'admin@gripandstance.test';

    private const DEMO_PASSWORD = 'demo1234';

    /**
     * @var array<int, array{name: string, count: string}>
     */
    private const EXPECTED_ROWS = [
        ['name' => 'Footwear', 'count' => '4'],
        ['name' => 'Apparel', 'count' => '3'],
        ['name' => 'Accessories', 'count' => '2'],
        ['name' => 'Limited Drops', 'count' => '1'],
    ];

    public function test_guests_are_redirected_from_categories_to_the_admin_login_page(): void
    {
        $this->get('/admin/categories')->assertRedirect('/admin/login');
    }

    public function test_demo_login_renders_the_categories_page_chrome(): void
    {
        $this->post('/admin/login', [
            'email' => self::DEMO_EMAIL,
            'password' => self::DEMO_PASSWORD,
        ])->assertRedirect('/admin');

        $response = $this->get('/admin/categories');

        $response->assertOk();
        $response->assertViewIs('admin.categories.index');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('Categories', $this->text($xpath, '//header//h1'));
        $this->assertSame('ADMIN / MANILA', $this->text($xpath, '//header//p'));

        $activeNav = $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current="page"]');

        $this->assertSame(1, $activeNav->count());

        $activeLink = $activeNav->item(0);
        $this->assertInstanceOf(DOMElement::class, $activeLink);
        $this->assertSame('Categories', $this->trimmed($activeLink));
        $this->assertSame(
            '/admin/categories',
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

        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $sidebarInner);
        $this->assertStringContainsString('padding-bottom: 31px', $sidebarInner->getAttribute('style'));
    }

    public function test_categories_table_lists_every_category_with_its_product_count_in_catalog_order(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/categories')->getContent());

        $this->assertSame(
            'CATEGORIES',
            $this->text($xpath, '//section[@aria-labelledby="categories-heading"]//h2'),
        );

        $headers = $xpath->query('//section[@aria-labelledby="categories-heading"]//table//thead//th');

        $this->assertSame(3, $headers->count());
        $this->assertSame(
            ['CATEGORY', 'PRODUCTS', 'ACTIONS'],
            array_map(fn (DOMNode $header): string => trim((string) $header->textContent), iterator_to_array($headers)),
        );

        $rows = $xpath->query('//section[@aria-labelledby="categories-heading"]//table//tbody/tr');

        $this->assertSame(4, $rows->count());

        foreach (self::EXPECTED_ROWS as $index => $expected) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);

            $this->assertSame(3, $cells->count());
            $this->assertSame(strtoupper($expected['name']), strtoupper($this->trimmed($cells->item(0))));
            $this->assertSame($expected['count'], $this->trimmed($cells->item(1)));
        }

        $this->assertSame(
            1,
            $xpath->query('//p[normalize-space(.)="CATEGORIES WITH ASSIGNED PRODUCTS CANNOT BE DELETED. REASSIGN PRODUCTS FIRST."]')->count(),
        );

        $separatedRows = $xpath->query(
            '//section[@aria-labelledby="categories-heading"]//tbody/tr[contains(concat(" ", normalize-space(@class), " "), " border-b ")]'
        );

        $this->assertSame(3, $separatedRows->count());
    }

    public function test_each_row_exposes_disabled_edit_and_delete_buttons_instead_of_links(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/categories')->getContent());

        $rows = $xpath->query('//section[@aria-labelledby="categories-heading"]//tbody/tr');

        $this->assertSame(4, $rows->count());

        foreach (self::EXPECTED_ROWS as $index => $expected) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $this->assertSame(0, $xpath->query('.//a', $row)->count(), sprintf(
                'The %s row must not link to a write route.',
                $expected['name'],
            ));

            $buttons = $xpath->query('.//button', $row);
            $this->assertSame(2, $buttons->count());

            $expectedActions = [
                ['EDIT', 'Edit '.$expected['name']],
                ['DELETE', 'Delete '.$expected['name']],
            ];

            foreach ($expectedActions as $buttonIndex => [$label, $accessibleName]) {
                $button = $buttons->item($buttonIndex);
                $this->assertInstanceOf(DOMElement::class, $button);

                $this->assertSame($label, strtoupper($this->trimmed($button)));
                $this->assertSame('button', strtolower($button->getAttribute('type')));
                $this->assertTrue($button->hasAttribute('disabled'));
                $this->assertStringContainsString($accessibleName, $button->getAttribute('aria-label'));
            }
        }

        $this->assertSame(
            0,
            $xpath->query('//a[starts-with(@href, "/admin/categories/")]')->count(),
        );
    }

    public function test_add_category_card_is_a_required_presentation_only_form(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/categories')->getContent());

        $section = $xpath->query('//section[@aria-labelledby="add-category-heading"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $section);

        $this->assertSame('ADD CATEGORY', $this->text($xpath, '//section[@aria-labelledby="add-category-heading"]//h2'));

        $label = $xpath->query('.//label[@for="category-name"]', $section)->item(0);
        $this->assertInstanceOf(DOMElement::class, $label);
        $this->assertSame('CATEGORY NAME *', $this->trimmed($label));

        $input = $xpath->query('.//input[@id="category-name"]', $section)->item(0);
        $this->assertInstanceOf(DOMElement::class, $input);
        $this->assertSame('text', strtolower($input->getAttribute('type')));
        $this->assertTrue($input->hasAttribute('required'));
        $this->assertFalse($input->hasAttribute('placeholder'));

        $form = $xpath->query('.//form', $section)->item(0);
        $this->assertInstanceOf(DOMElement::class, $form);

        $buttons = $xpath->query('.//button', $form);
        $this->assertSame(1, $buttons->count());

        $button = $buttons->item(0);
        $this->assertInstanceOf(DOMElement::class, $button);
        $this->assertSame('button', strtolower($button->getAttribute('type')));
        $this->assertStringContainsString('ADD CATEGORY', $this->trimmed($button));

        $this->assertSame(0, $xpath->query('.//button[@type="submit"] | .//input[@type="submit"]', $form)->count());
        $this->assertSame(
            1,
            $xpath->query('//p[normalize-space(.)="NAMES ARE REQUIRED AND MUST BE UNIQUE, IGNORING CASE."]')->count(),
        );
    }

    public function test_other_admin_pages_still_render(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->adminGet('/admin/products')->assertOk();
        $this->adminGet('/admin')->assertOk();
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
