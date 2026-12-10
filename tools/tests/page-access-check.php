<?php
// Read-only integration checks against the configured local database.
if (PHP_SAPI !== 'cli') exit('CLI only');
session_save_path(__DIR__.'/../../scratch');
require __DIR__.'/../../config/db.php';
require __DIR__.'/../../middleware/access_policy.php';
require_once __DIR__.'/../../models/AuthSecurity.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/pos/index.php';
$conn->query('SET SESSION TRANSACTION READ ONLY');
$conn->begin_transaction();
register_shutdown_function(function () use ($conn) { $conn->rollback(); session_destroy(); });

if (($argv[1] ?? '') === '--response') {
    $mode = $argv[2] ?? '';
    $_GET['route'] = '<script>alert("route-xss")</script>';
    register_shutdown_function(function () { echo '\nSTATUS:'.http_response_code(); });
    if ($mode === '404') page_not_found();
    if ($mode === 'unknown') require __DIR__.'/../../index.php';
    if (in_array($mode, ['page', 'page-json'], true)) {
        $user = $conn->query("SELECT u.id FROM users u WHERE u.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND LOWER(r.name)<>'customer') LIMIT 1")->fetch_assoc();
        if (!$user) throw new RuntimeException('A customer or roleless user is required for denial checks');
        $_SESSION['user'] = ['id'=>(int)$user['id']];
        AuthSecurity::establish((int)$user['id']);
        $_GET['route'] = 'dashboard';
        if ($mode === 'page-json') $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        authorize_page('dashboard');
        throw new RuntimeException('Unauthorized page was allowed');
    }
    if ($mode === 'json') $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    if ($mode === 'array') $_GET['route'] = ['invalid'];
    access_denied('Denied test');
}

$checks = 0;
function check_page_access($ok, $message) {
    global $checks;
    if (!$ok) throw new RuntimeException($message);
    $checks++;
}
$rules = access_page_rules();
check_page_access(!can_access_page('dashboard', 0), 'Guests must not have staff page access');
check_page_access(!can_access_page('missing-page', 0), 'Unknown pages must not be permitted');
check_page_access(!can_access_page(['invalid'], 0), 'Array routes must be rejected');
$users = $conn->query('SELECT id FROM users WHERE deleted_at IS NULL')->fetch_all(MYSQLI_ASSOC);
$rendered = [];
foreach ($users as $user) {
    $id = (int)$user['id'];
    $_SESSION['user'] = ['id'=>$id];
    $context = User::access_context($id);
    foreach ($rules as $page => $permissions) {
        $permission = false;
        foreach ((array)$permissions as $name) if (User::has_permission($id, $name)) $permission = true;
        $expected = $context['staff'] && $permission
            && ($context['global'] || $context['branch_id'] || ($page === 'admin/branches' && $context['admin']));
        if (in_array($page, ['admin/roles','admin/permissions/data','admin/pricing','admin/demo_requests','admin/demo_requests/data','admin/cms','admin/monitoring'], true)) $expected = $expected && User::is_superadmin($id);
        if ($page === 'admin/settings') $expected = $expected && User::is_product_branch_admin($id);
        if (strpos($page, 'admin/branches') === 0) $expected = $expected && User::can_select_branch($id);
        check_page_access(can_access_page($page, $id) === (bool)$expected, 'Unexpected page access: '.$page.' for user '.$id);
    }
    $kind = $context['role'].'|'.($context['branch_id'] ? 'assigned' : 'unassigned');
    if (isset($rendered[$kind])) continue;
    $rendered[$kind] = true;
    $_GET['route'] = 'dashboard';
    ob_start(); require __DIR__.'/../../views/components/admin/sidebar.php'; $html = ob_get_clean();
    preg_match_all('/href="([^"]+)"/', $html, $matches);
    foreach ($matches[1] as $href) {
        parse_str(parse_url(html_entity_decode($href, ENT_QUOTES, 'UTF-8'), PHP_URL_QUERY) ?? '', $query);
        $page = $query['route'] ?? '';
        if (isset($rules[$page])) check_page_access(can_access_page($page, $id), 'Unauthorized navigation link: '.$page);
    }
    foreach ($permitted_nav_items as $item) check_page_access(can_access_page($item['route'], $id), 'Unauthorized mobile navigation link');
}
foreach (['html'=>303, 'array'=>303, 'json'=>403, 'page'=>303, 'page-json'=>403, '404'=>404, 'unknown'=>404] as $mode=>$status) {
    $process = proc_open([PHP_BINARY, __FILE__, '--response', $mode], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start response check');
    $body = stream_get_contents($pipes[1]); $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
    check_page_access($exit === 0 && $errors === '', 'Response check failed: '.$errors);
    check_page_access(strpos($body, 'STATUS:'.$status) !== false, 'Unexpected denial status: '.$mode);
    check_page_access(strpos($body, 'route-xss') === false, 'Untrusted route reflected in response');
    if (in_array($mode, ['json','page-json'], true)) check_page_access(strpos($body, '"success":false') !== false, 'AJAX denial must stay JSON');
    if (in_array($mode, ['404','unknown'], true)) check_page_access(strpos($body, 'Page not found') !== false, '404 template missing');
}
echo 'PASS '.$checks.' page-policy, desktop/mobile navigation, denial-response and 404 XSS checks across '.count($users).' users. No database writes.'.PHP_EOL;
