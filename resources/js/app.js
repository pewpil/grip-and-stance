/**
 * Quantity stepper (product detail). Progressive enhancement only: the markup
 * renders a valid quantity without JS, and the cart itself is not wired yet.
 */
document.querySelectorAll('[data-quantity-stepper]').forEach((stepper) => {
    const valueElement = stepper.querySelector('[data-quantity-value]');
    const decreaseButton = stepper.querySelector('[data-quantity-decrease]');
    const increaseButton = stepper.querySelector('[data-quantity-increase]');
    // The desktop and mobile detail compositions each render a stepper; scope the
    // max note to the same region so one breakpoint cannot update the other's.
    const quantityRegion = stepper.closest('[data-quantity-region]');
    const maxNote = quantityRegion
        ? quantityRegion.querySelector('[data-quantity-max-note]')
        : document.querySelector('[data-quantity-max-note]');
    const max = Math.max(1, Number.parseInt(stepper.dataset.max ?? '1', 10) || 1);

    if (!valueElement) {
        return;
    }

    let quantity = 1;

    const render = () => {
        valueElement.textContent = String(quantity);

        if (decreaseButton) {
            decreaseButton.disabled = quantity <= 1;
        }

        if (increaseButton) {
            increaseButton.disabled = quantity >= max;
        }

        if (maxNote) {
            const atMax = quantity >= max;

            // Unhide first so aria-live regions announce the message reliably.
            if (atMax) {
                maxNote.hidden = false;
                maxNote.textContent = `MAX ${max} AVAILABLE`;
            } else {
                maxNote.hidden = true;
                maxNote.textContent = '';
            }
        }
    };

    decreaseButton?.addEventListener('click', () => {
        quantity = Math.max(1, quantity - 1);
        render();
    });

    increaseButton?.addEventListener('click', () => {
        quantity = Math.min(max, quantity + 1);
        render();
    });

    render();
});

/**
 * Listing "load more" (mobile). Progressive enhancement only: the markup hides
 * the extra cards and the control without JS, so the visible catalogue remains
 * fully navigable.
 */
document.querySelectorAll('[data-mobile-listing]').forEach((listing) => {
    const loadMoreButton = listing.querySelector('[data-mobile-load-more]');

    if (!loadMoreButton) {
        return;
    }

    loadMoreButton.addEventListener('click', () => {
        const extraProducts = Array.from(listing.querySelectorAll('[data-mobile-extra-product]'));
        const status = listing.querySelector('[data-mobile-load-more-status]');

        extraProducts.forEach((product) => {
            product.hidden = false;
        });

        const wrapper = loadMoreButton.closest('[data-mobile-load-more-wrapper]');

        if (wrapper) {
            wrapper.hidden = true;
        }

        const firstRevealed = extraProducts[0];

        if (firstRevealed) {
            // Keep keyboard focus on the newly revealed catalogue, but scroll the
            // card itself into view so the first row is not left above the fold.
            firstRevealed.querySelector('h3 a')?.focus({ preventScroll: true });
            firstRevealed.scrollIntoView({ block: 'nearest' });
        }

        if (status) {
            status.textContent = `${extraProducts.length} MORE PRODUCTS SHOWN`;
        }
    });
});

/**
 * Admin products "load more" (mobile). Same progressive-enhancement pattern as
 * the storefront listing: the extra rows are hidden in the markup, and without
 * JS the noscript style reveals them while hiding the control.
 */
document.querySelectorAll('[data-admin-products]').forEach((listing) => {
    const loadMoreButton = listing.querySelector('[data-admin-products-load-more]');

    if (!loadMoreButton) {
        return;
    }

    loadMoreButton.addEventListener('click', () => {
        const extraProducts = Array.from(listing.querySelectorAll('[data-admin-products-extra]'));
        const status = listing.querySelector('[data-admin-products-status]');

        extraProducts.forEach((product) => {
            product.hidden = false;
        });

        const wrapper = loadMoreButton.closest('[data-admin-products-load-more-wrapper]');

        if (wrapper) {
            wrapper.hidden = true;
        }

        const firstRevealed = extraProducts[0];

        if (firstRevealed) {
            // Move focus to the first newly revealed product's heading (a
            // programmatic focus target) so the newly added catalogue is
            // announced without yanking the viewport away from its card.
            firstRevealed.querySelector('h3')?.focus({ preventScroll: true });
            firstRevealed.scrollIntoView({ block: 'nearest' });
        }

        if (status) {
            status.textContent = `${extraProducts.length} MORE PRODUCTS SHOWN`;
        }

        // Once every filtered product is on screen, the result counters and the
        // page indicator describe the complete list rather than the first page.
        const total = Number.parseInt(listing.dataset.adminProductsTotal ?? '', 10);

        const pages = Number.parseInt(listing.dataset.adminProductsPages ?? '', 10);

        if (Number.isInteger(total)) {
            const totalLabel = String(total).padStart(2, '0');
            const listLabel = listing.querySelector('[data-admin-products-list-label]');
            const showing = listing.querySelector('[data-admin-products-showing]');
            const pageLabel = listing.querySelector('[data-admin-products-page]');

            if (listLabel) {
                listLabel.textContent = `${totalLabel} OF ${totalLabel} PRODUCTS`;
            }

            if (showing) {
                showing.textContent = `SHOWING ${totalLabel} OF ${totalLabel} PRODUCTS`;
            }

            if (pageLabel) {
                const pageCount = Number.isInteger(pages) && pages > 0 ? pages : 1;

                pageLabel.textContent = `PAGE ${pageCount} / ${pageCount}`;
            }
        }
    });
});

/**
 * Admin orders "load more" (mobile). Progressive enhancement only: the extra
 * page-one orders are hidden in the markup, and without JS the noscript style
 * reveals them while hiding the control and swapping in the complete count.
 */
document.querySelectorAll('[data-admin-orders]').forEach((listing) => {
    const loadMoreButton = listing.querySelector('[data-admin-orders-load-more]');

    if (!loadMoreButton) {
        return;
    }

    loadMoreButton.addEventListener('click', () => {
        const extraOrders = Array.from(listing.querySelectorAll('[data-admin-orders-extra]'));
        const status = listing.querySelector('[data-admin-orders-status]');
        const showing = listing.querySelector('[data-admin-orders-showing]');
        const completeShowing = listing.dataset.adminOrdersCompleteLabel;

        extraOrders.forEach((order) => {
            order.hidden = false;
        });

        const wrapper = loadMoreButton.closest('[data-admin-orders-load-more-wrapper]');

        if (wrapper) {
            wrapper.hidden = true;
        }

        const firstRevealed = extraOrders[0];

        if (firstRevealed) {
            // The customer heading is a programmatic focus target so the newly
            // revealed order is announced without jumping the viewport away.
            firstRevealed.querySelector('h2')?.focus({ preventScroll: true });
            firstRevealed.scrollIntoView({ block: 'nearest' });
        }

        if (status) {
            status.textContent = `${extraOrders.length} MORE ORDERS SHOWN`;
        }

        if (showing && completeShowing) {
            showing.textContent = completeShowing;
        }
    });
});
