# Submission screenshots

Deterministic, full-page PNGs captured from the **clean seeded database** with Playwright Chromium (headless, no browser chrome).

- Customer desktop: 1440 × 900 viewport.
- Customer mobile: 390 × 844 viewport, `isMobile: true`, `hasTouch: true`.
- Admin desktop: 1280 × 900 viewport.
- Admin mobile: 390 × 844 viewport, `isMobile: true`, `hasTouch: true`.
- Device scale factor 1; CSS animations disabled; lazy images scrolled into view before each shot.
- Baseline at capture: 5 categories, 11 products, 6 seeded orders, 5 unique customers.
- The customer and order data is **fictional seed data**. Admin credentials are never shown: the login shot has empty fields.
- The two submission orders placed for the confirmation shots (`GS-2026-0154`, `GS-2026-0155`) were deleted afterwards and the database reseeded.

| File | Route | Viewport | State | Notes |
| --- | --- | --- | --- | --- |
| `01-home-desktop.png` | `/` | 1440 × 900 (1440 × 3796) | Success | Seeded featured products loaded; no skeleton. |
| `02-home-mobile.png` | `/` | 390 × 844 (390 × 4684) | Success | Seeded featured products loaded; no skeleton. |
| `03-shop-desktop.png` | `/shop` | 1440 × 900 (1440 × 2911) | All products | 9 active products, 8 in stock + 1 out of stock. |
| `04-shop-mobile.png` | `/shop` | 390 × 844 (390 × 3561) | All products | Same seeded listing at mobile width. |
| `05-product-desktop.png` | `/shop/stance-pro-tee` | 1440 × 900 (1440 × 2376) | In stock | Stance Pro Tee, 24 in stock, Add to bag enabled. |
| `06-product-mobile.png` | `/shop/stance-pro-tee` | 390 × 844 (390 × 2377) | In stock | Same product at mobile width. |
| `07-product-out-of-stock-desktop.png` | `/shop/court-low` | 1440 × 900 (1440 × 2376) | Out of stock | Visible with “Out of stock”; Add to bag disabled. |
| `08-bag-desktop.png` | `/bag` | 1440 × 900 (1440 × 1144) | 2 lines | Stance Pro Tee + Anchor Crew Sock added through the shop UI. |
| `09-bag-mobile.png` | `/bag` | 390 × 844 (390 × 1712) | 2 lines | Same two seeded items added through the mobile UI. |
| `10-checkout-desktop.png` | `/checkout` | 1440 × 900 (1440 × 1837) | Form populated | Fictional “Submission Demo” details filled; not submitted in this shot. |
| `11-checkout-mobile.png` | `/checkout` | 390 × 844 (390 × 2711) | Form populated | Same fictional details at mobile width; not submitted. |
| `12-order-confirmation-desktop.png` | `/order/GS-2026-0154` | 1440 × 900 (1440 × 1428) | Order placed | One real order placed; removed and reseeded after capture. |
| `13-order-confirmation-mobile.png` | `/order/GS-2026-0155` | 390 × 844 (390 × 1728) | Order placed | Mobile order placed; removed and reseeded after capture. |
| `14-admin-login-desktop.png` | `/admin/login` | 1280 × 900 (1280 × 900) | Signed out | Empty login form; no credentials shown. |
| `15-admin-overview-desktop.png` | `/admin` | 1280 × 900 (1280 × 1310) | Seeded overview | Signed in as the demo operator. |
| `16-admin-overview-mobile.png` | `/admin` | 390 × 844 (390 × 2870) | Seeded overview | Mobile admin overview. |
| `17-admin-products-desktop.png` | `/admin/products` | 1280 × 900 (1280 × 1165) | Seeded catalogue | 11 products. |
| `18-admin-products-mobile.png` | `/admin/products` | 390 × 844 (390 × 1699) | Seeded catalogue | Mobile products list. |
| `19-admin-product-edit-desktop.png` | `/admin/products/<id>` | 1280 × 900 (1280 × 1468) | Edit Stance Pro Tee | Opened from the products list. |
| `20-admin-categories-desktop.png` | `/admin/categories` | 1280 × 900 (1280 × 900) | Seeded categories | 5 categories with product counts. |
| `21-admin-orders-desktop.png` | `/admin/orders` | 1280 × 900 (1280 × 1187) | Seeded orders | 6 seeded orders. |
| `22-admin-orders-mobile.png` | `/admin/orders` | 390 × 844 (390 × 1735) | Seeded orders | Mobile orders list. |
| `23-admin-order-detail-desktop.png` | `/admin/orders/<id>` | 1280 × 900 (1280 × 1374) | GS-2026-0148 | Opened by clicking the order row; DB id route, not order number. |
| `24-admin-customers-desktop.png` | `/admin/customers` | 1280 × 900 (1280 × 916) | Seeded customers | 5 unique normalised emails derived from orders. |

Full-page heights differ from the viewport height as listed in parentheses.
