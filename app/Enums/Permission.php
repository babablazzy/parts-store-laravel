<?php

namespace App\Enums;

/**
 * Abilities checked through Laravel's Gate. Each case is registered as a gate
 * in AppServiceProvider, so `can('manage-products')` and policies can use them.
 */
enum Permission: string
{
    case AccessAdmin = 'access-admin';
    case ManageProducts = 'manage-products';
    case PublishProducts = 'publish-products';
    case DeleteProducts = 'delete-products';
    case ManageCatalogueStructure = 'manage-catalogue-structure';
    case ManageInventory = 'manage-inventory';
    case ImportExportProducts = 'import-export-products';
    case ViewAuditLog = 'view-audit-log';
    case ViewOrders = 'view-orders';
    case ManageOrders = 'manage-orders';
    case ProcessRefunds = 'process-refunds';
    case ManageShipping = 'manage-shipping';
    case ManageCoupons = 'manage-coupons';
    case ManageSupportChat = 'manage-support-chat';
    case ManageSettings = 'manage-settings';
    case ManageContent = 'manage-content';
    case ViewReports = 'view-reports';
    case ManageCustomers = 'manage-customers';
}
