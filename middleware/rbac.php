<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/auth.php';


function page_not_found() {
    http_response_code(404);
    header('Cache-Control: no-store, private');
    require __DIR__ . '/../views/errors/not_found.php';
    exit;
}
function access_denied($message = 'You do not have access to this action.', $status = 403) {
    http_response_code($status);
    $route = is_string($_GET['route'] ?? null) ? $_GET['route'] : '';
    $json = ($_SERVER['HTTP_X_MODAL_FORM'] ?? '') === '1' || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || strpos($route, 'ajax/') === 0 || preg_match('~/(data|single|stats|update_status)$~', $route)
        || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/') !== false;
    if ($json) { header('Content-Type: application/json'); echo json_encode(['success'=>false,'message'=>$message]); }
    elseif ($status === 403) { header('Location: ' . url('?route=404'), true, 303); }
    else { require __DIR__ . '/../views/errors/access_denied.php'; }
    exit;
}
function require_permissions(array $permissions) {
    require_once __DIR__.'/session.php';enforce_session_timeout();
    if (empty($_SESSION['user']['id'])) {
        if (($_SERVER['HTTP_X_MODAL_FORM'] ?? '') === '1' || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest' || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/') !== false || strpos($_GET['route'] ?? '', 'ajax/') === 0) access_denied('Please sign in to continue.',401);
        require_login();
    }
    foreach ($permissions as $permission) if (User::has_permission($_SESSION['user']['id'], $permission)) return;
    access_denied();
}
function require_permission($permission_name) { require_permissions([$permission_name]); }
