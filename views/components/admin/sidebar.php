<?php
// Sidebar Component - AuroraTabs Modernize Style for POS
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../models/User.php';
require_once __DIR__ . '/../../../models/Setting.php';

$user_id = $_SESSION['user']['id'] ?? 0;
$route = $_GET['route'] ?? 'dashboard';

// Fetch store settings
$sidebar_settings = Setting::get_by_category('general');
$sidebar_store_name = $sidebar_settings['store_name'] ?? 'Stacey Halo Halo';
$sidebar_logo = $sidebar_settings['store_logo'] ?? 'assets/img/logo.png';

// Permissions
$can_view_dashboard = User::has_permission($user_id, 'view_dashboard');
$can_view_reports   = User::has_permission($user_id, 'view_reports');
$can_access_pos     = User::has_permission($user_id, 'access_pos');
$can_customer_credit = User::has_permission($user_id, 'view_customer_credit');
$can_manage_inv     = User::has_permission($user_id, 'manage_inventory');
$can_view_product   = User::has_permission($user_id, 'view_product');
$can_edit_product   = User::has_permission($user_id, 'edit_product');
$can_manage_users   = User::has_permission($user_id, 'manage_users');
$can_manage_roles   = (User::is_superadmin($user_id) && User::has_permission($user_id, 'manage_roles'));
$can_manage_settings= (User::is_product_branch_admin($user_id) && User::has_permission($user_id, 'manage_settings'));
$can_manage_branches = User::has_permission($user_id, 'manage_branches') && User::can_select_branch($user_id);
$can_manage_expenses = User::has_permission($user_id, 'manage_expenses');
$can_view_logs = User::has_permission($user_id, 'view_activity_logs');
$can_manage_website = (User::is_superadmin($user_id) && User::has_permission($user_id, 'access_website_admin'));
?>

<aside class="left-sidebar staff-sidebar" aria-label="Main navigation">
  <div class="sidebar-shell">
    <div class="brand-logo d-flex align-items-center justify-content-between px-4 py-3">
      <a href="<?= url($can_view_dashboard ? '?route=dashboard' : '?route=home') ?>" class="logo-wrap d-flex align-items-center gap-2 text-decoration-none">
        <img 
          src="<?= url($sidebar_logo) ?>" 
          alt="<?= htmlspecialchars($sidebar_store_name) ?>"
          class="logo-img"
          onerror="this.src='<?= url('assets/admin/images/logos/favicon.png') ?>'"
          style="max-height: 40px; width: auto; object-fit: contain;"
        />
        <div class="d-flex flex-column">
          <span class="sitename text-primary fw-bolder fs-4" style="line-height: 1.1;"><?= htmlspecialchars($sidebar_store_name) ?></span>
          <small class="text-muted fw-semibold" style="font-size: 11px;">Management Portal</small>
        </div>
      </a>

      <div class="close-btn d-xl-none d-block sidebartoggler cursor-pointer" id="sidebarCollapse">
        <i class="ti ti-x fs-8"></i>
      </div>
    </div>

    <!-- Sidebar navigation-->
    <nav class="sidebar-nav scroll-sidebar" aria-label="Workspace pages">
      <ul id="sidebarnav">

        <!-- OVERVIEW -->
        <li class="nav-small-cap">
          <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
          <span class="hide-menu">OVERVIEW</span>
        </li>
        
        <?php if ($can_view_dashboard): ?>
        <li class="sidebar-item <?= $route === 'dashboard' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'dashboard' ? 'active' : '' ?>" href="<?= url('?route=dashboard') ?>" aria-expanded="false">
            <iconify-icon icon="solar:widget-add-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Dashboard</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($can_view_reports): ?>
        <li class="sidebar-item <?= $route === 'admin/reports' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'admin/reports' ? 'active' : '' ?>" href="<?= url('?route=admin/reports') ?>" aria-expanded="false">
            <iconify-icon icon="solar:chart-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Performance Stats</span>
          </a>
        </li>
        <?php endif; ?>

        <!-- STORE OPERATIONS -->
        <?php if ($can_access_pos): ?>
        <li class="nav-small-cap">
          <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
          <span class="hide-menu">STORE OPERATIONS</span>
        </li>

        <li class="sidebar-item <?= $route === 'pos' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'pos' ? 'active' : '' ?>" href="<?= url('?route=pos') ?>" aria-expanded="false">
            <iconify-icon icon="solar:calculator-minimalistic-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">POS Cashier</span>
            <span class="badge bg-success ms-auto fs-1">Live</span>
          </a>
        </li>

        <li class="sidebar-item <?= $route === 'pos/history' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'pos/history' ? 'active' : '' ?>" href="<?= url('?route=pos/history') ?>" aria-expanded="false">
            <iconify-icon icon="solar:history-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Order History</span>
          </a>
        </li>

        <?php endif; ?>

        <?php require_once __DIR__.'/../../../models/OnlineOrder.php'; if(OnlineOrder::can_view($user_id)): ?>
        <li class="sidebar-item"><a class="sidebar-link <?= $route === 'admin/online_orders' ? 'active' : '' ?>" href="<?= url('?route=admin/online_orders') ?>"><iconify-icon icon="solar:bag-4-line-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Online Orders</span></a></li>
        <?php endif; ?>
        <?php if ($can_customer_credit): ?>
        <li class="sidebar-item <?= $route === 'pos/credit' ? 'selected' : '' ?>"><a class="sidebar-link primary-hover-bg <?= $route === 'pos/credit' ? 'active' : '' ?>" href="<?= url('?route=pos/credit') ?>"><iconify-icon icon="solar:wallet-money-bold-duotone" class="fs-6" aria-hidden="true"></iconify-icon><span class="hide-menu">Customer Credit / Utang</span></a></li>
        <?php endif; ?>
        <?php if(User::has_permission($user_id,'view_merchant_payouts')): ?>
        <li class="sidebar-item"><a class="sidebar-link <?= $route==='pos/payouts'?'active':'' ?>" href="<?= url('?route=pos/payouts') ?>"><iconify-icon icon="solar:card-send-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Merchant Payouts</span></a></li>
        <?php endif; ?>
        <!-- INVENTORY & FINANCE -->
        <?php $canShift=false; foreach (['manage_cashier_schedules','view_own_shifts','open_cash_shift','close_cash_shift','cash_drawer_movements','view_cash_shifts','manage_cash_shifts','approve_cash_shifts','manage_registers','view_shift_reports'] as $shiftPermission) if (User::has_permission($user_id,$shiftPermission)) $canShift=true; if ($canShift): ?>
        <li class="sidebar-item <?= $route==='pos/shifts'?'selected':'' ?>"><a class="sidebar-link primary-hover-bg" href="<?= url('?route=pos/shifts') ?>"><iconify-icon icon="solar:wallet-money-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Cashier Shifts</span></a></li>
        <?php endif; ?>
        <li class="nav-small-cap">
          <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
          <span class="hide-menu">INVENTORY &amp; FINANCE</span>
        </li>

        <?php if ($can_view_product): ?>
        <li class="sidebar-item <?= $route === 'inventory/products' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'inventory/products' ? 'active' : '' ?>" href="<?= url('?route=inventory/products') ?>" aria-expanded="false">
            <iconify-icon icon="solar:box-minimalistic-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Stock &amp; Inventory</span>
          </a>
        </li>
        <?php endif; ?>
        <?php if(User::has_permission($user_id,'view_recipes')): ?>
        <li class="sidebar-item <?= $route === 'inventory/recipes' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'inventory/recipes' ? 'active' : '' ?>" href="<?= url('?route=inventory/recipes') ?>" aria-expanded="false">
            <iconify-icon icon="solar:clipboard-list-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Recipe Management</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if (User::has_permission($user_id,'view_suppliers') || User::has_permission($user_id,'manage_suppliers')): ?>
        <li class="sidebar-item <?= $route==='inventory/suppliers'?'selected':'' ?>"><a class="sidebar-link primary-hover-bg" href="<?= url('?route=inventory/suppliers') ?>"><iconify-icon icon="solar:users-group-rounded-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Suppliers</span></a></li>
        <?php endif; ?>
        <?php if (User::has_permission($user_id,'view_purchase_orders') || User::has_permission($user_id,'create_purchase_orders') || User::has_permission($user_id,'approve_purchase_orders') || User::has_permission($user_id,'receive_purchases') || User::has_permission($user_id,'return_purchases')): ?>
        <li class="sidebar-item <?= $route==='inventory/purchases'?'selected':'' ?>"><a class="sidebar-link primary-hover-bg" href="<?= url('?route=inventory/purchases') ?>"><iconify-icon icon="solar:bag-check-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Purchase Orders</span></a></li>
        <?php endif; ?>
        <?php if (User::has_permission($user_id,'view_purchase_reports')): ?>
        <li class="sidebar-item <?= $route==='inventory/purchase_reports'?'selected':'' ?>"><a class="sidebar-link primary-hover-bg" href="<?= url('?route=inventory/purchase_reports') ?>"><iconify-icon icon="solar:chart-square-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Purchasing Reports</span></a></li>
        <?php endif; ?>
        <?php if (User::has_permission($user_id,'transfer_products') || User::has_permission($user_id,'approve_stock_transfers') || User::has_permission($user_id,'receive_stock_transfers') || User::has_permission($user_id,'view_stock_transfers')): ?>
        <li class="sidebar-item <?= $route === 'inventory/transfers' ? 'selected' : '' ?>"><a class="sidebar-link primary-hover-bg" href="<?= url('?route=inventory/transfers') ?>"><iconify-icon icon="solar:transfer-horizontal-bold-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Stock Transfers</span></a></li>
        <?php endif; ?>
        <?php if ($can_edit_product): ?>
        <li class="sidebar-item <?= $route === 'inventory/categories' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'inventory/categories' ? 'active' : '' ?>" href="<?= url('?route=inventory/categories') ?>" aria-expanded="false">
            <iconify-icon icon="solar:tag-horizontal-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Categories</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($can_manage_inv): ?>
        <li class="sidebar-item <?= $route === 'inventory/logs' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'inventory/logs' ? 'active' : '' ?>" href="<?= url('?route=inventory/logs') ?>" aria-expanded="false">
            <iconify-icon icon="solar:document-text-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Reports</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($can_manage_branches): ?>
        <li class="sidebar-item <?= $route === 'admin/branches' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'admin/branches' ? 'active' : '' ?>" href="<?= url('?route=admin/branches') ?>" aria-expanded="false">
            <iconify-icon icon="solar:shop-2-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Business Branches</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($can_manage_expenses): ?>
        <li class="sidebar-item <?= $route === 'admin/expenses' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'admin/expenses' ? 'active' : '' ?>" href="<?= url('?route=admin/expenses') ?>" aria-expanded="false">
            <iconify-icon icon="solar:wallet-money-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Financial Ledger</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if ((User::has_permission($user_id,'view_promotions')||User::has_permission($user_id,'approve_discount_overrides')||User::has_permission($user_id,'view_promotion_reports'))): ?><li class="sidebar-item"><a class="sidebar-link" href="<?= url('?route=admin/promotions') ?>"><iconify-icon icon="solar:ticket-sale-linear" class="fs-6"></iconify-icon><span class="hide-menu">Promos &amp; Discounts</span></a></li><?php endif; ?>
        <?php if (User::has_permission($user_id,'view_pricing_tiers')): ?><li class="sidebar-item"><a class="sidebar-link" href="<?= url('?route=admin/pricing') ?>"><iconify-icon icon="solar:tag-price-linear" class="fs-6"></iconify-icon><span class="hide-menu">Pricing Tiers</span></a></li><?php endif; ?>
        <?php if (User::has_permission($user_id,'view_demo_requests')): ?><li class="sidebar-item"><a class="sidebar-link" href="<?= url('?route=admin/demo_requests') ?>"><iconify-icon icon="solar:clipboard-list-linear" class="fs-6"></iconify-icon><span class="hide-menu">Demo Requests</span></a></li><?php endif; ?>
        <?php if ($can_manage_website): ?><li class="sidebar-item"><a class="sidebar-link" href="<?= url('?route=admin/cms') ?>"><iconify-icon icon="solar:global-linear" class="fs-6"></iconify-icon><span class="hide-menu">Website Content</span></a></li><?php endif; ?>
        <!-- ADMINISTRATION & HR -->
        <?php if ($can_manage_users || $can_manage_roles || $can_view_logs): ?>
        <li class="nav-small-cap">
          <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
          <span class="hide-menu">ADMINISTRATION</span>
        </li>

        <?php 
          $hr_active = in_array($route, ['admin/users', 'admin/roles', 'admin/activity_logs']);
        ?>
        <li class="sidebar-item <?= $hr_active ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg has-arrow <?= $hr_active ? 'active' : '' ?>" href="javascript:void(0)" aria-expanded="<?= $hr_active ? 'true' : 'false' ?>">
            <iconify-icon icon="solar:users-group-two-rounded-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">Human Resources</span>
          </a>
          <ul aria-expanded="<?= $hr_active ? 'true' : 'false' ?>" class="collapse first-level <?= $hr_active ? 'in' : '' ?>">
            <?php if ($can_manage_users): ?>
            <li class="sidebar-item">
              <a href="<?= url('?route=admin/users') ?>" class="sidebar-link <?= $route === 'admin/users' ? 'active text-primary fw-bold' : '' ?>">
                <span class="icon-small"></span>Team Members
              </a>
            </li>
            <?php endif; ?>
            <?php if ($can_manage_roles): ?>
            <li class="sidebar-item">
              <a href="<?= url('?route=admin/roles') ?>" class="sidebar-link <?= $route === 'admin/roles' ? 'active text-primary fw-bold' : '' ?>">
                <span class="icon-small"></span>Roles &amp; Permissions
              </a>
            </li>
            <?php endif; ?>
            <?php if ($can_view_logs): ?>
            <li class="sidebar-item">
              <a href="<?= url('?route=admin/activity_logs') ?>" class="sidebar-link <?= $route === 'admin/activity_logs' ? 'active text-primary fw-bold' : '' ?>">
                <span class="icon-small"></span>Activity Logs
              </a>
            </li>
            <?php endif; ?>
          </ul>
        </li>
        <?php endif; ?>

        <?php if ($can_manage_settings): ?>
        <li class="sidebar-item <?= $route === 'admin/settings' ? 'selected' : '' ?>">
          <a class="sidebar-link primary-hover-bg <?= $route === 'admin/settings' ? 'active' : '' ?>" href="<?= url('?route=admin/settings') ?>" aria-expanded="false">
            <iconify-icon icon="solar:settings-line-duotone" class="fs-6"></iconify-icon>
            <span class="hide-menu">System Settings</span>
          </a>
        </li>
        <?php endif; ?>

        <?php if(User::has_permission($user_id,'view_monitoring')): ?>
        <li class="sidebar-item"><a href="<?= url('?route=admin/monitoring') ?>" class="sidebar-link <?= $route==='admin/monitoring'?'active':'' ?>"><iconify-icon icon="solar:chart-2-line-duotone" class="fs-6"></iconify-icon><span class="hide-menu">Page &amp; Security Monitoring</span></a></li>
        <?php endif; ?>

      </ul>
    </nav>
    <div class="sidebar-footer">
      <a class="sidebar-link sidebar-logout" href="javascript:void(0)" onclick="openLogoutModal(event)">
        <iconify-icon icon="solar:logout-2-line-duotone" aria-hidden="true"></iconify-icon>
        <span>Logout</span>
      </a>
    </div>
  </div>
</aside>

<?php
// Build permission-checked navigation catalog for Mobile / Tablet / iPad Bottom Nav (5 primary links + 6th "More" page link)
$can_online_orders = class_exists('OnlineOrder') && OnlineOrder::can_view($user_id);
$can_recipes       = User::has_permission($user_id, 'view_recipes');
$can_suppliers     = User::has_permission($user_id, 'view_suppliers') || User::has_permission($user_id, 'manage_suppliers');
$can_purchases     = User::has_permission($user_id, 'view_purchase_orders') || User::has_permission($user_id, 'create_purchase_orders') || User::has_permission($user_id, 'approve_purchase_orders') || User::has_permission($user_id, 'receive_purchases') || User::has_permission($user_id, 'return_purchases');
$can_purch_reports = User::has_permission($user_id, 'view_purchase_reports');
$can_transfers     = User::has_permission($user_id, 'transfer_products') || User::has_permission($user_id, 'approve_stock_transfers') || User::has_permission($user_id, 'receive_stock_transfers') || User::has_permission($user_id, 'view_stock_transfers');
$can_promotions    = User::has_permission($user_id, 'view_promotions') || User::has_permission($user_id, 'approve_discount_overrides') || User::has_permission($user_id, 'view_promotion_reports');
$can_pricing       = User::has_permission($user_id, 'view_pricing_tiers');
$can_demo_req      = User::has_permission($user_id, 'view_demo_requests');
$can_monitoring    = User::has_permission($user_id, 'view_monitoring');

$all_nav_catalog = [
    [
        'route' => 'dashboard',
        'short' => 'Dashboard',
        'title' => 'Dashboard',
        'desc'  => 'Store overview & live metrics',
        'icon'  => 'solar:widget-add-line-duotone',
        'group' => 'Overview',
        'allow' => $can_view_dashboard,
    ],
    [
        'route' => 'pos',
        'short' => 'POS',
        'title' => 'POS Cashier',
        'desc'  => 'Launch live point-of-sale terminal',
        'icon'  => 'solar:calculator-minimalistic-line-duotone',
        'group' => 'Store Operations',
        'badge' => 'Live',
        'allow' => $can_access_pos,
    ],
    [
        'route' => 'pos/history',
        'short' => 'Orders',
        'title' => 'Order History',
        'desc'  => 'Receipts, refunds & past tickets',
        'icon'  => 'solar:history-line-duotone',
        'group' => 'Store Operations',
        'allow' => $can_access_pos,
    ],
    [
        'route' => 'inventory/products',
        'short' => 'Inventory',
        'title' => 'Stock & Inventory',
        'desc'  => 'Products catalog & stock levels',
        'icon'  => 'solar:box-minimalistic-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_view_product,
    ],
    [
        'route' => 'admin/reports',
        'short' => 'Reports',
        'title' => 'Performance Stats',
        'desc'  => 'Sales & revenue analytics',
        'icon'  => 'solar:chart-line-duotone',
        'group' => 'Overview',
        'allow' => $can_view_reports,
    ],
    [
        'route' => 'admin/online_orders',
        'short' => 'Online',
        'title' => 'Online Orders',
        'desc'  => 'Manage incoming web orders',
        'icon'  => 'solar:bag-4-line-duotone',
        'group' => 'Store Operations',
        'allow' => $can_online_orders,
    ],
    [
        'route' => 'pos/payouts', 'short'=>'Payouts', 'title'=>'Merchant Payouts', 'desc'=>'Withdrawals, settlements & history', 'icon'=>'solar:card-send-bold-duotone', 'group'=>'Store Operations', 'allow'=>User::has_permission($user_id,'view_merchant_payouts'),
    ],
    [
        'route' => 'pos/credit',
        'short' => 'Credit',
        'title' => 'Customer Credit / Utang',
        'desc' => 'Customer balances, limits & repayments',
        'icon' => 'solar:wallet-money-bold-duotone',
        'group' => 'Store Operations',
        'allow' => $can_customer_credit,
    ],
    [
        'route' => 'pos/shifts',
        'short' => 'Shifts',
        'title' => 'Cashier Shifts',
        'desc'  => 'Drawer shifts, schedules & audits',
        'icon'  => 'solar:wallet-money-bold-duotone',
        'group' => 'Store Operations',
        'allow' => !empty($canShift),
    ],
    [
        'route' => 'inventory/categories',
        'short' => 'Categories',
        'title' => 'Categories',
        'desc'  => 'Organize product groups',
        'icon'  => 'solar:tag-horizontal-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_edit_product,
    ],
    [
        'route' => 'inventory/recipes',
        'short' => 'Recipes',
        'title' => 'Recipe Management',
        'desc'  => 'Ingredients & unit costings',
        'icon'  => 'solar:clipboard-list-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_recipes,
    ],
    [
        'route' => 'inventory/suppliers',
        'short' => 'Suppliers',
        'title' => 'Suppliers',
        'desc'  => 'Vendor directory & contacts',
        'icon'  => 'solar:users-group-rounded-bold-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_suppliers,
    ],
    [
        'route' => 'inventory/purchases',
        'short' => 'Purchases',
        'title' => 'Purchase Orders',
        'desc'  => 'Restock orders & receiving',
        'icon'  => 'solar:bag-check-bold-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_purchases,
    ],
    [
        'route' => 'inventory/purchase_reports',
        'short' => 'PO Reports',
        'title' => 'Purchasing Reports',
        'desc'  => 'Supplier spend & fulfilment',
        'icon'  => 'solar:chart-square-bold-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_purch_reports,
    ],
    [
        'route' => 'inventory/transfers',
        'short' => 'Transfers',
        'title' => 'Stock Transfers',
        'desc'  => 'Inter-branch stock movements',
        'icon'  => 'solar:transfer-horizontal-bold-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_transfers,
    ],
    [
        'route' => 'inventory/logs',
        'short' => 'Stock Logs',
        'title' => 'Inventory Reports',
        'desc'  => 'Stock adjustments & movement history',
        'icon'  => 'solar:document-text-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_manage_inv,
    ],
    [
        'route' => 'admin/expenses',
        'short' => 'Expenses',
        'title' => 'Financial Ledger',
        'desc'  => 'Store expenses & cash outflows',
        'icon'  => 'solar:wallet-money-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_manage_expenses,
    ],
    [
        'route' => 'admin/branches',
        'short' => 'Branches',
        'title' => 'Business Branches',
        'desc'  => 'Locations & store network',
        'icon'  => 'solar:shop-2-line-duotone',
        'group' => 'Inventory & Finance',
        'allow' => $can_manage_branches,
    ],
    [
        'route' => 'admin/promotions',
        'short' => 'Promos',
        'title' => 'Promos & Discounts',
        'desc'  => 'Vouchers, bundles & overrides',
        'icon'  => 'solar:ticket-sale-linear',
        'group' => 'Inventory & Finance',
        'allow' => $can_promotions,
    ],
    [
        'route' => 'admin/pricing',
        'short' => 'Pricing',
        'title' => 'Pricing Tiers',
        'desc'  => 'Channel & tier price rules',
        'icon'  => 'solar:tag-price-linear',
        'group' => 'Inventory & Finance',
        'allow' => $can_pricing,
    ],
    [
        'route' => 'admin/users',
        'short' => 'Team',
        'title' => 'Team Members',
        'desc'  => 'Staff accounts & assignments',
        'icon'  => 'solar:users-group-two-rounded-line-duotone',
        'group' => 'Administration',
        'allow' => $can_manage_users,
    ],
    [
        'route' => 'admin/roles',
        'short' => 'Roles',
        'title' => 'Roles & Permissions',
        'desc'  => 'Access control & role policies',
        'icon'  => 'solar:shield-user-line-duotone',
        'group' => 'Administration',
        'allow' => $can_manage_roles,
    ],
    [
        'route' => 'admin/activity_logs',
        'short' => 'Audit Logs',
        'title' => 'Activity Logs',
        'desc'  => 'System audit trail & events',
        'icon'  => 'solar:history-line-duotone',
        'group' => 'Administration',
        'allow' => $can_view_logs,
    ],
    [
        'route' => 'admin/settings',
        'short' => 'Settings',
        'title' => 'System Settings',
        'desc'  => 'Store profile, receipts & preferences',
        'icon'  => 'solar:settings-line-duotone',
        'group' => 'Administration',
        'allow' => $can_manage_settings,
    ],
    [
        'route' => 'admin/monitoring',
        'short' => 'Security',
        'title' => 'Page & Security Monitoring',
        'desc'  => 'Traffic, uptime & security checks',
        'icon'  => 'solar:chart-2-line-duotone',
        'group' => 'Administration',
        'allow' => $can_monitoring,
    ],
    [
        'route' => 'admin/demo_requests',
        'short' => 'Demos',
        'title' => 'Demo Requests',
        'desc'  => 'Incoming prospect inquiries',
        'icon'  => 'solar:clipboard-list-linear',
        'group' => 'Administration',
        'allow' => $can_demo_req,
    ],
    [
        'route' => 'admin/cms',
        'short' => 'Website',
        'title' => 'Website Content',
        'desc'  => 'Public storefront & landing pages',
        'icon'  => 'solar:global-linear',
        'group' => 'Administration',
        'allow' => $can_manage_website,
    ],
];

$permitted_nav_items = array_values(array_filter($all_nav_catalog, static fn($item) => !empty($item['allow'])));

// Extract POS for center Floating Action Button (FAB) & exclude Orders (pos/history) from bottom nav so it lives in More
$pos_fab_item = null;
$regular_bnav_candidates = [];
foreach ($permitted_nav_items as $nav_item) {
    if ($nav_item['route'] === 'pos') {
        $pos_fab_item = $nav_item;
        continue;
    }
    if ($nav_item['route'] === 'pos/history') {
        continue;
    }
    $regular_bnav_candidates[] = $nav_item;
}

// 5-slot symmetrical bottom bar: [Left 1] [Left 2] [Center POS FAB] [Right 1] [Right 2: More]
$left_bnav_links  = array_slice($regular_bnav_candidates, 0, 2);
$right_bnav_links = array_slice($regular_bnav_candidates, 2, 1);

$bottom_primary_links = array_merge(
    $left_bnav_links,
    $pos_fab_item ? [$pos_fab_item] : [],
    $right_bnav_links
);
$bottom_primary_routes = array_column($bottom_primary_links, 'route');

// Only unpinned permitted items appear in the More page (never repeat bottom nav items)
$more_nav_items = array_values(array_filter(
    $permitted_nav_items,
    static fn($item) => !in_array($item['route'], $bottom_primary_routes, true)
));
$is_more_route_active = !in_array($route, $bottom_primary_routes, true);

// Group unpinned permitted links by category for the full-screen More Page
$grouped_more_page = [];
foreach ($more_nav_items as $nav_item) {
    $grouped_more_page[$nav_item['group']][] = $nav_item;
}
?>

<!-- ============ BOTTOM NAVIGATION BAR (Mobile, Small Screens, Tablets & iPads < 1200px) ============ -->
<nav class="admin-bottom-nav d-xl-none" aria-label="Mobile and tablet primary navigation">
  <div class="admin-bottom-nav-inner">
    <?php foreach ($left_bnav_links as $b_item):
      $b_active = ($route === $b_item['route']);
    ?>
      <a href="<?= url('?route=' . $b_item['route']) ?>"
         class="admin-bnav-link <?= $b_active ? 'active' : '' ?>"
         data-bnav-link="1"
         <?= $b_active ? 'aria-current="page"' : '' ?>>
        <span class="admin-bnav-icon-wrap">
          <iconify-icon icon="<?= htmlspecialchars($b_item['icon']) ?>"></iconify-icon>
        </span>
        <span class="admin-bnav-label"><?= htmlspecialchars($b_item['short']) ?></span>
      </a>
    <?php endforeach; ?>

    <?php if ($pos_fab_item):
      $pos_active = ($route === $pos_fab_item['route']);
    ?>
      <div class="admin-bnav-fab-slot">
        <a href="<?= url('?route=' . $pos_fab_item['route']) ?>"
           class="admin-bnav-fab <?= $pos_active ? 'active' : '' ?>"
           data-bnav-link="1"
           <?= $pos_active ? 'aria-current="page"' : '' ?>>
          <span class="admin-bnav-fab-circle">
            <iconify-icon icon="<?= htmlspecialchars($pos_fab_item['icon']) ?>"></iconify-icon>
            <span class="admin-bnav-fab-dot" aria-hidden="true"></span>
          </span>
          <span class="admin-bnav-fab-label"><?= htmlspecialchars($pos_fab_item['short']) ?></span>
        </a>
      </div>
    <?php endif; ?>

    <?php foreach ($right_bnav_links as $b_item):
      $b_active = ($route === $b_item['route']);
    ?>
      <a href="<?= url('?route=' . $b_item['route']) ?>"
         class="admin-bnav-link <?= $b_active ? 'active' : '' ?>"
         data-bnav-link="1"
         <?= $b_active ? 'aria-current="page"' : '' ?>>
        <span class="admin-bnav-icon-wrap">
          <iconify-icon icon="<?= htmlspecialchars($b_item['icon']) ?>"></iconify-icon>
        </span>
        <span class="admin-bnav-label"><?= htmlspecialchars($b_item['short']) ?></span>
      </a>
    <?php endforeach; ?>

    <!-- More Link (opens full-screen More page with unpinned modules only) -->
    <button type="button"
            class="admin-bnav-link admin-bnav-more <?= $is_more_route_active ? 'active' : '' ?>"
            id="adminMoreNavToggle"
            aria-expanded="false"
            aria-controls="adminMorePage">
      <span class="admin-bnav-icon-wrap">
        <iconify-icon icon="solar:widget-5-bold-duotone" class="more-icon-closed"></iconify-icon>
        <iconify-icon icon="solar:close-circle-bold-duotone" class="more-icon-open"></iconify-icon>
        <?php if (count($more_nav_items) > 0): ?>
          <span class="admin-bnav-count"><?= count($more_nav_items) ?></span>
        <?php endif; ?>
      </span>
      <span class="admin-bnav-label">More</span>
    </button>
  </div>
</nav>

<!-- ============ FULL-SCREEN "MORE" NAVIGATION PAGE (Unpinned Permitted Modules Only) ============ -->
<section class="admin-more-page d-xl-none" id="adminMorePage" aria-label="More workspace navigation links" hidden>
  <div class="admin-more-page-shell">
    <!-- Sticky Top Header -->
    <header class="admin-more-header">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <img src="<?= url($sidebar_logo) ?>"
             alt="<?= htmlspecialchars($sidebar_store_name) ?>"
             class="admin-more-logo"
             onerror="this.src='<?= url('assets/admin/images/logos/favicon.png') ?>'" />
        <div class="min-w-0">
          <h2 class="admin-more-title"><?= htmlspecialchars($sidebar_store_name) ?></h2>
          <p class="admin-more-subtitle">More Modules &middot; <?= count($more_nav_items) ?> Available</p>
        </div>
      </div>
      <a href="<?= url('?route=dashboard') ?>" class="admin-more-close-btn" id="adminMorePageClose" aria-label="Back to dashboard">
        <i class="ti ti-arrow-left"></i>
        <span>Back</span>
      </a>
    </header>

    <!-- Search Bar -->
    <div class="admin-more-search-wrap">
      <div class="admin-more-search-box">
        <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
        <input type="search" id="adminMoreSearchInput" placeholder="Search modules, tools, or settings..." autocomplete="off" />
      </div>
    </div>

    <!-- Scrollable Categorized Links Body (Only unpinned modules) -->
    <div class="admin-more-body" id="adminMoreBody">
      <?php foreach ($grouped_more_page as $group_name => $group_items): ?>
      <div class="admin-more-section" data-more-section>
        <div class="admin-more-section-header">
          <span><?= htmlspecialchars($group_name) ?></span>
          <span class="admin-more-section-badge"><?= count($group_items) ?></span>
        </div>
        <div class="admin-more-grid">
          <?php foreach ($group_items as $g_item):
            $g_active = ($route === $g_item['route']);
          ?>
            <a href="<?= url('?route=' . $g_item['route']) ?>"
               class="admin-more-card <?= $g_active ? 'is-active' : '' ?>"
               data-more-item="<?= htmlspecialchars(strtolower($g_item['title'] . ' ' . $g_item['desc'] . ' ' . $group_name)) ?>">
              <div class="admin-more-card-icon">
                <iconify-icon icon="<?= htmlspecialchars($g_item['icon']) ?>"></iconify-icon>
              </div>
              <div class="admin-more-card-info">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <span class="admin-more-card-title"><?= htmlspecialchars($g_item['title']) ?></span>
                  <?php if ($g_active): ?>
                    <span class="admin-more-active-pill">Current</span>
                  <?php endif; ?>
                </div>
                <span class="admin-more-card-desc"><?= htmlspecialchars($g_item['desc']) ?></span>
              </div>
              <i class="ti ti-chevron-right admin-more-card-arrow"></i>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- Quick Actions & Sign Out -->
      <div class="admin-more-footer-actions">
        <a href="<?= url('?route=home') ?>" target="_blank" class="admin-more-action-btn store-link">
          <iconify-icon icon="solar:global-bold-duotone"></iconify-icon>
          <span>View Live Storefront</span>
        </a>
        <button type="button" class="admin-more-action-btn logout-link" onclick="openLogoutModal(event)">
          <iconify-icon icon="solar:logout-2-bold-duotone"></iconify-icon>
          <span>Sign Out of Account</span>
        </button>
      </div>
    </div>
  </div>
</section>

<script>
(function() {
  const toggleBtn = document.getElementById('adminMoreNavToggle');
  const morePage = document.getElementById('adminMorePage');
  const closeBtn = document.getElementById('adminMorePageClose');
  const searchInput = document.getElementById('adminMoreSearchInput');
  if (!toggleBtn || !morePage) return;

  function setMorePageOpen(isOpen) {
    if (isOpen) {
      morePage.removeAttribute('hidden');
      requestAnimationFrame(() => morePage.classList.add('is-open'));
      toggleBtn.classList.add('is-open');
      toggleBtn.setAttribute('aria-expanded', 'true');
      document.body.classList.add('admin-more-page-lock');
    } else {
      morePage.classList.remove('is-open');
      toggleBtn.classList.remove('is-open');
      toggleBtn.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('admin-more-page-lock');
      setTimeout(() => {
        if (!morePage.classList.contains('is-open')) {
          morePage.setAttribute('hidden', '');
        }
      }, 220);
    }
  }

  toggleBtn.addEventListener('click', function() {
    const currentlyOpen = morePage.classList.contains('is-open');
    setMorePageOpen(!currentlyOpen);
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && morePage.classList.contains('is-open')) {
      setMorePageOpen(false);
    }
  });

  if (searchInput) {
    searchInput.addEventListener('input', function() {
      const q = this.value.trim().toLowerCase();
      const sections = morePage.querySelectorAll('[data-more-section]');
      sections.forEach(function(sec) {
        let visibleCount = 0;
        sec.querySelectorAll('[data-more-item]').forEach(function(card) {
          const hay = card.getAttribute('data-more-item') || '';
          const match = !q || hay.indexOf(q) !== -1;
          card.style.display = match ? '' : 'none';
          if (match) visibleCount++;
        });
        sec.style.display = visibleCount > 0 ? '' : 'none';
      });
    });
  }
})();
</script>
