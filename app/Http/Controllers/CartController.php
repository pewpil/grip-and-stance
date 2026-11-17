<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PresentsCart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    use PresentsCart;

    private const CART_SEEDED_SESSION_KEY = 'cart_seeded';

    /**
     * Demo cart matching the cart page design. Seeded once per session so the
     * page has design content until the customer edits it.
     *
     * @var array<string, int>
     */
    private const DEMO_CART = [
        'grip-runner-01' => 1,
        'box-tee' => 2,
        '6-panel-cap' => 1,
    ];

    /**
     * Display the customer cart.
     *
     * The session stores lines as `slug => quantity`. Session values are only
     * trusted after they have passed through the controller's own validation;
     * catalog prices and stock always come from configuration, never the client.
     *
     * View data:
     * - items: decorated cart lines
     * - itemCount: number of distinct cart lines
     * - unitCount: total quantity across all cart lines
     * - subtotal_cents / total_cents: money in centavos
     * - subtotal / total: the same money formatted for display
     */
    public function index(Request $request): View
    {
        $items = $this->presentCart($this->loadCart($request));
        $subtotalCents = $items->sum('line_total_cents');

        return view('cart.index', [
            'items' => $items,
            'itemCount' => $items->count(),
            'unitCount' => $items->sum('quantity'),
            'subtotal_cents' => $subtotalCents,
            'total_cents' => $subtotalCents,
            'subtotal' => $this->formatMoney($subtotalCents),
            'total' => $this->formatMoney($subtotalCents),
        ]);
    }

    /**
     * Update the quantity of an existing cart line.
     *
     * Inactive and unknown products are never editable through the cart, and
     * the submitted quantity must be a whole number within the product's
     * available stock.
     */
    public function update(Request $request, string $slug): RedirectResponse
    {
        $product = $this->findActiveProduct($slug);

        if ($product === null) {
            abort(404);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$product['stock_quantity']],
        ]);

        $cart = $this->normalizeCart($request->session()->get(self::CART_SESSION_KEY, []));
        $cart[$slug] = (int) $validated['quantity'];

        $request->session()->put(self::CART_SESSION_KEY, $cart);
        $request->session()->put(self::CART_SEEDED_SESSION_KEY, true);

        return redirect()->route('cart.index');
    }

    /**
     * Remove a line from the cart.
     *
     * The empty cart is persisted as an empty array so a later visit cannot
     * mistake it for a fresh session and re-seed the demo cart.
     */
    public function remove(string $slug): RedirectResponse
    {
        $cart = $this->normalizeCart(session(self::CART_SESSION_KEY, []));

        unset($cart[$slug]);

        session()->put(self::CART_SESSION_KEY, $cart);
        session()->put(self::CART_SEEDED_SESSION_KEY, true);

        return redirect()->route('cart.index');
    }

    /**
     * Load the session cart, seeding the design demo cart only on the first
     * visit. Once `cart_seeded` is set, an empty cart stays empty.
     *
     * @return array<string, int>
     */
    private function loadCart(Request $request): array
    {
        $session = $request->session();

        if (! $session->has(self::CART_SESSION_KEY)) {
            $session->put(
                self::CART_SESSION_KEY,
                (bool) $session->get(self::CART_SEEDED_SESSION_KEY, false) ? [] : self::DEMO_CART,
            );
        }

        $session->put(self::CART_SEEDED_SESSION_KEY, true);

        return $this->normalizeCart($session->get(self::CART_SESSION_KEY, []));
    }
}
