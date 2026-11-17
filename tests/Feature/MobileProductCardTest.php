<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MobileProductCardTest extends TestCase
{
    public function test_in_stock_product_renders_enabled_add_to_cart_button_and_in_stock_label(): void
    {
        $html = $this->renderCard($this->product());

        $xpath = $this->xpath($html);

        $this->assertSame(1, $xpath->query('//p[normalize-space(.)="IN STOCK"]')->count());

        $button = $xpath->query('//button[starts-with(normalize-space(.), "ADD TO CART")]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $button);
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertFalse($button->hasAttribute('disabled'));
        $this->assertStringContainsString('GRIP RUNNER 01', $button->textContent);
    }

    public function test_out_of_stock_product_renders_disabled_out_of_stock_button_without_add_to_cart(): void
    {
        $html = $this->renderCard($this->product([
            'in_stock' => false,
            'stock_quantity' => 0,
            'stock_label' => 'OUT OF STOCK',
        ]));

        $xpath = $this->xpath($html);

        $this->assertSame(1, $xpath->query('//p[normalize-space(.)="OUT OF STOCK"]')->count());
        $this->assertSame(0, $xpath->query('//span[normalize-space(.)="OUT OF STOCK"]')->count());

        $button = $xpath->query('//button[starts-with(normalize-space(.), "OUT OF STOCK")]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $button);
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertTrue($button->hasAttribute('disabled'));
        $this->assertStringContainsString('GRIP RUNNER 01', $button->textContent);

        $this->assertSame(0, $xpath->query('//button[starts-with(normalize-space(.), "ADD TO CART")]')->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function product(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'grip-runner-01',
            'name' => 'GRIP RUNNER 01',
            'category' => 'Footwear',
            'image' => null,
            'price_cents' => 489000,
            'price' => 'PHP 4,890.00',
            'price_formatted' => 'PHP 4,890.00',
            'stock_quantity' => 12,
            'in_stock' => true,
            'stock_label' => 'IN STOCK',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $product
     */
    private function renderCard(array $product): string
    {
        return Blade::render('<x-shop.mobile-product-card :product="$product" />', [
            'product' => $product,
        ]);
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
}
