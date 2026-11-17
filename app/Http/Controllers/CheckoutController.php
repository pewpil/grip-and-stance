<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PresentsCart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    use PresentsCart;

    /**
     * Display the checkout page for the current session cart.
     *
     * The session only supplies `slug => quantity`; prices, stock and
     * availability are always re-read from the catalog, so a tampered session
     * cannot change what the customer is charged. An absent or effectively
     * empty cart redirects to the cart page, which seeds the demo cart on a
     * first visit.
     *
     * Order submission is not implemented yet; this page is presentation only.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->presentCart(
            $this->normalizeCart($request->session()->get(self::CART_SESSION_KEY, [])),
        );

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $subtotalCents = $items->sum('line_total_cents');

        return view('checkout.index', [
            'items' => $items,
            'itemCount' => $items->count(),
            'subtotal_cents' => $subtotalCents,
            'total_cents' => $subtotalCents,
            'subtotal' => $this->formatMoney($subtotalCents),
            'total' => $this->formatMoney($subtotalCents),
        ]);
    }
}
