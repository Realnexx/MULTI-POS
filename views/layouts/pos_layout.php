<!DOCTYPE html>
<html class="light" lang="en">
<head>
<?php require __DIR__.'/../partials/site_favicon.php'; ?>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?= $title ?? 'POS Cashier | Stacey Halu Halu' ?></title>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-container-lowest": "#ffffff",
                        "on-secondary": "#ffffff",
                        "on-surface": "#191c1d",
                        "tertiary-fixed-dim": "#ffba27",
                        "secondary-fixed-dim": "#e0b6ff",
                        "background": "#f8f9fa",
                        "on-background": "#191c1d",
                        "surface-tint": "#008ba8",
                        "surface-container": "#edeeef",
                        "secondary-fixed": "#f2daff",
                        "on-secondary-fixed-variant": "#6b00af",
                        "inverse-on-surface": "#f0f1f2",
                        "on-secondary-fixed": "#2e004e",
                        "on-primary-fixed": "#073d4a",
                        "on-primary": "#ffffff",
                        "inverse-surface": "#2e3132",
                        "outline-variant": "#d9e5ec",
                        "tertiary-container": "#996c00",
                        "surface": "#f8f9fa",
                        "surface-variant": "#e1e3e4",
                        "primary-fixed": "#ddf5fa",
                        "primary-fixed-dim": "#c5edf5",
                        "outline": "#7b8d9b",
                        "inverse-primary": "#8dd9e9",
                        "error": "#ba1a1a",
                        "error-container": "#ffdad6",
                        "on-tertiary": "#ffffff",
                        "surface-container-high": "#e7e8e9",
                        "tertiary-fixed": "#ffdea9",
                        "surface-dim": "#d9dadb",
                        "on-secondary-container": "#fffbff",
                        "secondary-container": "#9e49e3",
                        "primary": "#008ba8",
                        "secondary": "#00758d",
                        "surface-container-highest": "#e1e3e4",
                        "on-error": "#ffffff",
                        "tertiary": "#7a5500",
                        "on-primary-container": "#fffbff",
                        "on-surface-variant": "#627486",
                        "surface-container-low": "#f3f4f5",
                        "on-tertiary-fixed-variant": "#5e4100",
                        "on-primary-fixed-variant": "#00667d"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px",
                        "pill": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "16px",
                        "margin-desktop": "32px",
                        "base": "8px",
                        "md": "24px",
                        "gutter": "24px",
                        "sm": "12px",
                        "lg": "40px",
                        "xs": "4px",
                        "xl": "64px"
                    },
                    "fontFamily": {
                        "headline-lg": ["Montserrat"],
                        "label-md": ["Inter"],
                        "headline-md": ["Montserrat"],
                        "body-lg": ["Inter"],
                        "label-sm": ["Inter"],
                        "display-lg": ["Montserrat"],
                        "body-md": ["Inter"]
                    },
                    "fontSize": {
                        "headline-lg": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "label-md": ["14px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "600"}],
                        "headline-md": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "label-sm": ["12px", {"lineHeight": "1", "fontWeight": "500"}],
                        "display-lg": ["48px", {"lineHeight": "1.2", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                        "body-md": ["16px", {"lineHeight": "1.6", "fontWeight": "400"}]
                    }
                }
            }
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .custom-shadow { box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .raised-shadow { box-shadow: 0 12px 30px rgba(182,14,61,0.12); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* === Premium POS Styling === */
        .page-header-gradient {
            background: linear-gradient(135deg, #ffffff 0%, #fcf2f5 100%);
            border-bottom: 1px solid rgba(182, 14, 61, 0.08);
            position: relative;
            overflow: hidden;
        }
        .page-header-gradient::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(182, 14, 61, 0.04) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .pos-header-accent {
            height: 3px;
            background: linear-gradient(90deg, transparent, #b60e3d, transparent);
            opacity: 0.3;
        }
        .product-count-badge {
            background: linear-gradient(135deg, #b60e3d, #8429c8);
        }
        .cat-tab-scroll {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .cat-tab-scroll::-webkit-scrollbar { display: none; }
        .cart-accent-bar {
            height: 3px;
            background: linear-gradient(90deg, #b60e3d, #8429c8);
            opacity: 0.5;
        }
        .cart-item-card {
            transition: all 0.2s ease;
        }
        .cart-item-card:hover {
            background: #fcf2f5;
        }
        .summary-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(182, 14, 61, 0.15), transparent);
        }
        .empty-cart-glow {
            box-shadow: 0 0 40px rgba(182, 14, 61, 0.04);
        }
        .modal-backdrop-premium {
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        /* Product grid custom scrollbar */
        .product-grid-scroll {
            overflow-y: auto;
        }
        .product-grid-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .product-grid-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .product-grid-scroll::-webkit-scrollbar-thumb {
            background: rgba(182, 14, 61, 0.2);
            border-radius: 3px;
        }
        .product-grid-scroll::-webkit-scrollbar-thumb:hover {
            background: rgba(182, 14, 61, 0.35);
        }

        /* Branch modal styles */
        #branchModal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.72);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        #branchModal.is-open {
            display: flex;
            opacity: 1;
        }
        #branchModalInner {
            background: #fff;
            width: 100%;
            max-width: 580px;
            border-radius: 24px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.25);
            padding: 40px 32px;
            position: relative;
            text-align: center;
            transform: scale(0.95);
            transition: transform 0.25s ease;
        }
        #branchModal.is-open #branchModalInner {
            transform: scale(1);
        }

        #branchModal.is-open #branchModalInner {
            transform: scale(1);
        }
    </style>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/pos-responsive.css') ?>?v=<?= filemtime(__DIR__.'/../../assets/css/pos-responsive.css') ?>">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <!-- jQuery for AJAX -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="<?= url('assets/js/request-security.js') ?>"></script>
    <script src="<?= url('assets/js/main.js') ?>?v=<?= filemtime(__DIR__.'/../../assets/js/main.js') ?>"></script>

    <script>
    // Defined in <head> — guaranteed to exist before any click is possible
    function openBranchModal() {
        var m = document.getElementById('branchModal');
        if (!m) { console.error('[POS] #branchModal not found in DOM'); return; }
        m.classList.add('is-open');
    }
    function closeBranchModal() {
        var m = document.getElementById('branchModal');
        if (!m) return;
        m.classList.remove('is-open');
    }
    </script>
<link rel="stylesheet" href="<?= url('assets/css/print-actions.css') ?>">
<?php if(!empty($_SESSION['pos_navigation'])): ?><meta name="pos-navigation" content="<?= htmlspecialchars($_SESSION['pos_navigation'],ENT_QUOTES,'UTF-8') ?>"><script>
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
document.addEventListener('DOMContentLoaded',()=>{
 const mark=()=>{document.cookie='pos_navigation='+document.querySelector('meta[name="pos-navigation"]').content+'; Path=<?= APP_BASE_PATH ?>; Max-Age=60; SameSite=Strict'+(location.protocol==='https:'?'; Secure':'');};
 document.addEventListener('click',event=>{const a=event.target.closest('a[href]');if(!a||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||a.target==='_blank')return;const u=new URL(a.href,location.href);if(u.origin===location.origin&&u.searchParams.get('route')==='pos'&&!u.searchParams.has('reset_branch')&&!u.searchParams.has('select_branch'))mark();},true);
 document.addEventListener('submit',event=>{if(event.target.querySelector('input[name="route"][value="pos"]'))mark();},true);
});
</script><?php endif; ?>
</head>
<body class="pos-page<?= !empty($branch_select_mode)?' pos-branch-selection':'' ?> bg-background text-on-background font-body-md h-screen flex flex-col overflow-hidden">
<?php require_once __DIR__ . '/../partials/toast.php'; ?>
<?php
// Always resolve admin status first — needed for both the Switch button and modal data
$layout_is_admin = User::can_select_branch($_SESSION['user']['id']);
if (!isset($branches)) {
    $branches = [];
    if ($layout_is_admin) {
        require_once __DIR__ . '/../../models/Branch.php';
        $branches = Branch::for_current_user();
    }
}
$active_modal_branch_id = (int)($_SESSION['pos_branch_id'] ?? 0);
?>

<!-- ═══ BRANCH SELECTION MODAL ══════════════════════════════════════════════ -->
<div id="branchModal" onclick="if(event.target===this && <?= $active_modal_branch_id > 0 ? 'true' : 'false' ?>)closeBranchModal()">
    <div id="branchModalInner" style="padding:32px 26px;">
        <?php if ($active_modal_branch_id > 0): ?>
        <button type="button" onclick="closeBranchModal()" aria-label="Close branch selector"
                style="position:absolute;top:14px;right:14px;width:36px;height:36px;border-radius:50%;border:1px solid #d9e5ec;background:#f8fafc;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#475569;">
            <span class="material-symbols-outlined" style="font-size:18px;">close</span>
        </button>
        <?php endif; ?>

        <div style="width:62px;height:62px;background:#ddf5fa;border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;border:1px solid #b5e7f2;color:#008ba8;">
            <span class="material-symbols-outlined" style="font-size:32px;">hub</span>
        </div>

        <h3 style="font-size:20px;font-weight:800;letter-spacing:-0.02em;margin:0 0 6px;color:#191c1d;">Switch POS Terminal</h3>
        <p style="font-size:13px;color:#627486;margin:0 0 22px;">Choose an active branch to initialize or switch your POS session.</p>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));gap:12px;max-height:380px;overflow-y:auto;padding:2px;">
            <?php if (empty($branches)): ?>
                <div style="grid-column:1/-1;padding:36px 0;color:#627486;">
                    <span class="material-symbols-outlined" style="font-size:36px;display:block;margin-bottom:8px;color:#d97706;">warning</span>
                    <p style="font-size:13px;font-weight:700;margin:0;">No active branches found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($branches as $branch):
                    $isCurrentBranch = ((int)$branch['id'] === $active_modal_branch_id);
                ?>
                    <a href="<?= url('?route=pos&select_branch=' . (int)$branch['id']) ?>"
                       class="pos-modal-branch-card<?= $isCurrentBranch ? ' is-current' : '' ?>"
                       style="display:flex;flex-direction:column;align-items:center;text-decoration:none;padding:18px 14px;border-radius:16px;background:<?= $isCurrentBranch ? '#eef9fc' : '#f8fafc' ?>;border:2px solid <?= $isCurrentBranch ? '#008ba8' : '#dde7ee' ?>;text-align:center;transition:all .18s ease;cursor:pointer;position:relative;">
                        <?php if ($isCurrentBranch): ?>
                            <span style="position:absolute;top:8px;right:8px;padding:2px 8px;border-radius:999px;background:#008ba8;color:#fff;font-size:9px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;">Active</span>
                        <?php endif; ?>
                        <div style="width:44px;height:44px;border-radius:12px;background:<?= $isCurrentBranch ? '#008ba8' : '#ddf5fa' ?>;color:<?= $isCurrentBranch ? '#fff' : '#008ba8' ?>;display:flex;align-items:center;justify-content:center;margin-bottom:10px;">
                            <span class="material-symbols-outlined" style="font-size:24px;">storefront</span>
                        </div>
                        <h4 style="font-size:13px;font-weight:700;color:#191c1d;margin:0 0 4px;line-height:1.3;"><?= htmlspecialchars($branch['name']) ?></h4>
                        <p style="font-size:10px;color:#007d99;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin:0;">
                            <?= $isCurrentBranch ? 'Current Terminal' : 'Launch POS' ?>
                        </p>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- ════════════════════════════════════════════════════════════════════════ -->

<?php
$posProfile=User::find_by_id((int)($_SESSION['user']['id']??0))?:[];
$posProfileName=$posProfile['name']??($_SESSION['user']['name']??'');
$posProfilePhoto=$posProfile['image']??'';
if(!$posProfilePhoto)$posProfilePhoto=$posProfile['avatar_url']??'';
$posProfilePhoto=$posProfilePhoto?get_user_avatar($posProfilePhoto,$posProfileName):'';
$posCanDashboard = User::has_permission($_SESSION['user']['id'], 'view_dashboard');
$posBackRoute = $posCanDashboard ? 'dashboard' : User::landing_route($_SESSION['user']['id']);
$posBackLabel = $posCanDashboard ? 'Back to Dashboard' : 'Workspace';
?>
<!-- Top Navigation / Header -->
<div class="pos-mobile-page-heading"><a href="<?= url('?route=' . $posBackRoute) ?>"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span> <?= htmlspecialchars($posBackLabel) ?></a><?php if (empty($branch_select_mode)): ?><a href="#posOrder" class="pos-mobile-order-shortcut"><span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span> View order</a><?php endif; ?></div>
<header class="pos-topbar h-20 flex items-center justify-between px-margin-desktop bg-surface border-b border-outline-variant border-opacity-35 shrink-0 z-20">
    <div class="flex items-center gap-md pos-header-primary"><?php if (empty($branch_select_mode)): ?><button type="button" id="pos-mobile-menu-open" aria-label="Open POS menu" aria-haspopup="dialog" aria-controls="pos-mobile-menu"><span class="material-symbols-outlined" aria-hidden="true">menu</span></button><?php endif; ?>
<?php require_once __DIR__.'/../../models/OnlineOrder.php'; if(empty($branch_select_mode) && OnlineOrder::can_view($_SESSION['user']['id'])): ?>        <a class="flex items-center gap-2 px-3 py-2 rounded-xl bg-surface-container text-primary text-xs font-bold text-decoration-none" href="<?= url('?route=admin/online_orders') ?>">Online Orders</a><?php endif; ?>
        <?php if($posCanDashboard): ?><a class="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-surface-container hover:bg-primary-fixed text-primary font-bold text-xs text-decoration-none transition-all duration-300 border border-outline-variant border-opacity-25 shadow-xs cursor-pointer" href="<?= url('?route=dashboard') ?>">
            <span class="material-symbols-outlined text-[16px] font-bold">arrow_back</span>
            <span>Dashboard</span>
        </a><?php endif; ?>
        <div class="flex flex-col pos-header-brand">
            <h1 class="font-bold text-lg text-primary leading-tight m-0 font-headline-md"><?= htmlspecialchars($store_name ?? 'Stacey Halu') ?></h1>
            <div class="flex items-center gap-1.5 mt-0.5">
                <?php if (!empty($branch_select_mode)): ?>
                    <div class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary/5 border border-primary/10">
                        <span class="material-symbols-outlined text-[12px] text-primary font-bold">hub</span>
                        <span class="font-label-sm text-[9px] text-on-surface-variant font-bold uppercase tracking-widest">Terminal Selection</span>
                    </div>
                <?php else: ?>
                <?php
                $branch_name = 'Main Station';
                if (!empty($_SESSION['pos_branch_id'])) {
                    require_once __DIR__ . '/../../models/Branch.php';
                    $b = Branch::find_by_id($_SESSION['pos_branch_id']);
                    $branch_name = $b['name'] ?? 'Main Station';
                } elseif (!empty($_SESSION['user']['branch'])) {
                    $branch_name = $_SESSION['user']['branch'];
                }
                ?>
                <div class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary/5 border border-primary/10">
                    <span class="material-symbols-outlined text-[12px] text-primary font-bold">storefront</span>
                    <span class="font-label-sm text-[9px] text-on-surface-variant font-bold uppercase tracking-widest"><?= htmlspecialchars($branch_name) ?></span>
                </div>
                <?php if ($layout_is_admin): ?>
                    <button onclick="openBranchModal()"
                            class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-container-high hover:bg-primary-fixed hover:text-primary transition-all border-0 cursor-pointer text-on-surface-variant">
                        <span class="material-symbols-outlined text-[12px]">sync_alt</span>
                        <span class="font-label-sm text-[9px] font-bold uppercase tracking-widest">Switch</span>
                    </button>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-md">
        <!-- Live Clock Widget -->
        <div class="hidden lg:flex items-center gap-2 bg-surface-container-low px-4 py-2 rounded-full border border-outline-variant border-opacity-35 text-on-surface-variant font-label-md text-xs">
            <span class="material-symbols-outlined text-[16px] text-primary animate-pulse">schedule</span>
            <span id="liveClock" class="font-bold text-[11px] opacity-80">Loading clock...</span>
            <?php if (empty($branch_select_mode)): ?>
            <span class="w-px h-4 bg-outline-variant opacity-30 mx-1"></span>
            <button onclick="openHotkeysModal()" class="flex items-center gap-1 text-on-surface-variant hover:text-primary transition-colors bg-transparent border-0 cursor-pointer p-0" title="Keyboard Shortcuts">
                <span class="material-symbols-outlined text-[14px]">info</span>
            </button>
            <?php endif; ?>
        </div>

        <?php if (empty($branch_select_mode)): ?>
        <div class="pos-search relative w-60 xl:w-72">
            <form action="<?= url('') ?>" method="GET" class="mb-0">
                <input type="hidden" name="route" value="pos">
                <?php if (!empty($_GET['category_id'])): ?>
                    <input type="hidden" name="category_id" value="<?= htmlspecialchars($_GET['category_id']) ?>">
                <?php endif; ?>
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px] opacity-65">search</span>
                <input class="w-full bg-surface-container-low border border-outline-variant border-opacity-40 rounded-full pl-10 pr-4 py-2 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-xs text-on-surface font-body-md shadow-none transition-all duration-300"
                       aria-label="Search products" placeholder="Search products..." type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"/>
            </form>
        </div>

        <div class="h-8 w-px bg-outline-variant opacity-40 mx-2"></div>
        <?php endif; ?>

        <div class="flex items-center gap-sm pl-2">
            <div class="pos-user-avatar w-8 h-8 rounded-full bg-primary flex items-center justify-center text-on-primary font-bold text-xs" title="<?= htmlspecialchars($posProfileName,ENT_QUOTES) ?>"><span><?= htmlspecialchars(mb_strtoupper(mb_substr($posProfileName,0,2)),ENT_QUOTES) ?></span><?php if($posProfilePhoto): ?><img src="<?= htmlspecialchars($posProfilePhoto,ENT_QUOTES) ?>" alt="<?= htmlspecialchars($posProfileName.' profile photo',ENT_QUOTES) ?>" width="32" height="32" onerror="this.remove()" decoding="async"><?php endif; ?></div>
            <span class="font-label-md text-xs text-on-surface hidden sm:inline font-bold"><?= htmlspecialchars($posProfileName) ?></span>
        </div>
    </div>
</header>

<dialog id="pos-mobile-menu" aria-labelledby="pos-mobile-menu-title"><header><div><span>YOUR WORKSPACE</span><h2 id="pos-mobile-menu-title">POS menu</h2></div><button type="button" id="pos-mobile-menu-close" aria-label="Close POS menu"><span class="material-symbols-outlined" aria-hidden="true">close</span></button></header><p class="pos-menu-user"><span class="material-symbols-outlined" aria-hidden="true">account_circle</span><?= htmlspecialchars($_SESSION['user']['name']??'') ?></p><nav id="pos-mobile-menu-links" aria-label="POS shortcuts"></nav><section id="pos-mobile-menu-register" aria-label="Cashier register"></section><p class="pos-menu-hint">Your cart stays available while you navigate your workspace.</p></dialog>
<script defer src="<?= url('assets/js/pos-mobile-menu.js') ?>?v=<?= filemtime(__DIR__.'/../../assets/js/pos-mobile-menu.js') ?>"></script>

<?php require __DIR__.'/../partials/demo_notice.php'; ?>
<!-- Main Content Canvas -->
<?= $content ?? '' ?>

<script>
// Live clock
(function() {
    function tick() {
        var el = document.getElementById('liveClock');
        if (!el) return;
        el.textContent = new Date().toLocaleDateString('en-US', {
            weekday:'short', year:'numeric', month:'short', day:'numeric',
            hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:true
        });
    }
    setInterval(tick, 1000);
    tick();
})();

</script>

</body>
</html>