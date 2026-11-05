<?php
require_once __DIR__.'/../../models/PosQrPayment.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'");
$preparing=($_GET['preparing']??'')==='1' && empty($_GET['token']) && ($_GET['format']??'')!=='json';
try{$payment=PosQrPayment::customer($_GET['token']??'');}catch(DomainException $e){http_response_code(403);header('Content-Type: text/plain; charset=utf-8');echo 'Use the HTTPS customer display for live payments.';return;}
if(($_GET['format']??'')==='json'){
    header('Content-Type: application/json');
    if(!$payment)http_response_code(404);
    echo json_encode(['payment'=>$payment]);return;
}
if(!$payment && !$preparing)http_response_code(404);
$brand=Setting::get('store_name','kairo');
$esc=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$initialState=(!$payment && !$preparing)?'unavailable':'creating';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="color-scheme" content="light"><title><?= $esc($brand) ?> · Customer payment</title>
    <link rel="stylesheet" href="<?= $esc(url('assets/css/pos-qrph.css')) ?>?v=<?= filemtime(__DIR__.'/../../assets/css/pos-qrph.css') ?>">
</head>
<body class="qr-customer" data-display-mode="<?= $preparing?'preparing':'payment' ?>" data-state="<?= $initialState ?>">
<main class="qr-display">
    <header class="qr-topbar">
        <div class="qr-brand"><span class="qr-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="12" rx="3"/><path d="M8 20h8m-4-4v4M7 8h4m-4 4h7m3-4h.01"/></svg></span><div><strong><?= $esc($brand) ?></strong><span>Customer checkout</span></div></div>
        <button type="button" id="qr-fullscreen" class="qr-fullscreen"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg><span>Full screen</span></button>
    </header>
    <div class="qr-layout">
        <section class="qr-intro" aria-labelledby="qr-welcome">
            <span class="qr-eyebrow"><span aria-hidden="true"></span> QR PH PAYMENT</span>
            <h1 id="qr-welcome">A simpler<br>way to <em>pay.</em></h1>
            <p id="qr-intro-description">A quick scan, and you’re all set. Pay with your preferred banking or e-wallet app.</p>
            <ol class="qr-steps" aria-label="How to pay"><li><span>01</span><div><strong>Open your app</strong><p>Choose the scan QR option.</p></div></li><li><span>02</span><div><strong>Scan the code</strong><p>Check the merchant and amount.</p></div></li><li><span>03</span><div><strong>Confirm your payment</strong><p>Wait for confirmation on this screen.</p></div></li></ol>
            <div class="qr-trust-note"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 3v6c0 4-4 7-8 9-4-2-8-5-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/></svg><p>Payment status is verified with PayMongo.<br><strong>No need to show a payment screenshot.</strong></p></div>
        </section>
        <section class="qr-payment-card" aria-labelledby="qr-title">
            <div class="qr-card-top"><span class="qr-channel"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9V3h6m6 0h6v6M3 15v6h6m6 0h6v-6M7 7h2v2H7zm8 0h2v2h-2zM7 15h2v2H7zm8 0h2v2h-2z"/></svg>QR Ph</span><span id="qr-state-label" class="qr-state-pill"><i aria-hidden="true"></i>Getting ready</span></div>
            <div id="qr-mode" class="qr-test" hidden>TEST MODE · Use PayMongo simulation. Do not pay with a banking app.</div>
            <div class="qr-total"><span>ORDER TOTAL</span><strong id="qr-amount" class="qr-display-amount">—</strong></div>
            <div class="qr-image-box">
                <img id="qr-code" alt="Scan this QR Ph code to pay the displayed order total" hidden>
                <div id="qr-loading-visual" class="qr-loading-visual" aria-hidden="true"><div class="qr-loader-ring"></div><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 7H7v10m24-10h10v10M7 31v10h10m24-10v10H31"/><rect x="15" y="15" width="6" height="6" rx="1"/><rect x="27" y="15" width="6" height="6" rx="1"/><rect x="15" y="27" width="6" height="6" rx="1"/><path d="M27 27h6v6h-6z"/></svg></div>
                <div id="qr-result-visual" class="qr-result-visual" aria-hidden="true" hidden><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5"><path id="qr-result-path" d="m13 24 8 8 15-16"/></svg></div>
                <p id="qr-placeholder" class="qr-placeholder">Your QR code will appear here</p>
            </div>
            <h2 id="qr-title">Preparing your payment</h2>
            <p id="qr-help">We’re getting your QR code ready. Please wait a moment.</p>
            <div class="qr-status" role="status" aria-live="polite" aria-atomic="true"><span id="qr-status-dot" aria-hidden="true"></span><p id="qr-customer-status">Waiting for your cashier…</p></div>
            <p class="qr-card-footnote">Keep this screen open until your payment is confirmed.</p>
        </section>
    </div>
    <footer class="qr-footer"><span>Powered by <strong>PayMongo</strong></span><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>Your cashier will never ask for your banking PIN or OTP.</span></footer>
</main>
<script src="<?= $esc(url('assets/js/pos-qrph-display.js')) ?>?v=<?= filemtime(__DIR__.'/../../assets/js/pos-qrph-display.js') ?>" defer></script>
</body></html>
