<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shop Categories
    |--------------------------------------------------------------------------
    |
    | The customer catalog category order is editorial: it is the order shown
    | in the listing filter bar. Category names are also the exact values used
    | by the `category` query parameter.
    |
    */

    'categories' => [
        'Footwear',
        'Apparel',
        'Accessories',
        'Limited Drops',
    ],

    /*
    |--------------------------------------------------------------------------
    | Shop Products
    |--------------------------------------------------------------------------
    |
    | Static catalog for the customer storefront. Prices are stored as integer
    | centavos (1/100 of a Philippine peso) so money never passes through a
    | float. `sort_order` preserves the catalog's designed display order.
    | This file can later be replaced by a database-backed repository without
    | changing the controller's view contract.
    |
    */

    'products' => [
        [
            'slug' => 'grip-runner-01',
            'sku' => 'GR-01',
            'name' => 'GRIP RUNNER 01',
            'category' => 'Footwear',
            'description' => "A low-profile runner built for daily distance. Suede and mesh upper, grounded by a sculpted rubber outsole. Designed in Manila for wherever the day takes you.\n\nLow top / suede / rubber / SS26",
            'price_cents' => 489000,
            'stock_quantity' => 12,
            'active' => true,
            'image' => null,
            'sort_order' => 1,
        ],
        [
            'slug' => 'stance-low',
            'sku' => 'SL-02',
            'name' => 'STANCE LOW',
            'category' => 'Footwear',
            'description' => 'A clean court silhouette with a reinforced toe cap and cushioned collar. Cut low and finished in monochrome.',
            'price_cents' => 395000,
            'stock_quantity' => 8,
            'active' => true,
            'image' => null,
            'sort_order' => 2,
        ],
        [
            'slug' => 'trail-unit',
            'sku' => 'TU-03',
            'name' => 'TRAIL UNIT',
            'category' => 'Footwear',
            'description' => 'A rugged trail shoe with a closed mesh upper, protective overlays, and an aggressive lug pattern for loose ground.',
            'price_cents' => 529000,
            'stock_quantity' => 0,
            'active' => true,
            'image' => null,
            'sort_order' => 3,
        ],
        [
            'slug' => 'cargo-pant',
            'sku' => 'CP-04',
            'name' => 'CARGO PANT',
            'category' => 'Apparel',
            'description' => 'Wide-leg cargo trouser in heavyweight cotton. Bellowed pockets, adjustable hems, and a relaxed, structured drape.',
            'price_cents' => 289000,
            'stock_quantity' => 15,
            'active' => true,
            'image' => null,
            'sort_order' => 4,
        ],
        [
            'slug' => 'box-tee',
            'sku' => 'BT-05',
            'name' => 'BOX TEE',
            'category' => 'Apparel',
            'description' => 'An oversized heavyweight tee with a boxy body, dropped shoulders, and a ribbed crew neck. Garment-dyed for depth.',
            'price_cents' => 149000,
            'stock_quantity' => 22,
            'active' => true,
            'image' => null,
            'sort_order' => 5,
        ],
        [
            'slug' => 'utility-hoodie',
            'sku' => 'UH-06',
            'name' => 'UTILITY HOODIE',
            'category' => 'Apparel',
            'description' => 'A brushed fleece hoodie with a double-layer hood, kangaroo pocket, and reinforced utility stitching throughout.',
            'price_cents' => 329000,
            'stock_quantity' => 10,
            'active' => true,
            'image' => null,
            'sort_order' => 6,
        ],
        [
            'slug' => '6-panel-cap',
            'sku' => '6C-07',
            'name' => '6-PANEL CAP',
            'category' => 'Accessories',
            'description' => 'A six-panel cap in durable cotton twill. Structured front, embroidered eyelets, and an adjustable strap back.',
            'price_cents' => 119000,
            'stock_quantity' => 30,
            'active' => true,
            'image' => null,
            'sort_order' => 7,
        ],
        [
            'slug' => 'archive-tote',
            'sku' => 'AT-10',
            'name' => 'ARCHIVE TOTE',
            'category' => 'Accessories',
            'description' => 'A structured canvas tote with reinforced handles and an interior archive label. Built for daily carry.',
            'price_cents' => 189000,
            'stock_quantity' => 7,
            'active' => false,
            'image' => null,
            'sort_order' => 8,
        ],
        [
            'slug' => 'vault-01',
            'sku' => 'V1-08',
            'name' => 'VAULT 01',
            'category' => 'Limited Drops',
            'description' => 'A limited archival runner released in a numbered run. Mixed-material upper, translucent panels, and a speckled sole.',
            'price_cents' => 650000,
            'stock_quantity' => 5,
            'active' => true,
            'image' => null,
            'sort_order' => 9,
        ],
        [
            'slug' => 'runners',
            'sku' => 'RN-09',
            'name' => 'RUNNERS',
            'category' => 'Footwear',
            'description' => 'A lightweight everyday runner with breathable knit uppers and a flexible, cushioned sole. Made for repeat wear.',
            'price_cents' => 249000,
            'stock_quantity' => 14,
            'active' => true,
            'image' => null,
            'sort_order' => 10,
        ],
    ],

];
