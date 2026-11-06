<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?? 'Admin Dashboard - Stacey Halo Halo' ?></title>
  <meta name="csrf-token" content="<?= csrf_token() ?>">

  <!-- Reusable AuroraTabs Links (CSS, Fonts, Icons) -->
  <?php include __DIR__ . '/../components/admin/links.php'; ?>
</head>

<body>
  <?php
  $current_admin_route = $_GET['route'] ?? '';
  $hide_mobile_global_header = (strpos($current_admin_route, 'inventory/') === 0 || $current_admin_route === 'admin/reports' || in_array($current_admin_route, ['pos/payouts','pos/history','pos/credit','pos/shifts','admin/online_orders','inventory/categories','inventory/recipes','inventory/suppliers','inventory/purchases','inventory/purchase_reports','inventory/transfers','inventory/logs','admin/expenses','admin/branches','admin/promotions','admin/pricing','admin/users','admin/roles','admin/activity_logs','admin/settings','admin/monitoring','admin/demo_requests','admin/cms'], true));
  ?>
  <!--  Body Wrapper -->
  <div class="page-wrapper<?= $hide_mobile_global_header ? ' no-mobile-global-header' : '' ?><?= in_array($current_admin_route, ['pos/payouts','pos/history','pos/credit','pos/shifts','admin/online_orders','inventory/categories','inventory/recipes','inventory/suppliers','inventory/purchases','inventory/purchase_reports','inventory/transfers','inventory/logs','admin/expenses','admin/branches','admin/promotions','admin/pricing','admin/users','admin/roles','admin/activity_logs','admin/settings','admin/monitoring','admin/demo_requests','admin/cms'], true) ? ' history-mobile-focus' : '' ?>" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">

    <!-- Reusable AuroraTabs Sidebar -->
    <?php include __DIR__ . '/../components/admin/sidebar.php'; ?>

    <!--  Main wrapper -->
    <div class="body-wrapper">
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          
          <!-- Reusable AuroraTabs Header -->
          <?php include __DIR__ . '/../components/admin/header.php'; ?>

          <?php require __DIR__.'/../partials/demo_notice.php'; ?>
          <!-- Main Page Content -->
          <div class="page-content-area pb-4 pt-1">
            <div class="admin-skeleton" aria-hidden="true">
              <div class="admin-skeleton-bar admin-skeleton-heading"></div><div class="admin-skeleton-bar admin-skeleton-subtitle"></div>
              <div class="admin-skeleton-cards"><?php for ($i = 0; $i < 3; $i++): ?><div class="admin-skeleton-card"><div class="admin-skeleton-bar"></div><div class="admin-skeleton-bar"></div></div><?php endfor; ?></div>
              <?php for ($i = 0; $i < 5; $i++): ?><div class="admin-skeleton-row"><div class="admin-skeleton-bar"></div><div class="admin-skeleton-bar"></div><div class="admin-skeleton-bar"></div></div><?php endfor; ?>
            </div>
            <?= $content ?? '' ?>
          </div>

          <!-- Reusable AuroraTabs Footer -->
          <?php include __DIR__ . '/../components/admin/footer.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Reusable AuroraTabs Scripts (JS, Modals, Toast) -->
  <?php include __DIR__ . '/../components/admin/scripts.php'; ?>
</body>

</html>