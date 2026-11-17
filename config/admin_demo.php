<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Static Demo Dashboard Data
    |--------------------------------------------------------------------------
    |
    | Demo-only figures for the admin overview, orders table and order-details
    | screens. Orders are not persisted yet, so this file supplies the
    | dashboard counters, the design's recent order rows, the full orders
    | table dataset and the design's single full order-detail fixture. Replace
    | these fixtures with persisted order/customer queries once orders are
    | stored. Money values are integer centavos (1/100 of a Philippine peso)
    | so totals never pass through a float.
    |
    */

    'total_orders' => 24,

    'total_customers' => 18,

    'total_sales_cents' => 18420000,

    /*
    |--------------------------------------------------------------------------
    | Demo Clock
    |--------------------------------------------------------------------------
    |
    | Fixed reference date for the orders date filter. Relative ranges are
    | measured from this date, so the demo stays deterministic over time.
    |
    */

    'today' => '2026-11-15',

    'status_counts' => [
        'Pending' => 3,
        'Confirmed' => 4,
        'Preparing' => 2,
        'Shipped' => 2,
        'Completed' => 12,
        'Cancelled' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Recent Orders
    |--------------------------------------------------------------------------
    |
    | Newest first, matching the dashboard design. The `number` value excludes
    | the leading "#", which the view adds at presentation time.
    |
    */

    'recent_orders' => [
        [
            'number' => 'GS-2026-0024',
            'customer' => 'Maya Santos',
            'date' => 'Nov 13, 10:42',
            'total_cents' => 906000,
            'payment' => 'Cash on Delivery',
            'status' => 'Pending',
        ],
        [
            'number' => 'GS-2026-0023',
            'customer' => 'Maria Santos',
            'date' => 'Nov 13, 09:18',
            'total_cents' => 489000,
            'payment' => 'E-Wallet',
            'status' => 'Confirmed',
        ],
        [
            'number' => 'GS-2026-0022',
            'customer' => 'Juan Dela Cruz',
            'date' => 'Nov 12, 18:06',
            'total_cents' => 298000,
            'payment' => 'Bank Transfer',
            'status' => 'Preparing',
        ],
        [
            'number' => 'GS-2026-0021',
            'customer' => 'Ana Lim',
            'date' => 'Nov 12, 16:33',
            'total_cents' => 529000,
            'payment' => 'Cash on Delivery',
            'status' => 'Shipped',
        ],
        [
            'number' => 'GS-2026-0020',
            'customer' => 'Neil Tan',
            'date' => 'Nov 12, 14:21',
            'total_cents' => 659000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0019',
            'customer' => 'Liza Cruz',
            'date' => 'Nov 11, 11:09',
            'total_cents' => 329000,
            'payment' => 'Bank Transfer',
            'status' => 'Cancelled',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    |
    | Full demo order set for the admin orders table, newest first. Every value
    | here is authoritative and internally consistent with the overview
    | counters above: status totals, unique customer emails and Completed-only
    | sales all derive from this list. `placed_at` is an ISO "Y-m-d H:i" string
    | in the demo clock's timezone; `total_cents` is integer centavos.
    |
    */

    'orders' => [
        [
            'number' => 'GS-2026-0024',
            'customer' => 'Maya Santos',
            'email' => 'maya.santos@example.com',
            'placed_at' => '2026-11-13 10:42',
            'total_cents' => 906000,
            'payment' => 'Cash on Delivery',
            'status' => 'Pending',
        ],
        [
            'number' => 'GS-2026-0023',
            'customer' => 'Maria Santos',
            'email' => 'maria.santos@example.com',
            'placed_at' => '2026-11-13 09:18',
            'total_cents' => 489000,
            'payment' => 'E-Wallet',
            'status' => 'Confirmed',
        ],
        [
            'number' => 'GS-2026-0022',
            'customer' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'placed_at' => '2026-11-12 18:06',
            'total_cents' => 298000,
            'payment' => 'Bank Transfer',
            'status' => 'Preparing',
        ],
        [
            'number' => 'GS-2026-0021',
            'customer' => 'Ana Lim',
            'email' => 'ana.lim@example.com',
            'placed_at' => '2026-11-12 16:33',
            'total_cents' => 529000,
            'payment' => 'Cash on Delivery',
            'status' => 'Shipped',
        ],
        [
            'number' => 'GS-2026-0020',
            'customer' => 'Neil Tan',
            'email' => 'neil.tan@example.com',
            'placed_at' => '2026-11-12 14:21',
            'total_cents' => 659000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0019',
            'customer' => 'Liza Cruz',
            'email' => 'liza.cruz@example.com',
            'placed_at' => '2026-11-11 11:09',
            'total_cents' => 329000,
            'payment' => 'Bank Transfer',
            'status' => 'Cancelled',
        ],
        [
            'number' => 'GS-2026-0018',
            'customer' => 'Jose Ramos',
            'email' => 'jose.ramos@example.com',
            'placed_at' => '2026-11-11 09:44',
            'total_cents' => 468000,
            'payment' => 'Cash on Delivery',
            'status' => 'Confirmed',
        ],
        [
            'number' => 'GS-2026-0017',
            'customer' => 'Alex Reyes',
            'email' => 'alex.reyes@example.com',
            'placed_at' => '2026-11-10 18:12',
            'total_cents' => 777000,
            'payment' => 'E-Wallet',
            'status' => 'Pending',
        ],
        [
            'number' => 'GS-2026-0016',
            'customer' => 'Sofia Garcia',
            'email' => 'sofia.garcia@example.com',
            'placed_at' => '2026-11-10 15:30',
            'total_cents' => 1824000,
            'payment' => 'Cash on Delivery',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0015',
            'customer' => 'Miguel Torres',
            'email' => 'miguel.torres@example.com',
            'placed_at' => '2026-11-10 12:05',
            'total_cents' => 1678000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0014',
            'customer' => 'Carla Mendoza',
            'email' => 'carla.mendoza@example.com',
            'placed_at' => '2026-11-09 17:48',
            'total_cents' => 1294000,
            'payment' => 'Bank Transfer',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0013',
            'customer' => 'Ramon Bautista',
            'email' => 'ramon.bautista@example.com',
            'placed_at' => '2026-11-09 14:22',
            'total_cents' => 1536000,
            'payment' => 'Cash on Delivery',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0012',
            'customer' => 'Bea Villanueva',
            'email' => 'bea.villanueva@example.com',
            'placed_at' => '2026-11-09 10:16',
            'total_cents' => 545000,
            'payment' => 'E-Wallet',
            'status' => 'Preparing',
        ],
        [
            'number' => 'GS-2026-0011',
            'customer' => 'Paolo Reyes',
            'email' => 'paolo.reyes@example.com',
            'placed_at' => '2026-11-08 19:30',
            'total_cents' => 386000,
            'payment' => 'Cash on Delivery',
            'status' => 'Shipped',
        ],
        [
            'number' => 'GS-2026-0010',
            'customer' => 'Isabel Navarro',
            'email' => 'isabel.navarro@example.com',
            'placed_at' => '2026-11-08 16:04',
            'total_cents' => 1752000,
            'payment' => 'Bank Transfer',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0009',
            'customer' => 'Diego Salazar',
            'email' => 'diego.salazar@example.com',
            'placed_at' => '2026-11-08 11:52',
            'total_cents' => 1487000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0008',
            'customer' => 'Tessa Lim',
            'email' => 'tessa.lim@example.com',
            'placed_at' => '2026-11-07 18:33',
            'total_cents' => 1365000,
            'payment' => 'Cash on Delivery',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0007',
            'customer' => 'Marco Aquino',
            'email' => 'marco.aquino@example.com',
            'placed_at' => '2026-11-07 13:20',
            'total_cents' => 1943000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0006',
            'customer' => 'Bea Villanueva',
            'email' => 'bea.villanueva@example.com',
            'placed_at' => '2026-11-06 17:05',
            'total_cents' => 1198000,
            'payment' => 'Bank Transfer',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0005',
            'customer' => 'Paolo Reyes',
            'email' => 'paolo.reyes@example.com',
            'placed_at' => '2026-11-06 10:41',
            'total_cents' => 1524000,
            'payment' => 'Cash on Delivery',
            'status' => 'Confirmed',
        ],
        [
            'number' => 'GS-2026-0004',
            'customer' => 'Sofia Garcia',
            'email' => 'sofia.garcia@example.com',
            'placed_at' => '2026-11-05 15:27',
            'total_cents' => 1524000,
            'payment' => 'E-Wallet',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0003',
            'customer' => 'Maya Santos',
            'email' => 'maya.santos@example.com',
            'placed_at' => '2026-11-05 09:15',
            'total_cents' => 398000,
            'payment' => 'Cash on Delivery',
            'status' => 'Confirmed',
        ],
        [
            'number' => 'GS-2026-0002',
            'customer' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'placed_at' => '2026-11-04 16:58',
            'total_cents' => 2160000,
            'payment' => 'Bank Transfer',
            'status' => 'Completed',
        ],
        [
            'number' => 'GS-2026-0001',
            'customer' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'placed_at' => '2026-11-12 10:42',
            'total_cents' => 906000,
            'payment' => 'Cash on Delivery',
            'status' => 'Pending',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Customer Phones
    |--------------------------------------------------------------------------
    |
    | Contact numbers keyed by lowercase checkout email. The orders dataset
    | stores the customer's email but not a phone, so the admin customers
    | screen reads the latest contact from this map. Replace the map with the
    | saved order contact once checkout persists orders.
    |
    */

    'customer_phones' => [
        'maya.santos@example.com' => '+63 917 555 0148',
        'maria.santos@example.com' => '+63 918 000 0000',
        'juan@example.com' => '+63 917 000 0000',
        'ana.lim@example.com' => '+63 922 000 0000',
        'neil.tan@example.com' => '+63 921 000 0000',
        'liza.cruz@example.com' => '+63 917 555 0162',
        'jose.ramos@example.com' => '+63 918 555 0173',
        'alex.reyes@example.com' => '+63 920 555 0184',
        'sofia.garcia@example.com' => '+63 927 555 0195',
        'miguel.torres@example.com' => '+63 926 555 0206',
        'carla.mendoza@example.com' => '+63 915 555 0217',
        'ramon.bautista@example.com' => '+63 919 555 0228',
        'bea.villanueva@example.com' => '+63 923 555 0239',
        'paolo.reyes@example.com' => '+63 928 555 0250',
        'isabel.navarro@example.com' => '+63 916 555 0261',
        'diego.salazar@example.com' => '+63 925 555 0272',
        'tessa.lim@example.com' => '+63 929 555 0283',
        'marco.aquino@example.com' => '+63 924 555 0294',
    ],

    /*
    |--------------------------------------------------------------------------
    | Order Details
    |--------------------------------------------------------------------------
    |
    | Full detail fixtures keyed by order number. Only the confirmation demo
    | order (#GS-2026-0001) is designed so far; other numbers deliberately have
    | no entry and the controller returns 404 until the remaining details are
    | wired in the later order flow pass. Item names and unit prices mirror the
    | authoritative catalog and are snapshotted here so later catalog edits do
    | not rewrite order history. Money is integer centavos.
    |
    */

    'order_details' => [
        'GS-2026-0001' => [
            'customer' => [
                'phone' => '+63 917 000 0000',
                'address' => '123 Mabini St, Makati City',
                'checkout' => 'Guest checkout',
            ],
            'payment_method' => 'Cash on Delivery',
            'notes' => 'Leave at the front desk. Call on arrival.',
            'items' => [
                [
                    'name' => 'GRIP RUNNER 01',
                    'unit_price_cents' => 489000,
                    'quantity' => 1,
                ],
                [
                    'name' => 'BOX TEE',
                    'unit_price_cents' => 149000,
                    'quantity' => 2,
                ],
                [
                    'name' => '6-PANEL CAP',
                    'unit_price_cents' => 119000,
                    'quantity' => 1,
                ],
            ],
            'subtotal_cents' => 906000,
            'total_cents' => 906000,
        ],
    ],

];
