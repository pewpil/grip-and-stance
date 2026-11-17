<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MobileAdminProductsPageTest extends TestCase
{
    public function test_mobile_products_renders_the_intro_search_and_filter_controls(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobile($xpath);

        $this->assertSame(
            1,
            $xpath->query('//header[contains(@class, "md:hidden")]//p[normalize-space(.)="ADMIN"]')->count(),
        );
        $this->assertSame(
            1,
            $xpath->query('//header[contains(@class, "md:hidden")]//p[normalize-space(.)="PRODUCTS"]')->count(),
        );
        $this->assertSame(
            1,
            $xpath->query('//footer[contains(@class, "md:hidden")]//p[normalize-space(.)="PRODUCTS / 2026"]')->count(),
        );

        $this->assertSame(
            'PRODUCTS',
            $this->normalizedText($this->first('.//h1[@id="mobile-admin-products-heading"]', $xpath, $mobile)),
        );
        $this->assertSame(
            '10 PRODUCTS / 04 CATEGORIES',
            $this->normalizedText($this->first('.//p', $xpath, $mobile)),
        );

        $search = $this->first('.//input[@id="mobile-admin-product-search"]', $xpath, $mobile);

        $this->assertSame('SEARCH PRODUCTS', $search->getAttribute('placeholder'));
        $this->assertSame('GET', strtoupper($this->first('.//form[@role="search"]', $xpath, $mobile)->getAttribute('method')));
        $this->assertSame(
            'Search products',
            $this->first('.//form[@role="search"]//button[@type="submit"]', $xpath, $mobile)->getAttribute('aria-label'),
        );

        $nav = $this->first('.//nav[@aria-label="Filter by category"]', $xpath, $mobile);
        $chips = $xpath->query('.//ul/li/a', $nav);

        $this->assertSame(5, $chips->count());

        $expected = [
            'ALL 10' => route('admin.products.index'),
            'FOOTWEAR 4' => route('admin.products.index', ['category' => 'Footwear']),
            'APPAREL 3' => route('admin.products.index', ['category' => 'Apparel']),
            'ACCESSORIES 2' => route('admin.products.index', ['category' => 'Accessories']),
            'LIMITED 1' => route('admin.products.index', ['category' => 'Limited Drops']),
        ];

        foreach ($chips as $chip) {
            $this->assertInstanceOf(DOMElement::class, $chip);

            $label = $this->normalizedText($chip);
            $this->assertArrayHasKey($label, $expected);
            $this->assertSame($expected[$label], $chip->getAttribute('href'));
        }

        $activeChip = $this->first('.//ul/li/a[@aria-current="page"]', $xpath, $nav);
        $this->assertSame('ALL 10', $this->normalizedText($activeChip));

        $this->assertSame(
            '05 OF 10 PRODUCTS',
            $this->normalizedText($this->first('.//p[normalize-space(.)="05 OF 10 PRODUCTS"]', $xpath, $mobile)),
        );
        $this->assertSame(
            'SORT: / NEWEST →',
            $this->normalizedText($this->first('.//p[normalize-space(.)="SORT: / NEWEST →"]', $xpath, $mobile)),
        );
        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="SWIPE →"]', $mobile)->count(),
        );
    }

    public function test_mobile_products_shows_five_catalog_cards_and_hides_the_remaining_five(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $items = $this->cardItems($xpath);

        $this->assertSame(10, $items->count());

        $expectedOrder = [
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

        foreach ($items as $index => $item) {
            $this->assertInstanceOf(DOMElement::class, $item);

            $name = $this->normalizedText($this->first('.//h3', $xpath, $item));

            $this->assertSame($expectedOrder[$index], $name);

            if ($index < 5) {
                $this->assertFalse($item->hasAttribute('hidden'), sprintf('%s should start visible.', $name));
                $this->assertFalse($item->hasAttribute('data-admin-products-extra'));

                continue;
            }

            $this->assertTrue($item->hasAttribute('hidden'), sprintf('%s should start hidden.', $name));
            $this->assertTrue($item->hasAttribute('data-admin-products-extra'));
        }

        $this->assertSame(
            1,
            $xpath->query('.//*[@data-admin-products-load-more]', $this->mobile($xpath))->count(),
        );
    }

    public function test_mobile_cards_render_catalog_values_status_and_actions(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());

        $runner = $this->card($xpath, 'GRIP RUNNER 01');

        $this->assertSame('Footwear', $this->normalizedText($this->paragraph($runner, $xpath, 1)));
        $this->assertSame('PHP 4,890.00', $this->normalizedText($this->paragraph($runner, $xpath, 2)));
        $this->assertSame('12', $this->normalizedText($this->paragraph($runner, $xpath, 3)));
        $this->assertSame('IN STOCK', $this->normalizedText($this->paragraph($runner, $xpath, 4)));

        $runnerPill = $this->first('.//span', $xpath, $runner);

        $this->assertSame('ACTIVE', $this->normalizedText($runnerPill));
        $this->assertStringContainsString('bg-ink', $runnerPill->getAttribute('class'));

        $runnerHeading = $this->first('.//h3', $xpath, $runner);

        $this->assertSame('-1', $runnerHeading->getAttribute('tabindex'));

        $edit = $this->first('.//a', $xpath, $runner);

        $this->assertSame('/admin/products/grip-runner-01/edit', $edit->getAttribute('href'));
        $this->assertSame('EDIT →', $this->normalizedText($edit));

        $secondary = $this->first('.//button', $xpath, $runner);

        $this->assertTrue($secondary->hasAttribute('disabled'));
        $this->assertSame('DELETE', $this->normalizedText($secondary));

        // Out-of-stock keeps the lifecycle pill (solid ACTIVE) and shows the
        // stock condition in the meta line only.
        $trail = $this->card($xpath, 'TRAIL UNIT');

        $this->assertSame('0', $this->normalizedText($this->paragraph($trail, $xpath, 3)));
        $this->assertSame('OUT OF STOCK', $this->normalizedText($this->paragraph($trail, $xpath, 4)));

        $trailPill = $this->first('.//span', $xpath, $trail);

        $this->assertSame('ACTIVE', $this->normalizedText($trailPill));
        $this->assertStringContainsString('bg-ink', $trailPill->getAttribute('class'));
        $this->assertSame('DEACTIVATE', $this->normalizedText($this->first('.//button', $xpath, $trail)));

        // Inactive products are hidden beyond the first five but still listed.
        $tote = $this->card($xpath, 'ARCHIVE TOTE');

        $totePill = $this->first('.//span', $xpath, $tote);

        $this->assertSame('INACTIVE', $this->normalizedText($totePill));
        $this->assertStringContainsString('bg-white', $totePill->getAttribute('class'));

        $toteItem = $tote->parentNode;
        $this->assertInstanceOf(DOMElement::class, $toteItem);
        $this->assertTrue($toteItem->hasAttribute('hidden'));
    }

    public function test_mobile_filtered_list_reflects_the_filtered_count_and_preserves_the_search(): void
    {
        $response = $this->adminGet('/admin/products?category=Footwear&q=runner&status=active');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobile($xpath);

        $this->assertSame(2, $this->cardItems($xpath)->count());
        $this->assertSame(
            '02 OF 02 PRODUCTS',
            $this->normalizedText($this->first('.//p[normalize-space(.)="02 OF 02 PRODUCTS"]', $xpath, $mobile)),
        );
        $this->assertSame(
            'SHOWING 02 OF 02 PRODUCTS',
            $this->normalizedText($this->first('.//p[normalize-space(.)="SHOWING 02 OF 02 PRODUCTS"]', $xpath, $mobile)),
        );
        $this->assertSame(
            'PAGE 1 / 1',
            $this->normalizedText($this->first('.//p[normalize-space(.)="PAGE 1 / 1"]', $xpath, $mobile)),
        );
        $this->assertSame(
            0,
            $xpath->query('.//*[@data-admin-products-load-more]', $mobile)->count(),
        );

        $activeChip = $this->first('.//nav[@aria-label="Filter by category"]//a[@aria-current="page"]', $xpath, $mobile);
        $this->assertSame('FOOTWEAR 4', $this->normalizedText($activeChip));

        $allChip = $this->first('.//nav[@aria-label="Filter by category"]//a[normalize-space(.)="ALL 10"]', $xpath, $mobile);
        $this->assertSame('runner', $this->queryValue($allChip->getAttribute('href'), 'q'));
        $this->assertSame('active', $this->queryValue($allChip->getAttribute('href'), 'status'));
        $this->assertNull($this->queryValue($allChip->getAttribute('href'), 'category'));

        $search = $this->first('.//input[@id="mobile-admin-product-search"]', $xpath, $mobile);
        $this->assertSame('runner', $search->getAttribute('value'));

        $categoryInput = $this->first('.//form[@role="search"]//input[@type="hidden"][@name="category"]', $xpath, $mobile);
        $this->assertSame('Footwear', $categoryInput->getAttribute('value'));

        $statusInput = $this->first('.//form[@role="search"]//input[@type="hidden"][@name="status"]', $xpath, $mobile);
        $this->assertSame('active', $statusInput->getAttribute('value'));
    }

    public function test_mobile_no_script_fallback_carries_the_complete_list_counts(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobile($xpath);

        $this->assertSame('10', $mobile->getAttribute('data-admin-products-total'));
        $this->assertSame('2', $mobile->getAttribute('data-admin-products-pages'));
        $this->assertSame(
            '05 OF 10 PRODUCTS',
            $this->normalizedText($this->first('.//p[@data-admin-products-list-label]', $xpath, $mobile)),
        );
        $this->assertSame(
            '10 OF 10 PRODUCTS',
            $this->normalizedText($this->first('.//p[@data-admin-products-list-label-complete]', $xpath, $mobile)),
        );
        $this->assertSame(
            'SHOWING 05 OF 10 PRODUCTS',
            $this->normalizedText($this->first('.//p[@data-admin-products-showing]', $xpath, $mobile)),
        );
        $this->assertSame(
            'SHOWING 10 OF 10 PRODUCTS',
            $this->normalizedText($this->first('.//div[@data-admin-products-counter-complete]/p[1]', $xpath, $mobile)),
        );
        $this->assertSame(
            'PAGE 2 / 2',
            $this->normalizedText($this->first('.//div[@data-admin-products-counter-complete]/p[2]', $xpath, $mobile)),
        );
    }

    public function test_mobile_empty_state_keeps_the_toolbar_and_clears_filters(): void
    {
        $response = $this->adminGet('/admin/products?q=zzzz');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobile($xpath);

        $this->assertSame(0, $xpath->query('.//article', $mobile)->count());
        $this->assertSame(
            1,
            $xpath->query('.//p[normalize-space(.)="NO PRODUCTS MATCH YOUR FILTERS."]', $mobile)->count(),
        );
        $this->assertSame(
            'CLEAR FILTERS',
            $this->normalizedText($this->first('.//a[normalize-space(.)="CLEAR FILTERS"]', $xpath, $mobile)),
        );
        $this->assertSame(
            'PAGE 1 / 1',
            $this->normalizedText($this->first('.//p[normalize-space(.)="PAGE 1 / 1"]', $xpath, $mobile)),
        );
        $this->assertSame(
            0,
            $xpath->query('.//*[@data-admin-products-load-more]', $mobile)->count(),
        );
    }

    public function test_mobile_actions_link_to_create_and_keep_export_inert(): void
    {
        $response = $this->adminGet('/admin/products');

        $response->assertOk();

        $xpath = $this->xpath((string) $response->getContent());
        $mobile = $this->mobile($xpath);

        $add = $this->first('.//a[normalize-space(.)="ADD PRODUCT +"]', $xpath, $mobile);
        $this->assertSame('/admin/products/create', $add->getAttribute('href'));

        $export = $this->first('.//button[normalize-space(.)="EXPORT CSV"]', $xpath, $mobile);
        $this->assertSame('button', $export->getAttribute('type'));
        $this->assertFalse($export->hasAttribute('disabled'));
    }

    private function mobile(DOMXPath $xpath): DOMElement
    {
        return $this->first('//*[@data-admin-products]', $xpath);
    }

    private function cardItems(DOMXPath $xpath): \DOMNodeList
    {
        return $xpath->query(
            './/section[@aria-labelledby="mobile-admin-products-list-heading"]/ul/li',
            $this->mobile($xpath),
        );
    }

    private function card(DOMXPath $xpath, string $name): DOMElement
    {
        return $this->first(
            sprintf('.//article[.//h3[normalize-space(.)="%s"]]', $name),
            $xpath,
            $this->mobile($xpath),
        );
    }

    private function paragraph(DOMElement $card, DOMXPath $xpath, int $position): DOMElement
    {
        return $this->first(sprintf('.//p[%d]', $position), $xpath, $card);
    }

    private function adminGet(string $uri): TestResponse
    {
        return $this->withSession([
            config('admin.session_key') => true,
        ])->get($uri);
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
