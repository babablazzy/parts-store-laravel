<?php

namespace App\View\Composers;

use App\Enums\Permission;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Builds the admin sidebar, showing only the sections the signed-in user may use.
 */
class AdminNavigationComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();

        $items = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'grid', 'permission' => Permission::AccessAdmin],
            ['label' => 'Orders', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'icon' => 'cart', 'permission' => Permission::ViewOrders],
            ['label' => 'Customers', 'route' => 'admin.customers.index', 'pattern' => 'admin.customers.*', 'icon' => 'user', 'permission' => Permission::ManageCustomers],
            ['label' => 'Support inbox', 'route' => 'admin.support.index', 'pattern' => 'admin.support.*', 'icon' => 'chat', 'permission' => Permission::ManageSupportChat],
            ['label' => 'Products', 'route' => 'admin.products.index', 'pattern' => 'admin.products.*', 'icon' => 'cube', 'permission' => Permission::AccessAdmin],
            ['label' => 'Categories', 'route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'icon' => 'filter', 'permission' => Permission::ManageCatalogueStructure],
            ['label' => 'Brands', 'route' => 'admin.brands.index', 'pattern' => 'admin.brands.*', 'icon' => 'star', 'permission' => Permission::ManageCatalogueStructure],
            ['label' => 'Product types', 'route' => 'admin.product-types.index', 'pattern' => 'admin.product-types.*', 'icon' => 'cpu', 'permission' => Permission::ManageCatalogueStructure],
            ['label' => 'Shipping', 'route' => 'admin.shipping.index', 'pattern' => 'admin.shipping.*', 'icon' => 'truck', 'permission' => Permission::ManageShipping],
            ['label' => 'Coupons', 'route' => 'admin.coupons.index', 'pattern' => 'admin.coupons.*', 'icon' => 'bolt', 'permission' => Permission::ManageCoupons],
            ['label' => 'Reports', 'route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'icon' => 'star', 'permission' => Permission::ViewReports],
            ['label' => 'Pages', 'route' => 'admin.content.pages.index', 'pattern' => 'admin.content.pages.*', 'icon' => 'info', 'permission' => Permission::ManageContent],
            ['label' => 'Blog', 'route' => 'admin.content.posts.index', 'pattern' => ['admin.content.posts.*', 'admin.content.categories.*'], 'icon' => 'chat', 'permission' => Permission::ManageContent],
            ['label' => 'Import / export', 'route' => 'admin.imports.create', 'pattern' => 'admin.imports.*', 'icon' => 'arrow-path', 'permission' => Permission::ImportExportProducts],
            ['label' => 'Settings', 'route' => 'admin.settings.edit', 'pattern' => 'admin.settings.*', 'icon' => 'cpu', 'permission' => Permission::ManageSettings],
            ['label' => 'Audit log', 'route' => 'admin.audit-logs.index', 'pattern' => 'admin.audit-logs.*', 'icon' => 'shield-check', 'permission' => Permission::ViewAuditLog],
        ];

        $view->with('adminNavigation', collect($items)
            ->filter(fn (array $item): bool => $user?->hasPermission($item['permission']) ?? false)
            ->map(fn (array $item): array => [
                'label' => $item['label'],
                'url' => route($item['route']),
                'icon' => $item['icon'],
                'active' => $this->request->routeIs($item['pattern']),
            ])
            ->values()
            ->all());
    }
}
