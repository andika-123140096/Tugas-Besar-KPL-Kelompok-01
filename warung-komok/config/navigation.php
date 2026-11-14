<?php

return [
    'customer' => [
        ['label' => 'Produk', 'route' => 'home', 'active' => 'home', 'icon' => 'store'],
        ['label' => 'Keranjang', 'route' => 'cart.index', 'active' => 'cart.*', 'icon' => 'bag'],
        ['label' => 'Pesanan saya', 'route' => 'orders.index', 'active' => 'orders.*', 'icon' => 'receipt'],
    ],
    'owner' => [
        ['label' => 'Statistik', 'route' => 'owner.statistics.index', 'active' => 'owner.statistics.*', 'icon' => 'chart'],
        ['label' => 'Staf', 'route' => 'owner.staff.index', 'active' => 'owner.staff.*', 'icon' => 'users'],
        ['label' => 'Audit log', 'route' => 'owner.audit.index', 'active' => 'owner.audit.*', 'icon' => 'receipt'],
        ['label' => 'Pengaturan warung', 'route' => 'owner.settings.edit', 'active' => 'owner.settings.*', 'icon' => 'store'],
    ],
    'staf' => [
        ['label' => 'Pesanan', 'route' => 'staff.orders.index', 'active' => 'staff.orders.*', 'icon' => 'receipt'],
        ['label' => 'Produk', 'route' => 'staff.products.index', 'active' => 'staff.products.*', 'icon' => 'bag'],
        ['label' => 'Pelanggan', 'route' => 'staff.customers.index', 'active' => 'staff.customers.*', 'icon' => 'users'],
    ],
    'account' => ['label' => 'Pengaturan akun', 'route' => 'account.profile.edit', 'active' => 'account.*', 'icon' => 'settings'],
];
