<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Render the real customers Blade template and assert the visible page.
 *
 * AdminCustomersTest mocks the view factory and asserts the controller's view
 * data; this suite compiles the layout and table so a broken template fails.
 */
class AdminCustomersPageTest extends TestCase
{
    /**
     * The first-page rows exactly as the admin customers table renders them,
     * derived from the 24-order dataset rather than the stale design fixture.
     *
     * @var list<array{name: string, email: string, contact: string, orders: string, completed: string, latest: string}>
     */
    private const FIRST_PAGE_ROWS = [
        ['name' => 'Maya Santos', 'email' => 'maya.santos@example.com', 'contact' => '+63 917 555 0148', 'orders' => '2', 'completed' => 'PHP 0.00', 'latest' => 'NOV 13'],
        ['name' => 'Maria Santos', 'email' => 'maria.santos@example.com', 'contact' => '+63 918 000 0000', 'orders' => '1', 'completed' => 'PHP 0.00', 'latest' => 'NOV 13'],
        ['name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'contact' => '+63 917 000 0000', 'orders' => '3', 'completed' => 'PHP 21,600.00', 'latest' => 'NOV 12'],
        ['name' => 'Ana Lim', 'email' => 'ana.lim@example.com', 'contact' => '+63 922 000 0000', 'orders' => '1', 'completed' => 'PHP 0.00', 'latest' => 'NOV 12'],
        ['name' => 'Neil Tan', 'email' => 'neil.tan@example.com', 'contact' => '+63 921 000 0000', 'orders' => '1', 'completed' => 'PHP 6,590.00', 'latest' => 'NOV 12'],
    ];

    /**
     * @var list<string>
     */
    private const HEADERS = [
        'CUSTOMER',
        'EMAIL',
        'CONTACT',
        'ORDERS',
        'COMPLETED VALUE',
        'LATEST ORDER',
    ];

    private const DERIVATION_NOTE = 'CUSTOMERS ARE DERIVED FROM CHECKOUT EMAILS. LATEST SUBMITTED NAME AND CONTACT ARE USED FOR REPEAT EMAILS.';

    public function test_guests_are_redirected_from_customers_to_the_admin_login_page(): void
    {
        $this->get('/admin/customers')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_customers_page_renders_the_admin_chrome(): void
    {
        $response = $this->adminGet('/admin/customers');

        $response->assertOk();
        $response->assertViewIs('admin.customers.index');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('Customers', $this->text($xpath, '//header//h1'));
        $this->assertSame('ADMIN / MANILA', $this->text($xpath, '//header//p'));

        $activeNav = $xpath->query('//nav[@aria-label="Admin sections"]//a[@aria-current="page"]');

        $this->assertSame(1, $activeNav->count());

        $activeLink = $activeNav->item(0);
        $this->assertInstanceOf(DOMElement::class, $activeLink);
        $this->assertSame('Customers', $this->trimmed($activeLink));
        $this->assertSame('/admin/customers', parse_url($activeLink->getAttribute('href'), PHP_URL_PATH));

        $logoutForm = $xpath->query('//form[.//button[contains(normalize-space(.), "LOGOUT")]]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $logoutForm);
        $this->assertSame('POST', strtoupper($logoutForm->getAttribute('method')));
        $this->assertSame('/admin/logout', parse_url($logoutForm->getAttribute('action'), PHP_URL_PATH));

        $token = $xpath->query('.//input[@name="_token"]', $logoutForm)->item(0);

        $this->assertInstanceOf(DOMElement::class, $token);
        $this->assertNotSame('', $token->getAttribute('value'));

        $sidebarInner = $xpath->query('//aside[@aria-label="Admin"]//div[starts-with(@style, "padding-bottom")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $sidebarInner);
        $this->assertStringContainsString('padding-bottom: 71px', $sidebarInner->getAttribute('style'));
    }

    public function test_customers_table_renders_the_six_column_headers(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $headers = $xpath->query('//table//thead//th');

        $this->assertSame(6, $headers->count());
        $this->assertSame(
            self::HEADERS,
            array_map(fn (DOMNode $header): string => trim((string) $header->textContent), iterator_to_array($headers)),
        );
    }

    public function test_table_scroll_wrapper_is_a_labelled_focusable_region(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $wrapper = $xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " overflow-x-auto ")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $wrapper);
        $this->assertSame('region', $wrapper->getAttribute('role'));
        $this->assertSame('Customers table', $wrapper->getAttribute('aria-label'));
        $this->assertSame('0', $wrapper->getAttribute('tabindex'));
    }

    public function test_first_page_lists_the_five_customers_in_derived_order_with_their_values(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $rows = $xpath->query('//table//tbody/tr');

        $this->assertSame(5, $rows->count());

        foreach (self::FIRST_PAGE_ROWS as $index => $expected) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);

            $this->assertSame(6, $cells->count());
            $this->assertSame($expected['name'], $this->trimmed($cells->item(0)));
            $this->assertSame($expected['email'], $this->trimmed($cells->item(1)));
            $this->assertSame($expected['contact'], $this->trimmed($cells->item(2)));
            $this->assertSame($expected['orders'], $this->trimmed($cells->item(3)));
            $this->assertSame($expected['completed'], $this->trimmed($cells->item(4)));
            $this->assertSame($expected['latest'], $this->trimmed($cells->item(5)));
        }
    }

    public function test_first_page_pagination_shows_every_page_and_disables_previous(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $pagination = $xpath->query('//nav[@aria-label="Customers pagination"]');

        $this->assertSame(1, $pagination->count());

        $this->assertSame(
            'SHOWING 5 OF 18 CUSTOMERS',
            $this->text($xpath, '//nav[@aria-label="Customers pagination"]//p'),
        );

        $pageLinks = $xpath->query('//nav[@aria-label="Customers pagination"]//a[normalize-space(.)="1" or normalize-space(.)="2" or normalize-space(.)="3" or normalize-space(.)="4"]');

        $this->assertSame(4, $pageLinks->count());
        $this->assertSame(
            ['1', '2', '3', '4'],
            array_map(fn (DOMNode $link): string => trim((string) $link->textContent), iterator_to_array($pageLinks)),
        );

        $currentPage = $xpath->query('//nav[@aria-label="Customers pagination"]//a[@aria-current="page"]');

        $this->assertSame(1, $currentPage->count());
        $this->assertSame('1', $this->trimmed($currentPage->item(0)));

        $previousButton = $xpath->query('//nav[@aria-label="Customers pagination"]//button[contains(normalize-space(.), "PREV")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $previousButton);
        $this->assertTrue($previousButton->hasAttribute('disabled'));
        $this->assertStringContainsString('opacity-40', $previousButton->getAttribute('class'));
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "PREV")]')->count());

        $nextLink = $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "NEXT")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame('/admin/customers', parse_url($nextLink->getAttribute('href'), PHP_URL_PATH));
        $this->assertSame('page=2', parse_url($nextLink->getAttribute('href'), PHP_URL_QUERY));
    }

    public function test_page_renders_the_derivation_note(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $note = $xpath->query(sprintf('//main//p[normalize-space(.)="%s"]', self::DERIVATION_NOTE));

        $this->assertSame(1, $note->count());
    }

    public function test_rows_are_separated_by_a_rule_except_the_last_row(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $rows = $xpath->query('//table//tbody/tr');

        $this->assertSame(5, $rows->count());

        $rowsWithRule = $xpath->query('//table//tbody/tr[contains(concat(" ", normalize-space(@class), " "), " border-b ")]');

        $this->assertSame(4, $rowsWithRule->count());

        $lastRow = $rows->item(4);
        $this->assertInstanceOf(DOMElement::class, $lastRow);
        $this->assertStringNotContainsString('border-b', $lastRow->getAttribute('class'));
    }

    public function test_second_page_shows_the_next_customers_and_highlights_page_two(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers?page=2')->getContent());

        $this->assertSame(
            ['Liza Cruz', 'Jose Ramos', 'Alex Reyes', 'Sofia Garcia', 'Miguel Torres'],
            $this->rowNames($xpath),
        );
        $this->assertSame(
            'SHOWING 5 OF 18 CUSTOMERS',
            $this->text($xpath, '//nav[@aria-label="Customers pagination"]//p'),
        );

        $currentPage = $xpath->query('//nav[@aria-label="Customers pagination"]//a[@aria-current="page"]');

        $this->assertSame(1, $currentPage->count());
        $this->assertSame('2', $this->trimmed($currentPage->item(0)));

        $previousLink = $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "PREV")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $previousLink);
        $this->assertSame('page=1', parse_url($previousLink->getAttribute('href'), PHP_URL_QUERY));

        $nextLink = $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "NEXT")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame('page=3', parse_url($nextLink->getAttribute('href'), PHP_URL_QUERY));
    }

    public function test_last_page_shows_the_remaining_three_customers_and_disables_next(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers?page=4')->getContent());

        $this->assertSame(
            ['Diego Salazar', 'Tessa Lim', 'Marco Aquino'],
            $this->rowNames($xpath),
        );
        $this->assertSame(
            'SHOWING 3 OF 18 CUSTOMERS',
            $this->text($xpath, '//nav[@aria-label="Customers pagination"]//p'),
        );

        $currentPage = $xpath->query('//nav[@aria-label="Customers pagination"]//a[@aria-current="page"]');

        $this->assertSame(1, $currentPage->count());
        $this->assertSame('4', $this->trimmed($currentPage->item(0)));

        $nextButton = $xpath->query('//nav[@aria-label="Customers pagination"]//button[contains(normalize-space(.), "NEXT")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $nextButton);
        $this->assertTrue($nextButton->hasAttribute('disabled'));
        $this->assertStringContainsString('opacity-40', $nextButton->getAttribute('class'));
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "NEXT")]')->count());

        $previousLink = $xpath->query('//nav[@aria-label="Customers pagination"]//a[contains(normalize-space(.), "PREV")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $previousLink);
        $this->assertSame('page=3', parse_url($previousLink->getAttribute('href'), PHP_URL_QUERY));
    }

    public function test_rows_do_not_render_the_stale_design_fixture_values(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/customers')->getContent());

        $juan = $this->rowByName($xpath, 'Juan Dela Cruz');

        $this->assertSame('PHP 21,600.00', $this->cell($xpath, $juan, 4));
        $this->assertNotSame('PHP 4,680.00', $this->cell($xpath, $juan, 4));
        $this->assertStringNotContainsString('PHP 4,680.00', $juan->textContent);

        $neil = $this->rowByName($xpath, 'Neil Tan');

        $this->assertSame('1', $this->cell($xpath, $neil, 3));
        $this->assertNotSame('4', $this->cell($xpath, $neil, 3));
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
            $names[] = $this->trimmed($xpath->query('./th', $row)->item(0));
        }

        return $names;
    }

    private function rowByName(DOMXPath $xpath, string $name): DOMElement
    {
        foreach ($xpath->query('//table//tbody/tr') as $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            if ($this->trimmed($xpath->query('./th', $row)->item(0)) === $name) {
                return $row;
            }
        }

        $this->fail(sprintf('Missing customer row for %s.', $name));
    }

    private function cell(DOMXPath $xpath, DOMElement $row, int $position): string
    {
        return $this->trimmed($xpath->query('./th | ./td', $row)->item($position));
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
