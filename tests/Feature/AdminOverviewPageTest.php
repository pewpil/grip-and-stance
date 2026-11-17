<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Tests\TestCase;

class AdminOverviewPageTest extends TestCase
{
    private const DEMO_EMAIL = 'admin@gripandstance.test';

    private const DEMO_PASSWORD = 'demo1234';

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_overview_renders_the_real_blade_view(): void
    {
        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get('/admin');

        $response->assertOk();
        $response->assertViewIs('admin.overview');

        // Chrome: document title, header meta and sidebar identity.
        $response->assertSee('Overview — Admin — Grip & Stance');
        $response->assertSee('ADMIN / MANILA');
        $response->assertSee('GRIP & STANCE');
        $response->assertSee('ADMIN / SS26');
        $response->assertSee('LOGOUT');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            'Overview',
            $this->text($xpath, '//header//h1'),
        );

        // The six summary cards, in design order, with their supporting meta.
        $summaryCards = $xpath->query('//section[@aria-label="Overview summary"]//li');

        $this->assertSame(6, $summaryCards->count());

        $expectedCards = [
            ['TOTAL PRODUCTS', '10', 'ALL RECORDS'],
            ['TOTAL ORDERS', '24', 'INCL. CANCELLED'],
            ['PENDING ORDERS', '3', 'AWAITING REVIEW'],
            ['COMPLETED ORDERS', '12', 'FULFILLED'],
            ['TOTAL CUSTOMERS', '18', 'UNIQUE EMAILS'],
            ['TOTAL SALES', 'PHP 184,200.00', 'COMPLETED ONLY'],
        ];

        foreach ($expectedCards as $index => [$label, $value, $meta]) {
            $card = $summaryCards->item($index);
            $this->assertInstanceOf(DOMElement::class, $card);

            $paragraphs = $xpath->query('./p', $card);

            $this->assertSame(3, $paragraphs->count());
            $this->assertSame($label, $this->trimmed($paragraphs->item(0)));
            $this->assertSame($value, $this->trimmed($paragraphs->item(1)));
            $this->assertSame($meta, $this->trimmed($paragraphs->item(2)));
        }

        // Recent orders keep the designed columns, newest first, and every row
        // links to its detail page.
        $headers = $xpath->query('//section[@aria-labelledby="recent-orders-heading"]//thead//th');

        $this->assertSame(7, $headers->count());
        $this->assertSame(
            ['ORDER', 'CUSTOMER', 'DATE', 'TOTAL', 'PAYMENT', 'STATUS', 'ACTION'],
            array_map(fn (DOMNode $header): string => trim((string) $header->textContent), iterator_to_array($headers)),
        );

        $orderRows = $xpath->query('//section[@aria-labelledby="recent-orders-heading"]//tbody/tr');

        $this->assertSame(6, $orderRows->count());

        $expectedOrders = [
            ['GS-2026-0024', 'Maya Santos', 'Nov 13, 10:42', 'PHP 9,060.00', 'Cash on Delivery', 'Pending'],
            ['GS-2026-0023', 'Maria Santos', 'Nov 13, 09:18', 'PHP 4,890.00', 'E-Wallet', 'Confirmed'],
            ['GS-2026-0022', 'Juan Dela Cruz', 'Nov 12, 18:06', 'PHP 2,980.00', 'Bank Transfer', 'Preparing'],
            ['GS-2026-0021', 'Ana Lim', 'Nov 12, 16:33', 'PHP 5,290.00', 'Cash on Delivery', 'Shipped'],
            ['GS-2026-0020', 'Neil Tan', 'Nov 12, 14:21', 'PHP 6,590.00', 'E-Wallet', 'Completed'],
            ['GS-2026-0019', 'Liza Cruz', 'Nov 11, 11:09', 'PHP 3,290.00', 'Bank Transfer', 'Cancelled'],
        ];

        foreach ($expectedOrders as $index => [$number, $customer, $date, $total, $payment, $status]) {
            $row = $orderRows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);

            $this->assertSame(7, $cells->count());
            $this->assertSame('#'.$number, $this->trimmed($cells->item(0)));
            $this->assertSame($customer, $this->trimmed($cells->item(1)));
            $this->assertSame($date, $this->trimmed($cells->item(2)));
            $this->assertSame($total, $this->trimmed($cells->item(3)));
            $this->assertSame($payment, $this->trimmed($cells->item(4)));
            $this->assertSame($status, $this->trimmed($cells->item(5)));

            $viewLink = $xpath->query('.//a[normalize-space(.)="VIEW"]', $row)->item(0);
            $this->assertInstanceOf(DOMElement::class, $viewLink);
            $this->assertSame(
                '/admin/orders/'.$number,
                parse_url($viewLink->getAttribute('href'), PHP_URL_PATH),
            );
        }

        // Low stock comes from the live catalog, not the stale design figures.
        $lowStockItems = $xpath->query('//section[@aria-labelledby="low-stock-heading"]//li');

        $this->assertSame(2, $lowStockItems->count());

        $expectedLowStock = [
            ['VAULT 01', '5 LEFT'],
            ['STANCE LOW', '8 LEFT'],
        ];

        foreach ($expectedLowStock as $index => [$name, $meta]) {
            $item = $lowStockItems->item($index);
            $this->assertInstanceOf(DOMElement::class, $item);

            $spans = $xpath->query('./span', $item);

            $this->assertSame(2, $spans->count());
            $this->assertSame($name, $this->trimmed($spans->item(0)));
            $this->assertSame($meta, $this->trimmed($spans->item(1)));
        }

        $response->assertDontSee('6-PANEL CAP');
        $response->assertDontSee('BOX TEE');
        $response->assertDontSee('5 / LOW');

        // Order status counts match the dashboard fixtures, in design order.
        $statusRows = $xpath->query('//section[@aria-labelledby="order-status-heading"]//li');

        $this->assertSame(6, $statusRows->count());

        $expectedStatuses = [
            ['PENDING', '3'],
            ['CONFIRMED', '4'],
            ['PREPARING', '2'],
            ['SHIPPED', '2'],
            ['COMPLETED', '12'],
            ['CANCELLED', '1'],
        ];

        foreach ($expectedStatuses as $index => [$label, $count]) {
            $row = $statusRows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $spans = $xpath->query('./span', $row);

            $this->assertSame(2, $spans->count());
            $this->assertSame($label, strtoupper($this->trimmed($spans->item(0))));
            $this->assertSame($count, $this->trimmed($spans->item(1)));
        }

        // Sidebar navigation: exact labels and destinations, with Overview active.
        $navLinks = $xpath->query('//nav[@aria-label="Admin sections"]//a');

        $this->assertSame(5, $navLinks->count());

        $this->assertSame(
            ['Overview', 'Products', 'Categories', 'Orders', 'Customers'],
            array_map(fn (DOMNode $link): string => trim((string) $link->textContent), iterator_to_array($navLinks)),
        );

        $this->assertSame(
            ['/admin', '/admin/products', '/admin/categories', '/admin/orders', '/admin/customers'],
            array_map(
                fn (DOMNode $link): ?string => parse_url($link->getAttribute('href'), PHP_URL_PATH),
                iterator_to_array($navLinks),
            ),
        );

        $this->assertSame(1, $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current]')->count());
        $this->assertSame(
            'page',
            $navLinks->item(0)?->getAttribute('aria-current'),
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
    }

    public function test_mobile_low_stock_rows_show_stock_category_and_link_to_product_edit(): void
    {
        $response = $this->withSession([
            config('admin.session_key') => true,
        ])->get('/admin');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            '02 ITEMS',
            $this->text(
                $xpath,
                '//section[@aria-labelledby="mobile-low-stock-heading"]//h2/following-sibling::p',
            ),
        );

        $this->assertSame(1, $xpath->query(
            '//section[@aria-labelledby="mobile-low-stock-heading"]//p[normalize-space(.)="5 LEFT / LIMITED DROPS"]',
        )->count());

        $this->assertSame(1, $xpath->query(
            '//section[@aria-labelledby="mobile-low-stock-heading"]//p[normalize-space(.)="8 LEFT / FOOTWEAR"]',
        )->count());

        $editLinks = $xpath->query(
            '//section[@aria-labelledby="mobile-low-stock-heading"]//a[contains(normalize-space(.), "EDIT")]',
        );

        $this->assertSame(2, $editLinks->count());
        $this->assertSame(
            ['/admin/products/vault-01/edit', '/admin/products/stance-low/edit'],
            array_map(
                fn (DOMNode $link): ?string => parse_url($link->getAttribute('href'), PHP_URL_PATH),
                iterator_to_array($editLinks),
            ),
        );
    }

    public function test_successful_demo_login_redirects_to_the_overview_page(): void
    {
        $this->post('/admin/login', [
            'email' => self::DEMO_EMAIL,
            'password' => self::DEMO_PASSWORD,
        ])->assertRedirect('/admin');

        $overview = $this->get('/admin');

        $overview->assertOk();
        $overview->assertSee('Overview');
        $overview->assertSee('TOTAL PRODUCTS');
    }

    public function test_logout_returns_to_login_and_revokes_overview_access(): void
    {
        $this->withSession([
            config('admin.session_key') => true,
        ])->get('/admin')->assertOk();

        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('SIGN IN');

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_existing_customer_pages_still_return_ok(): void
    {
        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/shop/grip-runner-01')->assertOk();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertOk();
        $this->get('/confirmation')->assertOk();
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
