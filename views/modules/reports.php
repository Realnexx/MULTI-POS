<?php
$title = "Performance Analytics";

if (!isset($is_admin)) {
  $is_admin = User::has_permission($_SESSION['user']['id'], 'manage_users');
}
if (!isset($branches)) {
  require_once __DIR__ . '/../../models/Branch.php';
  $branches = $is_admin ? (Branch::get_all_active() ?: []) : [];
}

ob_start();
?>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
  /* ================================================================
   AURORA REPORTS — CLEAN MODERN STYLES (No Glassmorphism)
   ================================================================ */

  /* Page Header */
  .rpt-page-header {
    margin-top: 0.25rem;
    margin-bottom: 1.5rem;
  }
  .rpt-page-title {
    font-size: 1.6rem;
    font-weight: 800;
    color: #2a3547;
    letter-spacing: -0.5px;
    margin-bottom: 4px;
  }
  .rpt-page-subtitle {
    font-size: 0.88rem;
    color: #7c8fac;
    margin-bottom: 0;
  }
  .rpt-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #eef2ff;
    color: #5d87ff;
    border-radius: 50px;
    padding: 4px 12px;
    font-size: 0.75rem;
    font-weight: 700;
    margin-bottom: 8px;
  }

  /* Aurora Solid Cards */
  .aurora-card {
    border-radius: 18px;
    border: 1px solid #e8edf5;
    box-shadow: 0 2px 14px rgba(0, 0, 0, 0.04);
    background: #ffffff;
    transition: box-shadow 0.2s ease;
  }
  .aurora-card:hover {
    box-shadow: 0 6px 22px rgba(0, 0, 0, 0.06);
  }

  /* KPI stat cards */
  .rpt-kpi-card {
    border-radius: 18px;
    border: 1px solid #e8edf5;
    box-shadow: 0 2px 14px rgba(0, 0, 0, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    overflow: hidden;
    background: #ffffff;
  }
  .rpt-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
  }
  .rpt-kpi-glow {
    height: 4px;
    width: 100%;
  }
  .rpt-kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .rpt-kpi-value {
    font-size: 1.85rem;
    font-weight: 800;
    letter-spacing: -1px;
    line-height: 1;
    color: #2a3547;
  }
  .rpt-kpi-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #9eaac7;
    text-transform: uppercase;
    letter-spacing: 0.7px;
  }

  /* Filter Controls (Clean Solid Style) */
  .filter-card {
    border-radius: 18px;
    border: 1px solid #e8edf5;
    background: #ffffff;
    box-shadow: 0 2px 14px rgba(0, 0, 0, 0.03);
  }
  .filter-label {
    font-size: 0.75rem;
    font-weight: 700;
    color: #5a6a85;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 5px;
  }
  .filter-label iconify-icon {
    font-size: 0.95rem;
    color: #5d87ff;
  }
  .form-select-solid,
  .form-control-solid {
    border-radius: 12px !important;
    border: 1px solid #dfe5ef !important;
    background-color: #f8faff !important;
    color: #2a3547 !important;
    font-size: 0.85rem !important;
    font-weight: 600 !important;
    padding: 0.55rem 0.85rem !important;
    transition: all 0.2s ease !important;
  }
  .form-select-solid:focus,
  .form-control-solid:focus {
    border-color: #5d87ff !important;
    background-color: #ffffff !important;
    box-shadow: 0 0 0 3px rgba(93, 135, 255, 0.12) !important;
    outline: none !important;
  }

  /* Clear Button */
  .btn-clear-filter {
    background: #f0f4fb;
    border: 1px solid #dfe5ef;
    color: #5a6a85;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.84rem;
    padding: 0.55rem 1rem;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    text-decoration: none;
    height: 100%;
  }
  .btn-clear-filter:hover {
    background: #e4ebf7;
    color: #2a3547;
    border-color: #ccd7ea;
  }
  .btn-clear-filter iconify-icon {
    font-size: 1.05rem;
    transition: transform 0.3s ease;
  }
  .btn-clear-filter:hover iconify-icon {
    transform: rotate(-180deg);
  }

  /* Tab Bar Segmented Control */
  .rpt-tabs-header {
    padding: 16px 22px;
    border-bottom: 1px solid #f0f4fb;
    background: #fafbff;
  }
  .rpt-tabs-bar {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #eef2f7;
    border-radius: 12px;
    padding: 4px;
    border: 1px solid #e2e8f0;
  }
  .rpt-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 16px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: #64748b;
    font-weight: 600;
    font-size: 0.84rem;
    cursor: pointer;
    transition: all 0.2s ease;
    user-select: none;
  }
  .rpt-tab-btn iconify-icon {
    font-size: 1.15rem;
    color: #64748b;
    transition: color 0.2s ease;
  }
  .rpt-tab-btn:hover:not(.active) {
    color: #1e293b;
    background: rgba(255, 255, 255, 0.7);
  }
  .rpt-tab-btn:hover:not(.active) iconify-icon {
    color: #5d87ff;
  }
  .rpt-tab-btn.active {
    background: #ffffff;
    color: #5d87ff;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(93, 135, 255, 0.14), 0 1px 2px rgba(0, 0, 0, 0.04);
  }
  .rpt-tab-btn.active iconify-icon {
    color: #5d87ff;
  }

  /* DataTable overrides — Aurora palette */
  .dataTables_wrapper .dataTables_paginate .paginate_button.current,
  .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
    background: linear-gradient(135deg, #5d87ff, #3eb7ff) !important;
    border-color: #5d87ff !important;
    color: #fff !important;
    border-radius: 8px !important;
    box-shadow: 0 4px 12px rgba(93, 135, 255, 0.3) !important;
  }
  .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background: rgba(93, 135, 255, 0.08) !important;
    border-color: transparent !important;
    color: #5d87ff !important;
    border-radius: 8px !important;
  }
  .dataTables_wrapper .dataTables_filter input {
    border-radius: 50px !important;
    padding: 0.4rem 1.2rem !important;
    border: 1px solid #dfe5ef !important;
    background: #f8faff !important;
    font-size: 0.82rem !important;
    transition: all 0.2s !important;
  }
  .dataTables_wrapper .dataTables_filter input:focus {
    border-color: #5d87ff !important;
    box-shadow: 0 0 0 3px rgba(93, 135, 255, 0.1) !important;
    outline: none !important;
  }
  .dataTables_wrapper .dataTables_length select,
  select.form-select-sm,
  .dataTables_length select {
    border-radius: 8px !important;
    border: 1px solid #dfe5ef !important;
    font-size: 0.82rem !important;
    padding: 0.3rem 2rem 0.3rem 0.8rem !important;
    color: #2a3547 !important;
    background-color: #ffffff !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%232a3547' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important;
    background-position: right 0.6rem center !important;
    background-size: 14px !important;
    font-weight: 600 !important;
    -webkit-appearance: none !important;
    appearance: none !important;
    min-width: 70px;
  }
  .dataTables_wrapper .dataTables_length select option,
  .dataTables_length select option {
    color: #2a3547 !important;
    background: #ffffff !important;
  }
  .dataTables_wrapper .dataTables_info {
    font-size: 0.78rem;
    color: #9eaac7;
  }

  /* Report table */
  .rpt-table {
    width: 100% !important;
    border-collapse: separate;
    border-spacing: 0;
  }
  .rpt-table thead th {
    font-size: 0.68rem;
    font-weight: 700;
    color: #9eaac7;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    padding: 12px 10px;
    border-bottom: 2px solid #f0f4fb;
    white-space: nowrap;
    background: #fafbff;
  }
  .rpt-table tbody td {
    padding: 11px 10px;
    border-bottom: 1px solid #f8f9fc;
    font-size: 0.82rem;
    vertical-align: middle;
  }
  .rpt-table tbody tr:last-child td {
    border-bottom: none;
  }
  .rpt-table tbody tr:hover td {
    background: #fafbff;
  }

  /* Specific column adjustments for salesTable to eliminate horizontal scroll */
  #salesTable {
    table-layout: fixed;
    width: 100% !important;
  }
  #salesTable th:nth-child(1) { width: 85px; }   /* Invoice */
  #salesTable th:nth-child(2) { width: 125px; }  /* Cashier */
  #salesTable th:nth-child(3) { width: auto; }   /* Items Purchased (flexible) */
  #salesTable th:nth-child(4) { width: 85px; }   /* Gross */
  #salesTable th:nth-child(5) { width: 85px; }   /* Discount */
  #salesTable th:nth-child(6) { width: 95px; }   /* Net Pay */
  #salesTable th:nth-child(7) { width: 80px; }   /* Method */
  #salesTable th:nth-child(8) { width: 90px; }   /* Status */
  #salesTable th:nth-child(9) { width: 110px; }  /* Timestamp */

  /* Remove horizontal scrollbar on sales pane for desktop */
  #sales-pane .table-responsive {
    overflow-x: hidden;
  }
  @media (max-width: 991px) {
    #sales-pane .table-responsive {
      overflow-x: auto;
    }
  }

  .rpt-id-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 8px;
    border-radius: 8px;
    font-weight: 800;
    font-size: 0.74rem;
    background: #f0f4ff;
    color: #5d87ff;
  }
  .rpt-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 50px;
    font-size: 0.73rem;
    font-weight: 700;
    white-space: nowrap;
  }
  .rpt-pill::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
    display: inline-block;
  }
  .rpt-pill.success {
    background: #e6fbf7;
    color: #0fb68c;
  }
  .rpt-pill.warning {
    background: #fff8e6;
    color: #c98800;
  }
  .rpt-pill.danger {
    background: #fef2f2;
    color: #e53e3e;
  }
  .rpt-pill.inflow {
    background: rgba(19, 222, 185, 0.1);
    color: #0fb68c;
  }
  .rpt-pill.outflow {
    background: rgba(250, 84, 84, 0.1);
    color: #fa5454;
  }
  .rpt-pay-badge {
    background: #f0f4ff;
    color: #5d87ff;
    border-radius: 8px;
    padding: 3px 8px;
    font-size: 0.74rem;
    font-weight: 600;
    white-space: nowrap;
  }

.rpt-kpi-glow { display:none; }
.rpt-kpi-card { border:1px solid #e1eaf0; background:linear-gradient(145deg,#fff,#f8fbfd); box-shadow:0 5px 20px rgba(25,62,82,.045); border-radius:18px; }
.rpt-tab-btn { min-height:44px; }
.rpt-tab-btn.active { background:#008aa5; color:#fff; box-shadow:0 3px 9px rgba(0,138,165,.22); }
.rpt-tab-btn.active iconify-icon { color:#fff; }
.rpt-tab-btn.active::after { content:'\2713'; font-weight:800; }
.rpt-tab-btn:focus-visible { outline:3px solid #64cfe0; outline-offset:3px; }
@media(max-width:575px) { .rpt-tabs-bar { display:flex; width:100%; } .rpt-tab-btn { flex:1; justify-content:center; padding:8px; } }
@media(prefers-reduced-motion:reduce) { .rpt-kpi-card,.rpt-tab-btn { transition:none; } }

/* ── Top-Right Filter + Print Actions & Mobile Filter Modal ── */
.rpt-page-header {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  grid-template-areas:
    "badge actions"
    "main  actions";
  align-items: center;
  column-gap: 16px;
  row-gap: 4px;
  margin-top: 0.25rem;
  margin-bottom: 1.5rem;
}
.rpt-header-badge-wrap {
  grid-area: badge;
  justify-self: start;
}
.rpt-header-main {
  grid-area: main;
  min-width: 0;
}
.rpt-top-actions {
  grid-area: actions;
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  flex-shrink: 0;
}
.rpt-badge-pill {
  white-space: nowrap;
  margin-bottom: 2px;
}
.btn-rpt-filter,
.btn-rpt-print {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  gap: 6px !important;
  height: 38px !important;
  min-height: 38px !important;
  padding: 0 14px !important;
  border-radius: 999px !important;
  font-size: 0.78rem !important;
  font-weight: 700 !important;
  white-space: nowrap !important;
  line-height: 1 !important;
  transition: all 0.18s ease !important;
}
.btn-rpt-filter {
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.btn-rpt-filter:hover,
.btn-rpt-filter:focus {
  background: #f1f5f9;
  border-color: #94a3b8;
  color: #0f172a;
}
.btn-rpt-filter iconify-icon {
  font-size: 1rem;
  color: #3563e9;
}
.rpt-filter-active-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  display: inline-block;
  flex-shrink: 0;
}
.rpt-active-chips {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}
.rpt-active-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  background: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
  white-space: nowrap;
}
.rpt-active-chip iconify-icon {
  color: #3563e9;
  font-size: 0.85rem;
  flex-shrink: 0;
}

/* Filter Modal (Bottom Sheet on Mobile & Small Screens) */
.rpt-filter-modal .modal-content {
  border: 0;
  border-radius: 22px;
  box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
  overflow: hidden;
}
.rpt-filter-modal .modal-header {
  padding: 16px 20px 12px;
  border-bottom: 1px solid #edf2f7;
  background: #ffffff;
}
.rpt-filter-modal .modal-body {
  padding: 18px 20px;
  background: #ffffff;
}
.rpt-filter-modal .modal-footer {
  padding: 12px 20px calc(14px + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid #edf2f7;
  background: #f8fafc;
  display: flex;
  gap: 10px;
}
.rpt-preset-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}
.rpt-preset-pill {
  border: 1px solid #dce5f0;
  background: #f8faff;
  color: #475569;
  border-radius: 10px;
  padding: 8px 6px;
  font-size: 0.76rem;
  font-weight: 700;
  text-align: center;
  cursor: pointer;
  transition: all 0.16s ease;
}
.rpt-preset-pill:hover {
  background: #eef4ff;
  color: #2a3547;
}
.rpt-preset-pill.active {
  background: #eef2ff;
  border-color: #5d87ff;
  color: #456ed9;
  box-shadow: 0 2px 6px rgba(93, 135, 255, 0.14);
}

@media (max-width: 991.98px) {
  .rpt-page-header {
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-areas:
      "badge actions"
      "main  main";
    align-items: center;
    row-gap: 10px;
    margin-bottom: 1.15rem;
  }
  .rpt-badge-pill {
    font-size: 0.7rem;
    padding: 4px 10px;
    margin-bottom: 0;
  }
  .rpt-page-title {
    font-size: 1.35rem;
    line-height: 1.2;
    margin-bottom: 3px;
  }
  .rpt-page-subtitle {
    font-size: 0.78rem;
    line-height: 1.35;
  }
  .btn-rpt-filter,
  .btn-rpt-print {
    height: 35px !important;
    min-height: 35px !important;
    padding: 0 12px !important;
    font-size: 0.75rem !important;
  }
  .btn-rpt-print .print-label-full {
    display: none;
  }
  .btn-rpt-print .print-label-short {
    display: inline !important;
  }
}
@media (max-width: 767.98px) {
  .rpt-filter-modal .modal-dialog {
    position: fixed;
    inset: auto 0 0 0;
    margin: 0 !important;
    width: 100%;
    max-width: none;
  }
  .rpt-filter-modal .modal-content {
    border-radius: 22px 22px 0 0;
    max-height: 88dvh;
  }
  .rpt-filter-modal.fade .modal-dialog {
    transform: translateY(100%);
    transition: transform 0.24s cubic-bezier(0.22, 0.7, 0.25, 1);
  }
  .rpt-filter-modal.show .modal-dialog {
    transform: translateY(0);
  }
}

  /* Keep DataTables paging/filtering, while presenting each record as a card. */
  @media screen and (max-width:991px){
    #sales-pane .table-responsive,#logs-pane .table-responsive{overflow:visible}
    #salesTable,#logsTable{display:block;width:100%!important;min-width:0;table-layout:auto}
    #salesTable thead,#logsTable thead{position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
    #salesTable tbody,#logsTable tbody{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;width:100%}
    #salesTable tbody tr,#logsTable tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px;padding:16px;border:1px solid #dfe9f1;border-radius:14px;background:#fff;box-shadow:0 3px 12px #23426006;min-width:0;align-content:start}
    #salesTable tbody td,#logsTable tbody td{display:block;width:auto!important;min-width:0;border:0;padding:0!important;text-align:left!important;background:transparent!important;font-size:12px;overflow-wrap:anywhere}
    #salesTable tbody td:before,#logsTable tbody td:before{content:attr(data-label);display:block;font-size:10px;font-weight:500;color:#859baa;margin-bottom:5px;line-height:1.4}
    #salesTable tbody td:first-child,#logsTable tbody td:first-child{grid-column:1/-1;border-bottom:1px solid #edf2f6;padding-bottom:10px!important}
    #salesTable tbody td:nth-child(3),#logsTable tbody td:nth-child(6){grid-column:1/-1}
    #salesTable tbody .text-truncate,#logsTable tbody .text-truncate{white-space:normal!important;overflow:visible!important;text-overflow:clip!important;max-width:100%!important}
    #salesTable tbody td.dataTables_empty,#logsTable tbody td.dataTables_empty{grid-column:1/-1;text-align:center!important;padding:20px!important;border:0}
    #salesTable tbody td.dataTables_empty:before,#logsTable tbody td.dataTables_empty:before{display:none}
    #salesTable_wrapper,#logsTable_wrapper{min-width:0}
    #salesTable_wrapper .row,#logsTable_wrapper .row{row-gap:12px}
    #salesTable_wrapper .dataTables_paginate,#logsTable_wrapper .dataTables_paginate{flex-wrap:wrap}
    #sales-pane,#logs-pane{min-width:0}
  }
  @media screen and (max-width:650px){
    #salesTable tbody,#logsTable tbody{grid-template-columns:1fr;gap:12px}
    #sales-pane .dataTables_filter input,#logs-pane .dataTables_filter input{max-width:100%;min-width:0}
    #salesTable_wrapper .dataTables_info,#logsTable_wrapper .dataTables_info{white-space:normal}
  }
</style>

<div class="rpt-wrapper pb-3">

  <!-- ============ CLEAN PAGE HEADER (No Glassmorphism) ============ -->
  <div class="rpt-page-header">
    <div class="rpt-header-badge-wrap">
      <div class="rpt-badge-pill">
        <iconify-icon icon="solar:graph-up-bold-duotone"></iconify-icon>
        <span>Analytics &amp; Reporting</span>
      </div>
    </div>

    <!-- Quick Actions (Top Right: Filter beside Print on Mobile & Small Screens) -->
    <div class="rpt-top-actions">
      <button type="button"
              class="btn-rpt-filter d-inline-flex d-lg-none"
              data-bs-toggle="modal"
              data-bs-target="#rptFilterModal"
              title="Filter Analytics">
        <iconify-icon icon="solar:tuning-2-bold-duotone"></iconify-icon>
        <span>Filter</span>
        <span class="rpt-filter-active-dot d-none" id="mobileFilterActiveDot" aria-hidden="true"></span>
      </button>

      <button onclick="printInsights()" class="btn btn-primary rounded-pill fw-bold d-inline-flex align-items-center gap-2 shadow-sm btn-rpt-print" title="Print Current Report">
        <iconify-icon icon="solar:printer-bold-duotone" class="fs-5"></iconify-icon>
        <span class="print-label-full">Print Report</span>
        <span class="print-label-short d-none">Print</span>
      </button>
    </div>

    <div class="rpt-header-main">
      <h2 class="rpt-page-title">Performance Analytics</h2>
      <p class="rpt-page-subtitle">Real-time sales insights, inventory governance, and operational audit trails.</p>
      <div class="rpt-active-chips d-flex d-lg-none" aria-label="Active report filters">
        <span class="rpt-active-chip">
          <iconify-icon icon="solar:shop-2-bold-duotone"></iconify-icon>
          <span id="mobileActiveBranchText">All Branches</span>
        </span>
        <span class="rpt-active-chip">
          <iconify-icon icon="solar:calendar-bold-duotone"></iconify-icon>
          <span id="mobileActivePeriodText">Today</span>
        </span>
      </div>
    </div>
  </div>

  <!-- ============ ROW 1: KPI STATS CARDS ============ -->
  <div class="row g-4 mb-4" id="stats-container">

    <div class="col-md-4">
      <div class="rpt-kpi-card">
        <div class="rpt-kpi-glow" style="background:linear-gradient(90deg,#5d87ff,#13deb9);"></div>
        <div class="p-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="rpt-kpi-icon" style="background:rgba(93,135,255,0.1);">
              <iconify-icon icon="solar:wallet-money-bold-duotone" style="color:#5d87ff;font-size:1.55rem;"></iconify-icon>
            </div>
            <span style="background:#e8fdf5;color:#0fb68c;border-radius:50px;padding:3px 12px;font-size:0.72rem;font-weight:700;">Live</span>
          </div>
          <div class="rpt-kpi-label mb-1">Total Revenue</div>
          <div class="rpt-kpi-value" id="stat-revenue">₱0.00</div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="rpt-kpi-card">
        <div class="rpt-kpi-glow" style="background:linear-gradient(90deg,#fa5454,#ffae1f);"></div>
        <div class="p-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="rpt-kpi-icon" style="background:rgba(250,84,84,0.1);">
              <iconify-icon icon="solar:tag-bold-duotone" style="color:#fa5454;font-size:1.55rem;"></iconify-icon>
            </div>
            <span style="background:#fef2f2;color:#e53e3e;border-radius:50px;padding:3px 12px;font-size:0.72rem;font-weight:700;">Deductions</span>
          </div>
          <div class="rpt-kpi-label mb-1">Discounts Given</div>
          <div class="rpt-kpi-value" id="stat-discounts">₱0.00</div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="rpt-kpi-card">
        <div class="rpt-kpi-glow" style="background:linear-gradient(90deg,#13deb9,#5d87ff);"></div>
        <div class="p-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="rpt-kpi-icon" style="background:rgba(19,222,185,0.1);">
              <iconify-icon icon="solar:bill-list-bold-duotone" style="color:#13deb9;font-size:1.55rem;"></iconify-icon>
            </div>
            <span style="background:#e6fbf7;color:#0fb68c;border-radius:50px;padding:3px 12px;font-size:0.72rem;font-weight:700;">Validated</span>
          </div>
          <div class="rpt-kpi-label mb-1">Completed transactions</div>
          <div class="rpt-kpi-value" id="stat-count">0</div>
        </div>
      </div>
    </div>

  </div>

  <!-- ============ ROW 2: FILTERS (DESKTOP INLINE) ============ -->
  <div class="filter-card p-4 mb-4 d-none d-lg-block">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <div class="d-flex align-items-center gap-2">
        <iconify-icon icon="solar:filter-bold-duotone" class="text-primary fs-5"></iconify-icon>
        <h6 class="fw-bold text-dark mb-0" style="font-size:0.95rem;">Filter Analytics</h6>
      </div>
      <span class="text-muted small">Live updates instantly on change</span>
    </div>

    <div class="row g-3 align-items-end">

      <?php if ($is_admin && !empty($branches)): ?>
      <!-- Branch Filter -->
      <div class="col-12 col-sm-6 col-lg-3">
        <label class="filter-label">
          <iconify-icon icon="solar:shop-2-line-duotone"></iconify-icon>
          <span>Branch</span>
        </label>
        <select id="branchFilter" class="form-select form-select-solid">
          <?php if(User::is_superadmin($_SESSION['user']['id'])): ?><option value="all">All Branches</option><?php endif; ?>
          <?php foreach ($branches as $b): ?>
            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
        <input type="hidden" id="branchFilter" value="all">
      <?php endif; ?>

      <!-- Period Filter -->
      <div class="col-12 col-sm-6 col-lg-3">
        <label class="filter-label">
          <iconify-icon icon="solar:calendar-line-duotone"></iconify-icon>
          <span>Period</span>
        </label>
        <select id="datePreset" class="form-select form-select-solid">
          <option value="today" selected>Today</option>
          <option value="yesterday">Yesterday</option>
          <option value="last7">Last 7 Days</option>
          <option value="last30">Last 30 Days</option>
          <option value="this_month">This Month</option>
          <option value="custom">Custom Range…</option>
        </select>
      </div>

      <!-- Start Date -->
      <div class="col-12 col-sm-6 col-lg-2" id="startDateCol">
        <label class="filter-label">
          <iconify-icon icon="solar:calendar-date-bold-duotone"></iconify-icon>
          <span>Date From</span>
        </label>
        <input type="date" id="startDate" class="form-control form-control-solid">
      </div>

      <!-- End Date -->
      <div class="col-12 col-sm-6 col-lg-2" id="endDateCol">
        <label class="filter-label">
          <iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon>
          <span>Date To</span>
        </label>
        <input type="date" id="endDate" class="form-control form-control-solid">
      </div>

      <!-- Reset Filter Button -->
      <div class="col-12 col-sm-6 col-lg-2 d-flex">
        <button type="button" id="btn-reset-filters" class="btn-clear-filter w-100" title="Reset all filters">
          <iconify-icon icon="solar:restart-bold-duotone"></iconify-icon>
          <span>Reset Filters</span>
        </button>
      </div>

    </div>
  </div>

  <!-- ============ ROW 3: ANALYTICS LEDGER & TABLES ============ -->
  <div class="aurora-card mb-4">
    <div class="rpt-tabs-header d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div class="rpt-tabs-bar" id="reportTabs" role="tablist">
        <button class="rpt-tab-btn active" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-pane"
          type="button" role="tab" aria-controls="sales-pane" aria-selected="true">
          <iconify-icon icon="solar:pie-chart-bold-duotone"></iconify-icon>
          <span>Sales</span>
        </button>
        <button class="rpt-tab-btn" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs-pane"
          type="button" role="tab" aria-controls="logs-pane" aria-selected="false">
          <iconify-icon icon="solar:clipboard-list-bold-duotone"></iconify-icon>
          <span>Inventory</span>
        </button>
      </div>
      <div class="d-flex align-items-center gap-2 text-muted small">
        <span class="d-inline-block rounded-circle bg-success" style="width:7px;height:7px;"></span>
        <span>Real-time synced across terminal</span>
      </div>
    </div>

    <div class="tab-content p-4">

      <!-- Tab: Sales -->
      <div class="tab-pane fade show active" id="sales-pane" role="tabpanel">
        <div class="table-responsive">
          <table id="salesTable" class="rpt-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Cashier</th>
                <th>Items Purchased</th>
                <th class="text-end">Gross</th>
                <th class="text-end">Discount</th>
                <th class="text-end">Net Pay</th>
                <th>Method</th>
                <th>Status</th>
                <th class="text-end">Timestamp</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>

      <!-- Tab: Inventory Logs -->
      <div class="tab-pane fade" id="logs-pane" role="tabpanel">
        <div class="table-responsive">
          <table id="logsTable" class="rpt-table">
            <thead>
              <tr>
                <th>Log ID</th>
                <th>Product</th>
                <th>Performed By</th>
                <th>Action</th>
                <th class="text-center">Quantity</th>
                <th>Remarks</th>
                <th class="text-end">Timestamp</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>

    </div>
  </div>

  <!-- ============ MOBILE & SMALL SCREEN FILTER MODAL ============ -->
  <div class="modal fade rpt-filter-modal d-lg-none" id="rptFilterModal" tabindex="-1" aria-labelledby="rptFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:34px;height:34px;background:#eef2ff;color:#5d87ff;">
              <iconify-icon icon="solar:tuning-2-bold-duotone" class="fs-5"></iconify-icon>
            </div>
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0" id="rptFilterModalLabel" style="font-size:0.98rem;">Filter Analytics</h5>
              <span class="text-muted" style="font-size:0.72rem;">Customize branch and date period</span>
            </div>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <?php if ($is_admin && !empty($branches)): ?>
          <div class="mb-3">
            <label class="filter-label" for="modalBranchFilter">
              <iconify-icon icon="solar:shop-2-line-duotone"></iconify-icon>
              <span>Branch</span>
            </label>
            <select id="modalBranchFilter" class="form-select form-select-solid">
              <?php if(User::is_superadmin($_SESSION['user']['id'])): ?><option value="all">All Branches</option><?php endif; ?>
              <?php foreach ($branches as $b): ?>
                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="filter-label">
              <iconify-icon icon="solar:calendar-line-duotone"></iconify-icon>
              <span>Quick Period</span>
            </label>
            <div class="rpt-preset-grid" id="modalPresetPills">
              <button type="button" class="rpt-preset-pill active" data-preset="today">Today</button>
              <button type="button" class="rpt-preset-pill" data-preset="yesterday">Yesterday</button>
              <button type="button" class="rpt-preset-pill" data-preset="last7">Last 7 Days</button>
              <button type="button" class="rpt-preset-pill" data-preset="last30">Last 30 Days</button>
              <button type="button" class="rpt-preset-pill" data-preset="this_month">This Month</button>
              <button type="button" class="rpt-preset-pill" data-preset="custom">Custom</button>
            </div>
          </div>

          <div class="row g-2">
            <div class="col-6">
              <label class="filter-label" for="modalStartDate">
                <iconify-icon icon="solar:calendar-date-bold-duotone"></iconify-icon>
                <span>Date From</span>
              </label>
              <input type="date" id="modalStartDate" class="form-control form-control-solid">
            </div>
            <div class="col-6">
              <label class="filter-label" for="modalEndDate">
                <iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon>
                <span>Date To</span>
              </label>
              <input type="date" id="modalEndDate" class="form-control form-control-solid">
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" id="btnModalResetFilters" class="btn-clear-filter flex-fill">
            <iconify-icon icon="solar:restart-bold-duotone"></iconify-icon>
            <span>Reset</span>
          </button>
          <button type="button" id="btnModalApplyFilters" class="btn btn-primary fw-bold flex-fill rounded-3 py-2 d-inline-flex align-items-center justify-content-center gap-2" style="min-height:42px;">
            <iconify-icon icon="solar:check-read-bold-duotone" class="fs-5"></iconify-icon>
            <span>Apply Filters</span>
          </button>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
  $(document).ready(function () {

    // Tab switch — sync active class & adjust columns
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
      document.querySelectorAll('.rpt-tab-btn').forEach(function (b) { b.classList.remove('active'); });
      e.target.classList.add('active');
      $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    // Print Handler
    window.printInsights = function () {
      var branchId = $('#branchFilter').val() || 'all';
      var start = $('#startDate').val();
      var end = $('#endDate').val();
      var activeTab = document.querySelector('.rpt-tab-btn.active');
      var type = (activeTab && activeTab.id === 'logs-tab') ? 'inventory' : 'sales';
      var url = '?route=admin/reports/print&type=' + type + '&branch_id=' + branchId + '&start_date=' + start + '&end_date=' + end;
      window.open(url, '_blank');
    };

    function escapeReport(value) { return $('<div>').text(value == null ? '' : value).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    var statsRequest;
    // Stats fetch
    function fetchStats() {
      var branchId = $('#branchFilter').val() || 'all';
      var start = $('#startDate').val();
      var end = $('#endDate').val();
      if (statsRequest) statsRequest.abort();
      statsRequest = $.getJSON('ajax/report_action.php', { action: 'get_summary_stats', branch_id: branchId, start_date: start, end_date: end }, function (data) {
        $('#stat-revenue').text('₱' + parseFloat(data.revenue || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }));
        $('#stat-discounts').text('₱' + parseFloat(data.discounts || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }));
        $('#stat-count').text(parseInt(data.count || 0).toLocaleString());
      });
    }

    // Label every server-rendered page of results for the compact card layout.
    function reportCardRow(row, tableId) {
      var headers=document.querySelectorAll('#'+tableId+' thead th');
      Array.from(row.cells).forEach(function(cell,index){
        cell.setAttribute('data-label',headers[index] ? headers[index].textContent.trim() : '');
      });
    }

    // DataTable: Sales
    var salesTable = $('#salesTable').DataTable({
      createdRow: function(row){reportCardRow(row,'salesTable');},
      processing: true,
      serverSide: true,
      autoWidth: false,
      ajax: {
        url: 'ajax/report_action.php?action=get_dt_sales',
        type: 'POST',
        data: function (d) {
          d.branch_id = $('#branchFilter').val() || 'all';
          d.start_date = $('#startDate').val();
          d.end_date = $('#endDate').val();
        }
      },
      columns: [
        {
          data: 'id',
          render: function (d) {
            return '<span class="rpt-id-badge">#' + d.toString().padStart(6, '0') + '</span>';
          }
        },
        {
          data: 'cashier_name',
          render: function (d) {
            return '<span class="text-truncate d-inline-block fw-semibold text-dark" style="max-width:115px;" title="' + escapeReport(d) + '">' + escapeReport(d) + '</span>';
          }
        },
        {
          data: 'products',
          render: function (d) {
            return d ? '<span class="text-truncate d-inline-block text-muted" style="max-width:100%;font-size:0.77rem;" title="' + escapeReport(d) + '">' + escapeReport(d) + '</span>' : '<span class="text-muted fst-italic">—</span>';
          }
        },
        {
          data: 'total_amount',
          className: 'text-end',
          render: function (d) {
            return '₱' + parseFloat(d).toLocaleString(undefined, { minimumFractionDigits: 2 });
          }
        },
        {
          data: 'discount_amount',
          className: 'text-end',
          render: function (d) {
            return '<span style="color:#fa5454;font-weight:600;">₱' + parseFloat(d).toLocaleString(undefined, { minimumFractionDigits: 2 }) + '</span>';
          }
        },
        {
          data: 'final_amount',
          className: 'text-end',
          render: function (d) {
            return '<strong style="color:#5d87ff;font-size:0.88rem;">₱' + parseFloat(d).toLocaleString(undefined, { minimumFractionDigits: 2 }) + '</strong>';
          }
        },
        {
          data: 'payment_method',
          render: function (d) {
            return '<span class="rpt-pay-badge">' + escapeReport(d) + '</span>';
          }
        },
        {
          data: 'status',
          render: function (d) {
            var cls = d === 'Refunded' ? 'warning' : (d === 'Cancelled' ? 'danger' : (d === 'Completed' ? 'success' : 'warning'));
            return '<span class="rpt-pill ' + cls + '">' + escapeReport(d) + '</span>';
          }
        },
        {
          data: 'created_at',
          className: 'text-end',
          render: function (d) {
            var dt = new Date(d);
            var dateStr = dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            var timeStr = dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            return '<div style="font-size:0.75rem;line-height:1.25;"><span class="text-dark fw-semibold">' + dateStr + '</span><br><span class="text-muted" style="font-size:0.68rem;">' + timeStr + '</span></div>';
          }
        }
      ],
      order: [[0, 'desc']],
      pageLength: 10,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      language: {
        search: "_INPUT_", searchPlaceholder: "Search sales…",
        paginate: { previous: '<iconify-icon icon="solar:alt-arrow-left-bold"></iconify-icon>', next: '<iconify-icon icon="solar:alt-arrow-right-bold"></iconify-icon>' }
      },
      drawCallback: function () { $('.dataTables_paginate').addClass('mt-3 d-flex justify-content-end align-items-center gap-1'); }
    });

    // DataTable: Inventory Logs
    var logsTable = $('#logsTable').DataTable({
      createdRow: function(row){reportCardRow(row,'logsTable');},
      processing: true,
      serverSide: true,
      autoWidth: false,
      ajax: {
        url: 'ajax/report_action.php?action=get_dt_inventory_logs',
        type: 'POST',
        data: function (d) {
          d.branch_id = $('#branchFilter').val() || 'all';
          d.start_date = $('#startDate').val();
          d.end_date = $('#endDate').val();
        }
      },
      columns: [
        { data: 'id', render: function (d) { return '<span class="rpt-id-badge">ID-' + escapeReport(d) + '</span>'; } },
        { data: 'product_name', render: function (d) { return '<span style="font-weight:700;color:#2a3547;">' + escapeReport(d) + '</span>'; } },
        { data: 'user_name', className: 'text-muted' },
        {
          data: 'action', render: function (d) {
            var isIn = (d === 'stock_in' || d === 'initial');
            return isIn
              ? '<span class="rpt-pill inflow"><iconify-icon icon="solar:arrow-up-bold"></iconify-icon> Inflow</span>'
              : '<span class="rpt-pill outflow"><iconify-icon icon="solar:arrow-down-bold"></iconify-icon> Outflow</span>';
          }
        },
        {
          data: null, className: 'text-center', render: function (d) {
            var isIn = (d.action === 'stock_in' || d.action === 'initial');
            return '<strong style="color:' + (isIn ? '#13deb9' : '#fa5454') + '">' + (isIn ? '+' : '-') + Math.abs(Number(d.quantity || 0)).toLocaleString(undefined, { maximumFractionDigits: 0 }) + '</strong>';
          }
        },
        { data: 'remarks', className: 'text-muted', render: function (d) { return d ? '<span style="font-size:0.78rem;">' + escapeReport(d) + '</span>' : '<span class="text-muted fst-italic">—</span>'; } },
        {
          data: 'created_at', className: 'text-end', render: function (d) {
            var dt = new Date(d);
            var dateStr = dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            var timeStr = dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            return '<div style="font-size:0.75rem;line-height:1.25;"><span class="text-dark fw-semibold">' + dateStr + '</span><br><span class="text-muted" style="font-size:0.68rem;">' + timeStr + '</span></div>';
          }
        }
      ],
      order: [[0, 'desc']],
      pageLength: 10,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      language: {
        search: "_INPUT_", searchPlaceholder: "Filter logs…",
        paginate: { previous: '<iconify-icon icon="solar:alt-arrow-left-bold"></iconify-icon>', next: '<iconify-icon icon="solar:alt-arrow-right-bold"></iconify-icon>' }
      }
    });

    // Preset date calculator
    function computePresetDates(val) {
      var today = new Date();
      var fmt = function (d) { return d.toISOString().split('T')[0]; };
      var start = '', end = '';
      if (val === 'today') { start = end = fmt(today); }
      else if (val === 'yesterday') { var y = new Date(today); y.setDate(y.getDate() - 1); start = end = fmt(y); }
      else if (val === 'last7') { var l7 = new Date(today); l7.setDate(l7.getDate() - 6); start = fmt(l7); end = fmt(today); }
      else if (val === 'last30') { var l30 = new Date(today); l30.setDate(l30.getDate() - 29); start = fmt(l30); end = fmt(today); }
      else if (val === 'this_month') { start = fmt(new Date(today.getFullYear(), today.getMonth(), 1)); end = fmt(today); }
      return { start: start, end: end };
    }

    function updateMobileFilterSummary() {
      var branchText = 'All Branches';
      var $branchSelect = $('#branchFilter');
      if ($branchSelect.is('select') && $branchSelect.find('option:selected').length) {
        branchText = $branchSelect.find('option:selected').text().trim();
      }
      var presetVal = $('#datePreset').val() || 'today';
      var periodLabels = {
        today: 'Today',
        yesterday: 'Yesterday',
        last7: 'Last 7 Days',
        last30: 'Last 30 Days',
        this_month: 'This Month'
      };
      var periodText = periodLabels[presetVal] || (($('#startDate').val() || '') + ' → ' + ($('#endDate').val() || ''));
      $('#mobileActiveBranchText').text(branchText);
      $('#mobileActivePeriodText').text(periodText);

      var isDefaultBranch = ($branchSelect.prop('selectedIndex') === 0 || !$branchSelect.is('select'));
      var isFiltered = (!isDefaultBranch || presetVal !== 'today');
      $('#mobileFilterActiveDot').toggleClass('d-none', !isFiltered);
    }

    // Preset handler
    function applyDatePreset(val) {
      if (val !== 'custom') {
        var range = computePresetDates(val);
        $('#startDate').val(range.start);
        $('#endDate').val(range.end);
      }
      updateMobileFilterSummary();
      reloadTables();
    }

    function reloadTables() {
      updateMobileFilterSummary();
      fetchStats();
      if (typeof salesTable !== 'undefined') salesTable.ajax.reload();
      if (typeof logsTable !== 'undefined') logsTable.ajax.reload();
    }

    // Filter change listeners
    $('#branchFilter').on('change', function () { reloadTables(); });
    $('#datePreset').on('change', function () { applyDatePreset(this.value); });
    $('#startDate, #endDate').on('change', function () {
      $('#datePreset').val('custom');
      reloadTables();
    });

    // Reset button
    $('#btn-reset-filters').on('click', function () {
      $('#branchFilter').prop('selectedIndex', 0);
      $('#datePreset').val('today');
      applyDatePreset('today');
    });

    // Mobile & Small Screen Filter Modal Sync
    var $rptFilterModal = $('#rptFilterModal');
    function setModalPresetHighlight(presetVal) {
      $('#modalPresetPills .rpt-preset-pill').removeClass('active');
      $('#modalPresetPills .rpt-preset-pill[data-preset="' + presetVal + '"]').addClass('active');
    }

    $rptFilterModal.on('show.bs.modal', function () {
      if ($('#modalBranchFilter').length) {
        $('#modalBranchFilter').val($('#branchFilter').val());
      }
      var currentPreset = $('#datePreset').val() || 'today';
      setModalPresetHighlight(currentPreset);
      $('#modalStartDate').val($('#startDate').val());
      $('#modalEndDate').val($('#endDate').val());
    });

    $('#modalPresetPills').on('click', '.rpt-preset-pill', function () {
      var preset = $(this).data('preset');
      setModalPresetHighlight(preset);
      if (preset !== 'custom') {
        var range = computePresetDates(preset);
        $('#modalStartDate').val(range.start);
        $('#modalEndDate').val(range.end);
      }
    });

    $('#modalStartDate, #modalEndDate').on('change', function () {
      setModalPresetHighlight('custom');
    });

    $('#btnModalApplyFilters').on('click', function () {
      if ($('#modalBranchFilter').length) {
        $('#branchFilter').val($('#modalBranchFilter').val());
      }
      var activePreset = $('#modalPresetPills .rpt-preset-pill.active').data('preset') || 'custom';
      $('#datePreset').val(activePreset);
      $('#startDate').val($('#modalStartDate').val());
      $('#endDate').val($('#modalEndDate').val());
      reloadTables();
      var modalInstance = bootstrap.Modal.getInstance($rptFilterModal[0]);
      if (modalInstance) modalInstance.hide();
    });

    $('#btnModalResetFilters').on('click', function () {
      $('#branchFilter').prop('selectedIndex', 0);
      $('#datePreset').val('today');
      applyDatePreset('today');
      var modalInstance = bootstrap.Modal.getInstance($rptFilterModal[0]);
      if (modalInstance) modalInstance.hide();
    });

    // Init with Today
    applyDatePreset('today');
  });
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
<script defer src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script defer src="<?= url('assets/js/dashboard-motion.js') ?>?v=<?= filemtime(__DIR__.'/../../assets/js/dashboard-motion.js') ?>"></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin.php';
?>