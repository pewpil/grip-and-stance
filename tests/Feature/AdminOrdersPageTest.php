<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminOrdersPageTest extends TestCase
{
    /**
     * The first-page rows exactly as the admin order table renders them.
     *
     * @var list<array{number: string, customer: string, date: string, total: string, payment: string, status: string}>
     */
    private const FIRST_PAGE_ROWS = [
        ['number' => 'GS-2026-0024', 'customer' => 'Maya Santos', 'date' => 'NOV 13, 10:42', 'total' => 'PHP 9,060.00', 'payment' => 'Cash on Delivery', 'status' => 'Pending'],
        ['number' => 'GS-2026-0023', 'customer' => 'Maria Santos', 'date' => 'NOV 13, 09:18', 'total' => 'PHP 4,890.00', 'payment' => 'E-Wallet', 'status' => 'Confirmed'],
        ['number' => 'GS-2026-0022', 'customer' => 'Juan Dela Cruz', 'date' => 'NOV 12, 18:06', 'total' => 'PHP 2,980.00', 'payment' => 'Bank Transfer', 'status' => 'Preparing'],
        ['number' => 'GS-2026-0021', 'customer' => 'Ana Lim', 'date' => 'NOV 12, 16:33', 'total' => 'PHP 5,290.00', 'payment' => 'Cash on Delivery', 'status' => 'Shipped'],
        ['number' => 'GS-2026-0020', 'customer' => 'Neil Tan', 'date' => 'NOV 12, 14:21', 'total' => 'PHP 6,590.00', 'payment' => 'E-Wallet', 'status' => 'Completed'],
        ['number' => 'GS-2026-0019', 'customer' => 'Liza Cruz', 'date' => 'NOV 11, 11:09', 'total' => 'PHP 3,290.00', 'payment' => 'Bank Transfer', 'status' => 'Cancelled'],
        ['number' => 'GS-2026-0018', 'customer' => 'Jose Ramos', 'date' => 'NOV 11, 09:44', 'total' => 'PHP 4,680.00', 'payment' => 'Cash on Delivery', 'status' => 'Confirmed'],
        ['number' => 'GS-2026-0017', 'customer' => 'Alex Reyes', 'date' => 'NOV 10, 18:12', 'total' => 'PHP 7,770.00', 'payment' => 'E-Wallet', 'status' => 'Pending'],
    ];

    public function test_guests_are_redirected_from_orders_to_the_admin_login_page(): void
    {
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_orders_page_renders_the_admin_chrome(): void
    {
        $response = $this->adminGet('/admin/orders');

        $response->assertOk();
        $response->assertViewIs('admin.orders.index');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame('Orders', $this->text($xpath, '//header//h1'));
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

    public function test_order_filters_render_the_search_status_date_and_clear_controls(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders')->getContent());

        $search = $xpath->query('//main//form//input[@name="q"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $search);
        $this->assertSame('SEARCH ORDER OR CUSTOMER', $search->getAttribute('placeholder'));

        $statusSelect = $xpath->query('//main//form//select[@name="status"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $statusSelect);
        $this->assertSame(
            ['all', 'pending', 'confirmed', 'preparing', 'shipped', 'completed', 'cancelled'],
            $this->optionValues($xpath, $statusSelect),
        );
        $this->assertSame(
            ['STATUS: All', 'STATUS: Pending', 'STATUS: Confirmed', 'STATUS: Preparing', 'STATUS: Shipped', 'STATUS: Completed', 'STATUS: Cancelled'],
            $this->optionLabels($xpath, $statusSelect),
        );

        $dateSelect = $xpath->query('//main//form//select[@name="date"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $dateSelect);
        $this->assertSame(['all', '7d', '30d'], $this->optionValues($xpath, $dateSelect));
        $this->assertSame(
            ['DATE: All', 'DATE: Last 7 days', 'DATE: Last 30 days'],
            $this->optionLabels($xpath, $dateSelect),
        );

        $clearFilters = $xpath->query('//main//form//a[normalize-space(.)="CLEAR FILTERS"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $clearFilters);
        $this->assertSame('/admin/orders', parse_url($clearFilters->getAttribute('href'), PHP_URL_PATH));
    }

    public function test_orders_table_lists_the_highest_numbered_eight_orders_with_their_display_values(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders')->getContent());

        $headers = $xpath->query('//table//thead//th');

        $this->assertSame(7, $headers->count());
        $this->assertSame(
            ['ORDER', 'CUSTOMER', 'DATE / TIME', 'TOTAL', 'PAYMENT', 'STATUS', 'ACTION'],
            array_map(fn (DOMNode $header): string => trim((string) $header->textContent), iterator_to_array($headers)),
        );

        $rows = $xpath->query('//table//tbody/tr');

        $this->assertSame(8, $rows->count());

        foreach (self::FIRST_PAGE_ROWS as $index => $expected) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);

            $this->assertSame(7, $cells->count());
            $this->assertSame('#'.$expected['number'], $this->trimmed($cells->item(0)));
            $this->assertSame($expected['customer'], $this->trimmed($cells->item(1)));
            $this->assertSame($expected['date'], $this->trimmed($cells->item(2)));
            $this->assertSame($expected['total'], $this->trimmed($cells->item(3)));
            $this->assertSame($expected['payment'], $this->trimmed($cells->item(4)));
            $this->assertSame($expected['status'], $this->trimmed($cells->item(5)));
        }

        // The last three rows are Cancelled, Confirmed and Pending, and the
        // first page stops at #0017 rather than including #0001.
        $this->assertSame('Cancelled', $this->trimmed($xpath->query('.//td[5]', $rows->item(5))->item(0)));
        $this->assertSame('Confirmed', $this->trimmed($xpath->query('.//td[5]', $rows->item(6))->item(0)));
        $this->assertSame('Pending', $this->trimmed($xpath->query('.//td[5]', $rows->item(7))->item(0)));
    }

    public function test_each_order_row_shows_a_view_link_and_the_separator_rule(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders')->getContent());

        $rows = $xpath->query('//table//tbody/tr');

        $this->assertSame(8, $rows->count());

        foreach (self::FIRST_PAGE_ROWS as $index => $expected) {
            $row = $rows->item($index);
            $this->assertInstanceOf(DOMElement::class, $row);

            $viewLink = $xpath->query('.//a[normalize-space(.)="VIEW"]', $row)->item(0);
            $this->assertInstanceOf(DOMElement::class, $viewLink);
            $this->assertSame(
                '/admin/orders/'.$expected['number'],
                parse_url($viewLink->getAttribute('href'), PHP_URL_PATH),
            );
        }

        // The design separates rows with a bottom rule on every row but the last.
        $this->assertSame(
            7,
            $xpath->query('//table//tbody/tr[contains(concat(" ", normalize-space(@class), " "), " border-b ")]')->count(),
        );
        $lastRow = $rows->item(7);
        $this->assertInstanceOf(DOMElement::class, $lastRow);
        $this->assertStringNotContainsString('border-b', $lastRow->getAttribute('class'));
    }

    public function test_orders_table_card_keeps_the_designed_height(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders')->getContent());

        $card = $xpath->query('//main//table/parent::div')->item(0);
        $this->assertInstanceOf(DOMElement::class, $card);
        $this->assertStringContainsString('h-[680px]', $card->getAttribute('class'));
    }

    public function test_first_page_pagination_disables_previous_and_highlights_page_one(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders')->getContent());

        $pagination = $xpath->query('//nav[@aria-label="Orders pagination"]');
        $this->assertSame(1, $pagination->count());

        $previousButton = $xpath->query('//nav[@aria-label="Orders pagination"]//button[normalize-space(.)="← PREV"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $previousButton);
        $this->assertTrue($previousButton->hasAttribute('disabled'));
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="← PREV"]')->count());

        $pageLinks = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="1" or normalize-space(.)="2" or normalize-space(.)="3"]');
        $this->assertSame(3, $pageLinks->count());
        $this->assertSame('1', $this->trimmed($pageLinks->item(0)));

        $currentPage = $xpath->query('//nav[@aria-label="Orders pagination"]//a[@aria-current="page"]');
        $this->assertSame(1, $currentPage->count());
        $this->assertSame('1', $this->trimmed($currentPage->item(0)));

        $nextLink = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame('/admin/orders', parse_url($nextLink->getAttribute('href'), PHP_URL_PATH));
        $this->assertSame('page=2', parse_url($nextLink->getAttribute('href'), PHP_URL_QUERY));
    }

    public function test_second_page_shows_the_next_orders_and_highlights_page_two(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders?page=2')->getContent());

        $this->assertSame([
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0012',
            'GS-2026-0011',
            'GS-2026-0010',
            'GS-2026-0009',
        ], $this->rowNumbers($xpath));

        $currentPage = $xpath->query('//nav[@aria-label="Orders pagination"]//a[@aria-current="page"]');
        $this->assertSame(1, $currentPage->count());
        $this->assertSame('2', $this->trimmed($currentPage->item(0)));

        $previousLink = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="← PREV"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $previousLink);
        $this->assertSame('page=1', parse_url($previousLink->getAttribute('href'), PHP_URL_QUERY));

        $nextLink = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame('page=3', parse_url($nextLink->getAttribute('href'), PHP_URL_QUERY));
    }

    public function test_third_page_shows_the_last_orders_and_disables_next(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders?page=3')->getContent());

        $this->assertSame([
            'GS-2026-0008',
            'GS-2026-0007',
            'GS-2026-0006',
            'GS-2026-0005',
            'GS-2026-0004',
            'GS-2026-0003',
            'GS-2026-0002',
            'GS-2026-0001',
        ], $this->rowNumbers($xpath));

        $currentPage = $xpath->query('//nav[@aria-label="Orders pagination"]//a[@aria-current="page"]');
        $this->assertSame(1, $currentPage->count());
        $this->assertSame('3', $this->trimmed($currentPage->item(0)));

        // #0001 keeps its saved Nov 12 date even though number ordering puts
        // it on the last page; the out-of-sequence date is surfaced, not fixed.
        $this->assertSame('NOV 12, 10:42', $this->rowDates($xpath)[7]);

        $nextButton = $xpath->query('//nav[@aria-label="Orders pagination"]//button[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextButton);
        $this->assertTrue($nextButton->hasAttribute('disabled'));
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="NEXT →"]')->count());
    }

    public function test_completed_status_filter_shows_only_completed_orders_across_two_pages(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders?status=completed')->getContent());

        $this->assertSame([
            'GS-2026-0020',
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0010',
            'GS-2026-0009',
            'GS-2026-0008',
        ], $this->rowNumbers($xpath));

        $this->assertSame(
            array_fill(0, 8, 'Completed'),
            $this->rowStatuses($xpath),
        );

        $selectedStatus = $xpath->query('//select[@name="status"]/option[@selected]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $selectedStatus);
        $this->assertSame('completed', $selectedStatus->getAttribute('value'));

        $this->assertSame(
            2,
            $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="1" or normalize-space(.)="2"]')->count(),
        );
        $this->assertSame(
            0,
            $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="3"]')->count(),
        );

        $pageTwoLink = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="2"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $pageTwoLink);
        $this->assertSame(['status' => 'completed', 'page' => '2'], $this->queryParameters($pageTwoLink));

        $nextLink = $xpath->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame(['status' => 'completed', 'page' => '2'], $this->queryParameters($nextLink));

        $secondPage = $this->xpath((string) $this->adminGet('/admin/orders?status=completed&page=2')->getContent());

        $this->assertSame(
            ['GS-2026-0007', 'GS-2026-0006', 'GS-2026-0004', 'GS-2026-0002'],
            $this->rowNumbers($secondPage),
        );
        $this->assertSame(
            array_fill(0, 4, 'Completed'),
            $this->rowStatuses($secondPage),
        );
    }

    public function test_search_filter_matches_maya_orders_and_keeps_the_query_visible(): void
    {
        $xpath = $this->xpath((string) $this->adminGet('/admin/orders?q=MAYA')->getContent());

        $this->assertSame(['GS-2026-0024', 'GS-2026-0003'], $this->rowNumbers($xpath));
        $this->assertSame(['Pending', 'Confirmed'], $this->rowStatuses($xpath));

        $search = $xpath->query('//main//form//input[@name="q"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $search);
        $this->assertSame('MAYA', $search->getAttribute('value'));

        $currentPage = $xpath->query('//nav[@aria-label="Orders pagination"]//a[@aria-current="page"]');
        $this->assertSame(1, $currentPage->count());
        $this->assertSame('1', $this->trimmed($currentPage->item(0)));

        $currentPageLink = $currentPage->item(0);
        $this->assertInstanceOf(DOMElement::class, $currentPageLink);
        $this->assertSame(['q' => 'MAYA', 'page' => '1'], $this->queryParameters($currentPageLink));

        $previousButton = $xpath->query('//nav[@aria-label="Orders pagination"]//button[normalize-space(.)="← PREV"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $previousButton);
        $this->assertTrue($previousButton->hasAttribute('disabled'));

        $nextButton = $xpath->query('//nav[@aria-label="Orders pagination"]//button[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextButton);
        $this->assertTrue($nextButton->hasAttribute('disabled'));
    }

    public function test_seven_day_filter_returns_only_orders_inside_the_inclusive_boundary(): void
    {
        $firstPage = $this->xpath((string) $this->adminGet('/admin/orders?date=7d')->getContent());

        $this->assertSame([
            'GS-2026-0024',
            'GS-2026-0023',
            'GS-2026-0022',
            'GS-2026-0021',
            'GS-2026-0020',
            'GS-2026-0019',
            'GS-2026-0018',
            'GS-2026-0017',
        ], $this->rowNumbers($firstPage));

        $selectedDate = $firstPage->query('//select[@name="date"]/option[@selected]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $selectedDate);
        $this->assertSame('7d', $selectedDate->getAttribute('value'));

        $this->assertSame(
            2,
            $firstPage->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="1" or normalize-space(.)="2"]')->count(),
        );
        $this->assertSame(
            0,
            $firstPage->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="3"]')->count(),
        );

        $pageTwoLink = $firstPage->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="2"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $pageTwoLink);
        $this->assertSame(['date' => '7d', 'page' => '2'], $this->queryParameters($pageTwoLink));

        $nextLink = $firstPage->query('//nav[@aria-label="Orders pagination"]//a[normalize-space(.)="NEXT →"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $nextLink);
        $this->assertSame(['date' => '7d', 'page' => '2'], $this->queryParameters($nextLink));

        $secondPage = $this->xpath((string) $this->adminGet('/admin/orders?date=7d&page=2')->getContent());

        $this->assertSame([
            'GS-2026-0016',
            'GS-2026-0015',
            'GS-2026-0014',
            'GS-2026-0013',
            'GS-2026-0012',
            'GS-2026-0001',
        ], $this->rowNumbers($secondPage));

        // #0001 is inside the inclusive 2026-11-09..2026-11-15 window but its
        // saved Nov 12 date is displayed out of number order on the last row.
        $this->assertSame('NOV 12, 10:42', $this->rowDates($secondPage)[5]);
    }

    public function test_unmatched_search_renders_the_orders_empty_state(): void
    {
        $response = $this->adminGet('/admin/orders?q=zzzz');

        $response->assertOk();
        $response->assertSee('NO ORDERS MATCH YOUR FILTERS.');
        $response->assertSee('CLEAR FILTERS');

        $xpath = $this->xpath((string) $response->getContent());

        $this->assertSame(
            1,
            $xpath->query('//main//p[normalize-space(.)="NO ORDERS MATCH YOUR FILTERS."]')->count(),
        );

        $clearFilters = $xpath->query('//main//p[normalize-space(.)="NO ORDERS MATCH YOUR FILTERS."]/following-sibling::a[normalize-space(.)="CLEAR FILTERS"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $clearFilters);
        $this->assertSame('/admin/orders', parse_url($clearFilters->getAttribute('href'), PHP_URL_PATH));

        $this->assertSame(0, $xpath->query('//table')->count());
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Orders pagination"]')->count());
    }

    public function test_other_admin_pages_still_render(): void
    {
        $this->adminGet('/admin')->assertOk();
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
     * @return array<string, mixed>
     */
    private function queryParameters(DOMElement $link): array
    {
        parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);

        return $query;
    }

    /**
     * @return list<string>
     */
    private function rowNumbers(DOMXPath $xpath): array
    {
        $numbers = [];

        foreach ($xpath->query('//table//tbody/tr') as $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            $cells = $xpath->query('./th | ./td', $row);
            $this->assertSame(7, $cells->count());

            $numbers[] = ltrim($this->trimmed($cells->item(0)), '#');
        }

        return $numbers;
    }

    /**
     * @return list<string>
     */
    private function rowStatuses(DOMXPath $xpath): array
    {
        $statuses = [];

        foreach ($xpath->query('//table//tbody/tr') as $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            $statuses[] = $this->trimmed($xpath->query('./td[5]', $row)->item(0));
        }

        return $statuses;
    }

    /**
     * @return list<string>
     */
    private function rowDates(DOMXPath $xpath): array
    {
        $dates = [];

        foreach ($xpath->query('//table//tbody/tr') as $row) {
            $this->assertInstanceOf(DOMElement::class, $row);

            $dates[] = $this->trimmed($xpath->query('./td[2]', $row)->item(0));
        }

        return $dates;
    }

    /**
     * @return list<string>
     */
    private function optionValues(DOMXPath $xpath, DOMElement $select): array
    {
        $values = [];

        foreach ($xpath->query('./option', $select) as $option) {
            $this->assertInstanceOf(DOMElement::class, $option);
            $values[] = $option->getAttribute('value');
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    private function optionLabels(DOMXPath $xpath, DOMElement $select): array
    {
        $labels = [];

        foreach ($xpath->query('./option', $select) as $option) {
            $this->assertInstanceOf(DOMElement::class, $option);
            $labels[] = $this->trimmed($option);
        }

        return $labels;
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
