<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Rendered coverage for the admin order-details Blade screen.
 *
 * The controller-level tests mock the view factory, so these tests compile the
 * real template and assert the visible order data and inert status controls.
 */
class AdminOrderDetailsPageTest extends TestCase
{
    private const ORDER_NUMBER = 'GS-2026-0001';

    public function test_guests_are_redirected_from_order_details_to_the_admin_login_page(): void
    {
        $this->get('/admin/orders/'.self::ORDER_NUMBER)
            ->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_order_details_render_the_admin_chrome(): void
    {
        $response = $this->orderDetails();

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('Order #GS-2026-0001', $this->text($xpath, '//header//h1'));
        $this->assertSame('ADMIN / MANILA', $this->text($xpath, '//header//p'));

        $activeNav = $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current="page"]');

        $this->assertSame(1, $activeNav->count());

        $activeLink = $activeNav->item(0);
        $this->assertInstanceOf(DOMElement::class, $activeLink);
        $this->assertSame('Orders', $this->trimmed($activeLink));
        $this->assertSame('/admin/orders', parse_url($activeLink->getAttribute('href'), PHP_URL_PATH));

        $logoutForm = $xpath->query('//form[.//button[contains(normalize-space(.), "LOGOUT")]]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $logoutForm);
        $this->assertSame('POST', strtoupper($logoutForm->getAttribute('method')));
        $this->assertSame('/admin/logout', parse_url($logoutForm->getAttribute('action'), PHP_URL_PATH));

        $token = $xpath->query('.//input[@name="_token"]', $logoutForm)->item(0);

        $this->assertInstanceOf(DOMElement::class, $token);
        $this->assertNotSame('', $token->getAttribute('value'));

        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $sidebarInner);
        $this->assertStringContainsString('padding-bottom: 31px', $sidebarInner->getAttribute('style'));
    }

    public function test_order_details_status_strip_shows_the_saved_status_placed_time_and_total(): void
    {
        $xpath = $this->xpath((string) $this->orderDetails()->getContent());

        $statusStrip = $xpath->query('//section[@aria-label="Order summary"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $statusStrip);
        $this->assertSame(
            [
                'PENDING',
                'PLACED NOV 12, 2026  /  10:42',
                'TOTAL PHP 9,060.00',
            ],
            array_map('strtoupper', $this->texts($xpath, './p', $statusStrip)),
        );
    }

    public function test_order_details_customer_panel_shows_contact_address_and_guest_checkout(): void
    {
        $xpath = $this->xpath((string) $this->orderDetails()->getContent());

        $customerPanel = $xpath->query('//section[@aria-labelledby="customer-heading"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $customerPanel);
        $this->assertSame('CUSTOMER', $this->text($xpath, './h2', $customerPanel));
        $this->assertSame('Juan Dela Cruz', $this->text($xpath, './p', $customerPanel));
        $this->assertSame(
            [
                'juan@example.com',
                '+63 917 000 0000',
                '123 Mabini St, Makati City',
                'Guest checkout',
            ],
            $this->texts($xpath, './ul/li', $customerPanel),
        );
    }

    public function test_order_details_items_render_in_saved_order_with_matching_totals(): void
    {
        $xpath = $this->xpath((string) $this->orderDetails()->getContent());

        $itemsPanel = $xpath->query('//section[@aria-labelledby="items-heading"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $itemsPanel);
        $this->assertSame('ITEMS', $this->text($xpath, './h2', $itemsPanel));

        $rows = $xpath->query('./ul/li', $itemsPanel);

        $this->assertSame(3, $rows->count());

        $expectedRows = [
            ['GRIP RUNNER 01 / PHP 4,890.00 EA', '×1', 'PHP 4,890.00'],
            ['BOX TEE / PHP 1,490.00 EA', '×2', 'PHP 2,980.00'],
            ['6-PANEL CAP / PHP 1,190.00 EA', '×1', 'PHP 1,190.00'],
        ];

        foreach ($expectedRows as $index => $expectedRow) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);
            $this->assertSame($expectedRow, $this->texts($xpath, './span', $row));
        }

        $this->assertSame(
            ['SUBTOTAL', 'PHP 9,060.00', 'TOTAL', 'PHP 9,060.00'],
            $this->texts($xpath, './p', $itemsPanel),
        );
    }

    public function test_order_details_payment_and_notes_panel_shows_cod_and_order_notes(): void
    {
        $xpath = $this->xpath((string) $this->orderDetails()->getContent());

        $paymentPanel = $xpath->query('//section[@aria-labelledby="payment-heading"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $paymentPanel);
        $this->assertSame('PAYMENT & NOTES', $this->text($xpath, './h2', $paymentPanel));
        $this->assertSame(
            [
                'CASH ON DELIVERY',
                'ORDER NOTES: LEAVE AT THE FRONT DESK. CALL ON ARRIVAL.',
            ],
            array_map('strtoupper', $this->texts($xpath, './p', $paymentPanel)),
        );
    }

    public function test_order_details_status_panel_is_inert_and_shows_the_next_step_and_sequence_note(): void
    {
        $xpath = $this->xpath((string) $this->orderDetails()->getContent());

        $statusPanel = $xpath->query('//section[@aria-labelledby="status-heading"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $statusPanel);
        $this->assertSame('UPDATE STATUS', $this->text($xpath, './h2', $statusPanel));
        $this->assertSame('CURRENT STATUS', $this->text($xpath, './p[1]', $statusPanel));
        $this->assertSame('PENDING', strtoupper($this->text($xpath, './span[1]', $statusPanel)));
        $this->assertSame('NEXT STATUS', $this->text($xpath, './form/label', $statusPanel));

        $selectedOption = $xpath->query('./form//select[@id="next-status"]/option[@selected]', $statusPanel)->item(0);

        $this->assertInstanceOf(DOMElement::class, $selectedOption);
        $this->assertSame('CONFIRMED', $selectedOption->getAttribute('value'));
        $this->assertSame('CONFIRMED', $this->trimmed($selectedOption));

        $form = $xpath->query('./form', $statusPanel)->item(0);

        $this->assertInstanceOf(DOMElement::class, $form);

        $buttons = $xpath->query('./button', $form);

        $this->assertSame(2, $buttons->count());

        $expectedButtons = [
            ['UPDATE STATUS →', 'button'],
            ['CANCEL ORDER', 'button'],
        ];

        foreach ($expectedButtons as $index => [$label, $type]) {
            $button = $buttons->item($index);
            $this->assertInstanceOf(DOMElement::class, $button);
            $this->assertSame($label, $this->squished($this->trimmed($button)));
            $this->assertSame($type, $button->getAttribute('type'));
        }

        $this->assertSame(0, $xpath->query('.//*[@type="submit"]', $form)->count());
        $this->assertSame(0, $xpath->query('.//button[not(@type)]', $form)->count());

        $this->assertSame(
            'ALLOWED SEQUENCE: PENDING → CONFIRMED → PREPARING → SHIPPED → COMPLETED. CANCELLING RESTORES STOCK ONCE. FINAL STATUSES CANNOT CHANGE.',
            $this->text($xpath, './p[last()]', $statusPanel),
        );
    }

    public function test_order_details_without_a_design_fixture_return_404(): void
    {
        // Only #GS-2026-0001 has a full detail fixture in this pass. The other
        // demo orders and unknown numbers intentionally 404 until the order
        // flow wiring lands.
        $this->adminGet('/admin/orders/GS-2026-0024')->assertNotFound();
        $this->adminGet('/admin/orders/GS-2026-9999')->assertNotFound();
    }

    public function test_other_admin_pages_still_render(): void
    {
        $this->adminGet('/admin')->assertOk();
        $this->adminGet('/admin/orders')->assertOk();
        $this->adminGet('/admin/products')->assertOk();
        $this->adminGet('/admin/categories')->assertOk();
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

    private function orderDetails(string $number = self::ORDER_NUMBER): TestResponse
    {
        $response = $this->adminGet('/admin/orders/'.$number);

        $response->assertOk();
        $response->assertViewIs('admin.orders.show');

        return $response;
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

    private function text(DOMXPath $xpath, string $expression, ?DOMNode $context = null): string
    {
        $node = $xpath->query($expression, $context)->item(0);

        $this->assertNotNull($node, sprintf('Missing node for XPath "%s".', $expression));

        return trim((string) $node->textContent);
    }

    /**
     * @return list<string>
     */
    private function texts(DOMXPath $xpath, string $expression, ?DOMNode $context = null): array
    {
        $texts = [];

        foreach ($xpath->query($expression, $context) as $node) {
            $texts[] = trim((string) $node->textContent);
        }

        return $texts;
    }

    private function trimmed(?DOMNode $node): string
    {
        $this->assertNotNull($node);

        return trim((string) $node->textContent);
    }

    private function squished(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', str_replace("\u{00A0}", ' ', $text)));
    }
}
