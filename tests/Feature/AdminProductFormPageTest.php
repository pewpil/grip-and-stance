<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminProductFormPageTest extends TestCase
{
    private const REQUIRED_FIELDS_NOTE = '* REQUIRED FIELDS. PRICE MUST BE GREATER THAN ZERO. STOCK MUST BE A WHOLE NUMBER OF ZERO OR MORE.';

    public function test_authenticated_admin_create_form_renders_the_page_chrome(): void
    {
        $xpath = $this->renderCreateForm();

        $this->assertSame('Add Product', $this->text($xpath, '//header//h1'));
        $this->assertSame('ADMIN / MANILA', $this->text($xpath, '//header//p'));
        $this->assertSame(
            1,
            $xpath->query('//main//h2[normalize-space(.)="PRODUCT INFORMATION"]')->count(),
        );

        // The Products sidebar entry is the only active navigation item.
        $activeNav = $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current="page"]');

        $this->assertSame(1, $activeNav->count());

        $activeLink = $activeNav->item(0);
        $this->assertInstanceOf(DOMElement::class, $activeLink);
        $this->assertSame('Products', $this->trimmed($activeLink));
        $this->assertSame(
            '/admin/products',
            parse_url($activeLink->getAttribute('href'), PHP_URL_PATH),
        );

        // Logout posts to the guarded route with a CSRF token.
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

        // Page 1100 tall minus the 1054 logout offset leaves 31px of padding.
        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $sidebarInner);
        $this->assertStringContainsString('padding-bottom: 31px', $sidebarInner->getAttribute('style'));
    }

    public function test_create_form_renders_the_labelled_fields_with_their_constraints(): void
    {
        $xpath = $this->renderCreateForm();

        $expectedLabels = [
            'product-name' => 'PRODUCT NAME *',
            'product-category' => 'CATEGORY *',
            'product-price' => 'PRICE *',
            'product-stock' => 'STOCK QUANTITY *',
            'product-status' => 'STATUS',
            'product-image' => 'IMAGE URL OR REFERENCE (OPTIONAL)',
            'product-description' => 'DESCRIPTION (OPTIONAL)',
        ];

        foreach ($expectedLabels as $for => $label) {
            $this->assertSame(
                1,
                $xpath->query(sprintf('//form//label[@for="%s"]', $for))->count(),
                sprintf('Missing label for "%s".', $for),
            );
            $this->assertSame($label, $this->text($xpath, sprintf('//form//label[@for="%s"]', $for)));
        }

        $name = $this->element($xpath, '//form//input[@name="name"]');
        $this->assertSame('text', $name->getAttribute('type'));
        $this->assertTrue($name->hasAttribute('required'));
        $this->assertSame('E.G. GRIP RUNNER 01', $name->getAttribute('placeholder'));

        $price = $this->element($xpath, '//form//input[@name="price"]');
        $this->assertSame('number', $price->getAttribute('type'));
        $this->assertTrue($price->hasAttribute('required'));
        $this->assertSame('0.01', $price->getAttribute('min'));
        $this->assertSame('0.01', $price->getAttribute('step'));
        $this->assertSame('0.00', $price->getAttribute('placeholder'));

        $stock = $this->element($xpath, '//form//input[@name="stock_quantity"]');
        $this->assertSame('number', $stock->getAttribute('type'));
        $this->assertTrue($stock->hasAttribute('required'));
        $this->assertSame('0', $stock->getAttribute('min'));
        $this->assertSame('1', $stock->getAttribute('step'));
        $this->assertSame('0', $stock->getAttribute('placeholder'));

        $image = $this->element($xpath, '//form//input[@name="image_reference"]');
        $this->assertSame('text', $image->getAttribute('type'));
        $this->assertFalse($image->hasAttribute('required'));
        $this->assertSame('HTTPS://... OR ASSET REFERENCE', $image->getAttribute('placeholder'));

        $description = $this->element($xpath, '//form//textarea[@name="description"]');
        $this->assertFalse($description->hasAttribute('required'));
        $this->assertSame('PRODUCT DESCRIPTION', $description->getAttribute('placeholder'));
    }

    public function test_category_and_status_selects_render_their_options_with_disabled_placeholders(): void
    {
        $xpath = $this->renderCreateForm();

        $category = $this->element($xpath, '//form//select[@name="category"]');
        $this->assertTrue($category->hasAttribute('required'));

        $categoryOptions = $xpath->query('.//option', $category);
        $this->assertSame(5, $categoryOptions->count());
        $this->assertSame(
            ['SELECT CATEGORY', 'Footwear', 'Apparel', 'Accessories', 'Limited Drops'],
            array_map(fn (DOMNode $option): string => trim((string) $option->textContent), iterator_to_array($categoryOptions)),
        );
        $this->assertSame(
            ['', 'Footwear', 'Apparel', 'Accessories', 'Limited Drops'],
            array_map(fn (DOMNode $option): string => $option->getAttribute('value'), iterator_to_array($categoryOptions)),
        );

        $categoryPlaceholder = $categoryOptions->item(0);
        $this->assertInstanceOf(DOMElement::class, $categoryPlaceholder);
        $this->assertTrue($categoryPlaceholder->hasAttribute('selected'));
        $this->assertTrue($categoryPlaceholder->hasAttribute('disabled'));

        $status = $this->element($xpath, '//form//select[@name="status"]');

        $statusOptions = $xpath->query('.//option', $status);
        $this->assertSame(3, $statusOptions->count());
        $this->assertSame(
            ['ACTIVE / INACTIVE', 'ACTIVE', 'INACTIVE'],
            array_map(fn (DOMNode $option): string => trim((string) $option->textContent), iterator_to_array($statusOptions)),
        );
        $this->assertSame(
            ['', 'ACTIVE', 'INACTIVE'],
            array_map(fn (DOMNode $option): string => $option->getAttribute('value'), iterator_to_array($statusOptions)),
        );

        $statusPlaceholder = $statusOptions->item(0);
        $this->assertInstanceOf(DOMElement::class, $statusPlaceholder);
        $this->assertTrue($statusPlaceholder->hasAttribute('selected'));
        $this->assertTrue($statusPlaceholder->hasAttribute('disabled'));
    }

    public function test_save_product_is_an_inert_button_and_cancel_links_back_to_the_products_page(): void
    {
        $xpath = $this->renderCreateForm();

        $form = $this->element($xpath, '//form[.//button[contains(normalize-space(.), "SAVE PRODUCT")]]');

        $save = $this->element($xpath, './/button[contains(normalize-space(.), "SAVE PRODUCT")]', $form);
        $this->assertSame('button', $save->getAttribute('type'));
        $this->assertStringContainsString('SAVE PRODUCT', $this->trimmed($save));

        // No control on the form can submit it, so saving never navigates.
        $this->assertSame(0, $xpath->query('.//button[@type="submit"]', $form)->count());

        $cancel = $this->element($xpath, './/a[normalize-space(.)="CANCEL"]', $form);
        $this->assertSame(
            '/admin/products',
            parse_url($cancel->getAttribute('href'), PHP_URL_PATH),
        );
    }

    public function test_create_form_renders_the_required_fields_note(): void
    {
        $xpath = $this->renderCreateForm();

        $this->assertSame(
            self::REQUIRED_FIELDS_NOTE,
            $this->text($xpath, '//form//p[contains(normalize-space(.), "REQUIRED FIELDS")]'),
        );
    }

    public function test_create_form_renders_the_preview_tile_and_chevron_icons(): void
    {
        $xpath = $this->renderCreateForm();

        // One 48x48 preview tile with its sun and mountain shapes. The HTML
        // parser lowercases the SVG attribute, so query the normalized name.
        $this->assertSame(1, $xpath->query('//form//svg[@viewbox="0 0 48 48"]')->count());
        $this->assertSame(1, $xpath->query('//form//svg[@viewbox="0 0 48 48"]/circle')->count());
        $this->assertSame(1, $xpath->query('//form//svg[@viewbox="0 0 48 48"]/path')->count());

        // The category and status selects each carry an 8x5 chevron.
        $this->assertSame(2, $xpath->query('//form//svg[@viewbox="0 0 8 5"]')->count());
        $this->assertSame(2, $xpath->query('//form//svg[@viewbox="0 0 8 5"]/path')->count());
    }

    public function test_existing_admin_pages_still_render_after_adding_the_create_form(): void
    {
        $products = $this->adminGet('/admin/products');

        $products->assertOk();
        $products->assertViewIs('admin.products.index');
        $products->assertSee('10 PRODUCTS  /  SHOWING ALL');

        $overview = $this->adminGet('/admin');

        $overview->assertOk();
        $overview->assertViewIs('admin.overview');
        $overview->assertSee('TOTAL PRODUCTS');
    }

    /**
     * Authenticate with the demo credentials and return the rendered form.
     */
    private function renderCreateForm(): DOMXPath
    {
        $login = $this->post('/admin/login', [
            'email' => config('admin.demo_email'),
            'password' => config('admin.demo_password'),
        ]);

        $login->assertRedirect('/admin');

        $response = $this->get('/admin/products/create');

        $response->assertOk();
        $response->assertViewIs('admin.products.form');

        return $this->xpath((string) $response->getContent());
    }

    private function adminGet(string $uri): TestResponse
    {
        return $this->withSession([
            config('admin.session_key') => true,
        ])->get($uri);
    }

    private function element(DOMXPath $xpath, string $expression, ?DOMNode $context = null): DOMElement
    {
        $node = $xpath->query($expression, $context)->item(0);

        $this->assertInstanceOf(
            DOMElement::class,
            $node,
            sprintf('Missing element for XPath "%s".', $expression),
        );

        return $node;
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
