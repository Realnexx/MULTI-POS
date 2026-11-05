<?php
$title = "Dashboard Overview";

$stats = $stats ?? [
    'sales_today' => 0.00,
    'orders_today' => 0,
    'avg_order_value' => 0.00,
    'total_products' => 0,
    'low_stock_count' => 0,
    'total_users' => 0,
    'sales_chart_labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    'sales_chart_data' => [0, 0, 0, 0, 0, 0, 0]
];
$recent_sales = $recent_sales ?? [];
$low_stock = $low_stock ?? [];
$top_selling = $top_selling ?? [];
$all_branches = $all_branches ?? [];
$selected_branch = $selected_branch ?? 'all';

$recent_activities = $recent_activities ?? [];

$current_branch = $selected_branch ?? 'all';
$display_branch = htmlspecialchars($branch_name ?? 'All Branches');
$display_date = empty($_GET['date_range']) ? 'Today' : htmlspecialchars($_GET['date_range']);

$completed_orders = (int)($stats['completed_orders'] ?? $stats['orders_today']);
$pending_orders = (int)($stats['pending_orders'] ?? 0);

$user_first = htmlspecialchars(explode(' ', $_SESSION['user']['name'] ?? 'Admin')[0]);

ob_start();
?>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
    /* ================================================================
   AURORA POS DASHBOARD — ENHANCED UI STYLES
   ================================================================ */

    /* Page Header */
    .dash-page-header {
        margin-top: 0.25rem;
        margin-bottom: 1.5rem;
    }

    .dash-page-title {
        font-size: 1.65rem;
        font-weight: 800;
        color: #2a3547;
        letter-spacing: -0.5px;
        margin-bottom: 4px;
    }

    .dash-page-subtitle {
        font-size: 0.88rem;
        color: #7c8fac;
        margin-bottom: 0;
    }

    .dash-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eef2ff;
        color: #5d87ff;
        border-radius: 50px;
        padding: 5px 14px;
        font-size: 0.78rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    /* Filter Controls (Clean Solid Style, No Glassmorphism) */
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
    }

    .btn-clear-filter:hover {
        background: #e2e8f0;
        color: #2a3547;
    }

    /* Metric KPI Cards (Clean Solid Style) */
    .kpi-card {
        border-radius: 18px;
        border: 1px solid #e8edf5;
        background: #ffffff;
        box-shadow: 0 2px 14px rgba(0, 0, 0, 0.03);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        position: relative;
        overflow: hidden;
    }

    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.08);
    }

    .kpi-glow {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
    }

    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.1);
    }

    .kpi-icon-wrap {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .kpi-value {
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: -1px;
        line-height: 1;
    }

    .kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #7c8fac;
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .kpi-trend {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 50px;
    }

    .kpi-trend.up {
        background: #e8fdf5;
        color: #13deb9;
    }

    .kpi-trend.down {
        background: #fef2f2;
        color: #f87171;
    }

    .kpi-trend.neutral {
        background: #f0f4ff;
        color: #5d87ff;
    }

    /* Main content cards */
    .aurora-card {
        border-radius: 18px;
        border: 1px solid rgba(0, 0, 0, 0.04);
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.05);
        background: #ffffff;
        transition: box-shadow 0.2s ease;
    }

    .aurora-card:hover {
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
    }

    .aurora-card-header {
        padding: 22px 24px 0 24px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .aurora-card-header > div:first-child {
        flex: 1 1 0%;
        min-width: 0;
    }

    .aurora-card-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #2a3547;
        letter-spacing: -0.2px;
        margin-bottom: 2px;
    }

    .aurora-card-subtitle {
        font-size: 0.78rem;
        color: #7c8fac;
    }

    .aurora-card-body {
        padding: 18px 24px 22px 24px;
    }

    /* Timeline widget enhanced */
    .dash-timeline {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .dash-timeline-item {
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr);
        column-gap: 12px;
        align-items: start;
        padding-bottom: 16px;
        position: relative;
    }

    .dash-timeline-item:last-child {
        padding-bottom: 0;
    }

    .dash-timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 16px;
        top: 36px;
        width: 2px;
        bottom: 2px;
        background: #e6ecf5;
        border-radius: 2px;
    }

    .dash-tl-dot {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }

    .dash-tl-dot.success {
        background: #e6fbf7;
        color: #0fb68c;
        border: 1px solid #c5f3e9;
    }

    .dash-tl-dot.warning {
        background: #fff8e6;
        color: #d99000;
        border: 1px solid #fde6b0;
    }

    .dash-tl-dot.danger {
        background: #fef2f2;
        color: #e53e3e;
        border: 1px solid #fbd5d5;
    }

    .dash-tl-dot.primary {
        background: #eef4ff;
        color: #4f7cff;
        border: 1px solid #d8e6ff;
    }

    .dash-tl-content {
        min-width: 0;
        background: #f8fafd;
        border: 1px solid #edf2f8;
        border-radius: 12px;
        padding: 10px 12px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .dash-timeline-item:hover .dash-tl-content {
        background: #f2f6ff;
        border-color: #dce7fa;
    }

    .dash-tl-top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 3px;
    }

    .dash-tl-content h6 {
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .dash-tl-content p {
        font-size: 0.76rem;
        color: #5a6a85;
        margin-bottom: 6px;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .dash-tl-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        padding-top: 5px;
        border-top: 1px dashed #e5ecf4;
    }

    .dash-tl-user {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.71rem;
        font-weight: 600;
        color: #64748b;
    }

    .dash-tl-time {
        font-size: 0.69rem;
        font-weight: 600;
        color: #8c9bae;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    /* Transactions table */
    .dash-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .dash-table thead th {
        font-size: 0.7rem;
        font-weight: 700;
        color: #7c8fac;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        padding: 12px 14px;
        background: #f8fafd;
        border-top: 1px solid #edf2f8;
        border-bottom: 1px solid #edf2f8;
        white-space: nowrap;
    }

    .dash-table thead th:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .dash-table thead th:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .dash-table tbody td {
        padding: 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.83rem;
        vertical-align: middle;
        transition: background-color 0.15s ease;
    }

    .dash-table tbody tr:last-child td {
        border-bottom: none;
    }

    .dash-table tbody tr:hover td {
        background: #f8fbff;
    }

    .ticket-id {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 38px;
        padding: 0 8px;
        border-radius: 11px;
        background: #eef4ff;
        border: 1px solid #dce8ff;
        color: #4f7cff;
        font-weight: 800;
        font-size: 0.75rem;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }

    .payment-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f0f5ff;
        border: 1px solid #e0ebff;
        color: #4a72e8;
        border-radius: 8px;
        padding: 4px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .tx-total-amount {
        font-weight: 800;
        color: #1e293b;
        font-size: 0.92rem;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.2px;
    }

    /* Status badges */
    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-pill.completed {
        background: #e6fbf7;
        color: #0fb68c;
    }

    .status-pill.pending {
        background: #fff8e6;
        color: #c98800;
    }

    .status-pill.cancelled {
        background: #fef2f2;
        color: #e53e3e;
    }

    .status-pill::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        display: inline-block;
    }

    /* Top products rank cards */
    .rank-card {
        display: flex;
        align-items: center;
        gap: 14px;
        background: #f8faff;
        border: 1px solid #edf2fa;
        border-radius: 14px;
        padding: 14px 16px;
        transition: all 0.2s ease;
        min-width: 0;
    }

    .rank-card:hover {
        background: #eef4ff;
        border-color: #dbe6ff;
        transform: translateX(3px);
    }

    .rank-badge {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 0.85rem;
    }

    .rank-badge.gold {
        background: #ffd700;
        color: #7a4800;
    }

    .rank-badge.silver {
        background: #d4d8e2;
        color: #3a3f52;
    }

    .rank-badge.bronze {
        background: #d4845a;
        color: #fff;
    }

    .rank-badge.other {
        background: #eef2ff;
        color: #5d87ff;
    }

    /* Low stock cards */
    .stock-alert-card {
        display: flex;
        align-items: center;
        gap: 14px;
        border-radius: 14px;
        padding: 14px 16px;
        background: #fff9f9;
        border: 1px solid #fde8e8;
        transition: all 0.2s;
        min-width: 0;
    }

    .stock-alert-card:hover {
        background: #fff2f2;
    }

    /* Flatpickr overrides */
    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: #5d87ff !important;
        border-color: #5d87ff !important;
    }

    /* Responsive spacing */
    .row.g-aurora {
        --bs-gutter-x: 20px;
        --bs-gutter-y: 20px;
    }

    /* Filter Modal Trigger & Quick Presets */
    .dash-scope-chip {
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.18s ease;
        user-select: none;
    }

    .dash-scope-chip:hover {
        transform: translateY(-1px);
        border-color: rgba(93, 135, 255, 0.3);
    }

    .btn-filter-modal {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: #f0f5ff;
        border: 1px solid #d5e3ff;
        color: #4169e1;
        border-radius: 50px;
        padding: 6px 14px;
        font-size: 0.78rem;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .btn-filter-modal:hover,
    .btn-filter-modal:focus {
        background: #e1ecff;
        color: #2f56d6;
        border-color: #b8d0ff;
    }

    .btn-filter-modal .filter-active-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #13deb9;
        box-shadow: 0 0 0 2px #ffffff;
    }

    .dash-filter-modal .modal-content {
        border-radius: 20px;
        border: 1px solid #e2eaf3;
        box-shadow: 0 18px 50px rgba(23, 52, 78, 0.16);
        overflow: hidden;
    }

    .dash-filter-modal .modal-header {
        padding: 18px 22px 14px;
        background: #f8fbff;
        border-bottom: 1px solid #e9eff6;
    }

    .dash-filter-modal .modal-body {
        padding: 20px 22px;
    }

    .dash-filter-modal .modal-footer {
        padding: 14px 22px;
        background: #fafcff;
        border-top: 1px solid #e9eff6;
        gap: 8px;
    }

    .dash-preset-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .dash-preset-btn {
        background: #f2f6fc;
        border: 1px solid #dde6f2;
        color: #52657a;
        border-radius: 50px;
        padding: 4px 11px;
        font-size: 0.73rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .dash-preset-btn:hover,
    .dash-preset-btn.active {
        background: #eef4ff;
        border-color: #5d87ff;
        color: #4169e1;
    }

    /* ================================================================
       MOBILE & SMALL SCREEN ENHANCEMENTS + TABLE-TO-CARD REFLOW
       ================================================================ */
    @media (max-width: 991.98px) {
        .dash-page-title {
            font-size: 1.35rem;
        }

        .aurora-card-header {
            padding: 18px 18px 0 18px;
        }

        .aurora-card-body {
            padding: 16px 18px 18px 18px;
        }
    }

    @media (max-width: 767.98px) {
        .row.g-aurora {
            --bs-gutter-x: 12px;
            --bs-gutter-y: 14px;
        }

        /* Compact Page Header on Mobile */
        .dash-page-header {
            padding: 12px 14px;
            background: #ffffff;
            border: 1px solid #e5ecf2;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(41, 75, 96, 0.04);
            margin-top: 0 !important;
            margin-bottom: 12px !important;
            gap: 8px !important;
        }

        .dash-badge-pill,
        .dash-page-subtitle {
            display: none !important;
        }

        .dash-page-header > div:first-child {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 8px;
        }

        .dash-page-title {
            font-size: 1.12rem;
            margin-bottom: 0;
            line-height: 1.25;
        }

        .dash-page-header > div:last-child {
            width: 100%;
            padding-top: 8px;
            border-top: 1px solid #eff3f8;
            gap: 6px !important;
        }

        .dash-page-header .dash-scope-chip {
            font-size: 0.72rem !important;
            padding: 4px 10px !important;
            max-width: 135px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dash-page-header .btn-filter-modal {
            padding: 5px 11px;
            font-size: 0.74rem;
            min-height: 32px;
        }

        .dash-page-header .btn-open-pos {
            margin-left: auto !important;
            padding: 5px 12px !important;
            font-size: 0.75rem !important;
            min-height: 32px;
        }

        /* Hide inline filter card on mobile — handled by modal */
        .filter-card {
            display: none !important;
        }

        /* Bottom-sheet Filter Modal on Mobile */
        .dash-filter-modal {
            padding: 0 !important;
        }

        .dash-filter-modal .modal-dialog {
            position: fixed;
            inset: auto 0 0 0;
            margin: 0 !important;
            width: 100%;
            max-width: none;
            height: auto;
        }

        .dash-filter-modal.fade .modal-dialog {
            transform: translateY(100%);
            transition: transform 0.26s cubic-bezier(0.22, 0.7, 0.25, 1);
        }

        .dash-filter-modal.show .modal-dialog {
            transform: translateY(0);
        }

        .dash-filter-modal .modal-content {
            border-radius: 22px 22px 0 0;
            border: 0;
            max-height: 90dvh;
            box-shadow: 0 -12px 42px rgba(23, 52, 78, 0.18);
        }

        .dash-filter-modal .modal-header {
            position: relative;
            padding: 24px 18px 12px;
        }

        .dash-filter-modal .modal-header::before {
            content: '';
            position: absolute;
            top: 9px;
            left: 50%;
            transform: translateX(-50%);
            width: 38px;
            height: 4px;
            border-radius: 4px;
            background: #cbd5e1;
        }

        .dash-filter-modal .modal-body {
            padding: 16px 18px;
            overflow-y: auto;
        }

        .dash-filter-modal .modal-footer {
            padding: 12px 18px calc(12px + env(safe-area-inset-bottom, 0px));
        }

        .dash-filter-modal .form-select-solid,
        .dash-filter-modal .form-control-solid,
        .dash-filter-modal .modal-footer .btn,
        .dash-filter-modal .modal-footer .btn-clear-filter {
            min-height: 44px;
        }

        /* Recent Transactions: Table -> Card Layout */
        .dash-tx-table-wrap {
            overflow: visible !important;
        }

        .dash-table,
        .dash-table tbody {
            display: block;
            width: 100%;
        }

        .dash-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            clip-path: inset(50%);
            white-space: nowrap;
            border: 0;
        }

        .dash-table tbody {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .dash-table tbody tr.dash-tx-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-areas:
                "ticket status"
                "cashier payment"
                "total total";
            gap: 12px;
            padding: 15px 16px;
            background: linear-gradient(145deg, #ffffff 60%, #f9fbff 100%);
            border: 1px solid #e2eaf3;
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(23, 52, 78, 0.04);
            align-items: center;
        }

        .dash-table tbody tr.dash-tx-row td,
        .dash-table tbody tr.dash-tx-row:hover td {
            display: block;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            text-align: left !important;
            min-width: 0;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Ticket"] {
            grid-area: ticket;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Status"] {
            grid-area: status;
            justify-self: end;
            align-self: start;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Cashier & Branch"] {
            grid-area: cashier;
            padding-top: 10px !important;
            border-top: 1px dashed #e6edf5 !important;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Payment"] {
            grid-area: payment;
            justify-self: end;
            text-align: right !important;
            padding-top: 10px !important;
            border-top: 1px dashed #e6edf5 !important;
            width: 100%;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Cashier & Branch"]::before,
        .dash-table tbody tr.dash-tx-row td[data-label="Payment"]::before {
            content: attr(data-label);
            display: block;
            font-size: 0.66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #8c9bae;
            margin-bottom: 4px;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Total"] {
            grid-area: total;
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px !important;
            background: #f3f7ff !important;
            border: 1px solid #e1ebff !important;
            border-radius: 11px;
            margin-top: 2px;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Total"]::before {
            content: attr(data-label);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #5a6a85;
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Total"] .tx-total-amount {
            color: #4169e1;
            font-size: 1rem;
        }

        .dash-table tbody tr.dash-empty-row,
        .dash-table tbody tr.dash-empty-row td {
            display: block;
            width: 100%;
            text-align: center !important;
        }

        .dash-table tbody tr.dash-empty-row td {
            border: 1px dashed #dce5f0 !important;
            border-radius: 14px;
            background: #fafcff !important;
        }

        /* Compact KPI Cards on Mobile 2-Column Grid */
        .kpi-card .card-body {
            padding: 14px !important;
        }

        .kpi-icon-wrap {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            font-size: 1.15rem;
        }

        .kpi-value {
            font-size: clamp(1.15rem, 4.5vw, 1.5rem);
            overflow-wrap: anywhere;
        }

        .kpi-label {
            font-size: 0.68rem;
            letter-spacing: 0.3px;
        }

        .kpi-trend {
            font-size: 0.68rem;
            padding: 2px 8px;
        }

        /* Timeline & Rank Card Responsive Refinements */
        .dash-timeline-item {
            grid-template-columns: 32px minmax(0, 1fr);
            column-gap: 10px;
            padding-bottom: 12px;
        }

        .dash-timeline-item:not(:last-child)::before {
            left: 15px;
            top: 34px;
        }

        .dash-tl-dot {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            font-size: 0.95rem;
        }

        .dash-tl-content {
            padding: 9px 11px;
        }

        .stock-alert-card,
        .rank-card {
            padding: 12px 14px;
            gap: 10px;
        }

        .stock-alert-card .flex-fill,
        .rank-card .flex-fill {
            min-width: 0;
            overflow-wrap: anywhere;
        }
    }

    @media (max-width: 400px) {
        .dash-table tbody tr.dash-tx-row {
            grid-template-columns: 1fr;
            grid-template-areas:
                "ticket"
                "status"
                "cashier"
                "payment"
                "total";
        }

        .dash-table tbody tr.dash-tx-row td[data-label="Status"],
        .dash-table tbody tr.dash-tx-row td[data-label="Payment"] {
            justify-self: start;
            text-align: left !important;
        }
    }
</style>


<div class="dash-wrapper pb-2">

    <?php $has_active_filters = !empty($_GET['date_range']) || ($current_branch !== 'all' && !empty($all_branches)); ?>
    <!-- ============ CLEAN PAGE HEADER (No Glassmorphism) ============ -->
    <div
        class="dash-page-header d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="dash-badge-pill">
                <iconify-icon icon="solar:shop-2-bold"></iconify-icon>
                <span>Store Overview &middot; Real-Time Snapshot</span>
            </div>
            <h2 class="dash-page-title">Good
                <?= (date('H') < 12) ? 'Morning' : ((date('H') < 17) ? 'Afternoon' : 'Evening') ?>, <?= $user_first ?>
            </h2>
            <p class="dash-page-subtitle">Here's your store's performance snapshot and operations summary for today.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span
                class="badge bg-light-primary text-primary fw-semibold px-3 py-2 rounded-pill fs-2 d-inline-flex align-items-center gap-1 dash-scope-chip"
                role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#dashboardFilterModal"
                title="Tap to filter branch or date">
                <iconify-icon icon="solar:shop-2-bold" class="fs-4"></iconify-icon>
                <span><?= $display_branch ?></span>
            </span>
            <span
                class="badge bg-light-info text-info fw-semibold px-3 py-2 rounded-pill fs-2 d-inline-flex align-items-center gap-1 dash-scope-chip"
                role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#dashboardFilterModal"
                title="Tap to filter date range">
                <iconify-icon icon="solar:calendar-line-duotone" class="fs-4"></iconify-icon>
                <span><?= $display_date ?></span>
            </span>
            <button type="button" class="btn-filter-modal d-inline-flex d-md-none"
                data-bs-toggle="modal" data-bs-target="#dashboardFilterModal"
                aria-label="Open dashboard filters">
                <iconify-icon icon="solar:filter-bold-duotone" class="fs-4"></iconify-icon>
                <span>Filter</span>
                <?php if ($has_active_filters): ?>
                    <span class="filter-active-dot" aria-hidden="true"></span>
                <?php endif; ?>
            </button>
            <?php if ($has_active_filters): ?>
                <a href="<?= url('?route=dashboard') ?>"
                    class="btn btn-sm btn-light text-secondary rounded-pill px-2 py-1 d-inline-flex d-md-none align-items-center gap-1"
                    style="font-size:0.72rem;font-weight:700;border:1px solid #dfe5ef;"
                    title="Reset filters">
                    <iconify-icon icon="solar:restart-bold-duotone"></iconify-icon>
                </a>
            <?php endif; ?>
            <?php if (User::has_permission($_SESSION['user']['id'] ?? 0, 'access_pos')): ?>
                <a href="<?= url('?route=pos') ?>"
                    class="btn btn-primary rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm ms-md-2 btn-open-pos"
                    title="Launch POS Terminal">
                    <iconify-icon icon="solar:calculator-minimalistic-line-duotone" class="fs-5"></iconify-icon>
                    <span>Open POS</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============ FILTER CONTROLS (Desktop Inline) ============ -->
    <div class="filter-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
                <iconify-icon icon="solar:filter-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <h6 class="mb-0 fw-bold text-dark">Filter Dashboard</h6>
            </div>
            <span class="text-muted small">Live analytics update on apply</span>
        </div>

        <form method="GET" action="<?= url('?route=dashboard') ?>" id="dashboard-filter-form">
            <input type="hidden" name="route" value="dashboard">
            <div class="row g-3 align-items-end">
                <?php if (!empty($all_branches)): ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <label class="filter-label">
                            <iconify-icon icon="solar:shop-2-line-duotone"></iconify-icon>
                            <span>Branch</span>
                        </label>
                        <select name="branch" id="branch-select" class="form-select form-select-solid"
                            onchange="this.form.submit()">
                            <?php if(User::is_superadmin($_SESSION['user']['id'])): ?><option value="all" <?= ($current_branch === 'all') ? 'selected' : '' ?>>All Branches</option><?php endif; ?>
                            <?php foreach ($all_branches as $b): ?>
                                <option value="<?= (int)$b['id'] ?>" <?= ((string)$current_branch === (string)$b['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="branch" value="<?= htmlspecialchars($selected_branch) ?>">
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-lg-5">
                    <label class="filter-label">
                        <iconify-icon icon="solar:calendar-line-duotone"></iconify-icon>
                        <span>Date Range</span>
                    </label>
                    <input type="text" name="date_range" id="date-range-picker" class="form-control form-control-solid"
                        placeholder="Select date period (e.g. Sep 1 to Sep 7)..."
                        value="<?= htmlspecialchars($_GET['date_range'] ?? '') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
                    <button type="submit"
                        class="btn btn-primary rounded-pill px-3 py-2 fw-semibold w-100 d-flex align-items-center justify-content-center gap-1 shadow-sm">
                        <iconify-icon icon="solar:check-read-linear" class="fs-4"></iconify-icon>
                        <span>Apply</span>
                    </button>
                    <?php if ($has_active_filters): ?>
                        <a href="<?= url('?route=dashboard') ?>"
                            class="btn-clear-filter px-3 py-2 w-100 d-flex align-items-center justify-content-center gap-1 text-decoration-none"
                            title="Reset all filters">
                            <iconify-icon icon="solar:restart-bold-duotone"></iconify-icon>
                            <span>Reset</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- ============ FILTER DASHBOARD MODAL (Mobile Bottom-Sheet & Quick Filter Dialog) ============ -->
    <div class="modal fade dash-filter-modal" id="dashboardFilterModal" tabindex="-1" aria-labelledby="dashboardFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="GET" action="<?= url('?route=dashboard') ?>" id="dashboard-modal-filter-form">
                    <input type="hidden" name="route" value="dashboard">
                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-2">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-3"
                                style="width:36px;height:36px;background:#eef4ff;color:#4169e1;">
                                <iconify-icon icon="solar:filter-bold-duotone" class="fs-5"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="modal-title fw-bold text-dark mb-0" id="dashboardFilterModalLabel">Filter Dashboard</h6>
                                <div class="text-muted" style="font-size:0.74rem;">Scope metrics by branch &amp; date range</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-column gap-3">
                            <?php if (!empty($all_branches)): ?>
                                <div>
                                    <label class="filter-label" for="modal-branch-select">
                                        <iconify-icon icon="solar:shop-2-line-duotone"></iconify-icon>
                                        <span>Branch</span>
                                    </label>
                                    <select name="branch" id="modal-branch-select" class="form-select form-select-solid">
                                        <?php if(User::is_superadmin($_SESSION['user']['id'])): ?>
                                            <option value="all" <?= ($current_branch === 'all') ? 'selected' : '' ?>>All Branches</option>
                                        <?php endif; ?>
                                        <?php foreach ($all_branches as $b): ?>
                                            <option value="<?= (int)$b['id'] ?>" <?= ((string)$current_branch === (string)$b['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($b['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="branch" value="<?= htmlspecialchars($selected_branch) ?>">
                            <?php endif; ?>

                            <div>
                                <label class="filter-label" for="modal-date-range-picker">
                                    <iconify-icon icon="solar:calendar-line-duotone"></iconify-icon>
                                    <span>Date Range</span>
                                </label>
                                <input type="text" name="date_range" id="modal-date-range-picker"
                                    class="form-control form-control-solid"
                                    placeholder="Select date period (e.g. Sep 1 to Sep 7)..."
                                    value="<?= htmlspecialchars($_GET['date_range'] ?? '') ?>" readonly>
                                <div class="dash-preset-pills" aria-label="Quick date presets">
                                    <button type="button" class="dash-preset-btn" data-preset="today">Today</button>
                                    <button type="button" class="dash-preset-btn" data-preset="7d">Last 7 Days</button>
                                    <button type="button" class="dash-preset-btn" data-preset="month">This Month</button>
                                    <button type="button" class="dash-preset-btn" data-preset="30d">Last 30 Days</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <?php if ($has_active_filters): ?>
                            <a href="<?= url('?route=dashboard') ?>"
                                class="btn-clear-filter px-3 py-2 flex-fill d-flex align-items-center justify-content-center gap-1 text-decoration-none">
                                <iconify-icon icon="solar:restart-bold-duotone"></iconify-icon>
                                <span>Reset</span>
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn-clear-filter px-3 py-2 flex-fill" data-bs-dismiss="modal">
                                Cancel
                            </button>
                        <?php endif; ?>
                        <button type="submit"
                            class="btn btn-primary rounded-pill px-4 py-2 fw-semibold flex-fill d-flex align-items-center justify-content-center gap-1 shadow-sm">
                            <iconify-icon icon="solar:check-read-linear" class="fs-4"></iconify-icon>
                            <span>Apply Filters</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php $operations_section='summary';require __DIR__.'/../partials/dashboard_operations.php'; ?>
    <?php $operations_section='attention';require __DIR__.'/../partials/dashboard_operations.php'; ?>
    <!-- ============ TOP PRODUCTS + LOW STOCK ============ -->
    <div class="row g-aurora mb-2">

        <!-- Low Stock Alerts -->
        <div class="col-lg-6">
            <div class="aurora-card h-100">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">⚠️ Low Stock Alerts</div>
                        <div class="aurora-card-subtitle">Items below reorder threshold</div>
                    </div>
                    <span class="kpi-trend <?= count($low_stock) > 0 ? 'down' : 'up' ?>">
                        <?= count($low_stock) ?> Alert<?= count($low_stock) !== 1 ? 's' : '' ?>
                    </span>
                </div>
                <div class="aurora-card-body">
                    <?php if (empty($low_stock)): ?>
                        <div class="text-center py-5" style="font-size:0.82rem;color:#9eaac7;">
                            <iconify-icon icon="solar:shield-check-bold-duotone"
                                style="font-size:2.5rem;display:block;margin-bottom:10px;color:#13deb9;"></iconify-icon>
                            All products have sufficient stock!
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column" style="gap:10px;">
                            <?php foreach (array_slice($low_stock, 0, 4) as $item): ?>
                                <div class="stock-alert-card">
                                    <div
                                        style="width:38px;height:38px;background:rgba(250,84,84,0.12);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <iconify-icon icon="solar:danger-bold-duotone"
                                            style="color:#fa5454;font-size:1.2rem;"></iconify-icon>
                                    </div>
                                    <div class="flex-fill">
                                        <div style="font-weight:700;font-size:0.85rem;color:#2a3547;">
                                            <?= htmlspecialchars($item['name']) ?>
                                        </div>
                                        <div style="font-size:0.74rem;color:#fa5454;font-weight:600;">
                                            <?= (int) $item['stock'] ?> left &middot; min
                                            <?= (int) ($item['low_stock_threshold'] ?? 10) ?>
                                        </div>
                                    </div>
                                    <?php if(User::has_permission($_SESSION['user']['id'],'view_product')): ?><a href="<?= url('?route=inventory/products') ?>" class="btn btn-sm rounded-pill px-3"
                                        style="background:#fa545415;color:#fa5454;font-size:0.75rem;font-weight:700;border:none;">
                                        Restock
                                    </a><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Top Selling Products -->
        <div class="col-lg-6">
            <div class="aurora-card h-100">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">🏆 Top Selling Items</div>
                        <div class="aurora-card-subtitle">Ranked by sales volume this period</div>
                    </div>
                    <?php if(User::has_permission($_SESSION['user']['id'],'view_product')): ?><a href="<?= url('?route=inventory/products') ?>"
                        class="text-primary fw-semibold text-decoration-none" style="font-size:0.8rem;">Manage</a><?php endif; ?>
                </div>
                <div class="aurora-card-body">
                    <?php if (empty($top_selling)): ?>
                        <div class="text-center py-4 text-muted" style="font-size:0.82rem;">No product sales recorded yet.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column" style="gap:10px;">
                            <?php foreach ($top_selling as $idx => $prod):
                                $badges = ['gold', 'silver', 'bronze'];
                                $badge = $badges[$idx] ?? 'other';
                                $rank_labels = ['🥇', '🥈', '🥉'];
                                ?>
                                <div class="rank-card">
                                    <div class="rank-badge <?= $badge ?>"><?= $rank_labels[$idx] ?? ($idx + 1) ?></div>
                                    <div class="flex-fill">
                                        <div style="font-weight:700;font-size:0.85rem;color:#2a3547;">
                                            <?= htmlspecialchars($prod['name']) ?>
                                        </div>
                                        <div style="font-size:0.74rem;color:#9eaac7;"><?= (int) ($prod['total_qty'] ?? 0) ?>
                                            orders completed</div>
                                    </div>
                                    <div class="text-end">
                                        <div style="font-weight:800;font-size:0.9rem;color:#13deb9;">
                                            ₱<?= number_format($prod['total_revenue'] ?? 0, 2) ?></div>
                                        <div style="font-size:0.7rem;color:#b0b7c3;">revenue</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>


    </div>
    <!-- ============ CHART ROW ============ -->
    <div class="row g-aurora mb-4">

        <!-- Sales Trend Chart (8 cols) -->
        <div class="col-lg-8">
            <div class="aurora-card h-100">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">Sales &amp; Revenue Trends</div>
                        <div class="aurora-card-subtitle">Daily gross revenue — last 7 operational dates</div>
                    </div>
                    <div class="dropdown">
                        <button data-bs-toggle="dropdown"
                            class="btn btn-sm btn-light rounded-circle p-2 border-0 shadow-none"
                            style="width:32px;height:32px;">
                            <i class="ti ti-dots-vertical" style="font-size:0.9rem;"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3"
                            style="font-size:0.83rem;">
                            <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="location.reload()"><i
                                        class="ti ti-refresh me-2"></i>Refresh</a></li>
                            <li><?php if(User::has_permission($_SESSION['user']['id'],'view_reports')): ?><a class="dropdown-item py-2" href="<?= url('?route=admin/reports') ?>"><i
                                        class="ti ti-chart-bar me-2"></i>Full Reports</a><?php endif; ?></li>
                        </ul>
                    </div>
                </div>
                <div class="aurora-card-body pt-2">
                    <div id="sales-trend-chart" style="min-height:300px;"></div>
                </div>
            </div>
        </div>

        <!-- Right stack (4 cols) -->
        <div class="col-lg-4 d-flex flex-column gap-aurora" style="gap:20px;">

            <!-- Order Status Donut -->
            <div class="aurora-card flex-fill">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">Order Status</div>
                        <div class="aurora-card-subtitle">Today's order breakdown</div>
                    </div>
                </div>
                <div class="aurora-card-body pt-2">
                    <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                        <div id="order-donut-chart" style="min-width:130px;"></div>
                        <div class="d-flex flex-column gap-2 flex-fill" style="font-size:0.8rem;min-width:140px;">
                            <div class="d-flex align-items-center gap-2">
                                <span
                                    style="width:10px;height:10px;background:#13deb9;border-radius:50%;display:inline-block;flex-shrink:0;"></span>
                                <span class="text-muted">Completed</span>
                                <strong class="ms-auto"><?= $completed_orders ?></strong>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span
                                    style="width:10px;height:10px;background:#ffae1f;border-radius:50%;display:inline-block;flex-shrink:0;"></span>
                                <span class="text-muted">Pending</span>
                                <strong class="ms-auto"><?= $pending_orders ?></strong>
                            </div>
                            <div class="d-flex align-items-center gap-2 pt-1 border-top mt-1">
                                <span
                                    style="width:10px;height:10px;background:#5d87ff;border-radius:50%;display:inline-block;flex-shrink:0;"></span>
                                <span class="text-muted fw-semibold">Total</span>
                                <strong class="ms-auto text-primary"><?= $stats['orders_today'] ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Sparkline -->
            <div class="aurora-card flex-fill">
                <div class="aurora-card-header pb-0">
                    <div>
                        <div class="aurora-card-title">Revenue Trend</div>
                        <div class="aurora-card-subtitle">7-day rolling sparkline</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-800 text-primary" style="font-size:1.1rem;font-weight:800;">
                            ₱<?= number_format($stats['sales_today']) ?></div>
                        <div style="font-size:0.72rem;color:#9eaac7;">Today</div>
                    </div>
                </div>
                <div id="revenue-sparkline-chart" style="margin:0 -4px;"></div>
            </div>

        </div>
    </div>

    <?php $operations_section='comparisons';require __DIR__.'/../partials/dashboard_operations.php'; ?>
    <!-- ============ ACTIVITY + TRANSACTIONS ============ -->
    <div class="row g-aurora mb-4">

        <!-- Activity Timeline -->
        <div class="col-lg-4">
            <div class="aurora-card h-100">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">System Activity</div>
                        <div class="aurora-card-subtitle">Recent actions &amp; events · Philippine time (UTC+8)</div>
                    </div>
                    <?php if(User::has_permission($_SESSION['user']['id'],'view_activity_logs')): ?><a href="<?= url('?route=admin/activity_logs') ?>"
                        class="btn btn-sm btn-light-primary text-primary rounded-pill px-3 flex-shrink-0 text-decoration-none"
                        style="font-size:0.76rem;font-weight:700;">View All</a><?php endif; ?>
                </div>
                <div class="aurora-card-body">
                    <div>
                        <ul class="dash-timeline">
                            <?php if (empty($recent_activities)): ?>
                                <li class="text-center py-4 text-muted" style="font-size:0.82rem;">
                                    <iconify-icon icon="solar:bell-sleep-line-duotone"
                                        style="font-size:2rem;display:block;margin-bottom:8px;color:#b0b7c3;"></iconify-icon>
                                    No recent activity yet.
                                </li>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $act):
                                    $act_action = strtolower($act['action'] ?? '');
                                    if (stripos($act_action, 'delete') !== false || stripos($act_action, 'cancel') !== false)
                                        $dot = 'danger';
                                    elseif (stripos($act_action, 'update') !== false || stripos($act_action, 'edit') !== false || stripos($act_action, 'save') !== false || stripos($act_action, 'close') !== false)
                                        $dot = 'warning';
                                    elseif (stripos($act_action, 'create') !== false || stripos($act_action, 'sale') !== false || stripos($act_action, 'checkout') !== false || stripos($act_action, 'add') !== false || stripos($act_action, 'complete') !== false || stripos($act_action, 'open') !== false)
                                        $dot = 'success';
                                    else
                                        $dot = 'primary';
                                    $icon_map = ['success' => 'solar:check-circle-bold-duotone', 'danger' => 'solar:trash-bin-trash-bold-duotone', 'warning' => 'solar:pen-new-square-bold-duotone', 'primary' => 'solar:info-circle-bold-duotone'];
                                    $ts = strtotime($act['created_at']);
                                    ?>
                                    <li class="dash-timeline-item">
                                        <div class="dash-tl-dot <?= $dot ?>">
                                            <iconify-icon icon="<?= $icon_map[$dot] ?>"></iconify-icon>
                                        </div>
                                        <div class="dash-tl-content">
                                            <div class="dash-tl-top">
                                                <h6><?= htmlspecialchars(ucfirst($act['action'])) ?></h6>
                                            </div>
                                            <p><?= htmlspecialchars(mb_strimwidth($act['description'] ?? 'Activity logged', 0, 68, '…')) ?></p>
                                            <div class="dash-tl-meta">
                                                <span class="dash-tl-user">
                                                    <iconify-icon icon="solar:user-rounded-line-duotone"></iconify-icon>
                                                    <span>by <?= htmlspecialchars($act['user_name'] ?? 'System') ?></span>
                                                </span>
                                                <span class="dash-tl-time"><?= date('M d, Y · h:i:s A', $ts) ?> PHT</span>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="col-lg-8">
            <div class="aurora-card h-100">
                <div class="aurora-card-header">
                    <div>
                        <div class="aurora-card-title">Recent Transactions</div>
                        <div class="aurora-card-subtitle">Latest processed sales tickets for the selected branch</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?php if(User::has_permission($_SESSION['user']['id'],'access_pos')): ?><a href="<?= url('?route=pos/history') ?>"
                            class="btn btn-sm btn-light-primary text-primary rounded-pill px-3"
                            style="font-size:0.78rem;font-weight:600;">
                            <i class="ti ti-history me-1"></i>Full History
                        </a><?php endif; ?>
                    </div>
                </div>
                <div class="aurora-card-body pt-2">
                    <div class="table-responsive dash-tx-table-wrap">
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>Ticket</th>
                                    <th>Cashier &amp; Branch</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_sales)): ?>
                                    <tr class="dash-empty-row">
                                        <td colspan="5" class="text-center py-5" style="font-size:0.82rem;color:#9eaac7;">No
                                            transactions recorded for this period.</td>
                                    </tr>
                                <?php else:
                                    foreach (array_slice($recent_sales, 0, 7) as $s):
                                        $stat = strtolower($s['status'] ?? 'completed');
                                        if ($stat === 'completed') {
                                            $pill_class = 'completed';
                                        } elseif ($stat === 'cancelled' || $stat === 'refunded') {
                                            $pill_class = 'cancelled';
                                        } else {
                                            $pill_class = 'pending';
                                        }
                                        ?>
                                        <tr class="dash-tx-row">
                                            <td data-label="Ticket">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="ticket-id">#<?= substr((string) $s['id'], -3) ?></div>
                                                    <div>
                                                        <div style="font-weight:700;color:#2a3547;font-size:0.82rem;">Order
                                                            #<?= $s['id'] ?></div>
                                                        <div style="font-size:0.72rem;color:#9eaac7;">
                                                            <?= date('M d, h:i A', strtotime($s['created_at'])) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Cashier &amp; Branch">
                                                <div style="font-weight:600;font-size:0.82rem;color:#2a3547;">
                                                    <?= htmlspecialchars($s['cashier_name'] ?? 'Staff') ?>
                                                </div>
                                                <div style="font-size:0.72rem;color:#9eaac7;">
                                                    <?= htmlspecialchars($s['branch_name'] ?? 'Main') ?>
                                                </div>
                                            </td>
                                            <td data-label="Payment">
                                                <span class="payment-badge">
                                                    <?= htmlspecialchars($s['payment_method'] ?? 'Cash') ?>
                                                </span>
                                            </td>
                                            <td data-label="Status"><span
                                                    class="status-pill <?= $pill_class ?>"><?= ucfirst($s['status'] ?? 'Completed') ?></span>
                                            </td>
                                            <td data-label="Total" class="text-end">
                                                <div class="tx-total-amount">
                                                    ₱<?= number_format($s['final_amount'], 2) ?></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="dashboard-context-heading"><h3>Workspace overview</h3><p>Product and team totals alongside today’s transaction snapshot.</p></div>
    <!-- ============ KPI CARDS ROW ============ -->
    <div class="row g-aurora mb-4">

        <!-- Revenue Today -->
        <div class="col-6 col-lg-3">
            <div class="kpi-card card p-0">
                <div class="kpi-glow" style="background:#5d87ff;"></div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="kpi-icon-wrap" style="background:rgba(93,135,255,0.12);">
                            <iconify-icon icon="solar:wallet-money-bold-duotone"
                                style="color:#5d87ff;font-size:1.5rem;"></iconify-icon>
                        </div>
                        <span class="kpi-trend neutral"><i class="ti ti-trending-up"></i> <?= $display_date ?></span>
                    </div>
                    <div class="kpi-value text-dark mb-1">₱<?= number_format($stats['sales_today'], 2) ?></div>
                    <div class="kpi-label">Selected-period sales</div>
                    <div class="mt-2 pt-2 border-top" style="font-size:0.75rem;color:#9eaac7;">
                        Avg <strong class="text-dark">₱<?= number_format($stats['avg_order_value'], 2) ?></strong> /
                        ticket
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders Today -->
        <div class="col-6 col-lg-3">
            <div class="kpi-card card p-0">
                <div class="kpi-glow" style="background:#13deb9;"></div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="kpi-icon-wrap" style="background:rgba(19,222,185,0.12);">
                            <iconify-icon icon="solar:bag-5-bold-duotone"
                                style="color:#13deb9;font-size:1.5rem;"></iconify-icon>
                        </div>
                        <span class="kpi-trend up"><i class="ti ti-check"></i> Done</span>
                    </div>
                    <div class="kpi-value text-dark mb-1"><?= number_format($stats['orders_today']) ?></div>
                    <div class="kpi-label">Selected-period transactions</div>
                    <div class="mt-2 pt-2 border-top" style="font-size:0.75rem;color:#9eaac7;">
                        <span class="text-success fw-bold"><?= $completed_orders ?></span> completed &middot; <span
                            class="text-warning fw-bold"><?= $pending_orders ?></span> pending
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Products -->
        <div class="col-6 col-lg-3">
            <div class="kpi-card card p-0">
                <div class="kpi-glow" style="background:#ffae1f;"></div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="kpi-icon-wrap" style="background:rgba(255,174,31,0.12);">
                            <iconify-icon icon="solar:box-bold-duotone"
                                style="color:#ffae1f;font-size:1.5rem;"></iconify-icon>
                        </div>
                        <span class="kpi-trend neutral"><i class="ti ti-package"></i> SKUs</span>
                    </div>
                    <div class="kpi-value text-dark mb-1"><?= number_format($stats['total_products'] ?? 0) ?></div>
                    <div class="kpi-label">Active Products</div>
                    <div class="mt-2 pt-2 border-top" style="font-size:0.75rem;color:#9eaac7;">
                        <span
                            class="text-danger fw-bold"><?= (int) ($stats['low_stock_count'] ?? count($low_stock)) ?></span>
                        below reorder point
                    </div>
                </div>
            </div>
        </div>

        <!-- Team Members -->
        <div class="col-6 col-lg-3">
            <div class="kpi-card card p-0">
                <div class="kpi-glow" style="background:#fa5454;"></div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="kpi-icon-wrap" style="background:rgba(250,84,84,0.10);">
                            <iconify-icon icon="solar:users-group-rounded-bold-duotone"
                                style="color:#fa5454;font-size:1.5rem;"></iconify-icon>
                        </div>
                        <span class="kpi-trend neutral"><i class="ti ti-users"></i> Staff</span>
                    </div>
                    <div class="kpi-value text-dark mb-1"><?= number_format($stats['total_users'] ?? 0) ?></div>
                    <div class="kpi-label">Team Members</div>
                    <div class="mt-2 pt-2 border-top" style="font-size:0.75rem;color:#9eaac7;">
                        Across <strong class="text-dark"><?= count($all_branches) ?: 1 ?></strong>
                        branch<?= count($all_branches) !== 1 ? 'es' : '' ?>
                    </div>
                </div>
            </div>
        </div>

    </div>


</div>

<!-- ============ APEXCHARTS INIT ============ -->
<script>
    $(function () {
        const chartLabels = <?= json_encode($stats['sales_chart_labels'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']) ?>;
        const chartData = <?= json_encode($stats['sales_chart_data'] ?? [0, 0, 0, 0, 0, 0, 0]) ?>;

        // 1. Sales Trend – Bar Chart
        new ApexCharts(document.querySelector('#sales-trend-chart'), {
            series: [{ name: 'Revenue (₱)', data: chartData }],
            chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: "'Plus Jakarta Sans', sans-serif" },
            colors: ['#5d87ff'],
            plotOptions: { bar: { columnWidth: '44%', borderRadius: 7, endingShape: 'rounded' } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f0f3fa', strokeDashArray: 4, padding: { left: 4, right: 4 } },
            xaxis: {
                categories: chartLabels,
                axisBorder: { show: false }, axisTicks: { show: false },
                labels: { style: { colors: '#9eaac7', fontSize: '12px', fontFamily: 'inherit' } }
            },
            yaxis: {
                labels: {
                    style: { colors: '#9eaac7', fontSize: '12px', fontFamily: 'inherit' },
                    formatter: v => '₱' + Number(v).toLocaleString()
                }
            },
            tooltip: { theme: 'dark', y: { formatter: v => '₱' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2 }) } }
        }).render();

        // 2. Order Status – Donut
        const comp = <?= (int) $completed_orders ?>;
        const pend = <?= (int) $pending_orders ?>;
        const total = comp + pend;
        new ApexCharts(document.querySelector('#order-donut-chart'), {
            series: total > 0 ? [comp, pend] : [1],
            labels: total > 0 ? ['Completed', 'Pending'] : ['No Data'],
            chart: { type: 'donut', height: 140, fontFamily: "'Plus Jakarta Sans', sans-serif" },
            colors: total > 0 ? ['#13deb9', '#ffae1f'] : ['#e5eaef'],
            plotOptions: { pie: { donut: { size: '72%', labels: { show: false } } } },
            dataLabels: { enabled: false },
            legend: { show: false },
            stroke: { show: false },
            tooltip: { theme: 'dark' }
        }).render();

        // 3. Revenue – Sparkline Area
        new ApexCharts(document.querySelector('#revenue-sparkline-chart'), {
            series: [{ name: 'Revenue', data: chartData.length ? chartData : [0, 0, 0, 0, 0, 0, 0] }],
            chart: { type: 'area', height: 80, sparkline: { enabled: true }, fontFamily: "'Plus Jakarta Sans', sans-serif" },
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
                colors: ['#5d87ff'], type: 'solid',
                opacity: 0.15
            },
            colors: ['#5d87ff'],
            tooltip: { theme: 'dark', x: { show: false }, y: { formatter: v => '₱' + Number(v).toLocaleString() } }
        }).render();

        // 4. Flatpickr date range (Desktop inline + Modal)
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#date-range-picker', {
                mode: 'range',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'M j, Y',
                onClose: function (dates, str) {
                    if (str) document.getElementById('dashboard-filter-form').submit();
                }
            });

            const modalPicker = flatpickr('#modal-date-range-picker', {
                mode: 'range',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'M j, Y'
            });

            document.querySelectorAll('.dash-preset-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.dash-preset-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const now = new Date();
                    const end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                    let start = new Date(end);
                    const preset = btn.getAttribute('data-preset');
                    if (preset === '7d') {
                        start.setDate(end.getDate() - 6);
                    } else if (preset === '30d') {
                        start.setDate(end.getDate() - 29);
                    } else if (preset === 'month') {
                        start = new Date(end.getFullYear(), end.getMonth(), 1);
                    }
                    if (modalPicker) {
                        modalPicker.setDate([start, end], true);
                    }
                });
            });
        }
    });
</script>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
<script defer src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script defer src="<?= url('assets/js/dashboard-motion.js') ?>?v=<?= filemtime(__DIR__.'/../../assets/js/dashboard-motion.js') ?>"></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin.php';
?>
