<?php
/** Sidebar items per role: [label, icon, href, extra pages that keep it highlighted]. */
function menu_for(string $role): array
{
    if ($role === 'admin') {
        return [
            ['Dashboard', 'speedometer2', 'admin/dashboard.php'],
            ['Products', 'box-seam', 'admin/products/index.php', ['admin/products/form.php']],
            ['Categories', 'tags', 'admin/categories/index.php'],
            ['Customers', 'people', 'admin/customers/index.php', ['admin/customers/edit.php']],
            ['Order Requests', 'clipboard-check', 'admin/orders/index.php', ['admin/orders/view.php']],
            ['Inventory', 'boxes', 'admin/inventory/index.php'],
            ['Verification', 'patch-check', 'admin/verification/index.php'],
            ['Staff & Admins', 'person-gear', 'admin/users/index.php', ['admin/users/form.php']],
            ['Audit Logs', 'shield-lock', 'admin/audit-logs/index.php'],
            ['Reports', 'file-earmark-bar-graph', 'admin/reports/index.php'],
        ];
    }
    if ($role === 'staff') {
        return [
            ['Dashboard', 'speedometer2', 'staff/dashboard.php'],
            ['Products', 'box-seam', 'staff/products.php'],
            ['Inventory', 'boxes', 'staff/inventory.php'],
            ['Order Requests', 'clipboard-check', 'staff/orders.php', ['admin/orders/view.php']],
        ];
    }
    return [
        ['Dashboard', 'speedometer2', 'customer/dashboard.php'],
        ['Product Catalog', 'grid', 'customer/catalog.php', ['customer/product.php']],
        ['My Requests', 'clipboard-check', 'customer/orders.php', ['customer/order_view.php']],
    ];
}
